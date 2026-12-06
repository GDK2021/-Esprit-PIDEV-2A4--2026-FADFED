<?php
declare(strict_types=1);

/**
 * Contrôleur des exercices (table exercice) et des séances réalisées (table seance_realisee).
 *
 * Architecture MVC (workshop) :
 *   - Modèles   : model/exercice.php, model/seance_realisee.php, model/categorie.php (aucun SQL)
 *   - Contrôleur : ce fichier. TOUTE la logique : requêtes préparées PDO, validation,
 *                  rôles, CSRF, minuteur de séance.
 *   - Vue       : view/frontOffice/exercices.php (HTML uniquement) + assets/js/exercices.js
 *
 * Actions (paramètre ?action=), réponses JSON :00aza
 *   exercice_list    (GET)  catalogue + catégorie + nombre de séances de l'utilisateur (JOIN)
 *   00exercice_save    (POST) créer / modifier un exercice      [admin ou pro]
 *   exercice_delete  (POST) supprimer un exercice             [admin ou pro auteur]
 *   seance_start     (POST) lancer une séance (démarre le minuteur côté serveur)
 *   seance_status    (GET)  séance en cours + temps restant
 *   seance_finish    (POST) valider la séance : refusée tant que le temps n'est pas écoulé
 *   seance_cancel    (POST) abandonner la séance (rien n'est enregistré)
 *   seance_list      (GET)  historique + statistiques (JOIN seance_realisee / exercice)
 *
 * Toutes exigent un utilisateur connecté ; les POST exigent le jeton CSRF.
 * Le temps du minuteur est calculé à partir de l'heure de début enregistrée en session
 * (jamais à partir d'une valeur envoyée par le navigateur).
 */

require_once __DIR__ . '/userControl.php';
require_once __DIR__ . '/categorieControl.php';
require_once __DIR__ . '/../model/exercice.php';
require_once __DIR__ . '/../model/seance_realisee.php';

class ExerciceController
{
    /** Rôles autorisés à créer des exercices. */
    public const ROLES_AUTEURS = ['admin', 'pro'];
    /** Tolérance (secondes) entre l'horloge serveur et le minuteur du navigateur. */
    private const TOLERANCE_SECONDES = 1;
    /** Au-delà de la durée de l'exercice, on ne compte pas plus d'une minute de plus. */
    private const MARGE_DUREE_REELLE = 60;
    /** Valeurs autorisées et limites des formulaires. */
    private const NIVEAUX = ['debutant', 'intermediaire', 'avance'];
    private const DUREE_MIN = 1;
    private const DUREE_MAX = 60;
    private const RESSENTIS = ['tres_bien', 'bien', 'neutre', 'pas_bien'];
    private const STRESS_MIN = 1;
    private const STRESS_MAX = 10;

    private PDO $db;
    private CategorieController $categories;

    public function __construct()
    {
        $this->db = getPDO();
        $this->categories = new CategorieController();
    }

    // =====================================================================
    // RÔLES
    // =====================================================================

    public static function peutCreer(string $role): bool
    {
        return in_array($role, self::ROLES_AUTEURS, true);
    }

    private function peutGerer(array $user, ?int $idAuteur): bool
    {
        return $user['role'] === 'admin'
            || ($user['role'] === 'pro' && $idAuteur !== null && $idAuteur === $user['id']);
    }

    // =====================================================================
    // EXERCICES
    // =====================================================================

