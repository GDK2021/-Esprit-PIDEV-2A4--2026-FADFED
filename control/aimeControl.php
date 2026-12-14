<?php
declare(strict_types=1);

require_once __DIR__ . '/userControl.php';

// J'aime : relation plusieurs-à-plusieurs entre user et publication (table aime)
class AimeC
{
    public function aimeExiste(int $idUser, int $idPublication): bool
    {
        $query = getPDO()->prepare('SELECT COUNT(*) FROM aime WHERE id_user = :user AND id_publication = :pub');
        $query->execute([':user' => $idUser, ':pub' => $idPublication]);
        return (int) $query->fetchColumn() > 0;
    }

    public function addAime(int $idUser, int $idPublication): bool
    {
        try {
            // INSERT IGNORE : la clé primaire (id_user, id_publication) empêche un 2e « j'aime »
            $query = getPDO()->prepare('INSERT IGNORE INTO aime (id_user, id_publication) VALUES (:user, :pub)');
            return $query->execute([':user' => $idUser, ':pub' => $idPublication]);
        } catch (PDOException $e) {
            error_log('addAime : ' . $e->getMessage());
            return false;
        }
    }

    public function deleteAime(int $idUser, int $idPublication): bool
    {
        try {
            $query = getPDO()->prepare('DELETE FROM aime WHERE id_user = :user AND id_publication = :pub');
            return $query->execute([':user' => $idUser, ':pub' => $idPublication]);
        } catch (PDOException $e) {
            error_log('deleteAime : ' . $e->getMessage());
            return false;
        }
    }

    public function countAime(int $idPublication): int
    {
        $query = getPDO()->prepare('SELECT COUNT(*) FROM aime WHERE id_publication = :pub');
        $query->execute([':pub' => $idPublication]);
        return (int) $query->fetchColumn();
    }

    // INNER JOIN : les utilisateurs qui ont aimé une publication (« Aimé par… »), du plus récent au plus ancien
    public function displayAimes(int $idPublication): array
    {
        try {
            $query = getPDO()->prepare(
                'SELECT u.id_user, u.nom, u.prenom, u.role, u.photo_profil, a.date_aime
                 FROM aime a
                 INNER JOIN user u ON a.id_user = u.id_user
                 WHERE a.id_publication = :pub
                 ORDER BY a.date_aime DESC'
            );
            $query->execute([':pub' => $idPublication]);
            return $query->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log('displayAimes : ' . $e->getMessage());
            return [];
        }
    }
}
