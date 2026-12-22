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
                'INSERT INTO publication (id_user, titre, contenu)
                 VALUES (:id_user, :titre, :contenu)'
            );
            return $query->execute([
                ':id_user' => $publication->id_user,
                ':titre'   => $publication->titre,
                ':contenu' => $publication->contenu,
            ]);
        } catch (PDOException $e) {
            error_log('addPublication : ' . $e->getMessage());
            return false;
        }
    }

    public function getPublication(int $id): array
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
                 SET titre = :titre, contenu = :contenu, date_modification = NOW()
                 WHERE id_publication = :id'
            );
            return $query->execute([
                ':titre'   => $publication->titre,
                ':contenu' => $publication->contenu,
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

    // toutes les publications, même celles qui n'ont encore aucun commentaire

    public function displayPublicationsRJ(): array
    {
        try {
            $query = getPDO()->prepare(
                'SELECT p.id_publication, p.id_user, p.titre, p.contenu,
                        p.date_publication, p.date_modification,
                        u.nom, u.prenom, u.role, u.photo_profil,
                        COUNT(c.id_commentaire) AS nb_commentaires
                 FROM commentaire c
                 RIGHT JOIN publication p ON c.id_publication = p.id_publication
                 INNER JOIN user u ON p.id_user = u.id_user
                 GROUP BY p.id_publication, p.id_user, p.titre, p.contenu,
                          p.date_publication, p.date_modification,
                          u.nom, u.prenom, u.role, u.photo_profil
                 ORDER BY p.date_publication DESC'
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

// CRUD commentaire
class CommentaireC
{
    public function addCommentaire(commentaire $commentaire): bool
    {
        try {
            $query = getPDO()->prepare(
                'INSERT INTO commentaire (id_publication, id_user, contenu)
                 VALUES (:id_publication, :id_user, :contenu)'
            );
            return $query->execute([
                ':id_publication' => $commentaire->id_publication,
                ':id_user'        => $commentaire->id_user,
                ':contenu'        => $commentaire->contenu,
            ]);
        } catch (PDOException $e) {
            error_log('addCommentaire : ' . $e->getMessage());
            return false;
        }
    }

    public function getCommentaire(int $id): array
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
            $query = getPDO()->prepare('UPDATE commentaire SET contenu = :contenu WHERE id_commentaire = :id');
            return $query->execute([
                ':contenu' => $commentaire->contenu,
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

   
    public function displayCommentaires(int $idPublication): array
    {
        try {
            $query = getPDO()->prepare(
                'SELECT c.id_commentaire, c.id_publication, c.id_user, c.contenu, c.date_commentaire,
                        p.titre, u.nom, u.prenom, u.role, u.photo_profil
                 FROM commentaire c
                 INNER JOIN publication p ON c.id_publication = p.id_publication
                 INNER JOIN user u ON c.id_user = u.id_user
                 WHERE p.id_publication = :id
                 ORDER BY c.date_commentaire ASC'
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
                $p['commentaires'] = $commentaireC->displayCommentaires((int) $p['id_publication']);
                foreach ($p['commentaires'] as &$c) {
                    $c['can_edit'] = (int) $c['id_user'] === $userId;
                    $c['can_delete'] = (int) $c['id_user'] === $userId || $isAdmin;
                }
                unset($c);
            }
            unset($p);

            sendJson([
                'success' => true,
                'connected' => $user !== null,
                'can_publish' => in_array($user['role'] ?? '', ['pro', 'admin'], true),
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
            checkPublication($titre, $contenu);
            $ok = $publicationC->addPublication(new publication(0, $user['id'], $titre, $contenu));
            $ok ? jsonResponse(201, true, 'Publication ajoutée.')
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
            checkPublication($titre, $contenu);
            $ok = $publicationC->updatePublication(new publication($id, $user['id'], $titre, $contenu));
            $ok ? jsonResponse(200, true, 'Publication modifiée.')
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

        case 'comment_add':
            $user = checkPost();
            $idPublication = postInt('id_publication');
            if ($publicationC->getPublication($idPublication) === null) {
                jsonResponse(404, false, 'Publication introuvable.');
            }
            $contenu = postString('contenu');
            checkCommentaire($contenu);
            $ok = $commentaireC->addCommentaire(new commentaire(0, $idPublication, $user['id'], $contenu));
            $ok ? jsonResponse(201, true, 'Commentaire ajouté.')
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
            $ok = $commentaireC->updateCommentaire(new commentaire($id, (int) $old['id_publication'], $user['id'], $contenu));
            $ok ? jsonResponse(200, true, 'Commentaire modifié.')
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

        case 'comments_all':
            requireAdmin();
            sendJson(['success' => true, 'commentaires' => $commentaireC->displayCommentairesLJ()]);

        case 'stats':
            requireAdmin();
            sendJson(['success' => true, 'stats' => $publicationC->statistiques()]);

        default:
            jsonResponse(404, false, 'Action introuvable.');
    }
}
