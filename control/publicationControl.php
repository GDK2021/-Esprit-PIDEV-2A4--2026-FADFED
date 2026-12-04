<?php
declare(strict_types=1);

require_once __DIR__ . '/userControl.php';
require_once __DIR__ . '/../model/publication.php';
require_once __DIR__ . '/../model/commentaire.php';




class PublicationC
{
    public function addPublication(publication $publication): bool
    {
        try {
            $query = getPDO()->prepare(
                'INSERT INTO publication (id_user, titre, contenu, categorie, signale)
                 VALUES (:id_user, :titre, :contenu, :categorie, :signale)'
            );
            return $query->execute([
                ':id_user' => $publication->id_user,
                ':titre'   => $publication->titre,
                ':contenu' => $publication->contenu,
                ':categorie' => $publication->categorie,
                ':signale' => $publication->signale,
            ]);
        } catch (PDOException $e) {
            error_log('addPublication : ' . $e->getMessage());
            return false;
        }
    }

    public function getPublication(int $id): ?array
    {
        try {
            $query = getPDO()->prepare('SELECT * FROM publication WHERE id_publication = :id');
            $query->execute([':id' => $id]);
            $publication = $query->fetch(PDO::FETCH_ASSOC);
            return $publication ?: null;
        } catch (PDOException $e) {
            error_log('getPublication : ' . $e->getMessage());
            return null;
        }
    }

    public function updatePublication(publication $publication): bool
    {
        try {
            $query = getPDO()->prepare(
                'UPDATE publication
                 SET titre = :titre, contenu = :contenu, categorie = :categorie, signale = :signale, date_modification = NOW()
                 WHERE id_publication = :id'
            );
            return $query->execute([
                ':titre'   => $publication->titre,
                ':contenu' => $publication->contenu,
                ':categorie' => $publication->categorie,
                ':signale' => $publication->signale,
                ':id'      => $publication->id_publication,
            ]);
        } catch (PDOException $e) {
            error_log('updatePublication : ' . $e->getMessage());
            return false;
        }
    }

    // Les commentaires de la publication sont supprimés automatiquement (ON DELETE CASCADE)
    public function deletePublication(int $id): bool
    {
        try {
            $query = getPDO()->prepare('DELETE FROM publication WHERE id_publication = :id');
            return $query->execute([':id' => $id]);
        } catch (PDOException $e) {
            error_log('deletePublication : ' . $e->getMessage());
            return false;
        }
    }

    // Épingler / désépingler (bascule 0 <-> 1)
    public function togglePinPublication(int $id): bool
    {
        try {
            $query = getPDO()->prepare('UPDATE publication SET epingle = 1 - epingle WHERE id_publication = :id');
            return $query->execute([':id' => $id]);
        } catch (PDOException $e) {
            error_log('togglePinPublication : ' . $e->getMessage());
            return false;
        }
    }

    // L'admin garde la publication : elle n'est plus « à vérifier », les mots redeviennent visibles
    public function setSignale(int $id, int $signale): bool
    {
        try {
            $query = getPDO()->prepare('UPDATE publication SET signale = :signale WHERE id_publication = :id');
            return $query->execute([':signale' => $signale, ':id' => $id]);
        } catch (PDOException $e) {
            error_log('setSignale : ' . $e->getMessage());
            return false;
        }
    }

    // INNER JOIN : publications en attente de modération (texte original, non masqué)
    public function displaySignalees(): array
    {
        try {
            $query = getPDO()->prepare(
                'SELECT p.id_publication, p.id_user, p.titre, p.contenu, p.date_publication, p.date_modification,
                        u.nom, u.prenom, u.role
                 FROM publication p
                 INNER JOIN user u ON p.id_user = u.id_user
                 WHERE p.signale = 1
                 ORDER BY p.date_publication ASC'
            );
            $query->execute();
            return $query->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log('displaySignalees : ' . $e->getMessage());
            return [];
        }
    }

    // toutes les publications, même celles qui n'ont encore aucun commentaire

