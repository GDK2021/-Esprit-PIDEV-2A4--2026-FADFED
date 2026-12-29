<?php
declare(strict_types=1);
/** Admin only. Actions: state, item_save (POST), rewards_save (POST). */
require_once __DIR__ . '/adminGardenControl.php';

class AdminShopController extends AdminGardenController
{
    private function number(string $name, int $min, int $max): int
    {
        $v = $this->post($name);
        if (!ctype_digit($v) || (int) $v < $min || (int) $v > $max) {
            self::fail(422, "Valeur invalide pour « {$name} » ({$min} à {$max}).");
        }
        return (int) $v;
    }

    private function shopState(): never
    {
        $items = $this->db->query("SELECT 'arbre' AS kind, t.id_type AS ref, t.nom, i.prix, COALESCE(i.actif, 0) AS actif
                FROM tree_type t LEFT JOIN shop_item i ON i.id_type = t.id_type
            UNION ALL SELECT 'map', g.id_map, g.nom, i.prix, COALESCE(i.actif, 0)
                FROM garden_map g LEFT JOIN shop_item i ON i.id_map = g.id_map WHERE g.is_active = 0")->fetchAll();
        self::json(200, ['success' => true, 'items' => $items,
            'rewards' => (new wallet($this->db))->rewardSettings()]);
    }

    private function itemSave(): never
    {
        $this->guard(true);
        $kind = $this->post('kind') === 'map' ? 'map' : 'arbre';
        $ref = $this->postId('ref');
        $price = $this->number('prix', 1, 100000);
        $on = $this->number('actif', 0, 1);
        [$table, $col] = $kind === 'map' ? ['garden_map', 'id_map'] : ['tree_type', 'id_type'];
        $st = $this->db->prepare("SELECT * FROM {$table} WHERE {$col} = ?");
        $st->execute([$ref]);
        $row = $st->fetch();
        if ($row === false) {
            self::fail(404, 'Élément introuvable.');
        }
        if ($on && $kind === 'map' && (int) $row['is_active'] === 1) {
            self::fail(409, 'La map par défaut est gratuite : elle ne peut pas être vendue.');
        }
        if ($on && $kind === 'arbre') {
            $free = $this->db->prepare('SELECT COUNT(*) FROM tree_type WHERE actif = 1 AND id_type <> ?
                AND id_type NOT IN (SELECT id_type FROM shop_item WHERE actif = 1 AND id_type IS NOT NULL)');
            $free->execute([$ref]);
            if ((int) $free->fetchColumn() === 0) {
                self::fail(409, 'Gardez au moins un arbre gratuit pour l’arbre du jour.');
            }
        }
        $this->db->prepare("INSERT INTO shop_item (kind, {$col}, prix, actif) VALUES (?, ?, ?, ?)
            ON DUPLICATE KEY UPDATE prix = VALUES(prix), actif = VALUES(actif)")->execute([$kind, $ref, $price, $on]);
        self::json(200, ['success' => true, 'message' => 'Article enregistré.']);
    }

    private function rewardsSave(): never
    {
        $this->guard(true);
        $start = $this->number('depart', 1, 1000);
        $step = $this->number('palier', 0, 1000);
        $max = $this->number('maximum', $start, 10000);
        $treeDay = $this->number('jour_arbre', 2, 30);
        $this->db->prepare('REPLACE INTO reward_setting (id, depart, palier, maximum, jour_arbre) VALUES (1, ?, ?, ?, ?)')
            ->execute([$start, $step, $max, $treeDay]);
        self::json(200, ['success' => true, 'message' => 'Récompenses enregistrées.']);
    }

    public function handle(string $action): never
    {
        $this->guard(false);
        try {
            match ($action) {
                'state' => $this->shopState(),
                'item_save' => $this->itemSave(),
                'rewards_save' => $this->rewardsSave(),
                default => self::fail(404, 'Action introuvable.'),
            };
        } catch (PDOException $e) {
            $this->serverError($e, 'Erreur de la boutique.');
        }
    }
}

if (realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === __FILE__) {
    $action = $_GET['action'] ?? '';
    (new AdminShopController())->handle(is_string($action) ? $action : '');
}
