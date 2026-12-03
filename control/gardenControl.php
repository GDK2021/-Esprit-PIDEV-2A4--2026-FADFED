<?php
declare(strict_types=1);

/**
 * Contrôleur du jardin, du suivi personnel et de la règle « 1 arbre par jour ».
 * Actions (paramètre ?action=) :
 *   garden_state (alias map_list), map_plant (POST), map_remove (POST)
 *   suivi_list, suivi_save (POST), suivi_delete (POST)
 * Toutes exigent un utilisateur connecté ; les POST exigent le jeton CSRF.
 *
 * Règle métier (vérifiée ICI, jamais seulement dans le navigateur) :
 *   un arbre ne peut être planté que si le suivi du jour (date serveur, fuseau APP_TIMEZONE)
 *   est complet (humeur + sommeil + eau) et qu'aucun arbre n'a déjà été planté ce jour-là.
 *   La limite repose sur la contrainte UNIQUE (id_user, date_plantation) de la table plantation.
 */

require_once __DIR__ . '/userControl.php';
require_once __DIR__ . '/../model/map.php';
require_once __DIR__ . '/../model/garden_map.php';
require_once __DIR__ . '/../model/tree_type.php';
require_once __DIR__ . '/../model/suivi_perso.php';

const APP_TIMEZONE = 'Africa/Tunis';
const GARDEN_MAX_PER_DAY = 1;

/** Date du jour côté serveur : ni l'horloge du navigateur ni celle de MySQL n'interviennent. */
function gardenToday(): string
{
    return (new DateTimeImmutable('now', new DateTimeZone(APP_TIMEZONE)))->format('Y-m-d');
}

function gardenJson(int $status, array $payload): never
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    echo json_encode($payload, JSON_UNESCAPED_UNICODE);
    exit;
}

function gardenFail(int $status, string $message, array $extra = []): never
{
    gardenJson($status, ['success' => false, 'message' => $message] + $extra);
}

/** Annule la transaction en cours (s'il y en a une) puis répond en erreur. */
function gardenAbort(PDO $pdo, int $status, string $message, array $extra = []): never
{
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    gardenFail($status, $message, $extra);
}

function gardenUserId(): int
{
    $user = current_authenticated_user();
    if ($user === null) {
        gardenFail(401, 'Connectez-vous pour accéder à votre jardin.');
    }
    return $user['id'];
}

function gardenRequirePost(): void
{
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        gardenFail(405, 'Méthode non autorisée.');
    }
    if (!app_csrf_token_is_valid($_POST['csrf_token'] ?? null)) {
        gardenFail(403, 'Votre session a expiré. Rechargez la page.');
    }
}

function gardenPost(string $name): string
{
    $value = $_POST[$name] ?? '';
    return is_string($value) ? trim($value) : '';
}

function gardenServerError(PDOException $e, string $message): never
{
    error_log($e->getMessage());
    gardenFail(500, DEBUG ? $message . ' [' . $e->getMessage() . ']' : $message);
}

/* ------------------------------ lectures partagées ------------------------------ */

/** @return array<string,mixed>|null */
function gardenActiveMap(PDO $pdo): ?array
{
    $row = $pdo->query('SELECT id_map, nom, theme, lignes, colonnes, cases_bloquees FROM garden_map WHERE is_active = 1 LIMIT 1')->fetch();
    if ($row === false) {
        return null;
    }
    $lignes = (int) $row['lignes'];
    $colonnes = (int) $row['colonnes'];
    return [
        'id_map' => (int) $row['id_map'],
        'nom' => $row['nom'],
        'theme' => $row['theme'],
        'lignes' => $lignes,
        'colonnes' => $colonnes,
        'bloquees' => garden_map::parseBloquees($row['cases_bloquees'], $lignes, $colonnes),
    ];
}

/** @return array<string,mixed> */
function gardenTypeRow(array $row): array
{
    return [
        'id_type' => (int) $row['id_type'],
        'code' => $row['code'],
        'nom' => $row['nom'],
        'icone' => $row['icone'],
        'image' => tree_type::imageSure($row['image']),
        'description' => $row['description'],
        'rarete' => $row['rarete'],
        'tag_bienetre' => $row['tag_bienetre'],
    ];
}