    /**
     * Catalogue. Jointures : catégorie (categorie), auteur (user) + nombre de séances de l'utilisateur (seance_realisee).
     * Un patient ne voit que les exercices actifs ; un pro voit aussi ses exercices désactivés ;
     * un admin voit tout.
     *
     * @return list<array<string,mixed>>
     */
    public function listExercices(array $user, string $categorie = '', string $niveau = ''): array
    {
        $where = [];
        $params = [':uid' => $user['id']];

        if ($user['role'] === 'pro') {
            $where[] = '(e.est_actif = 1 OR e.id_auteur = :pro)';
            $params[':pro'] = $user['id'];
        } elseif ($user['role'] !== 'admin') {
            $where[] = 'e.est_actif = 1';
        }
        if (ctype_digit($categorie) && (int) $categorie > 0) {
            $where[] = 'e.id_categorie = :categorie';
            $params[':categorie'] = (int) $categorie;
        }
        if ($niveau !== '' && in_array($niveau, self::NIVEAUX, true)) {
            $where[] = 'e.niveau = :niveau';
            $params[':niveau'] = $niveau;
        }

        $sql = 'SELECT e.*, c.nom_categorie, u.pseudo AS auteur_pseudo, COUNT(s.id_seance) AS nb_seances
                FROM exercice e
                INNER JOIN categorie c ON c.id_categorie = e.id_categorie
                LEFT JOIN user u ON u.id_user = e.id_auteur
                LEFT JOIN seance_realisee s ON s.id_exercice = e.id_exercice AND s.id_user = :uid'
            . ($where === [] ? '' : ' WHERE ' . implode(' AND ', $where))
            . ' GROUP BY e.id_exercice, c.nom_categorie, u.pseudo
                ORDER BY e.est_actif DESC, e.titre_exercice ASC';

        $statement = $this->db->prepare($sql);
        $statement->execute($params);

        return array_map(function (array $row) use ($user): array {
            $model = exercice::fromArray($row);
            return $this->exerciceVersTableau($model) + [
                'nom_categorie' => $row['nom_categorie'],
                'auteur' => $row['auteur_pseudo'],
                'nb_seances' => (int) $row['nb_seances'],
                'peut_gerer' => $this->peutGerer($user, $model->getIdAuteur()),
            ];
        }, $statement->fetchAll());
    }

    public function findExercice(int $id): ?exercice
    {
        $statement = $this->db->prepare('SELECT * FROM exercice WHERE id_exercice = :id LIMIT 1');
        $statement->execute([':id' => $id]);
        $row = $statement->fetch();
        return $row ? exercice::fromArray($row) : null;
    }

    /**
     * Validation côté serveur d'un formulaire d'exercice.
     * @return array{0: list<string>, 1: exercice}
     */
    private function validerExercice(array $post): array
    {
        $errors = [];
        $text = static fn(string $key): string => is_string($post[$key] ?? null) ? trim($post[$key]) : '';

        $titre = $text('titre_exercice');
        $categorie = $text('id_categorie');
        $niveau = $text('niveau');
        $duree = $text('duree_minutes');
        $description = $text('description');
        $etapes = $text('etapes');
        $audio = $text('url_audio');

        if (!preg_match('/^.{3,100}$/su', $titre)) {
            $errors[] = 'Le titre doit contenir entre 3 et 100 caractères.';
        }
        if (!ctype_digit($categorie) || (int) $categorie < 1) {
            $errors[] = 'Choisissez une catégorie.';
        } elseif ($this->categories->findCategorie((int) $categorie) === null) {
            $errors[] = "Cette catégorie n'existe pas.";
        }
        if (!in_array($niveau, self::NIVEAUX, true)) {
            $errors[] = 'Niveau invalide.';
        }
        if (!ctype_digit($duree) || (int) $duree < self::DUREE_MIN || (int) $duree > self::DUREE_MAX) {
            $errors[] = 'La durée doit être comprise entre ' . self::DUREE_MIN . ' et ' . self::DUREE_MAX . ' minutes.';
        }
        if (!preg_match('/^.{10,1000}$/su', $description)) {
            $errors[] = 'La description doit contenir entre 10 et 1000 caractères.';
        }
        if (!preg_match('/^.{0,2000}$/su', $etapes)) {
            $errors[] = 'Les étapes ne doivent pas dépasser 2000 caractères.';
        }
        if ($audio !== '') {
            $scheme = strtolower((string) parse_url($audio, PHP_URL_SCHEME));
            if (strlen($audio) > 255
                || filter_var($audio, FILTER_VALIDATE_URL) === false
                || !in_array($scheme, ['http', 'https'], true)) {
                $errors[] = "Le lien audio doit être une adresse http(s) valide (255 caractères maximum).";
            }
        }

        $model = new exercice();
        $model->setTitreExercice($titre);
        $model->setIdCategorie(ctype_digit($categorie) ? (int) $categorie : 0);
        $model->setNiveau($niveau);
        $model->setDureeMinutes((int) $duree);
        $model->setDescription($description);
        $model->setEtapes($etapes);
        $model->setUrlAudio($audio === '' ? null : $audio);
        $model->setEstActif(($post['est_actif'] ?? '') === '1');

        return [$errors, $model];
    }

