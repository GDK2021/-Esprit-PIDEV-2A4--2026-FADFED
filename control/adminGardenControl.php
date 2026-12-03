<?php
declare(strict_types=1);

/**
 * Back-office : gestion des types d'arbres et des maps. Réservé aux administrateurs.
 * Actions (?action=) :
 *   admin_tree_list, admin_tree_save (POST), admin_tree_toggle (POST), admin_tree_delete (POST)
 *   admin_map_list, admin_map_save (POST), admin_map_activate (POST), admin_map_delete (POST)
 */

require_once __DIR__ . '/gardenControl.php';

const TREE_UPLOAD_DIR = __DIR__ . '/../view/assets/uploads/trees';
const TREE_IMAGE_MAX_BYTES = 524288; // 512 Ko

function adminGardenGuard(bool $write): void
{
    $user = current_authenticated_user();
    if ($user === null || $user['role'] !== 'admin') {
        gardenFail(403, "Accès refusé : réservé à l'administrateur.");
    }
    if ($write) {
        gardenRequirePost();
    }
}

function adminTreeRow(array $r): array
{
    return gardenTypeRow($r) + [
        'actif' => (int) $r['actif'] === 1,
        'nb_arbres' => (int) ($r['nb_arbres'] ?? 0),
        'nb_plantations' => (int) ($r['nb_plantations'] ?? 0),
    ];
}

function adminTreeById(PDO $pdo, int $id): ?array
{
    $s = $pdo->prepare(
        'SELECT t.*, (SELECT COUNT(*) FROM `map` m WHERE m.id_type = t.id_type) AS nb_arbres,
                (SELECT COUNT(*) FROM plantation p WHERE p.id_type = t.id_type) AS nb_plantations
         FROM tree_type t WHERE t.id_type = :id'
    );
    $s->execute([':id' => $id]);
    $row = $s->fetch();
    return $row === false ? null : $row;
}

function adminIdParam(string $name): int
{
    $v = gardenPost($name);
    if (!ctype_digit($v) || (int) $v < 1) {
        gardenFail(422, 'Identifiant invalide.');
    }
    return (int) $v;
}

/* ------------------------------ TYPES D'ARBRES ------------------------------ */

function controlAdminTreeList(): never
{
    adminGardenGuard(false);
    try {
        $rows = getPDO()->query(
            'SELECT t.*, (SELECT COUNT(*) FROM `map` m WHERE m.id_type = t.id_type) AS nb_arbres,
                    (SELECT COUNT(*) FROM plantation p WHERE p.id_type = t.id_type) AS nb_plantations
             FROM tree_type t ORDER BY t.actif DESC, t.nom'
        )->fetchAll();
        gardenJson(200, ['success' => true, 'trees' => array_map('adminTreeRow', $rows),
            'rarites' => tree_type::RARETES, 'tags' => tree_type::TAGS]);
    } catch (PDOException $e) {
        gardenServerError($e, 'Erreur lors du chargement des arbres.');
    }
}

