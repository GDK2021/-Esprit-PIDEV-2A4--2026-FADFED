<?php
declare(strict_types=1);

/**
 * AdminGardenController : back-office, CRUD des types d'arbres (tree_type) et des maps (garden_map).
 * Réservé aux administrateurs (rôle revérifié en base à chaque requête) ; POST protégés par le jeton CSRF.
 *
 * Actions (?action=) : admin_tree_list, admin_tree_save, admin_tree_toggle, admin_tree_delete,
 *                      admin_map_list, admin_map_save, admin_map_activate, admin_map_delete.
 * Les listes utilisent des jointures (tree_type ⟕ map ⟕ plantation, garden_map ⟕ map) pour les compteurs d'usage.
 */

require_once __DIR__ . '/gardenControl.php';

class AdminGardenController extends GardenController
{
    public const UPLOAD_DIR = __DIR__ . '/../view/assets/uploads/trees';
    public const IMAGE_MAX_BYTES = 524288; // 512 Ko

    /** Accès admin : session valide + rôle admin confirmé en base ; écriture => POST + CSRF. */
    protected function guard(bool $write): void
    {
        $user = verified_authenticated_user();
        if ($user === null) {
            self::fail(401, 'Connectez-vous pour continuer.');
        }
        if ($user['role'] !== 'admin') {
            self::fail(403, "Accès refusé : réservé à l'administrateur.");
        }
        if ($write) {
            $this->requirePost();
        }
    }

    /* ============================ TYPES D'ARBRES ============================ */

    private const TREE_SELECT =
        'SELECT t.*, COUNT(DISTINCT m.id_case) AS nb_arbres, COUNT(DISTINCT p.id_plantation) AS nb_plantations
         FROM tree_type t
         LEFT JOIN `map` m ON m.id_type = t.id_type
         LEFT JOIN plantation p ON p.id_type = t.id_type';

    /** @return array<string,mixed>|null ligne SQL (avec compteurs d'usage) */
    private function findTreeRow(int $id): ?array
    {
        $s = $this->db->prepare(self::TREE_SELECT . ' WHERE t.id_type = :id GROUP BY t.id_type');
        $s->execute([':id' => $id]);
        $row = $s->fetch();
        return $row === false ? null : $row;
    }

    /** @return array<string,mixed> */
    private function treeAdminArray(array $row): array
    {
        $type = tree_type::fromArray($row);
        return $this->typeToArray($type) + [
            'actif' => $type->getActif(),
            'nb_arbres' => (int) $row['nb_arbres'],
            'nb_plantations' => (int) $row['nb_plantations'],
        ];
    }

    private function countOtherActiveTypes(int $excludedId): int
    {
        $s = $this->db->prepare('SELECT COUNT(*) FROM tree_type WHERE actif = 1 AND id_type <> :id');
        $s->execute([':id' => $excludedId]);
        return (int) $s->fetchColumn();
    }

    public function treeList(): never
    {
        $this->guard(false);
        try {
            $rows = $this->db->query(self::TREE_SELECT . ' GROUP BY t.id_type ORDER BY t.actif DESC, t.nom')->fetchAll();
            self::json(200, ['success' => true, 'trees' => array_map(fn (array $r): array => $this->treeAdminArray($r), $rows),
                'rarites' => self::RARETES, 'tags' => self::TAGS]);
        } catch (PDOException $e) {
            $this->serverError($e, 'Erreur lors du chargement des arbres.');
        }
    }