    /** Crée (pas d'id) ou modifie (id) un exercice. */
    public function saveExercice(array $user, array $post): array
    {
        if (!self::peutCreer($user['role'])) {
            return $this->fail(403, 'Seuls les administrateurs et les professionnels peuvent gérer les exercices.');
        }

        [$errors, $model] = $this->validerExercice($post);
        if ($errors !== []) {
            return $this->fail(422, implode(' ', $errors));
        }

        $rawId = is_string($post['id_exercice'] ?? null) ? trim($post['id_exercice']) : '';
        if ($rawId === '') {
            $statement = $this->db->prepare(
                'INSERT INTO exercice (titre_exercice, id_categorie, niveau, duree_minutes, description, etapes, url_audio, est_actif, id_auteur)
                 VALUES (:titre, :categorie, :niveau, :duree, :description, :etapes, :audio, :actif, :auteur)'
            );
            $statement->execute([
                ':titre' => $model->getTitreExercice(),
                ':categorie' => $model->getIdCategorie(),
                ':niveau' => $model->getNiveau(),
                ':duree' => $model->getDureeMinutes(),
                ':description' => $model->getDescription(),
                ':etapes' => $model->getEtapes() === '' ? null : $model->getEtapes(),
                ':audio' => $model->getUrlAudio(),
                ':actif' => $model->getEstActif() ? 1 : 0,
                ':auteur' => $user['id'],
            ]);
            return $this->ok(201, 'Exercice créé.');
        }

        if (!ctype_digit($rawId) || (int) $rawId < 1) {
            return $this->fail(422, 'Exercice invalide.');
        }
        $existant = $this->findExercice((int) $rawId);
        if ($existant === null) {
            return $this->fail(404, 'Exercice introuvable.');
        }
        if (!$this->peutGerer($user, $existant->getIdAuteur())) {
            return $this->fail(403, 'Vous ne pouvez modifier que vos propres exercices.');
        }

        $statement = $this->db->prepare(
            'UPDATE exercice SET titre_exercice = :titre, id_categorie = :categorie, niveau = :niveau,
                    duree_minutes = :duree, description = :description, etapes = :etapes,
                    url_audio = :audio, est_actif = :actif
             WHERE id_exercice = :id'
        );
        $statement->execute([
            ':titre' => $model->getTitreExercice(),
            ':categorie' => $model->getIdCategorie(),
            ':niveau' => $model->getNiveau(),
            ':duree' => $model->getDureeMinutes(),
            ':description' => $model->getDescription(),
            ':etapes' => $model->getEtapes() === '' ? null : $model->getEtapes(),
            ':audio' => $model->getUrlAudio(),
            ':actif' => $model->getEstActif() ? 1 : 0,
            ':id' => (int) $rawId,
        ]);
        return $this->ok(200, 'Exercice mis à jour.');
    }

    public function deleteExercice(array $user, string $rawId): array
    {
        if (!ctype_digit($rawId) || (int) $rawId < 1) {
            return $this->fail(422, 'Exercice invalide.');
        }
        $existant = $this->findExercice((int) $rawId);
        if ($existant === null) {
            return $this->fail(404, 'Exercice introuvable.');
        }
        if (!$this->peutGerer($user, $existant->getIdAuteur())) {
            return $this->fail(403, 'Vous ne pouvez supprimer que vos propres exercices.');
        }

        // On ne supprime pas l'historique des autres utilisateurs : on propose de désactiver.
        $count = $this->db->prepare('SELECT COUNT(*) FROM seance_realisee WHERE id_exercice = :id');
        $count->execute([':id' => $existant->getIdExercice()]);
        $nb = (int) $count->fetchColumn();
        if ($nb > 0) {
            return $this->fail(409, "Cet exercice a déjà été réalisé {$nb} fois : désactivez-le plutôt que de le supprimer.");
        }

        $statement = $this->db->prepare('DELETE FROM exercice WHERE id_exercice = :id');
        $statement->execute([':id' => $existant->getIdExercice()]);
        return $this->ok(200, 'Exercice supprimé.');
    }

    // =====================================================================
    // SÉANCES (minuteur)
    // =====================================================================