/** Enregistre l'image téléversée ; renvoie le chemin relatif ou null si aucun fichier. */
function adminStoreTreeImage(int $idType): ?string
{
    $file = $_FILES['image'] ?? null;
    if (!is_array($file) || ($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
        return null;
    }
    if ($file['error'] !== UPLOAD_ERR_OK || !is_uploaded_file((string) $file['tmp_name'])) {
        gardenFail(422, "Le téléversement de l'image a échoué.");
    }
    if ((int) $file['size'] > TREE_IMAGE_MAX_BYTES) {
        gardenFail(422, "L'image ne doit pas dépasser 512 Ko.");
    }
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file((string) $file['tmp_name']);
    $ext = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'][$mime] ?? null;
    $size = @getimagesize((string) $file['tmp_name']);
    if ($ext === null || $size === false || $size[0] > 1024 || $size[1] > 1024) {
        gardenFail(422, 'Image invalide : JPEG, PNG ou WebP, 1024 × 1024 px maximum.');
    }
    if (!is_dir(TREE_UPLOAD_DIR) && !mkdir(TREE_UPLOAD_DIR, 0755, true) && !is_dir(TREE_UPLOAD_DIR)) {
        gardenFail(500, "Impossible d'enregistrer l'image.");
    }
    $name = sprintf('tree_%d_%s.%s', $idType, bin2hex(random_bytes(16)), $ext);
    if (!move_uploaded_file((string) $file['tmp_name'], TREE_UPLOAD_DIR . '/' . $name)) {
        gardenFail(500, "Impossible d'enregistrer l'image.");
    }
    return 'assets/uploads/trees/' . $name;
}

function adminDeleteTreeImage(mixed $path): void
{
    $safe = tree_type::imageSure($path);
    if ($safe !== null) {
        @unlink(TREE_UPLOAD_DIR . '/' . basename($safe));
    }
}

function controlAdminTreeSave(): never
{
    adminGardenGuard(true);

    $id = gardenPost('id_type') === '' ? 0 : adminIdParam('id_type');
    $nom = gardenPost('nom');
    $code = gardenPost('code');
    $icone = gardenPost('icone');
    $description = gardenPost('description');
    $rarete = gardenPost('rarete');
    $tag = gardenPost('tag_bienetre');
    $actif = gardenPost('actif') === '1' ? 1 : 0;

    $errors = [];
    if (!preg_match('/^.{2,40}$/su', $nom)) {
        $errors[] = 'Le nom doit contenir de 2 à 40 caractères.';
    }
    if ($id === 0) {
        $code = $code === '' ? tree_type::slug($nom) : $code;
        if (!preg_match('/^[a-z0-9_]{2,30}$/', $code)) {
            $errors[] = 'Code invalide (2 à 30 caractères : a-z, 0-9, _).';
        }
    }
    if ($icone === '') {
        $icone = '🌳';
    }
    if (mb_strlen($icone, 'UTF-8') > 8 || preg_match('/[<>&"\']/u', $icone)) {
        $errors[] = 'L’icône doit être un emoji ou un court symbole (8 caractères maximum).';
    }
    if (!preg_match('/^.{0,200}$/su', $description)) {
        $errors[] = 'La description ne doit pas dépasser 200 caractères.';
    }
    if (!isset(tree_type::RARETES[$rarete])) {
        $errors[] = 'Rareté invalide.';
    }
    if ($tag !== '' && !isset(tree_type::TAGS[$tag])) {
        $errors[] = 'Tag invalide.';
    }
    if ($errors !== []) {
        gardenFail(422, implode(' ', $errors));
    }

    $pdo = getPDO();
    $newImage = null;
    try {
        $pdo->beginTransaction();
        $old = null;
        if ($id === 0) {
            $pdo->prepare(
                'INSERT INTO tree_type (code, nom, icone, description, rarete, tag_bienetre, actif)
                 VALUES (:code, :nom, :icone, :desc, :rar, :tag, :actif)'
            )->execute([':code' => $code, ':nom' => $nom, ':icone' => $icone,
                ':desc' => $description === '' ? null : $description, ':rar' => $rarete,
                ':tag' => $tag === '' ? null : $tag, ':actif' => $actif]);
            $id = (int) $pdo->lastInsertId();
        } else {
            $old = adminTreeById($pdo, $id);
            if ($old === null) {
                gardenAbort($pdo, 404, 'Type d’arbre introuvable.');
            }
            if ($actif === 0 && (int) $old['actif'] === 1) {
                $others = (int) $pdo->query('SELECT COUNT(*) FROM tree_type WHERE actif = 1 AND id_type <> ' . $id)->fetchColumn();
                if ($others === 0) {
                    gardenAbort($pdo, 409, 'Au moins un type d’arbre doit rester actif.');
                }
            }
            $pdo->prepare(
                'UPDATE tree_type SET nom = :nom, icone = :icone, description = :desc, rarete = :rar,
                        tag_bienetre = :tag, actif = :actif WHERE id_type = :id'
            )->execute([':nom' => $nom, ':icone' => $icone, ':desc' => $description === '' ? null : $description,
                ':rar' => $rarete, ':tag' => $tag === '' ? null : $tag, ':actif' => $actif, ':id' => $id]);
        }

        $newImage = adminStoreTreeImage($id);
        $removeImage = gardenPost('remove_image') === '1';
        if ($newImage !== null || $removeImage) {
            $pdo->prepare('UPDATE tree_type SET image = :img WHERE id_type = :id')
                ->execute([':img' => $newImage, ':id' => $id]);
        }
        $pdo->commit();
        if ($old !== null && ($newImage !== null || $removeImage)) {
            adminDeleteTreeImage($old['image']);
        }
        gardenJson(200, ['success' => true, 'message' => 'Type d’arbre enregistré.',
            'tree' => adminTreeRow(adminTreeById($pdo, $id))]);
    } catch (PDOException $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        if ($newImage !== null) {
            adminDeleteTreeImage($newImage);
        }
        if ($e->getCode() === '23000') {
            gardenFail(409, 'Ce code est déjà utilisé par un autre type d’arbre.');
        }
        gardenServerError($e, "Erreur lors de l'enregistrement du type d'arbre.");
    }
}

function controlAdminTreeToggle(): never
{
    adminGardenGuard(true);
    $id = adminIdParam('id_type');
    try {
        $pdo = getPDO();
        $row = adminTreeById($pdo, $id);
        if ($row === null) {
            gardenFail(404, 'Type d’arbre introuvable.');
        }
        $newState = (int) $row['actif'] === 1 ? 0 : 1;
        if ($newState === 0) {
            $others = (int) $pdo->query('SELECT COUNT(*) FROM tree_type WHERE actif = 1 AND id_type <> ' . $id)->fetchColumn();
            if ($others === 0) {
                gardenFail(409, 'Au moins un type d’arbre doit rester actif.');
            }
        }
        $pdo->prepare('UPDATE tree_type SET actif = :a WHERE id_type = :id')->execute([':a' => $newState, ':id' => $id]);
        gardenJson(200, ['success' => true, 'message' => $newState === 1 ? 'Type d’arbre activé.' : 'Type d’arbre désactivé.',
            'tree' => adminTreeRow(adminTreeById($pdo, $id))]);
    } catch (PDOException $e) {
        gardenServerError($e, 'Erreur lors du changement d’état.');
    }
}

function controlAdminTreeDelete(): never
{
    adminGardenGuard(true);
    $id = adminIdParam('id_type');
    try {
        $pdo = getPDO();
        $row = adminTreeById($pdo, $id);
        if ($row === null) {
            gardenFail(404, 'Type d’arbre introuvable.');
        }
        $usage = (int) $row['nb_arbres'] + (int) $row['nb_plantations'];
        if ($usage > 0) {
            gardenFail(409, 'Ce type est utilisé dans des jardins ou des historiques : désactivez-le plutôt que de le supprimer.');
        }
        if ((int) $row['actif'] === 1
            && (int) $pdo->query('SELECT COUNT(*) FROM tree_type WHERE actif = 1 AND id_type <> ' . $id)->fetchColumn() === 0) {
            gardenFail(409, 'Au moins un type d’arbre doit rester actif.');
        }
        $pdo->prepare('DELETE FROM tree_type WHERE id_type = :id')->execute([':id' => $id]);
        adminDeleteTreeImage($row['image']);
        gardenJson(200, ['success' => true, 'message' => 'Type d’arbre supprimé.']);
    } catch (PDOException $e) {
        gardenServerError($e, 'Erreur lors de la suppression.');
    }
}

/* ------------------------------ MAPS ------------------------------ */

function adminMapRow(array $r): array
{
    $lignes = (int) $r['lignes'];
    $colonnes = (int) $r['colonnes'];
    return [
        'id_map' => (int) $r['id_map'],
        'nom' => $r['nom'],
        'theme' => $r['theme'],
        'lignes' => $lignes,
        'colonnes' => $colonnes,
        'bloquees' => garden_map::parseBloquees($r['cases_bloquees'], $lignes, $colonnes),
        'is_active' => (int) $r['is_active'] === 1,
        'nb_arbres' => (int) ($r['nb_arbres'] ?? 0),
        'nb_jardiniers' => (int) ($r['nb_jardiniers'] ?? 0),
    ];
}

function adminMapById(PDO $pdo, int $id): ?array
{
    $s = $pdo->prepare(
        'SELECT g.*, (SELECT COUNT(*) FROM `map` m WHERE m.id_map = g.id_map) AS nb_arbres,
                (SELECT COUNT(DISTINCT m.id_user) FROM `map` m WHERE m.id_map = g.id_map) AS nb_jardiniers
         FROM garden_map g WHERE g.id_map = :id'
    );
    $s->execute([':id' => $id]);
    $row = $s->fetch();
    return $row === false ? null : $row;
}

function controlAdminMapList(): never
{
    adminGardenGuard(false);
    try {
        $rows = getPDO()->query(
            'SELECT g.*, (SELECT COUNT(*) FROM `map` m WHERE m.id_map = g.id_map) AS nb_arbres,
                    (SELECT COUNT(DISTINCT m.id_user) FROM `map` m WHERE m.id_map = g.id_map) AS nb_jardiniers
             FROM garden_map g ORDER BY g.is_active DESC, g.id_map'
        )->fetchAll();
        gardenJson(200, ['success' => true, 'maps' => array_map('adminMapRow', $rows), 'themes' => garden_map::THEMES]);
    } catch (PDOException $e) {
        gardenServerError($e, 'Erreur lors du chargement des maps.');
    }
}

function controlAdminMapSave(): never
{
    adminGardenGuard(true);

    $id = gardenPost('id_map') === '' ? 0 : adminIdParam('id_map');
    $nom = gardenPost('nom');
    $theme = gardenPost('theme');
    $lignes = gardenPost('lignes');
    $colonnes = gardenPost('colonnes');
    $bloqueesRaw = gardenPost('bloquees');

    $errors = [];
    if (!preg_match('/^.{2,60}$/su', $nom)) {
        $errors[] = 'Le nom doit contenir de 2 à 60 caractères.';
    }
    if (!isset(garden_map::THEMES[$theme])) {
        $errors[] = 'Thème invalide.';
    }
    $range = garden_map::MIN_TAILLE . ' à ' . garden_map::MAX_TAILLE;
    foreach (['lignes' => $lignes, 'colonnes' => $colonnes] as $label => $v) {
        if (!ctype_digit($v) || (int) $v < garden_map::MIN_TAILLE || (int) $v > garden_map::MAX_TAILLE) {
            $errors[] = "Le nombre de $label doit être compris entre $range.";
        }
    }
    if ($errors !== []) {
        gardenFail(422, implode(' ', $errors));
    }
    $lignes = (int) $lignes;
    $colonnes = (int) $colonnes;
    $bloquees = garden_map::parseBloquees($bloqueesRaw, $lignes, $colonnes);
    if ($lignes * $colonnes - count($bloquees) < garden_map::MIN_CASES_LIBRES) {
        gardenFail(422, 'Il faut au moins ' . garden_map::MIN_CASES_LIBRES . ' emplacements libres sur la map.');
    }
    $json = $bloquees === [] ? null : json_encode($bloquees);

    try {
        $pdo = getPDO();
        if ($id === 0) {
            $pdo->prepare('INSERT INTO garden_map (nom, theme, lignes, colonnes, cases_bloquees) VALUES (:n, :t, :l, :c, :b)')
                ->execute([':n' => $nom, ':t' => $theme, ':l' => $lignes, ':c' => $colonnes, ':b' => $json]);
            $id = (int) $pdo->lastInsertId();
        } else {
            if (adminMapById($pdo, $id) === null) {
                gardenFail(404, 'Map introuvable.');
            }
            // l'édition ne doit jamais laisser un arbre hors du terrain ou sur un emplacement bloqué
            $trees = $pdo->prepare('SELECT ligne, colonne FROM `map` WHERE id_map = :id');
            $trees->execute([':id' => $id]);
            foreach ($trees->fetchAll() as $t) {
                if (!garden_map::positionValide((int) $t['ligne'], (int) $t['colonne'], $lignes, $colonnes, $bloquees)) {
                    gardenFail(409, 'Des arbres déjà plantés occupent des emplacements que cette modification supprimerait ou bloquerait.');
                }
            }
            $pdo->prepare('UPDATE garden_map SET nom = :n, theme = :t, lignes = :l, colonnes = :c, cases_bloquees = :b WHERE id_map = :id')
                ->execute([':n' => $nom, ':t' => $theme, ':l' => $lignes, ':c' => $colonnes, ':b' => $json, ':id' => $id]);
        }
        gardenJson(200, ['success' => true, 'message' => 'Map enregistrée.', 'map' => adminMapRow(adminMapById($pdo, $id))]);
    } catch (PDOException $e) {
        gardenServerError($e, "Erreur lors de l'enregistrement de la map.");
    }
}

function controlAdminMapActivate(): never
{
    adminGardenGuard(true);
    $id = adminIdParam('id_map');
    $pdo = getPDO();
    try {
        if (adminMapById($pdo, $id) === null) {
            gardenFail(404, 'Map introuvable.');
        }
        $pdo->beginTransaction();
        $pdo->exec('UPDATE garden_map SET is_active = 0 WHERE is_active = 1');
        $pdo->prepare('UPDATE garden_map SET is_active = 1 WHERE id_map = :id')->execute([':id' => $id]);
        $pdo->commit();
        gardenJson(200, ['success' => true, 'message' => 'Cette map est maintenant celle des patients.']);
    } catch (PDOException $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        gardenServerError($e, "Erreur lors de l'activation de la map.");
    }
}

function controlAdminMapDelete(): never
{
    adminGardenGuard(true);
    $id = adminIdParam('id_map');
    try {
        $pdo = getPDO();
        $row = adminMapById($pdo, $id);
        if ($row === null) {
            gardenFail(404, 'Map introuvable.');
        }
        if ((int) $row['is_active'] === 1) {
            gardenFail(409, 'La map active ne peut pas être supprimée : activez d’abord une autre map.');
        }
        $pdo->prepare('DELETE FROM garden_map WHERE id_map = :id')->execute([':id' => $id]);
        gardenJson(200, ['success' => true, 'message' => 'Map supprimée.']);
    } catch (PDOException $e) {
        gardenServerError($e, 'Erreur lors de la suppression de la map.');
    }
}

function dispatchAdminGardenControl(): void
{
    $action = $_GET['action'] ?? '';
    if (!is_string($action)) {
        gardenFail(400, 'Action invalide.');
    }
    switch ($action) {
        case 'admin_tree_list':     controlAdminTreeList();
        case 'admin_tree_save':     controlAdminTreeSave();
        case 'admin_tree_toggle':   controlAdminTreeToggle();
        case 'admin_tree_delete':   controlAdminTreeDelete();
        case 'admin_map_list':      controlAdminMapList();
        case 'admin_map_save':      controlAdminMapSave();
        case 'admin_map_activate':  controlAdminMapActivate();
        case 'admin_map_delete':    controlAdminMapDelete();
        default:                    gardenFail(404, 'Action introuvable.');
    }
}

$requestedScript = realpath($_SERVER['SCRIPT_FILENAME'] ?? '');
if ($requestedScript !== false && $requestedScript === __FILE__) {
    dispatchAdminGardenControl();
}
