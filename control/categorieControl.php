<?php
declare(strict_types=1);

/**
 * Contrôleur des catégories d'exercices (table categorie).
 *
 * Architecture MVC (workshop) :
 *   - Modèle    : model/categorie.php (aucun SQL)
 *   - Contrôleur : ce fichier. TOUTE la logique : requêtes préparées PDO, validation,
 *                  rôles, CSRF, règles métier.
 *   - Vues      : view/BackOffice/exercices.php (gestion) + view/frontOffice/exercices.php (filtre)
 *
 * Actions (paramètre ?action=), réponses JSON :
 *   categorie_list    (GET)  liste + nombre d'exercices de chaque catégorie (JOIN)   [tout utilisateur connecté]
 *   categorie_save    (POST) créer / modifier une catégorie                           [admin]
 *   categorie_delete  (POST) supprimer une catégorie                                  [admin]
 *
 * Règles métier :
 *   1. le nom d'une catégorie est unique ;
 *   2. une catégorie qui contient encore des exercices ne peut pas être supprimée ;
 *   3. seul un administrateur crée, modifie ou supprime une catégorie.
 */

require_once __DIR__ . '/userControl.php';
require_once __DIR__ . '/../model/categorie.php';

class CategorieController
{
    private const NOM_MIN = 3;
    private const NOM_MAX = 50;
    private const DESCRIPTION_MIN = 10;
    private const DESCRIPTION_MAX = 255;

    private PDO $db;

    public function __construct()
    {
        $this->db = getPDO();
    }

    // =====================================================================
    // LECTURE
    // =====================================================================

    /**
     * Jointure categorie LEFT JOIN exercice : une ligne par catégorie, même vide.
     *
     * @return list<array<string,mixed>>
     */
    public function listCategories(): array
    {
        $statement = $this->db->query(
            'SELECT c.*, COUNT(e.id_exercice) AS nb_exercices
             FROM categorie c
             LEFT JOIN exercice e ON e.id_categorie = c.id_categorie
             GROUP BY c.id_categorie, c.nom_categorie, c.description
             ORDER BY c.nom_categorie ASC'
        );

        return array_map(function (array $row): array {
            return $this->versTableau(categorie::fromArray($row)) + ['nb_exercices' => (int) $row['nb_exercices']];
        }, $statement->fetchAll());
    }

    /** Représentation envoyée au navigateur (JSON). */
    private function versTableau(categorie $categorie): array
    {
        return [
            'id_categorie' => $categorie->getIdCategorie(),
            'nom_categorie' => $categorie->getNomCategorie(),
            'description' => $categorie->getDescription(),
        ];
    }

    public function findCategorie(int $id): ?categorie
    {
        $statement = $this->db->prepare('SELECT * FROM categorie WHERE id_categorie = :id LIMIT 1');
        $statement->execute([':id' => $id]);
        $row = $statement->fetch();
        return $row ? categorie::fromArray($row) : null;
    }

    /** Vrai si une AUTRE catégorie porte déjà ce nom (sans tenir compte des majuscules). */
    private function nomDejaPris(string $nom, int $idIgnore): bool
    {
        $statement = $this->db->prepare(
            'SELECT COUNT(*) FROM categorie WHERE nom_categorie = :nom AND id_categorie <> :id'
        );
        $statement->execute([':nom' => $nom, ':id' => $idIgnore]);
        return (int) $statement->fetchColumn() > 0;
    }

    // =====================================================================
    // ÉCRITURE
    // =====================================================================

    /**
     * Validation côté serveur du formulaire de catégorie.
     * @return array{0: list<string>, 1: categorie}
     */
    private function validerCategorie(array $post): array
    {
        $errors = [];
        $text = static fn(string $key): string => is_string($post[$key] ?? null) ? trim($post[$key]) : '';

        $nom = $text('nom_categorie');
        $description = $text('description');

        if (!preg_match('/^.{' . self::NOM_MIN . ',' . self::NOM_MAX . '}$/su', $nom)) {
            $errors[] = 'Le nom doit contenir entre ' . self::NOM_MIN . ' et ' . self::NOM_MAX . ' caractères.';
        } elseif (!preg_match('/^[a-zA-ZÀ-ÿ\' -]+$/u', $nom)) {
            $errors[] = 'Le nom ne peut contenir que des lettres, espaces, apostrophes et tirets.';
        }
        if (!preg_match('/^.{' . self::DESCRIPTION_MIN . ',' . self::DESCRIPTION_MAX . '}$/su', $description)) {
            $errors[] = 'La description doit contenir entre ' . self::DESCRIPTION_MIN . ' et ' . self::DESCRIPTION_MAX . ' caractères.';
        }

        $model = new categorie();
        $model->setNomCategorie($nom);
        $model->setDescription($description);

        return [$errors, $model];
    }