    public function displayPublicationsRJ(): array
    {
        try {
            $query = getPDO()->prepare(
                'SELECT p.id_publication, p.id_user, p.titre, p.contenu, p.categorie,
                        p.date_publication, p.date_modification, p.epingle, p.signale,
                        u.nom, u.prenom, u.role, u.photo_profil,
                        COUNT(c.id_commentaire) AS nb_commentaires
                 FROM commentaire c
                 RIGHT JOIN publication p ON c.id_publication = p.id_publication
                 INNER JOIN user u ON p.id_user = u.id_user
                 GROUP BY p.id_publication, p.id_user, p.titre, p.contenu, p.categorie,
                          p.date_publication, p.date_modification, p.epingle, p.signale,
                          u.nom, u.prenom, u.role, u.photo_profil
                 ORDER BY p.epingle DESC, p.date_publication DESC'
            );
            $query->execute();
            return $query->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log('displayPublicationsRJ : ' . $e->getMessage());
            return [];
        }
    }

    // Statistiques pour le back-office (admin)
    public function statistiques(): array
    {
        try {
            $pdo = getPDO();

            // totaux simples
            $nbPublications = (int) $pdo->query('SELECT COUNT(*) FROM publication')->fetchColumn();
            $nbCommentaires = (int) $pdo->query('SELECT COUNT(*) FROM commentaire')->fetchColumn();

            // INNER JOIN : le médecin qui a le plus publié
            $medecin = $pdo->query(
                'SELECT u.prenom, u.nom, COUNT(p.id_publication) AS nb_publications
                 FROM publication p
                 INNER JOIN user u ON p.id_user = u.id_user
                 WHERE u.role = \'pro\'
                 GROUP BY u.id_user, u.prenom, u.nom
                 ORDER BY nb_publications DESC
                 LIMIT 1'
            )->fetch(PDO::FETCH_ASSOC);

            // RIGHT JOIN : la publication la plus commentée
            $plusCommentee = $pdo->query(
                'SELECT p.titre, COUNT(c.id_commentaire) AS nb_commentaires
                 FROM commentaire c
                 RIGHT JOIN publication p ON c.id_publication = p.id_publication
                 GROUP BY p.id_publication, p.titre
                 ORDER BY nb_commentaires DESC
                 LIMIT 1'
            )->fetch(PDO::FETCH_ASSOC);

            return [
                'nb_publications'  => $nbPublications,
                'nb_commentaires'  => $nbCommentaires,
                'medecin_actif'    => $medecin ?: null,
                'plus_commentee'   => $plusCommentee ?: null,
            ];
        } catch (PDOException $e) {
            error_log('statistiques : ' . $e->getMessage());
            return [];
        }
    }
}

// Mots interdits : liste gérée par l'admin, détection et masquage
class MotInterditC
{
    private ?string $pattern = null;

    public function displayMots(): array
    {
        try {
            return getPDO()->query('SELECT id_mot, mot FROM mot_interdit ORDER BY mot')->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log('displayMots : ' . $e->getMessage());
            return [];
        }
    }

    public function motExiste(string $mot): bool
    {
        $query = getPDO()->prepare('SELECT COUNT(*) FROM mot_interdit WHERE mot = :mot');
        $query->execute([':mot' => $mot]);
        return (int) $query->fetchColumn() > 0;
    }

    public function addMot(string $mot): bool
    {
        try {
            $query = getPDO()->prepare('INSERT INTO mot_interdit (mot) VALUES (:mot)');
            $this->pattern = null;
            return $query->execute([':mot' => $mot]);
        } catch (PDOException $e) {
            error_log('addMot : ' . $e->getMessage());
            return false;
        }
    }

    public function deleteMot(int $id): bool
    {
        try {
            $query = getPDO()->prepare('DELETE FROM mot_interdit WHERE id_mot = :id');
            $this->pattern = null;
            return $query->execute([':id' => $id]) && $query->rowCount() > 0;
        } catch (PDOException $e) {
            error_log('deleteMot : ' . $e->getMessage());
            return false;
        }
    }

