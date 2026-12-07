<?php
declare(strict_types=1);

/**
 * Contrôleur du jardin (table map), du journal (table plantation) et du suivi personnel (table suivi_perso).
 * Actions (paramètre ?action=) :
 *   map_list, map_plant (POST), map_remove (POST)
 *   suivi_list, suivi_save (POST), suivi_delete (POST)
 * Toutes exigent un utilisateur connecté ; les POST exigent le jeton CSRF.
 * Chaque requête est limitée aux données de l'utilisateur connecté.
 *
 * Actions du BACK-OFFICE (réservées au rôle admin, POST + CSRF pour les écritures) :
 *   admin_list                       arbres (tous) + questions du suivi
 *   admin_tree_save (POST)           ajouter (sans id_type) ou modifier un arbre
 *   admin_tree_delete (POST)         supprimer un arbre jamais planté
 *   admin_question_save (POST)       modifier le texte d'une question du suivi
 *
 * RÈGLE MÉTIER (vérifiée ici, côté serveur, jamais seulement dans le navigateur) :
 *   un arbre ne peut être planté que si le suivi DU JOUR est complet (humeur + sommeil + eau)
 *   et qu'aucun arbre n'a déjà été planté aujourd'hui (1 arbre par jour).
 *   Retirer un arbre du jardin ne rend pas l'arbre du jour : le journal `plantation` est conservé.
 */

require_once __DIR__ . '/userControl.php';
require_once __DIR__ . '/../model/map.php';
require_once __DIR__ . '/../model/suivi_perso.php';

const GARDEN_TIMEZONE = 'Africa/Tunis';

/** Messages affichés selon l'état du jour (clé = `reason` renvoyée par gardenDaily). */
const GARDEN_MESSAGES = [
    'ok' => 'Votre suivi est validé : choisissez une case pour planter l’arbre du jour.',
    'suivi_missing' => 'Complétez d’abord votre suivi du jour pour débloquer la plantation.',
    'suivi_incomplete' => 'Votre suivi du jour est incomplet : ajoutez aussi vos heures de sommeil et vos verres d’eau.',
    'already_planted' => 'Vous avez déjà planté votre arbre aujourd’hui. Revenez demain !',
];

/** Accents retirés pour fabriquer le `code` d'un arbre à partir de son nom. */
const GARDEN_ACCENTS = [
    'à' => 'a', 'â' => 'a', 'ä' => 'a', 'é' => 'e', 'è' => 'e', 'ê' => 'e', 'ë' => 'e', 'î' => 'i',
    'ï' => 'i', 'ô' => 'o', 'ö' => 'o', 'ù' => 'u', 'û' => 'u', 'ü' => 'u', 'ç' => 'c', 'œ' => 'oe',
    'À' => 'a', 'Â' => 'a', 'Ä' => 'a', 'É' => 'e', 'È' => 'e', 'Ê' => 'e', 'Ë' => 'e', 'Î' => 'i',
    'Ï' => 'i', 'Ô' => 'o', 'Ö' => 'o', 'Ù' => 'u', 'Û' => 'u', 'Ü' => 'u', 'Ç' => 'c', 'Œ' => 'oe',
];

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

function gardenUserId(): int
{
    $user = current_authenticated_user();
    if ($user === null) {
        gardenFail(401, 'Connectez-vous pour accéder à votre jardin.');
    }
    return $user['id'];
}

function gardenRequireAdmin(): void
{
    $user = current_authenticated_user();
    if ($user === null || $user['role'] !== 'admin') {
        gardenFail(403, 'Accès réservé aux administrateurs.');
    }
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
        'SELECT m.id_case, m.ligne, m.colonne, m.arbre, m.date_plantation,
                COALESCE(t.nom, m.arbre) AS nom, COALESCE(t.icone, \'🌳\') AS icone
         FROM `map` m LEFT JOIN tree_type t ON t.code = m.arbre
         WHERE m.id_user = :id ORDER BY m.ligne, m.colonne'
    );
    $statement->execute([':id' => $userId]);
    return array_map(static function (array $row): array {
        return [
            'id_case' => (int) $row['id_case'],
            'ligne' => (int) $row['ligne'],
            'colonne' => (int) $row['colonne'],
            'arbre' => $row['arbre'],
            'nom' => $row['nom'],
            'icone' => $row['icone'],
            'date_plantation' => $row['date_plantation'],
        ];
    }, $statement->fetchAll());
}

/** Types d'arbres ACTIFS : ce que les utilisateurs peuvent planter (gérés par l'admin). */
function gardenTypes(): array
{
    return getPDO()->query('SELECT code, nom, icone, description FROM tree_type WHERE actif = 1 ORDER BY nom')->fetchAll();
}

