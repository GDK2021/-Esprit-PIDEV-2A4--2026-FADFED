<?php
declare(strict_types=1);

require_once __DIR__ . '/userControl.php';
require_once __DIR__ . '/../model/commentaire.php';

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