    // Expression régulière : mot entier, sans tenir compte des majuscules,
    // avec les pluriels / féminins simples (idiot, idiots, idiote, idiotes)
    private function pattern(): ?string
    {
        if ($this->pattern === null) {
            $mots = array_column($this->displayMots(), 'mot');
            if ($mots === []) {
                return null;
            }
            usort($mots, fn ($a, $b) => mb_strlen($b) <=> mb_strlen($a));
            $alternatives = implode('|', array_map(fn ($m) => preg_quote($m, '/'), $mots));
            $this->pattern = '/(?<![\p{L}\p{N}])(?:' . $alternatives . ')(?:e|s|es|x)?(?![\p{L}\p{N}])/iu';
        }
        return $this->pattern;
    }

    // Liste des mots interdits trouvés dans le texte (sans doublons)
    public function detecter(string $texte): array
    {
        $pattern = $this->pattern();
        if ($pattern === null || !preg_match_all($pattern, $texte, $matches)) {
            return [];
        }
        return array_values(array_unique(array_map('mb_strtolower', $matches[0])));
    }

    // Remplace chaque mot interdit par autant d'étoiles que de lettres
    public function masquer(string $texte): string
    {
        $pattern = $this->pattern();
        if ($pattern === null) {
            return $texte;
        }
        return preg_replace_callback($pattern, fn ($m) => str_repeat('*', mb_strlen($m[0])), $texte) ?? $texte;
    }
}

// CRUD commentaire
class CommentaireC
{
    public function addCommentaire(commentaire $commentaire): bool
    {
        try {
            $query = getPDO()->prepare(
                'INSERT INTO commentaire (id_publication, id_user, contenu, signale)
                 VALUES (:id_publication, :id_user, :contenu, :signale)'
            );
            return $query->execute([
                ':id_publication' => $commentaire->id_publication,
                ':id_user'        => $commentaire->id_user,
                ':contenu'        => $commentaire->contenu,
                ':signale'        => $commentaire->signale,
            ]);
        } catch (PDOException $e) {
            error_log('addCommentaire : ' . $e->getMessage());
            return false;
        }
    }

    public function getCommentaire(int $id): ?array
    {
        try {
            $query = getPDO()->prepare('SELECT * FROM commentaire WHERE id_commentaire = :id');
            $query->execute([':id' => $id]);
            $commentaire = $query->fetch(PDO::FETCH_ASSOC);
            return $commentaire ?: null;
        } catch (PDOException $e) {
            error_log('getCommentaire : ' . $e->getMessage());
            return null;
        }
    }

    public function updateCommentaire(commentaire $commentaire): bool
    {
        try {
            $query = getPDO()->prepare('UPDATE commentaire SET contenu = :contenu, signale = :signale WHERE id_commentaire = :id');
            return $query->execute([
                ':contenu' => $commentaire->contenu,
                ':signale' => $commentaire->signale,
                ':id'      => $commentaire->id_commentaire,
            ]);
        } catch (PDOException $e) {
            error_log('updateCommentaire : ' . $e->getMessage());
            return false;
        }
    }

    public function deleteCommentaire(int $id): bool
    {
        try {
            $query = getPDO()->prepare('DELETE FROM commentaire WHERE id_commentaire = :id');
            return $query->execute([':id' => $id]);
        } catch (PDOException $e) {
            error_log('deleteCommentaire : ' . $e->getMessage());
            return false;
        }
    }

    public function togglePinCommentaire(int $id): bool
    {
        try {
            $query = getPDO()->prepare('UPDATE commentaire SET epingle = 1 - epingle WHERE id_commentaire = :id');
            return $query->execute([':id' => $id]);
        } catch (PDOException $e) {
            error_log('togglePinCommentaire : ' . $e->getMessage());
            return false;
        }
    }

    public function setSignale(int $id, int $signale): bool
    {
        try {
            $query = getPDO()->prepare('UPDATE commentaire SET signale = :signale WHERE id_commentaire = :id');
            return $query->execute([':signale' => $signale, ':id' => $id]);
        } catch (PDOException $e) {
            error_log('setSignale (commentaire) : ' . $e->getMessage());
            return false;
        }
    }

    // INNER JOIN : commentaires en attente de modération (texte original) + titre de la publication
    public function displaySignales(): array
    {
        try {
            $query = getPDO()->prepare(
                'SELECT c.id_commentaire, c.id_publication, c.id_user, c.contenu, c.date_commentaire,
                        p.titre, p.signale AS publication_signale, u.nom, u.prenom, u.role
                 FROM commentaire c
                 INNER JOIN publication p ON c.id_publication = p.id_publication
                 INNER JOIN user u ON c.id_user = u.id_user
                 WHERE c.signale = 1
                 ORDER BY c.date_commentaire ASC'
            );
            $query->execute();
            return $query->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log('displaySignales : ' . $e->getMessage());
            return [];
        }
    }