    /** Crée (pas d'id) ou modifie (id) une catégorie. */
    public function saveCategorie(array $user, array $post): array
    {
        if ($user['role'] !== 'admin') {
            return $this->fail(403, 'Seuls les administrateurs peuvent gérer les catégories.');
        }

        [$errors, $model] = $this->validerCategorie($post);
        if ($errors !== []) {
            return $this->fail(422, implode(' ', $errors));
        }

        $rawId = is_string($post['id_categorie'] ?? null) ? trim($post['id_categorie']) : '';
        $id = 0;
        if ($rawId !== '') {
            if (!ctype_digit($rawId) || (int) $rawId < 1) {
                return $this->fail(422, 'Catégorie invalide.');
            }
            $id = (int) $rawId;
            if ($this->findCategorie($id) === null) {
                return $this->fail(404, 'Catégorie introuvable.');
            }
        }

        if ($this->nomDejaPris($model->getNomCategorie(), $id)) {
            return $this->fail(409, 'Une catégorie portant ce nom existe déjà.');
        }

        if ($id === 0) {
            $statement = $this->db->prepare(
                'INSERT INTO categorie (nom_categorie, description) VALUES (:nom, :description)'
            );
            $statement->execute([
                ':nom' => $model->getNomCategorie(),
                ':description' => $model->getDescription(),
            ]);
            return $this->ok(201, 'Catégorie créée.');
        }

        $statement = $this->db->prepare(
            'UPDATE categorie SET nom_categorie = :nom, description = :description WHERE id_categorie = :id'
        );
        $statement->execute([
            ':nom' => $model->getNomCategorie(),
            ':description' => $model->getDescription(),
            ':id' => $id,
        ]);
        return $this->ok(200, 'Catégorie mise à jour.');
    }

    public function deleteCategorie(array $user, string $rawId): array
    {
        if ($user['role'] !== 'admin') {
            return $this->fail(403, 'Seuls les administrateurs peuvent gérer les catégories.');
        }
        if (!ctype_digit($rawId) || (int) $rawId < 1) {
            return $this->fail(422, 'Catégorie invalide.');
        }
        $existante = $this->findCategorie((int) $rawId);
        if ($existante === null) {
            return $this->fail(404, 'Catégorie introuvable.');
        }

        // Règle métier : on ne supprime pas une catégorie qui contient encore des exercices.
        $count = $this->db->prepare('SELECT COUNT(*) FROM exercice WHERE id_categorie = :id');
        $count->execute([':id' => $existante->getIdCategorie()]);
        $nb = (int) $count->fetchColumn();
        if ($nb > 0) {
            return $this->fail(409, $nb > 1
                ? "Cette catégorie contient {$nb} exercices : changez leur catégorie ou supprimez-les d’abord."
                : 'Cette catégorie contient 1 exercice : changez sa catégorie ou supprimez-le d’abord.');
        }

        $statement = $this->db->prepare('DELETE FROM categorie WHERE id_categorie = :id');
        $statement->execute([':id' => $existante->getIdCategorie()]);
        return $this->ok(200, 'Catégorie supprimée.');
    }

    // =====================================================================
    // OUTILS INTERNES
    // =====================================================================

    private function ok(int $status, string $message): array
    {
        return ['status' => $status, 'success' => true, 'message' => $message];
    }

    private function fail(int $status, string $message): array
    {
        return ['status' => $status, 'success' => false, 'message' => $message];
    }
}

/* ------------------------------ Point d'entrée HTTP ------------------------------ */

function categorieRespond(array $result): void
{
    $status = (int) $result['status'];
    unset($result['status']);
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    echo json_encode($result, JSON_UNESCAPED_UNICODE);
    exit;
}

function categorieFail(int $status, string $message): void
{
    categorieRespond(['status' => $status, 'success' => false, 'message' => $message]);
}

function dispatchCategorieControl(): void
{
    $user = current_authenticated_user();
    if ($user === null) {
        categorieFail(401, 'Connectez-vous pour accéder aux catégories.');
    }

    $action = $_GET['action'] ?? '';
    if (!is_string($action)) {
        categorieFail(400, 'Action invalide.');
    }

    $postActions = ['categorie_save', 'categorie_delete'];
    if (in_array($action, $postActions, true)) {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            categorieFail(405, 'Méthode non autorisée.');
        }
        if (!app_csrf_token_is_valid($_POST['csrf_token'] ?? null)) {
            categorieFail(403, 'Votre session a expiré. Rechargez la page.');
        }
    }

    $controller = new CategorieController();
    try {
        switch ($action) {
            case 'categorie_list':
                categorieRespond([
                    'status' => 200,
                    'success' => true,
                    'peut_gerer' => $user['role'] === 'admin',
                    'categories' => $controller->listCategories(),
                ]);
            case 'categorie_save':
                categorieRespond($controller->saveCategorie($user, $_POST));
            case 'categorie_delete':
                categorieRespond($controller->deleteCategorie($user, is_string($_POST['id_categorie'] ?? null) ? trim($_POST['id_categorie']) : ''));
            default:
                categorieFail(404, 'Action introuvable.');
        }
    } catch (PDOException $e) {
        error_log($e->getMessage());
        categorieFail(500, DEBUG ? 'Erreur serveur [' . $e->getMessage() . ']' : 'Erreur serveur, réessayez plus tard.');
    }
}

$requestedScript = realpath($_SERVER['SCRIPT_FILENAME'] ?? '');
if ($requestedScript !== false && $requestedScript === __FILE__) {
    dispatchCategorieControl();
}
