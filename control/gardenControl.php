<?php
declare(strict_types=1);

/**
 * GardenController : toute la logique métier du jardin, du suivi personnel et de la règle « 1 arbre par jour ».
 *
 * Actions (?action=) : garden_state (alias map_list), map_plant (POST), map_remove (POST),
 *                      suivi_list, suivi_save (POST), suivi_delete (POST).
 * Toutes exigent un utilisateur connecté (rôle revérifié en base) ; les POST exigent le jeton CSRF.
 *
 * Règle métier (vérifiée ICI, jamais seulement dans le navigateur) : un arbre ne peut être planté que si,
 * à la date du jour (fuseau TIMEZONE), le suivi est complet (humeur + sommeil + eau) et qu'aucun arbre
 * n'a déjà été planté. La limite repose sur UNIQUE (id_user, date_plantation) de la table plantation.
 */

require_once __DIR__ . '/userControl.php';
require_once __DIR__ . '/weather.php';
require_once __DIR__ . '/../model/map.php';
require_once __DIR__ . '/../model/garden_map.php';
require_once __DIR__ . '/../model/tree_type.php';
require_once __DIR__ . '/../model/plantation.php';
require_once __DIR__ . '/../model/suivi_perso.php';
require_once __DIR__ . '/../model/wallet.php';

class GardenController
{
    public const TIMEZONE = 'Africa/Tunis';
    public const MAX_PER_DAY = 1;

    public const THEMES = [
        'prairie' => 'Prairie', 'foret' => 'Forêt', 'oasis' => 'Oasis',
        'jardin_zen' => 'Jardin zen', 'automne' => 'Automne',
    ];
    public const MIN_TAILLE = 3;
    public const MAX_TAILLE = 14;
    public const MIN_CASES_LIBRES = 6;

    public const RARETES = ['commun' => 'Commun', 'rare' => 'Rare', 'epique' => 'Épique'];
    public const TAGS = [
        'serenite' => 'Sérénité', 'sommeil' => 'Sommeil', 'hydratation' => 'Hydratation',
        'humeur' => 'Humeur', 'energie' => 'Énergie',
    ];
    public const IMAGE_PATTERN = '~^assets/uploads/trees/tree_\d+_[a-f0-9]{32}\.(?:jpg|png|webp)$~';

    public const REASONS = [
        'suivi_missing' => 'Complétez d’abord votre suivi personnel du jour pour débloquer la plantation.',
        'suivi_incomplete' => 'Votre suivi du jour est incomplet : renseignez aussi vos heures de sommeil et vos verres d’eau.',
        'already_planted' => 'Vous avez déjà planté votre arbre aujourd’hui. Revenez demain !',
    ];

    protected PDO $db;

    public function __construct(?PDO $db = null)
    {
        $this->db = $db ?? getPDO();
    }

    /* ============================ réponses HTTP ============================ */

    public static function json(int $status, array $payload): never
    {
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store');
        echo json_encode($payload, JSON_UNESCAPED_UNICODE);
        exit;
    }

    public static function fail(int $status, string $message, array $extra = []): never
    {
        self::json($status, ['success' => false, 'message' => $message] + $extra);
    }

    /** Annule la transaction en cours (s'il y en a une) puis répond en erreur. */
    protected function abort(int $status, string $message, array $extra = []): never
    {
        if ($this->db->inTransaction()) {
            $this->db->rollBack();
        }
        self::fail($status, $message, $extra);
    }

    protected function serverError(PDOException $e, string $message): never
    {
        error_log($e->getMessage());
        self::fail(500, DEBUG ? $message . ' [' . $e->getMessage() . ']' : $message);
    }

    /* ============================ gardes et entrées ============================ */

    /** Identifiant du patient connecté (compte et rôle revérifiés en base). */
    protected function userId(): int
    {
        $user = verified_authenticated_user();
        if ($user === null) {
            self::fail(401, 'Connectez-vous pour accéder à votre jardin.');
        }
        return $user['id'];
    }

