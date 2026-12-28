<?php
/** Coins, inventory and owned maps. Every balance change goes through move(). */
class wallet
{
    public const CHECKIN_REWARD = 25;

    public function __construct(private PDO $db) {}

    private function run(string $sql, array $p): PDOStatement
    {
        $s = $this->db->prepare($sql);
        $s->execute($p);
        return $s;
    }

    public function balance(int $user): int
    {
        return (int) $this->run('SELECT solde FROM wallet WHERE id_user = ?', [$user])->fetchColumn();
    }

    /** Call inside a transaction. A duplicate ref throws SQLSTATE 23000. */
    public function move(int $user, int $amount, string $type, string $ref, string $date, ?int $item = null): void
    {
        $this->run('INSERT IGNORE INTO wallet (id_user) VALUES (?)', [$user]);
        $this->run('INSERT INTO coin_transaction (id_user, montant, type, ref, date_ref, id_item)
                    VALUES (?, ?, ?, ?, ?, ?)', [$user, $amount, $type, $ref, $date, $item]);
        $this->run('UPDATE wallet SET solde = solde + ? WHERE id_user = ?', [$amount, $user]);
    }

    /** +25 once per day; returns the coins actually granted. */
    public function rewardCheckin(int $user, string $today): int
    {
        try {
            $this->db->beginTransaction();
            $this->move($user, self::CHECKIN_REWARD, 'checkin', 'checkin:' . $today, $today);
            $this->db->commit();
            return self::CHECKIN_REWARD;
        } catch (PDOException $e) {
            $this->db->rollBack();
            if ($e->getCode() === '23000') {
                return 0;
            }
            throw $e;
        }
    }

    /** @return array{depart:int,palier:int,maximum:int,jour_arbre:int} */
    public function rewardSettings(): array
    {
        $row = $this->run('SELECT depart, palier, maximum, jour_arbre FROM reward_setting WHERE id = 1', [])->fetch();
        return array_map('intval', $row ?: ['depart' => 20, 'palier' => 10, 'maximum' => 50, 'jour_arbre' => 5]);
    }

    /** First visit of the day. A missed day restarts at 1. Null if already claimed today. */
    public function claimStreak(int $user, string $today): ?array
    {
        try {
            $this->db->beginTransaction();
            // lock: two tabs opened together cannot both claim
            $this->run('SELECT id_user FROM user WHERE id_user = ? FOR UPDATE', [$user]);
            $row = $this->run('SELECT jours, dernier_jour FROM login_streak WHERE id_user = ? FOR UPDATE', [$user])->fetch();
            if ($row && $row['dernier_jour'] >= $today) {
                $this->db->commit();
                return null;
            }
            $yesterday = (new DateTimeImmutable($today))->modify('-1 day')->format('Y-m-d');
            $days = $row && $row['dernier_jour'] === $yesterday ? (int) $row['jours'] + 1 : 1;
            $s = $this->rewardSettings();
            // repeating cycle: coin days, then a tree on day jour_arbre
            $position = static fn (int $d): int => ($d - 1) % $s['jour_arbre'] + 1;
            $amount = static fn (int $d): int => min($s['maximum'], $s['depart'] + ($position($d) - 1) * $s['palier']);
            $coins = $amount($days);
            $tree = null;
            if ($position($days) === $s['jour_arbre']) {
                $tree = $this->run('SELECT i.id_item, t.nom FROM shop_item i JOIN tree_type t ON t.id_type = i.id_type
                    WHERE i.actif = 1 AND t.actif = 1 ORDER BY RAND() LIMIT 1', [])->fetch() ?: null;
                // no tree on sale: give the maximum coins instead
                $coins = $tree ? 0 : $s['maximum'];
            }
            $this->move($user, $coins, 'serie', 'serie:' . $today, $today, $tree ? (int) $tree['id_item'] : null);
            if ($tree) {
                $this->run('INSERT INTO user_inventory (id_user, id_item, quantite) VALUES (?, ?, 1)
                    ON DUPLICATE KEY UPDATE quantite = quantite + 1', [$user, (int) $tree['id_item']]);
            }
            $this->run('INSERT INTO login_streak (id_user, jours, dernier_jour) VALUES (?, ?, ?)
                ON DUPLICATE KEY UPDATE jours = VALUES(jours), dernier_jour = VALUES(dernier_jour)', [$user, $days, $today]);
            $this->db->commit();
            return ['days' => $days, 'coins' => $coins, 'tree' => $tree['nom'] ?? '',
                'next' => $position($days + 1) === $s['jour_arbre'] ? 0 : $amount($days + 1)]; // 0 = tree tomorrow
        } catch (PDOException $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    /** @return list<array<string,mixed>> active items, plus anything already owned */
    public function items(int $user): array
    {
        return $this->run('SELECT i.id_item, i.kind, i.id_type, i.id_map, i.prix, i.actif,
                COALESCE(t.nom, g.nom) AS nom, t.icone, g.theme, g.lignes, g.colonnes,
                COALESCE(v.quantite, 0) AS quantite
             FROM shop_item i
             LEFT JOIN tree_type t ON t.id_type = i.id_type
             LEFT JOIN garden_map g ON g.id_map = i.id_map
             LEFT JOIN user_inventory v ON v.id_item = i.id_item AND v.id_user = ?
             WHERE (i.actif = 1 AND COALESCE(t.actif, 1) = 1) OR v.quantite > 0
             ORDER BY i.kind, i.prix', [$user])->fetchAll();
    }
}