/** Questions du suivi, indexées par code : ['humeur' => ['libelle' => …, 'aide' => …], …]. */
function gardenQuestions(): array
{
    $questions = [];
    foreach (getPDO()->query("SELECT code, libelle, aide FROM suivi_question ORDER BY FIELD(code, 'humeur', 'sommeil', 'eau', 'note')")->fetchAll() as $row) {
        $questions[$row['code']] = ['libelle' => $row['libelle'], 'aide' => $row['aide']];
    }
    return $questions;
}

/** Date du jour décidée par le serveur (fuseau de Tunis) : ni l'horloge du navigateur ni celle de MySQL. */
function gardenToday(): string
{
    return (new DateTimeImmutable('now', new DateTimeZone(GARDEN_TIMEZONE)))->format('Y-m-d');
}

/**
 * État du jour : le suivi est-il complet ? l'arbre est-il déjà planté ? peut-on planter ?
 * @return array<string,mixed>
 */
function gardenDaily(int $userId): array
{
    $pdo = getPDO();
    $today = gardenToday();

    $statement = $pdo->prepare(
        'SELECT heures_sommeil, eau_verres FROM suivi_perso WHERE id_user = :id AND date_suivi = :d'
    );
    $statement->execute([':id' => $userId, ':d' => $today]);
    $suivi = $statement->fetch();
    $suiviDone = $suivi !== false;
    $suiviComplete = $suiviDone && $suivi['heures_sommeil'] !== null && $suivi['eau_verres'] !== null;

    $statement = $pdo->prepare('SELECT 1 FROM plantation WHERE id_user = :id AND date_plantation = :d');
    $statement->execute([':id' => $userId, ':d' => $today]);
    $planted = $statement->fetchColumn() !== false;

    if ($planted) {
        $reason = 'already_planted';
    } elseif (!$suiviDone) {
        $reason = 'suivi_missing';
    } elseif (!$suiviComplete) {
        $reason = 'suivi_incomplete';
    } else {
        $reason = 'ok';
    }

    return [
        'today' => $today,
        'suivi_complete' => $suiviComplete,
        'planted_today' => $planted,
        'can_plant' => $reason === 'ok',
        'reason' => $reason,
        'message' => GARDEN_MESSAGES[$reason],
    ];
}