    public function displayCommentaires(int $idPublication): array
    {
        try {
            $query = getPDO()->prepare(
                'SELECT c.id_commentaire, c.id_publication, c.id_user, c.contenu, c.date_commentaire, c.epingle, c.signale,
                        p.titre, u.nom, u.prenom, u.role, u.photo_profil
                 FROM commentaire c
                 INNER JOIN publication p ON c.id_publication = p.id_publication
                 INNER JOIN user u ON c.id_user = u.id_user
                 WHERE p.id_publication = :id
                 ORDER BY c.epingle DESC, c.date_commentaire ASC'
            );
            $query->execute([':id' => $idPublication]);
            return $query->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log('displayCommentaires : ' . $e->getMessage());
            return [];
        }
    }

    // LEFT JOIN : tous les commentaires, même ceux dont la publication n'existe plus
    // (found_publication_id = NULL => commentaire orphelin)
    public function displayCommentairesLJ(): array
    {
        try {
            $query = getPDO()->prepare(
                'SELECT c.id_commentaire, c.contenu, c.date_commentaire, c.id_publication,
                        p.id_publication AS found_publication_id, p.titre
                 FROM commentaire c
                 LEFT JOIN publication p ON c.id_publication = p.id_publication
                 ORDER BY c.date_commentaire DESC'
            );
            $query->execute();
            return $query->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log('displayCommentairesLJ : ' . $e->getMessage());
            return [];
        }
    }
}


function sendJson(array $data, int $status = 200): never
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

// Vérifie : méthode POST + utilisateur connecté + jeton CSRF. Renvoie l'utilisateur.
function checkPost(): array
{
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        jsonResponse(405, false, 'Méthode non autorisée.');
    }
    $user = current_authenticated_user();
    if ($user === null) {
        jsonResponse(401, false, 'Connectez-vous pour effectuer cette action.');
    }
    if (!app_csrf_token_is_valid($_POST['csrf_token'] ?? null)) {
        jsonResponse(403, false, 'Votre session a expiré. Rechargez la page.');
    }
    return $user;
}

function postInt(string $name): int
{
    $value = trim((string) ($_POST[$name] ?? ''));
    if (!ctype_digit($value) || (int) $value < 1) {
        jsonResponse(422, false, 'Identifiant invalide.');
    }
    return (int) $value;
}

function postString(string $name): string
{
    return trim((string) ($_POST[$name] ?? ''));
}

// Contrôle de saisie
function checkPublication(string $titre, string $contenu): void
{
    if (mb_strlen($titre) < 3 || mb_strlen($titre) > 150) {
        jsonResponse(422, false, 'Le titre doit contenir entre 3 et 150 caractères.');
    }
    if (mb_strlen($contenu) < 10 || mb_strlen($contenu) > 5000) {
        jsonResponse(422, false, 'Le contenu doit contenir entre 10 et 5000 caractères.');
    }
}

// la catégorie doit faire partie de la liste du modèle
function checkCategorie(string $categorie): void
{
    if (!array_key_exists($categorie, publication::CATEGORIES)) {
        jsonResponse(422, false, 'Choisissez une catégorie.');
    }
}

function checkCommentaire(string $contenu): void
{
    if (mb_strlen($contenu) < 1 || mb_strlen($contenu) > 1000) {
        jsonResponse(422, false, 'Le commentaire doit contenir entre 1 et 1000 caractères.');
    }
}