    /** Lance une séance : l'heure de début est enregistrée côté serveur. */
    public function startSeance(array $user, array $post): array
    {
        $idRaw = is_string($post['id_exercice'] ?? null) ? trim($post['id_exercice']) : '';
        $avantRaw = is_string($post['stress_avant'] ?? null) ? trim($post['stress_avant']) : '';

        if (!ctype_digit($idRaw) || (int) $idRaw < 1) {
            return $this->fail(422, 'Exercice invalide.');
        }
        if (!$this->stressValide($avantRaw)) {
            return $this->fail(422, 'Indiquez votre niveau de stress avant la séance (1 à 10).');
        }

        $exercice = $this->findExercice((int) $idRaw);
        if ($exercice === null || !$exercice->getEstActif()) {
            return $this->fail(404, 'Exercice introuvable ou désactivé.');
        }

        start_app_session();
        $_SESSION['seance_en_cours'] = [
            'user_id' => $user['id'],
            'id_exercice' => $exercice->getIdExercice(),
            'started_at' => time(),
            'duree_secondes' => $exercice->getDureeMinutes() * 60,
            'stress_avant' => (int) $avantRaw,
        ];

        return $this->ok(201, 'Séance lancée.') + $this->etatSeance($exercice);
    }

    /** Séance en cours (permet de reprendre le minuteur après un rechargement de page). */
    public function statusSeance(array $user): array
    {
        $seance = $this->seanceEnCours($user);
        if ($seance === null) {
            return $this->ok(200, '') + ['en_cours' => false];
        }
        $exercice = $this->findExercice($seance['id_exercice']);
        if ($exercice === null) {
            $this->viderSeance();
            return $this->ok(200, '') + ['en_cours' => false];
        }
        return $this->ok(200, '') + $this->etatSeance($exercice);
    }

    /** Valide la séance : refusée tant que le minuteur n'est pas arrivé à zéro. */
    public function finishSeance(array $user, array $post): array
    {
        $seance = $this->seanceEnCours($user);
        if ($seance === null) {
            return $this->fail(409, "Aucune séance en cours. Lancez un exercice d'abord.");
        }

        $reste = $this->tempsRestant($seance);
        if ($reste > self::TOLERANCE_SECONDES) {
            return $this->fail(409, 'Le temps n’est pas écoulé : la série se termine quand le minuteur arrive à zéro.')
                + ['restant' => $reste];
        }

        $apresRaw = is_string($post['stress_apres'] ?? null) ? trim($post['stress_apres']) : '';
        $ressenti = is_string($post['ressenti'] ?? null) ? trim($post['ressenti']) : '';
        $commentaire = is_string($post['commentaire'] ?? null) ? trim($post['commentaire']) : '';

        $errors = [];
        if (!$this->stressValide($apresRaw)) {
            $errors[] = 'Indiquez votre niveau de stress après la séance (1 à 10).';
        }
        if (!in_array($ressenti, self::RESSENTIS, true)) {
            $errors[] = 'Choisissez comment vous vous sentez.';
        }
        if (!preg_match('/^.{0,500}$/su', $commentaire)) {
            $errors[] = 'Le commentaire ne doit pas dépasser 500 caractères.';
        }
        if ($errors !== []) {
            return $this->fail(422, implode(' ', $errors));
        }

        // Durée réelle = temps écoulé depuis le début, plafonné pour ne pas compter l'attente devant le formulaire.
        $ecoule = min(time() - $seance['started_at'], $seance['duree_secondes'] + self::MARGE_DUREE_REELLE);

        $model = new seance_realisee();
        $model->setDureeReelleMinutes(max(1, (int) round($ecoule / 60)));
        $model->setStressAvant($seance['stress_avant']);
        $model->setStressApres((int) $apresRaw);
        $model->setRessenti($ressenti);
        $model->setCommentaire($commentaire === '' ? null : $commentaire);
        $model->setIdExercice($seance['id_exercice']);
        $model->setIdUser($user['id']);

        $statement = $this->db->prepare(
            'INSERT INTO seance_realisee
                (date_seance, duree_reelle_minutes, stress_avant, stress_apres, ressenti, commentaire, id_exercice, id_user)
             VALUES (CURDATE(), :duree, :avant, :apres, :ressenti, :commentaire, :exercice, :user)'
        );
        $statement->execute([
            ':duree' => $model->getDureeReelleMinutes(),
            ':avant' => $model->getStressAvant(),
            ':apres' => $model->getStressApres(),
            ':ressenti' => $model->getRessenti(),
            ':commentaire' => $model->getCommentaire(),
            ':exercice' => $model->getIdExercice(),
            ':user' => $model->getIdUser(),
        ]);
        $this->viderSeance();

        return $this->ok(201, 'Bravo, séance enregistrée !') + [
            'stress_avant' => $model->getStressAvant(),
            'stress_apres' => $model->getStressApres(),
        ];
    }