    /** Enregistre l'image téléversée ; renvoie le chemin relatif ou null si aucun fichier. */
    private function storeTreeImage(int $idType): ?string
    {
        $file = $_FILES['image'] ?? null;
        if (!is_array($file) || ($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
            return null;
        }
        if ($file['error'] !== UPLOAD_ERR_OK || !is_uploaded_file((string) $file['tmp_name'])) {
            self::fail(422, "Le téléversement de l'image a échoué.");
        }
        if ((int) $file['size'] > self::IMAGE_MAX_BYTES) {
            self::fail(422, "L'image ne doit pas dépasser 512 Ko.");
        }
        $mime = (new finfo(FILEINFO_MIME_TYPE))->file((string) $file['tmp_name']);
        $ext = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'][$mime] ?? null;
        $size = @getimagesize((string) $file['tmp_name']);
        if ($ext === null || $size === false || $size[0] > 1024 || $size[1] > 1024) {
            self::fail(422, 'Image invalide : JPEG, PNG ou WebP, 1024 × 1024 px maximum.');
        }
        if (!is_dir(self::UPLOAD_DIR) && !mkdir(self::UPLOAD_DIR, 0755, true) && !is_dir(self::UPLOAD_DIR)) {
            self::fail(500, "Impossible d'enregistrer l'image.");
        }
        $name = sprintf('tree_%d_%s.%s', $idType, bin2hex(random_bytes(16)), $ext);
        if (!move_uploaded_file((string) $file['tmp_name'], self::UPLOAD_DIR . '/' . $name)) {
            self::fail(500, "Impossible d'enregistrer l'image.");
        }
        return 'assets/uploads/trees/' . $name;
    }

    private function deleteTreeImage(mixed $path): void
    {
        $safe = self::safeImage($path);
        if ($safe !== null) {
            @unlink(self::UPLOAD_DIR . '/' . basename($safe));
        }
    }

    private static function slug(string $nom): string
    {
        $nom = mb_strtolower($nom, 'UTF-8');
        $nom = strtr($nom, ['à' => 'a', 'â' => 'a', 'ä' => 'a', 'é' => 'e', 'è' => 'e', 'ê' => 'e', 'ë' => 'e',
            'î' => 'i', 'ï' => 'i', 'ô' => 'o', 'ö' => 'o', 'ù' => 'u', 'û' => 'u', 'ü' => 'u', 'ç' => 'c',
            'œ' => 'oe', 'æ' => 'ae', 'ÿ' => 'y']);
        return substr(trim((string) preg_replace('/[^a-z0-9]+/', '_', $nom), '_'), 0, 30);
    }

    public function treeSave(): never
    {
        $this->guard(true);

        $id = $this->post('id_type') === '' ? 0 : $this->postId('id_type');
        $nom = $this->post('nom');
        $code = $this->post('code');
        $icone = $this->post('icone');
        $description = $this->post('description');
        $rarete = $this->post('rarete');
        $tag = $this->post('tag_bienetre');
        $actif = $this->post('actif') === '1';

        $errors = [];
        if (!preg_match('/^.{2,40}$/su', $nom)) {
            $errors[] = 'Le nom doit contenir de 2 à 40 caractères.';
        }
        if ($id === 0) {
            $code = $code === '' ? self::slug($nom) : $code;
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
        if (!isset(self::RARETES[$rarete])) {
            $errors[] = 'Rareté invalide.';
        }
        if ($tag !== '' && !isset(self::TAGS[$tag])) {
            $errors[] = 'Tag invalide.';
        }
        if ($errors !== []) {
            self::fail(422, implode(' ', $errors));
        }

        $newImage = null;
        try {
            $this->db->beginTransaction();
            $oldImage = null;
            $hadOld = false;

            if ($id === 0) {
                $this->db->prepare(
                    'INSERT INTO tree_type (code, nom, icone, description, rarete, tag_bienetre, actif)
                     VALUES (:code, :nom, :icone, :desc, :rar, :tag, :actif)'
                )->execute([':code' => $code, ':nom' => $nom, ':icone' => $icone,
                    ':desc' => $description === '' ? null : $description, ':rar' => $rarete,
                    ':tag' => $tag === '' ? null : $tag, ':actif' => $actif ? 1 : 0]);
                $id = (int) $this->db->lastInsertId();
            } else {
                $old = $this->findTreeRow($id);
                if ($old === null) {
                    $this->abort(404, 'Type d’arbre introuvable.');
                }
                $hadOld = true;
                $oldImage = $old['image'];
                if (!$actif && (int) $old['actif'] === 1 && $this->countOtherActiveTypes($id) === 0) {
                    $this->abort(409, 'Au moins un type d’arbre doit rester actif.');
                }
                $this->db->prepare(
                    'UPDATE tree_type SET nom = :nom, icone = :icone, description = :desc, rarete = :rar,
                            tag_bienetre = :tag, actif = :actif WHERE id_type = :id'
                )->execute([':nom' => $nom, ':icone' => $icone, ':desc' => $description === '' ? null : $description,
                    ':rar' => $rarete, ':tag' => $tag === '' ? null : $tag, ':actif' => $actif ? 1 : 0, ':id' => $id]);
            }

            $newImage = $this->storeTreeImage($id);
            $removeImage = $this->post('remove_image') === '1';
            if ($newImage !== null || $removeImage) {
                $this->db->prepare('UPDATE tree_type SET image = :img WHERE id_type = :id')
                    ->execute([':img' => $newImage, ':id' => $id]);
            }
            $this->db->commit();
            if ($hadOld && ($newImage !== null || $removeImage)) {
                $this->deleteTreeImage($oldImage);
            }
            self::json(200, ['success' => true, 'message' => 'Type d’arbre enregistré.',
                'tree' => $this->treeAdminArray($this->findTreeRow($id))]);
        } catch (PDOException $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            if ($newImage !== null) {
                $this->deleteTreeImage($newImage);
            }
            if ($e->getCode() === '23000') {
                self::fail(409, 'Ce code est déjà utilisé par un autre type d’arbre.');
            }
            $this->serverError($e, "Erreur lors de l'enregistrement du type d'arbre.");
        }
    }

    public function treeToggle(): never
    {
        $this->guard(true);
        $id = $this->postId('id_type');
        try {
            $row = $this->findTreeRow($id);
            if ($row === null) {
                self::fail(404, 'Type d’arbre introuvable.');
            }
            $newState = (int) $row['actif'] === 1 ? 0 : 1;
            if ($newState === 0 && $this->countOtherActiveTypes($id) === 0) {
                self::fail(409, 'Au moins un type d’arbre doit rester actif.');
            }
            $this->db->prepare('UPDATE tree_type SET actif = :a WHERE id_type = :id')->execute([':a' => $newState, ':id' => $id]);
            self::json(200, ['success' => true, 'message' => $newState === 1 ? 'Type d’arbre activé.' : 'Type d’arbre désactivé.',
                'tree' => $this->treeAdminArray($this->findTreeRow($id))]);
        } catch (PDOException $e) {
            $this->serverError($e, 'Erreur lors du changement d’état.');
        }
    }

    public function treeDelete(): never
    {
        $this->guard(true);
        $id = $this->postId('id_type');
        try {
            $row = $this->findTreeRow($id);
            if ($row === null) {
                self::fail(404, 'Type d’arbre introuvable.');
            }
            if ((int) $row['nb_arbres'] + (int) $row['nb_plantations'] > 0) {
                self::fail(409, 'Ce type est utilisé dans des jardins ou des historiques : désactivez-le plutôt que de le supprimer.');
            }
            if ((int) $row['actif'] === 1 && $this->countOtherActiveTypes($id) === 0) {
                self::fail(409, 'Au moins un type d’arbre doit rester actif.');
            }
            $sold = $this->db->prepare('SELECT 1 FROM shop_item WHERE id_type = ?');
            $sold->execute([$id]);
            if ($sold->fetchColumn() !== false) {
                self::fail(409, 'Cet arbre est lié à la boutique : retirez-le de la vente, sans le supprimer.');
            }
            $this->db->prepare('DELETE FROM tree_type WHERE id_type = :id')->execute([':id' => $id]);
            $this->deleteTreeImage($row['image']);
            self::json(200, ['success' => true, 'message' => 'Type d’arbre supprimé.']);
        } catch (PDOException $e) {
            $this->serverError($e, 'Erreur lors de la suppression.');
        }
    }

    /* ============================ MAPS ============================ */

    private const MAP_SELECT =
        'SELECT g.*, COUNT(m.id_case) AS nb_arbres, COUNT(DISTINCT m.id_user) AS nb_jardiniers
         FROM garden_map g LEFT JOIN `map` m ON m.id_map = g.id_map';

    /** @return array<string,mixed>|null */
    private function findMapRow(int $id): ?array
    {
        $s = $this->db->prepare(self::MAP_SELECT . ' WHERE g.id_map = :id GROUP BY g.id_map');
        $s->execute([':id' => $id]);
        $row = $s->fetch();
        return $row === false ? null : $row;
    }

    /** @return array<string,mixed> */
    private function mapAdminArray(array $row): array
    {
        $map = garden_map::fromArray($row);
        return $this->mapToArray($map) + [
            'is_active' => $map->getIsActive(),
            'nb_arbres' => (int) $row['nb_arbres'],
            'nb_jardiniers' => (int) $row['nb_jardiniers'],
        ];
    }

    public function mapList(): never
    {
        $this->guard(false);
        try {
            $rows = $this->db->query(self::MAP_SELECT . ' GROUP BY g.id_map ORDER BY g.is_active DESC, g.id_map')->fetchAll();
            self::json(200, ['success' => true, 'maps' => array_map(fn (array $r): array => $this->mapAdminArray($r), $rows),
                'themes' => self::THEMES]);
        } catch (PDOException $e) {
            $this->serverError($e, 'Erreur lors du chargement des maps.');
        }
    }

    public function mapSave(): never
    {
        $this->guard(true);

        $id = $this->post('id_map') === '' ? 0 : $this->postId('id_map');
        $nom = $this->post('nom');
        $theme = $this->post('theme');
        $lignes = $this->post('lignes');
        $colonnes = $this->post('colonnes');
        $blockedRaw = $this->post('bloquees');

        $errors = [];
        if (!preg_match('/^.{2,60}$/su', $nom)) {
            $errors[] = 'Le nom doit contenir de 2 à 60 caractères.';
        }
        if (!isset(self::THEMES[$theme])) {
            $errors[] = 'Thème invalide.';
        }
        $range = self::MIN_TAILLE . ' à ' . self::MAX_TAILLE;
        foreach (['lignes' => $lignes, 'colonnes' => $colonnes] as $label => $v) {
            if (!ctype_digit($v) || (int) $v < self::MIN_TAILLE || (int) $v > self::MAX_TAILLE) {
                $errors[] = "Le nombre de $label doit être compris entre $range.";
            }
        }
        if ($errors !== []) {
            self::fail(422, implode(' ', $errors));
        }
        $lignes = (int) $lignes;
        $colonnes = (int) $colonnes;
        $blocked = self::parseBlocked($blockedRaw, $lignes, $colonnes);
        if ($lignes * $colonnes - count($blocked) < self::MIN_CASES_LIBRES) {
            self::fail(422, 'Il faut au moins ' . self::MIN_CASES_LIBRES . ' emplacements libres sur la map.');
        }
        $json = $blocked === [] ? null : json_encode($blocked);

        try {
            if ($id === 0) {
                $this->db->prepare('INSERT INTO garden_map (nom, theme, lignes, colonnes, cases_bloquees) VALUES (:n, :t, :l, :c, :b)')
                    ->execute([':n' => $nom, ':t' => $theme, ':l' => $lignes, ':c' => $colonnes, ':b' => $json]);
                $id = (int) $this->db->lastInsertId();
            } else {
                if ($this->findMapRow($id) === null) {
                    self::fail(404, 'Map introuvable.');
                }
                // l'édition ne doit jamais laisser un arbre hors du terrain ou sur un emplacement bloqué
                $trees = $this->db->prepare('SELECT ligne, colonne FROM `map` WHERE id_map = :id');
                $trees->execute([':id' => $id]);
                foreach ($trees->fetchAll() as $t) {
                    if (!self::positionValid((int) $t['ligne'], (int) $t['colonne'], $lignes, $colonnes, $blocked)) {
                        self::fail(409, 'Des arbres déjà plantés occupent des emplacements que cette modification supprimerait ou bloquerait.');
                    }
                }
                $this->db->prepare('UPDATE garden_map SET nom = :n, theme = :t, lignes = :l, colonnes = :c, cases_bloquees = :b WHERE id_map = :id')
                    ->execute([':n' => $nom, ':t' => $theme, ':l' => $lignes, ':c' => $colonnes, ':b' => $json, ':id' => $id]);
            }
            self::json(200, ['success' => true, 'message' => 'Map enregistrée.', 'map' => $this->mapAdminArray($this->findMapRow($id))]);
        } catch (PDOException $e) {
            $this->serverError($e, "Erreur lors de l'enregistrement de la map.");
        }
    }

    public function mapActivate(): never
    {
        $this->guard(true);
        $id = $this->postId('id_map');
        try {
            if ($this->findMapRow($id) === null) {
                self::fail(404, 'Map introuvable.');
            }
            $this->db->beginTransaction();
            $this->db->exec('UPDATE garden_map SET is_active = 0 WHERE is_active = 1');
            $this->db->prepare('UPDATE garden_map SET is_active = 1 WHERE id_map = :id')->execute([':id' => $id]);
            $this->db->commit();
            self::json(200, ['success' => true, 'message' => 'Cette map est maintenant celle des patients.']);
        } catch (PDOException $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            $this->serverError($e, "Erreur lors de l'activation de la map.");
        }
    }

    public function mapDelete(): never
    {
        $this->guard(true);
        $id = $this->postId('id_map');
        try {
            $row = $this->findMapRow($id);
            if ($row === null) {
                self::fail(404, 'Map introuvable.');
            }
            if ((int) $row['is_active'] === 1) {
                self::fail(409, 'La map active ne peut pas être supprimée : activez d’abord une autre map.');
            }
            $sold = $this->db->prepare('SELECT 1 FROM shop_item WHERE id_map = ?');
            $sold->execute([$id]);
            if ($sold->fetchColumn() !== false) {
                self::fail(409, 'Cette map est liée à la boutique : retirez-la de la vente, sans la supprimer.');
            }
            $this->db->prepare('DELETE FROM garden_map WHERE id_map = :id')->execute([':id' => $id]);
            self::json(200, ['success' => true, 'message' => 'Map supprimée.']);
        } catch (PDOException $e) {
            $this->serverError($e, 'Erreur lors de la suppression de la map.');
        }
    }

    /* ============================ routage ============================ */

    public function handle(string $action): never
    {
        switch ($action) {
            case 'admin_tree_list':    $this->treeList();
            case 'admin_tree_save':    $this->treeSave();
            case 'admin_tree_toggle':  $this->treeToggle();
            case 'admin_tree_delete':  $this->treeDelete();
            case 'admin_map_list':     $this->mapList();
            case 'admin_map_save':     $this->mapSave();
            case 'admin_map_activate': $this->mapActivate();
            case 'admin_map_delete':   $this->mapDelete();
            default:                   self::fail(404, 'Action introuvable.');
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
        (new AdminGardenController())->handle($requestedAction);
    } catch (PDOException $e) {
        error_log($e->getMessage());
        GardenController::fail(500, 'Service indisponible.');
    }
}