    protected function requirePost(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            self::fail(405, 'Méthode non autorisée.');
        }
        if (!app_csrf_token_is_valid($_POST['csrf_token'] ?? null)) {
            self::fail(403, 'Votre session a expiré. Rechargez la page.');
        }
    }

    protected function post(string $name): string
    {
        $value = $_POST[$name] ?? '';
        return is_string($value) ? trim($value) : '';
    }

    /** Entier strictement positif posté, sinon erreur 422. */
    protected function postId(string $name, string $error = 'Identifiant invalide.'): int
    {
        $value = $this->post($name);
        if (!ctype_digit($value) || (int) $value < 1) {
            self::fail(422, $error);
        }
        return (int) $value;
    }

    /* ============================ utilitaires purs ============================ */

    /** Date du jour côté serveur : ni l'horloge du navigateur ni celle de MySQL n'interviennent. */
    public static function today(): string
    {
        return (new DateTimeImmutable('now', new DateTimeZone(self::TIMEZONE)))->format('Y-m-d');
    }

    /** @return list<array{0:int,1:int}> cases bloquées valides, sans doublon, triées */
    public static function parseBlocked(?string $json, int $lignes, int $colonnes): array
    {
        $data = ($json === null || $json === '') ? [] : json_decode($json, true);
        if (!is_array($data)) {
            return [];
        }
        $seen = [];
        foreach ($data as $pair) {
            if (is_array($pair) && count($pair) === 2 && is_int($pair[0]) && is_int($pair[1])
                && $pair[0] >= 1 && $pair[0] <= $lignes && $pair[1] >= 1 && $pair[1] <= $colonnes) {
                $seen[$pair[0] . '-' . $pair[1]] = [$pair[0], $pair[1]];
            }
        }
        $cells = array_values($seen);
        usort($cells, static fn (array $a, array $b): int => [$a[0], $a[1]] <=> [$b[0], $b[1]]);
        return $cells;
    }

    /** @param list<array{0:int,1:int}> $blocked */
    public static function positionValid(int $ligne, int $colonne, int $lignes, int $colonnes, array $blocked): bool
    {
        if ($ligne < 1 || $ligne > $lignes || $colonne < 1 || $colonne > $colonnes) {
            return false;
        }
        foreach ($blocked as $b) {
            if ($b[0] === $ligne && $b[1] === $colonne) {
                return false;
            }
        }
        return true;
    }

    /** Chemin d'image sûr (relatif à /view/) ou null. */
    public static function safeImage(mixed $path): ?string
    {
        return is_string($path) && preg_match(self::IMAGE_PATTERN, $path) === 1 ? $path : null;
    }

    /* ============================ accès aux données (PDO préparé) ============================ */

    protected function findActiveMap(): ?garden_map
    {
        $row = $this->db->query('SELECT * FROM garden_map WHERE is_active = 1 LIMIT 1')->fetch();
        return $row === false ? null : garden_map::fromArray($row);
    }

    /** The patient's chosen (purchased) map, else the free default one. */
    protected function findUserMap(int $userId): ?garden_map
    {
        $s = $this->db->prepare('SELECT g.* FROM wallet w JOIN garden_map g ON g.id_map = w.id_map_choisie
            WHERE w.id_user = ?');
        $s->execute([$userId]);
        $row = $s->fetch();
        return $row === false ? $this->findActiveMap() : garden_map::fromArray($row);
    }

    /** @return array<string,mixed> */
    protected function mapToArray(garden_map $m): array
    {
        return [
            'id_map' => $m->getIdMap(),
            'nom' => $m->getNom(),
            'theme' => $m->getTheme(),
            'lignes' => $m->getLignes(),
            'colonnes' => $m->getColonnes(),
            'bloquees' => self::parseBlocked($m->getCasesBloquees(), $m->getLignes(), $m->getColonnes()),
        ];
    }

    /** @return array<string,mixed> */
    protected function typeToArray(tree_type $t): array
    {
        return [
            'id_type' => $t->getIdType(),
            'code' => $t->getCode(),
            'nom' => $t->getNom(),
            'icone' => $t->getIcone(),
            'image' => self::safeImage($t->getImage()),
            'description' => $t->getDescription(),
            'rarete' => $t->getRarete(),
            'tag_bienetre' => $t->getTagBienetre(),
        ];
    }

    /** @return list<tree_type> types actifs plantables */
    protected function findActiveTypes(): array
    {
        $rows = $this->db->query(
            "SELECT * FROM tree_type WHERE actif = 1 ORDER BY FIELD(rarete,'commun','rare','epique'), nom"
        )->fetchAll();
        return array_map(static fn (array $r): tree_type => tree_type::fromArray($r), $rows);
    }

    /**
     * Arbres vivants d'un patient sur une map (jointure map ⟶ tree_type).
     * @return list<array<string,mixed>>
     */
    protected function findTrees(int $userId, int $idMap): array
    {
        $statement = $this->db->prepare(
            'SELECT m.*, COALESCE(t.nom, m.arbre) AS nom, COALESCE(t.icone, \'🌳\') AS icone,
                    t.image, t.rarete, t.description
             FROM `map` m LEFT JOIN tree_type t ON t.id_type = m.id_type
             WHERE m.id_user = :id AND m.id_map = :map ORDER BY m.ligne, m.colonne'
        );
        $statement->execute([':id' => $userId, ':map' => $idMap]);
        return array_map(static function (array $row): array {
            $tree = map::fromArray($row);
            return [
                'id_case' => $tree->getIdCase(),
                'ligne' => $tree->getLigne(),
                'colonne' => $tree->getColonne(),
                'arbre' => $tree->getArbre(),
                'id_type' => $tree->getIdType(),
                'nom' => $row['nom'],
                'icone' => $row['icone'],
                'image' => self::safeImage($row['image']),
                'rarete' => $row['rarete'],
                'description' => $row['description'],
                'date_plantation' => $tree->getDatePlantation(),
            ];
        }, $statement->fetchAll());
    }

    /**
     * Journal des plantations, arbres retirés inclus (jointures plantation ⟶ tree_type, garden_map).
     * @return list<array<string,mixed>>
     */
    protected function findHistory(int $userId, int $limit = 30): array
    {
        $statement = $this->db->prepare(
            'SELECT p.*, COALESCE(t.nom, p.arbre) AS nom, COALESCE(t.icone, \'🌳\') AS icone, t.image, g.nom AS map_nom
             FROM plantation p
             LEFT JOIN tree_type t ON t.id_type = p.id_type
             LEFT JOIN garden_map g ON g.id_map = p.id_map
             WHERE p.id_user = :id ORDER BY p.date_plantation DESC, p.id_plantation DESC LIMIT :lim'
        );
        $statement->bindValue(':id', $userId, PDO::PARAM_INT);
        $statement->bindValue(':lim', $limit, PDO::PARAM_INT);
        $statement->execute();
        return array_map(static function (array $r): array {
            $p = plantation::fromArray($r);
            return [
                'date_plantation' => $p->getDatePlantation(),
                'ligne' => $p->getLigne(),
                'colonne' => $p->getColonne(),
                'nom' => $r['nom'],
                'icone' => $r['icone'],
                'image' => self::safeImage($r['image']),
                'map_nom' => $r['map_nom'],
            ];
        }, $statement->fetchAll());
    }

    /** @return list<array<string,mixed>> */
    protected function findRecentSuivis(int $userId, int $limit = 5): array
    {
        $statement = $this->db->prepare(
            'SELECT * FROM suivi_perso WHERE id_user = :id ORDER BY date_suivi DESC LIMIT :lim'
        );
        $statement->bindValue(':id', $userId, PDO::PARAM_INT);
        $statement->bindValue(':lim', $limit, PDO::PARAM_INT);
        $statement->execute();
        return array_map(static function (array $r): array {
            $s = suivi_perso::fromArray($r);
            return [
                'date_suivi' => $s->getDateSuivi(),
                'humeur' => $s->getHumeur(),
                'heures_sommeil' => $s->getHeuresSommeil(),
                'eau_verres' => $s->getEauVerres(),
            ];
        }, $statement->fetchAll());
    }

    protected function insertPlantation(plantation $p): void
    {
        $this->db->prepare(
            'INSERT INTO plantation (id_user, id_map, id_type, arbre, ligne, colonne, date_plantation)
             VALUES (:user, :map, :type, :arbre, :l, :c, :d)'
        )->execute([
            ':user' => $p->getIdUser(), ':map' => $p->getIdMap(), ':type' => $p->getIdType(),
            ':arbre' => $p->getArbre(), ':l' => $p->getLigne(), ':c' => $p->getColonne(),
            ':d' => $p->getDatePlantation(),
        ]);
    }

    protected function insertTree(map $t): void
    {
        $this->db->prepare(
            'INSERT INTO `map` (id_user, id_map, id_type, ligne, colonne, arbre, date_plantation)
             VALUES (:user, :map, :type, :l, :c, :arbre, :d)'
        )->execute([
            ':user' => $t->getIdUser(), ':map' => $t->getIdMap(), ':type' => $t->getIdType(),
            ':l' => $t->getLigne(), ':c' => $t->getColonne(), ':arbre' => $t->getArbre(),
            ':d' => $t->getDatePlantation(),
        ]);
    }

    /* ============================ règle métier : état du jour ============================ */

    /**
     * Suivi complété ? arbre déjà planté ? plantation autorisée ?
     * @return array<string,mixed>
     */
    protected function dailyStatus(int $userId, string $today): array
    {
        $s = $this->db->prepare('SELECT * FROM suivi_perso WHERE id_user = :id AND date_suivi = :d');
        $s->execute([':id' => $userId, ':d' => $today]);
        $row = $s->fetch();
        $done = $row !== false;
        $complete = false;
        if ($done) {
            $suivi = suivi_perso::fromArray($row);
            $complete = $suivi->getHeuresSommeil() !== null && $suivi->getEauVerres() !== null;
        }

        $p = $this->db->prepare('SELECT * FROM plantation WHERE id_user = :id AND date_plantation = :d');
        $p->execute([':id' => $userId, ':d' => $today]);
        $plantationRow = $p->fetch();
        $plantation = $plantationRow === false ? null : plantation::fromArray($plantationRow);

        $reason = 'ok';
        if ($plantation !== null) {
            $reason = 'already_planted';
        } elseif (!$done) {
            $reason = 'suivi_missing';
        } elseif (!$complete) {
            $reason = 'suivi_incomplete';
        }

        return [
            'today' => $today,
            'suivi' => ['done' => $done, 'complete' => $complete],
            'planted_today' => $plantation !== null ? 1 : 0,
            'limit' => self::MAX_PER_DAY,
            'can_plant' => $reason === 'ok',
            'reason' => $reason,
            'message' => self::REASONS[$reason] ?? null,
            'plantation' => $plantation === null ? null : [
                'arbre' => $plantation->getArbre(), 'ligne' => $plantation->getLigne(), 'colonne' => $plantation->getColonne(),
            ],
        ];
    }

    /** @return array<string,mixed> */
    protected function buildState(int $userId): array
    {
        $map = $this->findUserMap($userId);
        $wallet = new wallet($this->db);
        $items = $wallet->items($userId);
        $sold = array_map('intval', array_column(array_filter($items, static fn ($i) => (int) $i['actif'] === 1), 'id_type'));
        $stock = [];
        foreach ($items as $i) {
            if ($i['kind'] === 'arbre' && (int) $i['quantite'] > 0) {
                $s = $this->db->prepare('SELECT * FROM tree_type WHERE id_type = ?');
                $s->execute([(int) $i['id_type']]);
                $stock[] = $this->typeToArray(tree_type::fromArray($s->fetch())) + ['quantite' => (int) $i['quantite']];
            }
        }
        $mapArray = $map === null ? null : $this->mapToArray($map);
        return [
            'success' => true,
            'daily' => $this->dailyStatus($userId, self::today()),
            'map' => $mapArray,
            // species sold in the shop are no longer free daily trees
            'types' => array_values(array_map(fn (tree_type $t): array => $this->typeToArray($t),
                array_filter($this->findActiveTypes(), static fn (tree_type $t): bool => !in_array($t->getIdType(), $sold, true)))),
            'stock' => $stock,
            'balance' => $wallet->balance($userId),
            'trees' => $mapArray === null ? [] : $this->findTrees($userId, $mapArray['id_map']),
            'history' => $this->findHistory($userId),
            'suivis' => $this->findRecentSuivis($userId),
        ];
    }

    /* ============================ actions : JARDIN ============================ */

    public function state(): never
    {
        $userId = $this->userId();
        try {
            self::json(200, $this->buildState($userId));
        } catch (PDOException $e) {
            $this->serverError($e, 'Erreur lors du chargement du jardin.');
        }
    }

    public function plant(): never
    {
        $userId = $this->userId();
        $this->requirePost();

        $ligne = $this->post('ligne');
        $colonne = $this->post('colonne');
        $idType = $this->post('id_type');
        if (!ctype_digit($ligne) || !ctype_digit($colonne) || !ctype_digit($idType)) {
            self::fail(422, 'Requête de plantation invalide.');
        }

        $fromStock = $this->post('source') === 'stock';

        try {
            $this->db->beginTransaction();
            // verrou sur la ligne utilisateur : sérialise les requêtes simultanées du même patient
            $lock = $this->db->prepare('SELECT id_user FROM user WHERE id_user = :id FOR UPDATE');
            $lock->execute([':id' => $userId]);

            $map = $this->findUserMap($userId);
            if ($map === null) {
                $this->abort(409, 'Aucune map n’est active pour le moment.');
            }
            $blocked = self::parseBlocked($map->getCasesBloquees(), $map->getLignes(), $map->getColonnes());
            if (!self::positionValid((int) $ligne, (int) $colonne, $map->getLignes(), $map->getColonnes(), $blocked)) {
                $this->abort(422, 'Cet emplacement n’est pas disponible sur la map.');
            }
            $t = $this->db->prepare($fromStock ? 'SELECT * FROM tree_type WHERE id_type = :id'
                : 'SELECT * FROM tree_type WHERE id_type = :id AND actif = 1
                   AND id_type NOT IN (SELECT id_type FROM shop_item WHERE id_type IS NOT NULL AND actif = 1)');
            $t->execute([':id' => (int) $idType]);
            $typeRow = $t->fetch();
            if ($typeRow === false) {
                $this->abort(422, 'Ce type d’arbre n’est pas disponible.');
            }
            $type = tree_type::fromArray($typeRow);

            if ($fromStock) {
                // owned tree: uses inventory, not the daily allowance
                $use = $this->db->prepare('UPDATE user_inventory v JOIN shop_item i ON i.id_item = v.id_item
                    SET v.quantite = v.quantite - 1 WHERE v.id_user = ? AND i.id_type = ? AND v.quantite > 0');
                $use->execute([$userId, $type->getIdType()]);
                if ($use->rowCount() === 0) {
                    $this->abort(409, 'Vous ne possédez plus cet arbre.');
                }
                $this->db->prepare('INSERT INTO `map` (id_user, id_map, id_type, ligne, colonne, arbre, date_plantation, origine)
                    VALUES (?, ?, ?, ?, ?, ?, ?, \'boutique\')')->execute([$userId, $map->getIdMap(),
                    $type->getIdType(), (int) $ligne, (int) $colonne, $type->getCode(), self::today()]);
                $this->db->commit();
                self::json(201, ['message' => 'Arbre de votre collection planté.',
                    'planted' => ['ligne' => (int) $ligne, 'colonne' => (int) $colonne]] + $this->buildState($userId));
            }

            $daily = $this->dailyStatus($userId, self::today());
            if (!$daily['can_plant']) {
                $this->abort($daily['reason'] === 'already_planted' ? 409 : 403, (string) $daily['message'],
                    ['reason' => $daily['reason']]);
            }

            $journal = new plantation();
            $journal->setIdUser($userId);
            $journal->setIdMap($map->getIdMap());
            $journal->setIdType($type->getIdType());
            $journal->setArbre($type->getCode());
            $journal->setLigne((int) $ligne);
            $journal->setColonne((int) $colonne);
            $journal->setDatePlantation($daily['today']);
            $this->insertPlantation($journal);

            $tree = new map();
            $tree->setIdUser($userId);
            $tree->setIdMap($map->getIdMap());
            $tree->setIdType($type->getIdType());
            $tree->setLigne((int) $ligne);
            $tree->setColonne((int) $colonne);
            $tree->setArbre($type->getCode());
            $tree->setDatePlantation($daily['today']);
            $this->insertTree($tree);
            $this->db->commit();

            self::json(201, ['message' => 'Arbre planté. À demain pour le suivant !',
                'planted' => ['ligne' => (int) $ligne, 'colonne' => (int) $colonne]] + $this->buildState($userId));
        } catch (PDOException $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            if ($e->getCode() === '23000') {
                if (str_contains($e->getMessage(), 'uq_plantation_user_day')) {
                    self::fail(409, self::REASONS['already_planted'], ['reason' => 'already_planted']);
                }
                self::fail(409, 'Cette case est déjà occupée.');
            }
            $this->serverError($e, 'Erreur lors de la plantation.');
        }
    }

    public function remove(): never
    {
        $userId = $this->userId();
        $this->requirePost();
        $idCase = $this->postId('id_case', 'Case invalide.');

        try {
            $this->db->beginTransaction();
            $find = $this->db->prepare('SELECT id_type, origine FROM `map` WHERE id_case = ? AND id_user = ? FOR UPDATE');
            $find->execute([$idCase, $userId]);
            $row = $find->fetch();
            if ($row === false) {
                $this->abort(404, 'Aucun arbre à cet emplacement.');
            }
            $this->db->prepare('DELETE FROM `map` WHERE id_case = ?')->execute([$idCase]);
            if ($row['origine'] === 'boutique') { // back to the collection
                $this->db->prepare('UPDATE user_inventory v JOIN shop_item i ON i.id_item = v.id_item
                    SET v.quantite = v.quantite + 1 WHERE v.id_user = ? AND i.id_type = ?')
                    ->execute([$userId, $row['id_type']]);
            }
            $this->db->commit();
            self::json(200, ['message' => 'Arbre retiré.'] + $this->buildState($userId));
        } catch (PDOException $e) {
            $this->serverError($e, "Erreur lors du retrait de l'arbre.");
        }
    }

    /* ============================ actions : SUIVI PERSONNEL ============================ */

    public function suiviList(): never
    {
        $userId = $this->userId();
        try {
            $statement = $this->db->prepare(
                'SELECT s.*, m.arbre, m.ligne, m.colonne, COALESCE(t.nom, m.arbre) AS nom
                 FROM suivi_perso s
                 LEFT JOIN `map` m ON m.id_case = s.id_case AND m.id_user = s.id_user
                 LEFT JOIN tree_type t ON t.id_type = m.id_type
                 WHERE s.id_user = :id
                 ORDER BY s.date_suivi DESC
                 LIMIT 60'
            );
            $statement->execute([':id' => $userId]);
            $entries = array_map(static function (array $row): array {
                $s = suivi_perso::fromArray($row);
                return [
                    'id_suivi' => $s->getIdSuivi(),
                    'date_suivi' => $s->getDateSuivi(),
                    'humeur' => $s->getHumeur(),
                    'heures_sommeil' => $s->getHeuresSommeil(),
                    'eau_verres' => $s->getEauVerres(),
                    'note' => $s->getNote(),
                    'id_case' => $s->getIdCase(),
                    'arbre' => $row['arbre'],
                    'nom' => $row['nom'],
                    'ligne' => $row['ligne'] === null ? null : (int) $row['ligne'],
                    'colonne' => $row['colonne'] === null ? null : (int) $row['colonne'],
                ];
            }, $statement->fetchAll());

            $map = $this->findUserMap($userId);
            self::json(200, [
                'success' => true,
                'today' => self::today(),
                'daily' => $this->dailyStatus($userId, self::today()),
                'entries' => $entries,
                'trees' => $map === null ? [] : $this->findTrees($userId, $map->getIdMap()),
            ]);
        } catch (PDOException $e) {
            $this->serverError($e, 'Erreur lors du chargement du suivi.');
        }
    }

    public function suiviSave(): never
    {
        $userId = $this->userId();
        $this->requirePost();

        $today = self::today();
        $date = $this->post('date_suivi');
        $humeur = $this->post('humeur');
        $sommeil = str_replace(',', '.', $this->post('heures_sommeil'));
        $eau = $this->post('eau_verres');
        $note = $this->post('note');
        $idCase = $this->post('id_case');

        $errors = [];
        $parsedDate = DateTimeImmutable::createFromFormat('!Y-m-d', $date);
        if ($parsedDate === false || $parsedDate->format('Y-m-d') !== $date) {
            $errors[] = 'Date invalide.';
        } elseif ($date > $today) {
            $errors[] = 'La date ne peut pas être dans le futur.';
        }
        if (!preg_match('/^[1-5]$/', $humeur)) {
            $errors[] = "L'humeur doit être comprise entre 1 et 5.";
        }
        if ($sommeil !== '' && (!preg_match('/^\d{1,2}(\.\d)?$/', $sommeil) || (float) $sommeil > 24)) {
            $errors[] = 'Heures de sommeil invalides (0 à 24).';
        }
        if ($eau !== '' && (!ctype_digit($eau) || (int) $eau > 30)) {
            $errors[] = "Nombre de verres d'eau invalide (0 à 30).";
        }
        if (!preg_match('/^.{0,500}$/su', $note)) {
            $errors[] = 'La note ne doit pas dépasser 500 caractères.';
        }
        if ($idCase !== '' && (!ctype_digit($idCase) || (int) $idCase < 1)) {
            $errors[] = 'Arbre invalide.';
        }
        if ($errors !== []) {
            self::fail(422, implode(' ', $errors));
        }

        try {
            if ($idCase !== '') {
                $check = $this->db->prepare('SELECT 1 FROM `map` WHERE id_case = :case AND id_user = :id');
                $check->execute([':case' => (int) $idCase, ':id' => $userId]);
                if ($check->fetchColumn() === false) {
                    self::fail(422, 'Cet arbre ne fait pas partie de votre jardin.');
                }
            }

            $this->db->prepare(
                'INSERT INTO suivi_perso (id_user, date_suivi, humeur, heures_sommeil, eau_verres, note, id_case)
                 VALUES (:id, :date, :humeur, :sommeil, :eau, :note, :case)
                 ON DUPLICATE KEY UPDATE humeur = VALUES(humeur), heures_sommeil = VALUES(heures_sommeil),
                     eau_verres = VALUES(eau_verres), note = VALUES(note), id_case = VALUES(id_case)'
            )->execute([
                ':id' => $userId,
                ':date' => $date,
                ':humeur' => (int) $humeur,
                ':sommeil' => $sommeil === '' ? null : $sommeil,
                ':eau' => $eau === '' ? null : (int) $eau,
                ':note' => $note === '' ? null : $note,
                ':case' => $idCase === '' ? null : (int) $idCase,
            ]);

            if ($date === $today) {
                save_today_weather($this->db, $userId, $today);
            }

            // coins only for today's complete check-in (no back-filling)
            $coins = ($date === $today && $sommeil !== '' && $eau !== '')
                ? (new wallet($this->db))->rewardCheckin($userId, $today) : 0;

            $daily = $this->dailyStatus($userId, $today);
            $message = 'Votre suivi du ' . $date . ' est enregistré.';
            if ($date === $today) {
                $message = match ($daily['reason']) {
                    'ok' => 'Suivi complété : votre arbre du jour est débloqué !',
                    'already_planted' => 'Suivi du jour enregistré.',
                    default => 'Suivi enregistré. Ajoutez sommeil et eau pour débloquer l’arbre du jour.',
                };
            }
            self::json(200, ['success' => true, 'message' => $message, 'daily' => $daily, 'coins' => $coins]);
        } catch (PDOException $e) {
            $this->serverError($e, "Erreur lors de l'enregistrement du suivi.");
        }
    }

    public function suiviDelete(): never
    {
        $userId = $this->userId();
        $this->requirePost();
        $idSuivi = $this->postId('id_suivi', 'Entrée invalide.');

        try {
            $statement = $this->db->prepare('DELETE FROM suivi_perso WHERE id_suivi = :s AND id_user = :id');
            $statement->execute([':s' => $idSuivi, ':id' => $userId]);
            if ($statement->rowCount() === 0) {
                self::fail(404, 'Entrée introuvable.');
            }
            self::json(200, ['success' => true, 'message' => 'Entrée supprimée.',
                'daily' => $this->dailyStatus($userId, self::today())]);
        } catch (PDOException $e) {
            $this->serverError($e, "Erreur lors de la suppression de l'entrée.");
        }
    }

    /* ============================ routage ============================ */

    public function handle(string $action): never
    {
        switch ($action) {
            case 'garden_state':
            case 'map_list':     $this->state();
            case 'map_plant':    $this->plant();
            case 'map_remove':   $this->remove();
            case 'suivi_list':   $this->suiviList();
            case 'suivi_save':   $this->suiviSave();
            case 'suivi_delete': $this->suiviDelete();
            default:             self::fail(404, 'Action introuvable.');
        }
    }
}

$requestedScript = realpath($_SERVER['SCRIPT_FILENAME'] ?? '');
if ($requestedScript !== false && $requestedScript === __FILE__) {
    $requestedAction = $_GET['action'] ?? '';
    if (!is_string($requestedAction)) {
        GardenController::fail(400, 'Action invalide.');
    }
    try {
        (new GardenController())->handle($requestedAction);
    } catch (PDOException $e) {
        error_log($e->getMessage());
        GardenController::fail(500, 'Service indisponible.');
    }
}