    /** Abandon : aucune séance n'est enregistrée. */
    public function cancelSeance(): array
    {
        $this->viderSeance();
        return $this->ok(200, 'Séance abandonnée, rien n’a été enregistré.');
    }

    /**
     * Historique (JOIN seance_realisee ⋈ exercice) + statistiques de l'utilisateur.
     * @return array<string,mixed>
     */
    public function listSeances(array $user): array
    {
        $statement = $this->db->prepare(
            'SELECT s.*, e.titre_exercice, c.nom_categorie
             FROM seance_realisee s
             INNER JOIN exercice e ON e.id_exercice = s.id_exercice
             INNER JOIN categorie c ON c.id_categorie = e.id_categorie
             WHERE s.id_user = :uid
             ORDER BY s.date_seance DESC, s.id_seance DESC
             LIMIT 50'
        );
        $statement->execute([':uid' => $user['id']]);
        $seances = array_map(function (array $row): array {
            return $this->seanceVersTableau(seance_realisee::fromArray($row)) + [
                'titre_exercice' => $row['titre_exercice'],
                'nom_categorie' => $row['nom_categorie'],
            ];
        }, $statement->fetchAll());

        $stats = $this->db->prepare(
            'SELECT COUNT(*) AS nb, COALESCE(SUM(duree_reelle_minutes), 0) AS minutes,
                    AVG(CAST(stress_avant AS SIGNED) - CAST(stress_apres AS SIGNED)) AS baisse
             FROM seance_realisee WHERE id_user = :uid'
        );
        $stats->execute([':uid' => $user['id']]);
        $row = $stats->fetch();

        return $this->ok(200, '') + [
            'seances' => $seances,
            'stats' => [
                'nb_seances' => (int) $row['nb'],
                'minutes_total' => (int) $row['minutes'],
                'baisse_stress_moyenne' => $row['baisse'] === null ? null : round((float) $row['baisse'], 1),
            ],
        ];
    }

    // =====================================================================
    // OUTILS INTERNES
    // =====================================================================

    private function stressValide(string $value): bool
    {
        return ctype_digit($value)
            && (int) $value >= self::STRESS_MIN
            && (int) $value <= self::STRESS_MAX;
    }

    /** @return array{id_exercice:int, started_at:int, duree_secondes:int, stress_avant:int}|null */
    private function seanceEnCours(array $user): ?array
    {
        start_app_session();
        $seance = $_SESSION['seance_en_cours'] ?? null;
        if (!is_array($seance)
            || ($seance['user_id'] ?? null) !== $user['id']
            || !isset($seance['id_exercice'], $seance['started_at'], $seance['duree_secondes'], $seance['stress_avant'])) {
            return null;
        }
        return [
            'id_exercice' => (int) $seance['id_exercice'],
            'started_at' => (int) $seance['started_at'],
            'duree_secondes' => (int) $seance['duree_secondes'],
            'stress_avant' => (int) $seance['stress_avant'],
        ];
    }

    private function viderSeance(): void
    {
        start_app_session();
        unset($_SESSION['seance_en_cours']);
    }

    private function tempsRestant(array $seance): int
    {
        return max(0, $seance['started_at'] + $seance['duree_secondes'] - time());
    }

    /** @return array<string,mixed> */
    private function etatSeance(exercice $exercice): array
    {
        $seance = $_SESSION['seance_en_cours'];
        return [
            'en_cours' => true,
            'exercice' => $this->exerciceVersTableau($exercice),
            'duree_secondes' => (int) $seance['duree_secondes'],
            'restant' => $this->tempsRestant($seance),
            'stress_avant' => (int) $seance['stress_avant'],
        ];
    }