$requestedScript = realpath($_SERVER['SCRIPT_FILENAME'] ?? '');
if ($requestedScript !== false && $requestedScript === __FILE__) {
    $publicationC = new PublicationC();
    $commentaireC = new CommentaireC();
    $motC = new MotInterditC();
    $action = (string) ($_GET['action'] ?? '');

    switch ($action) {
        //  lire 
        case 'list':
            $user = current_authenticated_user();
            $userId = $user['id'] ?? 0;
            $isAdmin = ($user['role'] ?? '') === 'admin';

            $publications = $publicationC->displayPublicationsRJ();
            foreach ($publications as &$p) {
                $p['can_edit'] = (int) $p['id_user'] === $userId;
                $p['can_delete'] = (int) $p['id_user'] === $userId || $isAdmin;
                $p['can_pin'] = $isAdmin;
                $p['epingle'] = (int) $p['epingle'] === 1;
                // publication « à vérifier » : les mots interdits sont affichés en étoiles
                $p['signale'] = (int) $p['signale'] === 1;
                if ($p['signale']) {
                    if ($p['can_edit']) {
                        // l'auteur garde son texte d'origine dans le formulaire de modification
                        $p['titre_original'] = $p['titre'];
                        $p['contenu_original'] = $p['contenu'];
                    }
                    $p['titre'] = $motC->masquer($p['titre']);
                    $p['contenu'] = $motC->masquer($p['contenu']);
                }
                // l'admin, ou l'auteur de la publication, peut épingler ses commentaires
                $canPinComments = $isAdmin || ((int) $p['id_user'] === $userId && $userId !== 0);
                $p['commentaires'] = $commentaireC->displayCommentaires((int) $p['id_publication']);
                foreach ($p['commentaires'] as &$c) {
                    $c['can_edit'] = (int) $c['id_user'] === $userId;
                    $c['can_delete'] = (int) $c['id_user'] === $userId || $isAdmin;
                    $c['can_pin'] = $canPinComments;
                    $c['epingle'] = (int) $c['epingle'] === 1;
                    $c['signale'] = (int) $c['signale'] === 1;
                    if ($c['signale']) {
                        if ($c['can_edit']) {
                            $c['contenu_original'] = $c['contenu'];
                        }
                        $c['contenu'] = $motC->masquer($c['contenu']);
                    }
                }
                unset($c);
            }
            unset($p);

            sendJson([
                'success' => true,
                'connected' => $user !== null,
                'can_publish' => in_array($user['role'] ?? '', ['pro', 'admin'], true),
                'categories' => publication::CATEGORIES,
                'publications' => $publications,
            ]);

        //publication
        case 'add':
            $user = checkPost();
            if (!in_array($user['role'], ['pro', 'admin'], true)) {
                jsonResponse(403, false, 'Seuls les médecins et les administrateurs peuvent publier.');
            }
            $titre = postString('titre');
            $contenu = postString('contenu');
            $categorie = postString('categorie');
            checkPublication($titre, $contenu);
            checkCategorie($categorie);
            $signale = $motC->detecter($titre . "\n" . $contenu) !== [] ? 1 : 0;
            $ok = $publicationC->addPublication(new publication(0, $user['id'], $titre, $contenu, '', '', $signale, $categorie));
            $ok ? jsonResponse(201, true, $signale
                    ? 'Publication ajoutée. Certains mots ont été masqués en attendant la vérification d\'un administrateur.'
                    : 'Publication ajoutée.')
                : jsonResponse(500, false, "Erreur lors de l'ajout de la publication.");

        case 'edit':
            $user = checkPost();
            $id = postInt('id_publication');
            $old = $publicationC->getPublication($id);
            if ($old === null) {
                jsonResponse(404, false, 'Publication introuvable.');
            }
            if ((int) $old['id_user'] !== $user['id']) {
                jsonResponse(403, false, 'Vous ne pouvez modifier que vos propres publications.');
            }
            $titre = postString('titre');
            $contenu = postString('contenu');
            $categorie = postString('categorie');
            checkPublication($titre, $contenu);
            checkCategorie($categorie);
            // revérifiée à chaque modification
            $signale = $motC->detecter($titre . "\n" . $contenu) !== [] ? 1 : 0;
            $ok = $publicationC->updatePublication(new publication($id, $user['id'], $titre, $contenu, '', '', $signale, $categorie));
            $ok ? jsonResponse(200, true, $signale
                    ? 'Publication modifiée. Certains mots ont été masqués en attendant la vérification d\'un administrateur.'
                    : 'Publication modifiée.')
                : jsonResponse(500, false, 'Erreur lors de la modification de la publication.');

        case 'delete':
            $user = checkPost();
            $id = postInt('id_publication');
            $old = $publicationC->getPublication($id);
            if ($old === null) {
                jsonResponse(404, false, 'Publication introuvable.');
            }
            if ((int) $old['id_user'] !== $user['id'] && $user['role'] !== 'admin') {
                jsonResponse(403, false, 'Vous ne pouvez supprimer que vos propres publications.');
            }
            $publicationC->deletePublication($id)
                ? jsonResponse(200, true, 'Publication supprimée.')
                : jsonResponse(500, false, 'Erreur lors de la suppression de la publication.');

        // épingler une publication : admin uniquement
        case 'pin':
            $user = checkPost();
            if ($user['role'] !== 'admin') {
                jsonResponse(403, false, 'Seul un administrateur peut épingler une publication.');
            }
            $id = postInt('id_publication');
            $old = $publicationC->getPublication($id);
            if ($old === null) {
                jsonResponse(404, false, 'Publication introuvable.');
            }
            $pinned = (int) $old['epingle'] !== 1;
            $publicationC->togglePinPublication($id)
                ? jsonResponse(200, true, $pinned ? 'Publication épinglée.' : 'Publication désépinglée.')
                : jsonResponse(500, false, "Erreur lors de l'épinglage de la publication.");

        case 'comment_add':
            $user = checkPost();
            $idPublication = postInt('id_publication');
            if ($publicationC->getPublication($idPublication) === null) {
                jsonResponse(404, false, 'Publication introuvable.');
            }
            $contenu = postString('contenu');
            checkCommentaire($contenu);
            $signale = $motC->detecter($contenu) !== [] ? 1 : 0;
            $ok = $commentaireC->addCommentaire(new commentaire(0, $idPublication, $user['id'], $contenu, '', $signale));
            $ok ? jsonResponse(201, true, $signale
                    ? 'Commentaire ajouté. Certains mots ont été masqués en attendant la vérification d\'un administrateur.'
                    : 'Commentaire ajouté.')
                : jsonResponse(500, false, "Erreur lors de l'ajout du commentaire.");

        case 'comment_edit':
            $user = checkPost();
            $id = postInt('id_commentaire');
            $old = $commentaireC->getCommentaire($id);
            if ($old === null) {
                jsonResponse(404, false, 'Commentaire introuvable.');
            }
            if ((int) $old['id_user'] !== $user['id']) {
                jsonResponse(403, false, 'Vous ne pouvez modifier que vos propres commentaires.');
            }
            $contenu = postString('contenu');
            checkCommentaire($contenu);
            $signale = $motC->detecter($contenu) !== [] ? 1 : 0;
            $ok = $commentaireC->updateCommentaire(new commentaire($id, (int) $old['id_publication'], $user['id'], $contenu, '', $signale));
            $ok ? jsonResponse(200, true, $signale
                    ? 'Commentaire modifié. Certains mots ont été masqués en attendant la vérification d\'un administrateur.'
                    : 'Commentaire modifié.')
                : jsonResponse(500, false, 'Erreur lors de la modification du commentaire.');

        case 'comment_delete':
            $user = checkPost();
            $id = postInt('id_commentaire');
            $old = $commentaireC->getCommentaire($id);
            if ($old === null) {
                jsonResponse(404, false, 'Commentaire introuvable.');
            }
            if ((int) $old['id_user'] !== $user['id'] && $user['role'] !== 'admin') {
                jsonResponse(403, false, 'Vous ne pouvez supprimer que vos propres commentaires.');
            }
            $commentaireC->deleteCommentaire($id)
                ? jsonResponse(200, true, 'Commentaire supprimé.')
                : jsonResponse(500, false, 'Erreur lors de la suppression du commentaire.');

        // épingler un commentaire : admin, ou médecin auteur de la publication
        case 'comment_pin':
            $user = checkPost();
            $id = postInt('id_commentaire');
            $old = $commentaireC->getCommentaire($id);
            if ($old === null) {
                jsonResponse(404, false, 'Commentaire introuvable.');
            }
            $publication = $publicationC->getPublication((int) $old['id_publication']);
            $isOwner = $publication !== null && (int) $publication['id_user'] === $user['id'];
            if ($user['role'] !== 'admin' && !$isOwner) {
                jsonResponse(403, false, "Seul l'auteur de la publication ou un administrateur peut épingler ce commentaire.");
            }
            $pinned = (int) $old['epingle'] !== 1;
            $commentaireC->togglePinCommentaire($id)
                ? jsonResponse(200, true, $pinned ? 'Commentaire épinglé.' : 'Commentaire désépinglé.')
                : jsonResponse(500, false, "Erreur lors de l'épinglage du commentaire.");

        case 'comments_all':
            requireAdmin();
            sendJson(['success' => true, 'commentaires' => $commentaireC->displayCommentairesLJ()]);

        // ---------- modération (admin) ----------
        case 'moderation':
            requireAdmin();
            $signalees = $publicationC->displaySignalees();
            foreach ($signalees as &$p) {
                $p['mots_detectes'] = $motC->detecter($p['titre'] . "\n" . $p['contenu']);
            }
            unset($p);
            $commentairesSignales = $commentaireC->displaySignales();
            foreach ($commentairesSignales as &$c) {
                $c['mots_detectes'] = $motC->detecter($c['contenu']);
                // le titre de la publication reste masqué si elle est elle-même à vérifier
                if ((int) $c['publication_signale'] === 1) {
                    $c['titre'] = $motC->masquer($c['titre']);
                }
            }
            unset($c);
            sendJson(['success' => true, 'publications' => $signalees, 'commentaires' => $commentairesSignales]);

        // garder la publication : les mots redeviennent visibles
        case 'moderation_keep':
            $user = checkPost();
            if ($user['role'] !== 'admin') {
                jsonResponse(403, false, "Accès refusé : réservé à l'administrateur.");
            }
            $id = postInt('id_publication');
            if ($publicationC->getPublication($id) === null) {
                jsonResponse(404, false, 'Publication introuvable.');
            }
            $publicationC->setSignale($id, 0)
                ? jsonResponse(200, true, 'Publication gardée : le texte est de nouveau affiché en entier.')
                : jsonResponse(500, false, 'Erreur lors de la validation de la publication.');

        case 'moderation_keep_comment':
            $user = checkPost();
            if ($user['role'] !== 'admin') {
                jsonResponse(403, false, "Accès refusé : réservé à l'administrateur.");
            }
            $id = postInt('id_commentaire');
            if ($commentaireC->getCommentaire($id) === null) {
                jsonResponse(404, false, 'Commentaire introuvable.');
            }
            $commentaireC->setSignale($id, 0)
                ? jsonResponse(200, true, 'Commentaire gardé : le texte est de nouveau affiché en entier.')
                : jsonResponse(500, false, 'Erreur lors de la validation du commentaire.');

        case 'mots_list':
            requireAdmin();
            sendJson(['success' => true, 'mots' => $motC->displayMots()]);

        case 'mot_add':
            $user = checkPost();
            if ($user['role'] !== 'admin') {
                jsonResponse(403, false, "Accès refusé : réservé à l'administrateur.");
            }
            $mot = mb_strtolower(postString('mot'));
            if (!preg_match("/^[\\p{L}\\p{N}' -]{2,50}$/u", $mot)) {
                jsonResponse(422, false, 'Le mot doit contenir entre 2 et 50 lettres (espaces, tirets et apostrophes autorisés).');
            }
            if ($motC->motExiste($mot)) {
                jsonResponse(409, false, 'Ce mot est déjà dans la liste.');
            }
            $motC->addMot($mot)
                ? jsonResponse(201, true, "Mot « $mot » ajouté.")
                : jsonResponse(500, false, "Erreur lors de l'ajout du mot.");

        case 'mot_delete':
            $user = checkPost();
            if ($user['role'] !== 'admin') {
                jsonResponse(403, false, "Accès refusé : réservé à l'administrateur.");
            }
            $motC->deleteMot(postInt('id_mot'))
                ? jsonResponse(200, true, 'Mot retiré de la liste.')
                : jsonResponse(404, false, 'Mot introuvable.');

        case 'stats':
            requireAdmin();
            sendJson(['success' => true, 'stats' => $publicationC->statistiques()]);

        default:
            jsonResponse(404, false, 'Action introuvable.');
    }
}