/** Journal des plantations (arbres retirés inclus), du plus récent au plus ancien. */
function gardenHistory(int $userId): array
{
    $statement = getPDO()->prepare(
        'SELECT p.date_plantation, p.ligne, p.colonne, p.arbre,
                COALESCE(t.nom, p.arbre) AS nom, COALESCE(t.icone, \'🌳\') AS icone
         FROM plantation p LEFT JOIN tree_type t ON t.code = p.arbre
         WHERE p.id_user = :id ORDER BY p.date_plantation DESC LIMIT 10'
    );
    $statement->execute([':id' => $userId]);
    return array_map(static function (array $row): array {
        return [
            'date_plantation' => $row['date_plantation'],
            'ligne' => (int) $row['ligne'],
            'colonne' => (int) $row['colonne'],
            'arbre' => $row['arbre'],
            'nom' => $row['nom'],
            'icone' => $row['icone'],
        ];
    }, $statement->fetchAll());
}

/** État complet envoyé au navigateur après chaque action sur le jardin. */
function gardenState(int $userId): array
{
    return [
        'success' => true,
        'taille' => map::TAILLE,
        'daily' => gardenDaily($userId),
        'types' => gardenTypes(),
        'trees' => gardenTrees($userId),
        'history' => gardenHistory($userId),
    ];
}

/* ------------------------------ JARDIN (map) ------------------------------ */

function controlMapList(): never
{
    $userId = gardenUserId();
    try {
        gardenJson(200, gardenState($userId));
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

    // l'arbre doit exister et être actif (liste gérée par l'admin), puis règle du jour :
    // suivi complet + aucun arbre déjà planté aujourd'hui
    try {
        $type = getPDO()->prepare('SELECT 1 FROM tree_type WHERE code = :c AND actif = 1');
        $type->execute([':c' => $arbre]);
        $typeOk = $type->fetchColumn() !== false;
        $daily = gardenDaily($userId);
    } catch (PDOException $e) {
        gardenServerError($e, 'Erreur lors de la plantation.');
    }
    if (!$typeOk) {
        gardenFail(422, "Cet arbre n'est pas disponible.");
    }
    if (!$daily['can_plant']) {
        gardenFail($daily['reason'] === 'already_planted' ? 409 : 403, $daily['message'], ['reason' => $daily['reason']]);
    }

    $pdo = getPDO();
    try {
        // journal + arbre dans la même transaction : les deux réussissent ou aucun
        $pdo->beginTransaction();
        $pdo->prepare(
            'INSERT INTO plantation (id_user, ligne, colonne, arbre, date_plantation)
             VALUES (:id, :ligne, :colonne, :arbre, :d)'
        )->execute([
            ':id' => $userId, ':ligne' => (int) $ligne, ':colonne' => (int) $colonne,
            ':arbre' => $arbre, ':d' => $daily['today'],
        ]);
        $pdo->prepare(
            'INSERT INTO `map` (id_user, ligne, colonne, arbre, date_plantation)
             VALUES (:id, :ligne, :colonne, :arbre, :d)'
        )->execute([
            ':id' => $userId, ':ligne' => (int) $ligne, ':colonne' => (int) $colonne,
            ':arbre' => $arbre, ':d' => $daily['today'],
        ]);
        $pdo->commit();
        gardenJson(201, ['message' => 'Arbre planté. À demain pour le suivant !'] + gardenState($userId));
    } catch (PDOException $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        if ($e->getCode() === '23000') {
            // la contrainte UNIQUE protège aussi contre deux requêtes simultanées
            if (str_contains($e->getMessage(), 'uq_plantation_user_day')) {
                gardenFail(409, GARDEN_MESSAGES['already_planted'], ['reason' => 'already_planted']);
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
        $statement = getPDO()->prepare('DELETE FROM `map` WHERE id_case = :case AND id_user = :id');
        $statement->execute([':case' => (int) $idCase, ':id' => $userId]);
        if ($statement->rowCount() === 0) {
            gardenFail(404, 'Aucun arbre à cet emplacement.');
        }
        gardenJson(200, ['message' => 'Arbre retiré. Votre arbre du jour reste compté.'] + gardenState($userId));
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
                    s.id_case, m.arbre, m.ligne, m.colonne, COALESCE(t.nom, m.arbre) AS nom
             FROM suivi_perso s
             LEFT JOIN `map` m ON m.id_case = s.id_case AND m.id_user = s.id_user
             LEFT JOIN tree_type t ON t.code = m.arbre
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

        gardenJson(200, [
            'success' => true,
            'today' => gardenToday(),
            'daily' => gardenDaily($userId),
            'questions' => gardenQuestions(),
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

    $today = gardenToday();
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

        // le message dit à l'utilisateur si l'arbre du jour est débloqué (seul le suivi d'aujourd'hui compte)
        $daily = gardenDaily($userId);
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
        gardenJson(200, ['success' => true, 'message' => 'Entrée supprimée.', 'daily' => gardenDaily($userId)]);
    } catch (PDOException $e) {
        gardenServerError($e, "Erreur lors de la suppression de l'entrée.");
    }
}

/* ------------------------------ BACK-OFFICE (admin) ------------------------------ */

function controlAdminList(): never
{
    gardenRequireAdmin();
    try {
        // utilisations = nombre de fois où l'arbre a été planté ou se trouve dans un jardin
        $trees = getPDO()->query(
            'SELECT t.id_type, t.nom, t.icone, t.description, t.actif,
                    (SELECT COUNT(*) FROM plantation p WHERE p.arbre = t.code)
                  + (SELECT COUNT(*) FROM `map` m WHERE m.arbre = t.code) AS utilisations
             FROM tree_type t ORDER BY t.nom'
        )->fetchAll();
        gardenJson(200, ['success' => true, 'trees' => $trees, 'questions' => gardenQuestions()]);
    } catch (PDOException $e) {
        gardenServerError($e, 'Erreur lors du chargement.');
    }
}

/** Ajoute un arbre (id_type vide) ou modifie un arbre existant (id_type renseigné). */
function controlTreeSave(): never
{
    gardenRequireAdmin();
    gardenRequirePost();

    $id = gardenPost('id_type');
    $nom = gardenPost('nom');
    $icone = gardenPost('icone');
    $description = gardenPost('description');
    $actif = gardenPost('actif') === '1' ? 1 : 0;

    if ($id !== '' && (!ctype_digit($id) || (int) $id < 1)) {
        gardenFail(422, 'Arbre invalide.');
    }
    if (!preg_match('/^.{2,40}$/su', $nom)) {
        gardenFail(422, 'Le nom doit contenir entre 2 et 40 caractères.');
    }
    if (!preg_match('/^.{1,8}$/su', $icone)) {
        gardenFail(422, 'Choisissez une icône (un emoji, 8 caractères maximum).');
    }
    if (!preg_match('/^.{0,200}$/su', $description)) {
        gardenFail(422, 'La description ne doit pas dépasser 200 caractères.');
    }

    try {
        $pdo = getPDO();
        if ($id === '') {
            // le code (clé technique stockée dans les jardins) est déduit du nom, une seule fois
            $code = substr(preg_replace('/[^a-z0-9]/', '', strtolower(strtr($nom, GARDEN_ACCENTS))), 0, 30);
            if ($code === '') {
                gardenFail(422, 'Le nom doit contenir des lettres.');
            }
            $pdo->prepare(
                'INSERT INTO tree_type (code, nom, icone, description, actif) VALUES (:c, :n, :i, :d, :a)'
            )->execute([':c' => $code, ':n' => $nom, ':i' => $icone, ':d' => $description === '' ? null : $description, ':a' => $actif]);
            gardenJson(201, ['success' => true, 'message' => 'Arbre ajouté.']);
        }
        $exists = $pdo->prepare('SELECT 1 FROM tree_type WHERE id_type = :id');
        $exists->execute([':id' => (int) $id]);
        if ($exists->fetchColumn() === false) {
            gardenFail(404, 'Arbre introuvable.');
        }
        $pdo->prepare(
            'UPDATE tree_type SET nom = :n, icone = :i, description = :d, actif = :a WHERE id_type = :id'
        )->execute([':n' => $nom, ':i' => $icone, ':d' => $description === '' ? null : $description, ':a' => $actif, ':id' => (int) $id]);
        gardenJson(200, ['success' => true, 'message' => 'Arbre modifié.']);
    } catch (PDOException $e) {
        if ($e->getCode() === '23000') {
            gardenFail(409, 'Un arbre porte déjà ce nom.');
        }
        gardenServerError($e, "Erreur lors de l'enregistrement de l'arbre.");
    }
}

/** Supprime un arbre. Refusé s'il a déjà été planté : on le désactive plutôt (l'historique reste lisible). */
function controlTreeDelete(): never
{
    gardenRequireAdmin();
    gardenRequirePost();

    $id = gardenPost('id_type');
    if (!ctype_digit($id) || (int) $id < 1) {
        gardenFail(422, 'Arbre invalide.');
    }

    try {
        $pdo = getPDO();
        $used = $pdo->prepare(
            'SELECT (SELECT COUNT(*) FROM plantation p WHERE p.arbre = t.code)
                  + (SELECT COUNT(*) FROM `map` m WHERE m.arbre = t.code)
             FROM tree_type t WHERE t.id_type = :id'
        );
        $used->execute([':id' => (int) $id]);
        $count = $used->fetchColumn();
        if ($count === false) {
            gardenFail(404, 'Arbre introuvable.');
        }
        if ((int) $count > 0) {
            gardenFail(409, 'Cet arbre a déjà été planté : désactivez-le plutôt que de le supprimer.');
        }
        $pdo->prepare('DELETE FROM tree_type WHERE id_type = :id')->execute([':id' => (int) $id]);
        gardenJson(200, ['success' => true, 'message' => 'Arbre supprimé.']);
    } catch (PDOException $e) {
        gardenServerError($e, "Erreur lors de la suppression de l'arbre.");
    }
}

/** Modifie le texte d'une question du suivi (libellé du champ + texte d'aide). */
function controlQuestionSave(): never
{
    gardenRequireAdmin();
    gardenRequirePost();

    $code = gardenPost('code');
    $libelle = gardenPost('libelle');
    $aide = gardenPost('aide');
    if (!preg_match('/^.{3,80}$/su', $libelle)) {
        gardenFail(422, 'Le libellé doit contenir entre 3 et 80 caractères.');
    }
    if (!preg_match('/^.{0,120}$/su', $aide)) {
        gardenFail(422, "Le texte d'aide ne doit pas dépasser 120 caractères.");
    }

    try {
        if (!array_key_exists($code, gardenQuestions())) {
            gardenFail(404, 'Question introuvable.');
        }
        getPDO()->prepare('UPDATE suivi_question SET libelle = :l, aide = :a WHERE code = :c')
            ->execute([':l' => $libelle, ':a' => $aide === '' ? null : $aide, ':c' => $code]);
        gardenJson(200, ['success' => true, 'message' => 'Question modifiée.']);
    } catch (PDOException $e) {
        gardenServerError($e, 'Erreur lors de la modification de la question.');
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
        case 'admin_list':
            controlAdminList();
        case 'admin_tree_save':
            controlTreeSave();
        case 'admin_tree_delete':
            controlTreeDelete();
        case 'admin_question_save':
            controlQuestionSave();
        default:
            gardenFail(404, 'Action introuvable.');
    }
}

$requestedScript = realpath($_SERVER['SCRIPT_FILENAME'] ?? '');
if ($requestedScript !== false && $requestedScript === __FILE__) {
    dispatchGardenControl();
}