    /** Représentation d'un exercice envoyée au navigateur (JSON) : les étapes sont découpées ligne par ligne. */
    private function exerciceVersTableau(exercice $exercice): array
    {
        $etapes = [];
        foreach (preg_split('/\R/u', $exercice->getEtapes()) ?: [] as $ligne) {
            if (trim($ligne) !== '') {
                $etapes[] = trim($ligne);
            }
        }

        return [
            'id_exercice' => $exercice->getIdExercice(),
            'titre_exercice' => $exercice->getTitreExercice(),
            'id_categorie' => $exercice->getIdCategorie(),
            'niveau' => $exercice->getNiveau(),
            'duree_minutes' => $exercice->getDureeMinutes(),
            'description' => $exercice->getDescription(),
            'etapes' => $etapes,
            'url_audio' => $exercice->getUrlAudio(),
            'est_actif' => $exercice->getEstActif(),
            'id_auteur' => $exercice->getIdAuteur(),
        ];
    }

    /** Représentation d'une séance envoyée au navigateur (JSON). */
    private function seanceVersTableau(seance_realisee $seance): array
    {
        return [
            'id_seance' => $seance->getIdSeance(),
            'date_seance' => $seance->getDateSeance(),
            'duree_reelle_minutes' => $seance->getDureeReelleMinutes(),
            'stress_avant' => $seance->getStressAvant(),
            'stress_apres' => $seance->getStressApres(),
            'ressenti' => $seance->getRessenti(),
            'commentaire' => $seance->getCommentaire(),
            'id_exercice' => $seance->getIdExercice(),
        ];
    }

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

function exerciceRespond(array $result): void
{
    $status = (int) $result['status'];
    unset($result['status']);
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    echo json_encode($result, JSON_UNESCAPED_UNICODE);
    exit;
}

function exerciceFail(int $status, string $message): void
{
    exerciceRespond(['status' => $status, 'success' => false, 'message' => $message]);
}

function dispatchExerciceControl(): void
{
    $user = current_authenticated_user();
    if ($user === null) {
        exerciceFail(401, 'Connectez-vous pour accéder aux exercices.');
    }

    $action = $_GET['action'] ?? '';
    if (!is_string($action)) {
        exerciceFail(400, 'Action invalide.');
    }

    $postActions = ['exercice_save', 'exercice_delete', 'seance_start', 'seance_finish', 'seance_cancel'];
    if (in_array($action, $postActions, true)) {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            exerciceFail(405, 'Méthode non autorisée.');
        }
        if (!app_csrf_token_is_valid($_POST['csrf_token'] ?? null)) {
            exerciceFail(403, 'Votre session a expiré. Rechargez la page.');
        }
    }

    $controller = new ExerciceController();
    try {
        switch ($action) {
            case 'exercice_list':
                $categorie = is_string($_GET['categorie'] ?? null) ? $_GET['categorie'] : '';
                $niveau = is_string($_GET['niveau'] ?? null) ? $_GET['niveau'] : '';
                exerciceRespond([
                    'status' => 200,
                    'success' => true,
                    'peut_creer' => ExerciceController::peutCreer($user['role']),
                    'exercices' => $controller->listExercices($user, $categorie, $niveau),
                ]);
            case 'exercice_save':
                exerciceRespond($controller->saveExercice($user, $_POST));
            case 'exercice_delete':
                exerciceRespond($controller->deleteExercice($user, is_string($_POST['id_exercice'] ?? null) ? trim($_POST['id_exercice']) : ''));
            case 'seance_start':
                exerciceRespond($controller->startSeance($user, $_POST));
            case 'seance_status':
                exerciceRespond($controller->statusSeance($user));
            case 'seance_finish':
                exerciceRespond($controller->finishSeance($user, $_POST));
            case 'seance_cancel':
                exerciceRespond($controller->cancelSeance());
            case 'seance_list':
                exerciceRespond($controller->listSeances($user));
            default:
                exerciceFail(404, 'Action introuvable.');
        }
    } catch (PDOException $e) {
        error_log($e->getMessage());
        exerciceFail(500, DEBUG ? 'Erreur serveur [' . $e->getMessage() . ']' : 'Erreur serveur, réessayez plus tard.');
    }
}

$requestedScript = realpath($_SERVER['SCRIPT_FILENAME'] ?? '');
if ($requestedScript !== false && $requestedScript === __FILE__) {
    dispatchExerciceControl();
}