/** @return list<array<string,mixed>> types actifs plantables */
function gardenActiveTypes(PDO $pdo): array
{
    $rows = $pdo->query(
        "SELECT id_type, code, nom, icone, image, description, rarete, tag_bienetre
         FROM tree_type WHERE actif = 1 ORDER BY FIELD(rarete,'commun','rare','epique'), nom"
    )->fetchAll();
    return array_map('gardenTypeRow', $rows);
}

/** @return list<array<string,mixed>> arbres vivants de l'utilisateur sur une map */
function gardenTrees(PDO $pdo, int $userId, int $idMap): array
{
    $statement = $pdo->prepare(
        'SELECT m.id_case, m.ligne, m.colonne, m.arbre, m.date_plantation, m.id_type,
                COALESCE(t.nom, m.arbre) AS nom, COALESCE(t.icone, \'🌳\') AS icone, t.image, t.rarete, t.description
         FROM `map` m LEFT JOIN tree_type t ON t.id_type = m.id_type
         WHERE m.id_user = :id AND m.id_map = :map ORDER BY m.ligne, m.colonne'
    );
    $statement->execute([':id' => $userId, ':map' => $idMap]);
    return array_map(static function (array $row): array {
        return [
            'id_case' => (int) $row['id_case'],
            'ligne' => (int) $row['ligne'],
            'colonne' => (int) $row['colonne'],
            'arbre' => $row['arbre'],
            'id_type' => $row['id_type'] === null ? null : (int) $row['id_type'],
            'nom' => $row['nom'],
            'icone' => $row['icone'],
            'image' => tree_type::imageSure($row['image']),
            'rarete' => $row['rarete'],
            'description' => $row['description'],
            'date_plantation' => $row['date_plantation'],
        ];
    }, $statement->fetchAll());
}

/** @return list<array<string,mixed>> journal des plantations (arbres retirés inclus) */
function gardenHistory(PDO $pdo, int $userId, int $limit = 30): array
{
    $statement = $pdo->prepare(
        'SELECT p.date_plantation, p.ligne, p.colonne, p.arbre, COALESCE(t.nom, p.arbre) AS nom,
                COALESCE(t.icone, \'🌳\') AS icone, t.image, g.nom AS map_nom
         FROM plantation p
         LEFT JOIN tree_type t ON t.id_type = p.id_type
         LEFT JOIN garden_map g ON g.id_map = p.id_map
         WHERE p.id_user = :id ORDER BY p.date_plantation DESC, p.id_plantation DESC LIMIT ' . (int) $limit
    );
    $statement->execute([':id' => $userId]);
    return array_map(static fn (array $r): array => [
        'date_plantation' => $r['date_plantation'],
        'ligne' => (int) $r['ligne'],
        'colonne' => (int) $r['colonne'],
        'nom' => $r['nom'],
        'icone' => $r['icone'],
        'image' => tree_type::imageSure($r['image']),
        'map_nom' => $r['map_nom'],
    ], $statement->fetchAll());
}

/** @return list<array<string,mixed>> derniers suivis */
function gardenRecentSuivis(PDO $pdo, int $userId, int $limit = 5): array
{
    $statement = $pdo->prepare(
        'SELECT date_suivi, humeur, heures_sommeil, eau_verres FROM suivi_perso
         WHERE id_user = :id ORDER BY date_suivi DESC LIMIT ' . (int) $limit
    );
    $statement->execute([':id' => $userId]);
    return array_map(static fn (array $r): array => [
        'date_suivi' => $r['date_suivi'],
        'humeur' => (int) $r['humeur'],
        'heures_sommeil' => $r['heures_sommeil'] === null ? null : (float) $r['heures_sommeil'],
        'eau_verres' => $r['eau_verres'] === null ? null : (int) $r['eau_verres'],
    ], $statement->fetchAll());
}

const GARDEN_REASONS = [
    'suivi_missing' => 'Complétez d’abord votre suivi personnel du jour pour débloquer la plantation.',
    'suivi_incomplete' => 'Votre suivi du jour est incomplet : renseignez aussi vos heures de sommeil et vos verres d’eau.',
    'already_planted' => 'Vous avez déjà planté votre arbre aujourd’hui. Revenez demain !',
];

/**
 * État du jour : suivi complété ? arbre déjà planté ? plantation autorisée ?
 * @return array<string,mixed>
 */
function gardenDailyStatus(PDO $pdo, int $userId, string $today): array
{
    $s = $pdo->prepare('SELECT id_suivi, humeur, heures_sommeil, eau_verres FROM suivi_perso WHERE id_user = :id AND date_suivi = :d');
    $s->execute([':id' => $userId, ':d' => $today]);
    $suivi = $s->fetch();
    $done = $suivi !== false;
    $complete = $done && $suivi['humeur'] !== null && $suivi['heures_sommeil'] !== null && $suivi['eau_verres'] !== null;

    $p = $pdo->prepare('SELECT arbre, ligne, colonne FROM plantation WHERE id_user = :id AND date_plantation = :d');
    $p->execute([':id' => $userId, ':d' => $today]);
    $plantation = $p->fetch();

    $reason = 'ok';
    if ($plantation !== false) {
        $reason = 'already_planted';
    } elseif (!$done) {
        $reason = 'suivi_missing';
    } elseif (!$complete) {
        $reason = 'suivi_incomplete';
    }

    return [
        'today' => $today,
        'suivi' => ['done' => $done, 'complete' => $complete],
        'planted_today' => $plantation !== false ? 1 : 0,
        'limit' => GARDEN_MAX_PER_DAY,
        'can_plant' => $reason === 'ok',
        'reason' => $reason,
        'message' => GARDEN_REASONS[$reason] ?? null,
        'plantation' => $plantation === false ? null : [
            'arbre' => $plantation['arbre'], 'ligne' => (int) $plantation['ligne'], 'colonne' => (int) $plantation['colonne'],
        ],
    ];
}

/** @return array<string,mixed> */
function gardenBuildState(PDO $pdo, int $userId): array
{
    $map = gardenActiveMap($pdo);
    return [
        'success' => true,
        'daily' => gardenDailyStatus($pdo, $userId, gardenToday()),
        'map' => $map,
        'types' => gardenActiveTypes($pdo),
        'trees' => $map === null ? [] : gardenTrees($pdo, $userId, $map['id_map']),
        'history' => gardenHistory($pdo, $userId),
        'suivis' => gardenRecentSuivis($pdo, $userId),
    ];
}

/* ------------------------------ JARDIN ------------------------------ */

function controlGardenState(): never
{
    $userId = gardenUserId();
    try {
        gardenJson(200, gardenBuildState(getPDO(), $userId));
    } catch (PDOException $e) {
        gardenServerError($e, 'Erreur lors du chargement du jardin.');
    }
}

function controlMapPlant(): never
{
    $userId = gardenUserId();
    gardenRequirePost();

    $ligne = gardenPost('ligne');
    $colonne = gardenPost('colonne');
    $idType = gardenPost('id_type');
    if (!ctype_digit($ligne) || !ctype_digit($colonne) || !ctype_digit($idType)) {
        gardenFail(422, 'Requête de plantation invalide.');
    }

    $pdo = getPDO();
    try {
        $pdo->beginTransaction();
        // verrou sur la ligne utilisateur : sérialise les requêtes simultanées du même patient
        $lock = $pdo->prepare('SELECT id_user FROM user WHERE id_user = :id FOR UPDATE');
        $lock->execute([':id' => $userId]);

        $map = gardenActiveMap($pdo);
        if ($map === null) {
            gardenAbort($pdo, 409, 'Aucune map n’est active pour le moment.');
        }
        if (!garden_map::positionValide((int) $ligne, (int) $colonne, $map['lignes'], $map['colonnes'], $map['bloquees'])) {
            gardenAbort($pdo, 422, 'Cet emplacement n’est pas disponible sur la map.');
        }
        $t = $pdo->prepare('SELECT id_type, code FROM tree_type WHERE id_type = :id AND actif = 1');
        $t->execute([':id' => (int) $idType]);
        $type = $t->fetch();
        if ($type === false) {
            gardenAbort($pdo, 422, 'Ce type d’arbre n’est pas disponible.');
        }

        $daily = gardenDailyStatus($pdo, $userId, gardenToday());
        if (!$daily['can_plant']) {
            gardenAbort($pdo, $daily['reason'] === 'already_planted' ? 409 : 403, (string) $daily['message'],
                ['reason' => $daily['reason']]);
        }

        $today = $daily['today'];
        $pdo->prepare(
            'INSERT INTO plantation (id_user, id_map, id_type, arbre, ligne, colonne, date_plantation)
             VALUES (:id, :map, :type, :arbre, :l, :c, :d)'
        )->execute([':id' => $userId, ':map' => $map['id_map'], ':type' => $type['id_type'],
            ':arbre' => $type['code'], ':l' => (int) $ligne, ':c' => (int) $colonne, ':d' => $today]);
        $pdo->prepare(
            'INSERT INTO `map` (id_user, id_map, id_type, ligne, colonne, arbre, date_plantation)
             VALUES (:id, :map, :type, :l, :c, :arbre, :d)'
        )->execute([':id' => $userId, ':map' => $map['id_map'], ':type' => $type['id_type'],
            ':l' => (int) $ligne, ':c' => (int) $colonne, ':arbre' => $type['code'], ':d' => $today]);
        $pdo->commit();

        gardenJson(201, ['message' => 'Arbre planté. À demain pour le suivant !', 'planted' => ['ligne' => (int) $ligne, 'colonne' => (int) $colonne]]
            + gardenBuildState($pdo, $userId));
    } catch (PDOException $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        if ($e->getCode() === '23000') {
            if (str_contains($e->getMessage(), 'uq_plantation_user_day')) {
                gardenFail(409, GARDEN_REASONS['already_planted'], ['reason' => 'already_planted']);
            }
            gardenFail(409, 'Cette case est déjà occupée.');
        }
        gardenServerError($e, 'Erreur lors de la plantation.');
    }
}

function controlMapRemove(): never
{
    $userId = gardenUserId();
    gardenRequirePost();

    $idCase = gardenPost('id_case');
    if (!ctype_digit($idCase) || (int) $idCase < 1) {
        gardenFail(422, 'Case invalide.');
    }

    try {
        $pdo = getPDO();
        $statement = $pdo->prepare('DELETE FROM `map` WHERE id_case = :case AND id_user = :id');
        $statement->execute([':case' => (int) $idCase, ':id' => $userId]);
        if ($statement->rowCount() === 0) {
            gardenFail(404, 'Aucun arbre à cet emplacement.');
        }
        gardenJson(200, ['message' => 'Arbre retiré. Votre arbre du jour reste compté.'] + gardenBuildState($pdo, $userId));
    } catch (PDOException $e) {
        gardenServerError($e, "Erreur lors du retrait de l'arbre.");
    }
}

/* ------------------------- SUIVI PERSONNEL (suivi_perso) ------------------------- */

function controlSuiviList(): never
{
    $userId = gardenUserId();
    try {
        $pdo = getPDO();
        $statement = $pdo->prepare(
            'SELECT s.id_suivi, s.date_suivi, s.humeur, s.heures_sommeil, s.eau_verres, s.note,
                    s.id_case, m.arbre, COALESCE(t.nom, m.arbre) AS nom, m.ligne, m.colonne
             FROM suivi_perso s
             LEFT JOIN `map` m ON m.id_case = s.id_case AND m.id_user = s.id_user
             LEFT JOIN tree_type t ON t.id_type = m.id_type
             WHERE s.id_user = :id
             ORDER BY s.date_suivi DESC
             LIMIT 60'
        );
        $statement->execute([':id' => $userId]);
        $entries = array_map(static function (array $row): array {
            return [
                'id_suivi' => (int) $row['id_suivi'],
                'date_suivi' => $row['date_suivi'],
                'humeur' => (int) $row['humeur'],
                'heures_sommeil' => $row['heures_sommeil'] === null ? null : (float) $row['heures_sommeil'],
                'eau_verres' => $row['eau_verres'] === null ? null : (int) $row['eau_verres'],
                'note' => $row['note'],
                'id_case' => $row['id_case'] === null ? null : (int) $row['id_case'],
                'arbre' => $row['arbre'],
                'nom' => $row['nom'],
                'ligne' => $row['ligne'] === null ? null : (int) $row['ligne'],
                'colonne' => $row['colonne'] === null ? null : (int) $row['colonne'],
            ];
        }, $statement->fetchAll());

        $map = gardenActiveMap($pdo);
        gardenJson(200, [
            'success' => true,
            'today' => gardenToday(),
            'daily' => gardenDailyStatus($pdo, $userId, gardenToday()),
            'entries' => $entries,
            'trees' => $map === null ? [] : gardenTrees($pdo, $userId, $map['id_map']),
        ]);
    } catch (PDOException $e) {
        gardenServerError($e, 'Erreur lors du chargement du suivi.');
    }
}

function controlSuiviSave(): never
{
    $userId = gardenUserId();
    gardenRequirePost();

    $today = gardenToday();
    $date = gardenPost('date_suivi');
    $humeur = gardenPost('humeur');
    $sommeil = str_replace(',', '.', gardenPost('heures_sommeil'));
    $eau = gardenPost('eau_verres');
    $note = gardenPost('note');
    $idCase = gardenPost('id_case');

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
        gardenFail(422, implode(' ', $errors));
    }

    try {
        $pdo = getPDO();

        if ($idCase !== '') {
            $check = $pdo->prepare('SELECT 1 FROM `map` WHERE id_case = :case AND id_user = :id');
            $check->execute([':case' => (int) $idCase, ':id' => $userId]);
            if ($check->fetchColumn() === false) {
                gardenFail(422, 'Cet arbre ne fait pas partie de votre jardin.');
            }
        }

        $statement = $pdo->prepare(
            'INSERT INTO suivi_perso (id_user, date_suivi, humeur, heures_sommeil, eau_verres, note, id_case)
             VALUES (:id, :date, :humeur, :sommeil, :eau, :note, :case)
             ON DUPLICATE KEY UPDATE humeur = VALUES(humeur), heures_sommeil = VALUES(heures_sommeil),
                 eau_verres = VALUES(eau_verres), note = VALUES(note), id_case = VALUES(id_case)'
        );
        $statement->execute([
            ':id' => $userId,
            ':date' => $date,
            ':humeur' => (int) $humeur,
            ':sommeil' => $sommeil === '' ? null : $sommeil,
            ':eau' => $eau === '' ? null : (int) $eau,
            ':note' => $note === '' ? null : $note,
            ':case' => $idCase === '' ? null : (int) $idCase,
        ]);
        $daily = gardenDailyStatus($pdo, $userId, $today);
        $message = 'Votre suivi du ' . $date . ' est enregistré.';
        if ($date === $today) {
            $message = match ($daily['reason']) {
                'ok' => 'Suivi complété : votre arbre du jour est débloqué !',
                'already_planted' => 'Suivi du jour enregistré.',
                default => 'Suivi enregistré. Ajoutez sommeil et eau pour débloquer l’arbre du jour.',
            };
        }
        gardenJson(200, ['success' => true, 'message' => $message, 'daily' => $daily]);
    } catch (PDOException $e) {
        gardenServerError($e, "Erreur lors de l'enregistrement du suivi.");
    }
}

function controlSuiviDelete(): never
{
    $userId = gardenUserId();
    gardenRequirePost();

    $idSuivi = gardenPost('id_suivi');
    if (!ctype_digit($idSuivi) || (int) $idSuivi < 1) {
        gardenFail(422, 'Entrée invalide.');
    }

    try {
        $statement = getPDO()->prepare('DELETE FROM suivi_perso WHERE id_suivi = :s AND id_user = :id');
        $statement->execute([':s' => (int) $idSuivi, ':id' => $userId]);
        if ($statement->rowCount() === 0) {
            gardenFail(404, 'Entrée introuvable.');
        }
        gardenJson(200, ['success' => true, 'message' => 'Entrée supprimée.',
            'daily' => gardenDailyStatus(getPDO(), $userId, gardenToday())]);
    } catch (PDOException $e) {
        gardenServerError($e, "Erreur lors de la suppression de l'entrée.");
    }
}

function dispatchGardenControl(): void
{
    $action = $_GET['action'] ?? '';
    if (!is_string($action)) {
        gardenFail(400, 'Action invalide.');
    }

    switch ($action) {
        case 'garden_state':
        case 'map_list':
            controlGardenState();
        case 'map_plant':
            controlMapPlant();
        case 'map_remove':
            controlMapRemove();
        case 'suivi_list':
            controlSuiviList();
        case 'suivi_save':
            controlSuiviSave();
        case 'suivi_delete':
            controlSuiviDelete();
        default:
            gardenFail(404, 'Action introuvable.');
    }
}

$requestedScript = realpath($_SERVER['SCRIPT_FILENAME'] ?? '');
if ($requestedScript !== false && $requestedScript === __FILE__) {
    dispatchGardenControl();
}
