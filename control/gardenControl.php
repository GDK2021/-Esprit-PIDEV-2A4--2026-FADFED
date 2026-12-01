<?php
declare(strict_types=1);

/**
 * Contrôleur du jardin (table map) et du suivi personnel (table suivi_perso).
 * Actions (paramètre ?action=) :
 *   map_list, map_plant (POST), map_remove (POST)
 *   suivi_list, suivi_save (POST), suivi_delete (POST)
 * Toutes exigent un utilisateur connecté ; les POST exigent le jeton CSRF.
 * Chaque requête est limitée aux données de l'utilisateur connecté.
 */

require_once __DIR__ . '/userControl.php';
require_once __DIR__ . '/../model/map.php';
require_once __DIR__ . '/../model/suivi_perso.php';

function gardenJson(int $status, array $payload): never
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    echo json_encode($payload, JSON_UNESCAPED_UNICODE);
    exit;
}

function gardenFail(int $status, string $message): never
{
    gardenJson($status, ['success' => false, 'message' => $message]);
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

/** @return list<array<string,mixed>> */
function gardenTrees(int $userId): array
{
    $statement = getPDO()->prepare(
        'SELECT id_case, ligne, colonne, arbre, date_plantation
         FROM `map` WHERE id_user = :id ORDER BY ligne, colonne'
    );
    $statement->execute([':id' => $userId]);
    return array_map(static function (array $row): array {
        return [
            'id_case' => (int) $row['id_case'],
            'ligne' => (int) $row['ligne'],
            'colonne' => (int) $row['colonne'],
            'arbre' => $row['arbre'],
            'date_plantation' => $row['date_plantation'],
        ];
    }, $statement->fetchAll());
}

/* ------------------------------ JARDIN (map) ------------------------------ */

function controlMapList(): never
{
    $userId = gardenUserId();
    try {
        gardenJson(200, ['success' => true, 'taille' => map::TAILLE, 'trees' => gardenTrees($userId)]);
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
    $arbre = gardenPost('arbre');
    if (!ctype_digit($ligne) || !ctype_digit($colonne)
        || !map::positionValide((int) $ligne, (int) $colonne)) {
        gardenFail(422, 'Case invalide : la ligne et la colonne doivent être comprises entre 1 et 8.');
    }
    if (!in_array($arbre, map::ARBRES, true)) {
        gardenFail(422, "Type d'arbre invalide.");
    }

    try {
        $statement = getPDO()->prepare(
            'INSERT INTO `map` (id_user, ligne, colonne, arbre, date_plantation)
             VALUES (:id, :ligne, :colonne, :arbre, CURDATE())'
        );
        $statement->execute([
            ':id' => $userId,
            ':ligne' => (int) $ligne,
            ':colonne' => (int) $colonne,
            ':arbre' => $arbre,
        ]);
        gardenJson(201, [
            'success' => true,
            'message' => 'Arbre planté.',
            'trees' => gardenTrees($userId),
        ]);
    } catch (PDOException $e) {
        if ($e->getCode() === '23000') {
            gardenFail(409, 'Cette case est déjà occupée.');
        }
        gardenServerError($e, "Erreur lors de la plantation.");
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
        $statement = getPDO()->prepare('DELETE FROM `map` WHERE id_case = :case AND id_user = :id');
        $statement->execute([':case' => (int) $idCase, ':id' => $userId]);
        if ($statement->rowCount() === 0) {
            gardenFail(404, 'Aucun arbre à cet emplacement.');
        }
        gardenJson(200, [
            'success' => true,
            'message' => 'Arbre retiré.',
            'trees' => gardenTrees($userId),
        ]);
    } catch (PDOException $e) {
        gardenServerError($e, "Erreur lors du retrait de l'arbre.");
    }
}

/* ------------------------- SUIVI PERSONNEL (suivi_perso) ------------------------- */

function controlSuiviList(): never
{
    $userId = gardenUserId();
    try {
        $statement = getPDO()->prepare(
            'SELECT s.id_suivi, s.date_suivi, s.humeur, s.heures_sommeil, s.eau_verres, s.note,
                    s.id_case, m.arbre, m.ligne, m.colonne
             FROM suivi_perso s
             LEFT JOIN `map` m ON m.id_case = s.id_case AND m.id_user = s.id_user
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
                'ligne' => $row['ligne'] === null ? null : (int) $row['ligne'],
                'colonne' => $row['colonne'] === null ? null : (int) $row['colonne'],
            ];
        }, $statement->fetchAll());

        gardenJson(200, [
            'success' => true,
            'today' => date('Y-m-d'),
            'entries' => $entries,
            'trees' => gardenTrees($userId),
        ]);
    } catch (PDOException $e) {
        gardenServerError($e, 'Erreur lors du chargement du suivi.');
    }
}

function controlSuiviSave(): never
{
    $userId = gardenUserId();
    gardenRequirePost();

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
    } elseif ($date > date('Y-m-d')) {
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

        // l'arbre lié doit appartenir au jardin de l'utilisateur connecté
        if ($idCase !== '') {
            $check = $pdo->prepare('SELECT 1 FROM `map` WHERE id_case = :case AND id_user = :id');
            $check->execute([':case' => (int) $idCase, ':id' => $userId]);
            if ($check->fetchColumn() === false) {
                gardenFail(422, 'Cet arbre ne fait pas partie de votre jardin.');
            }
        }

        // une entrée par jour : on crée ou on met à jour celle de la date choisie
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
        gardenJson(200, ['success' => true, 'message' => 'Votre suivi du ' . $date . ' est enregistré.']);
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
        gardenJson(200, ['success' => true, 'message' => 'Entrée supprimée.']);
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
        case 'map_list':
            controlMapList();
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
