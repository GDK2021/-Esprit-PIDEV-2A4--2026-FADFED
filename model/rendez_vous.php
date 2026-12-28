<?php
declare(strict_types=1);

final class RendezVous
{
    /**
     * Retourne uniquement les comptes professionnels avec un identifiant valide.
     * L'alias pro_id est utilisé explicitement dans le formulaire.
     */
    public static function professionnels(): array
    {
        $sql = "SELECT
                    CAST(id_user AS UNSIGNED) AS pro_id,
                    nom,
                    prenom
                FROM `user`
                WHERE LOWER(TRIM(role)) = 'pro'
                  AND id_user IS NOT NULL
                  AND id_user > 0
                ORDER BY nom, prenom";

        $rows = getPDO()->query($sql)->fetchAll(PDO::FETCH_ASSOC);

        return array_values(array_filter($rows, static function (array $row): bool {
            return isset($row['pro_id']) && (int)$row['pro_id'] > 0;
        }));
    }

    public static function creer(int $patientId, int $proId, string $motif, string $date, string $message): void
    {
        $stmt = getPDO()->prepare(
            "INSERT INTO rendez_vous
                (id_patient, id_pro, motif, date_rendez_vous, message_patient, statut)
             VALUES
                (:patient, :pro, :motif, :date, :message, 'en_attente')"
        );
        $stmt->execute([
            ':patient' => $patientId,
            ':pro' => $proId,
            ':motif' => $motif,
            ':date' => $date,
            ':message' => $message !== '' ? $message : null
        ]);
    }

    public static function listePatient(int $patientId): array
    {
        $stmt = getPDO()->prepare(
            "SELECT r.*, u.nom AS pro_nom, u.prenom AS pro_prenom,
                    f.id_fiche, f.date_modification AS fiche_date
             FROM rendez_vous r
             JOIN `user` u ON u.id_user = r.id_pro
             LEFT JOIN fiche f ON f.id_rendez_vous = r.id_rendez_vous
             WHERE r.id_patient = :id
             ORDER BY r.date_rendez_vous DESC"
        );
        $stmt->execute([':id' => $patientId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public static function listeProfessionnel(int $proId): array
    {
        $stmt = getPDO()->prepare(
            "SELECT r.*, u.nom AS patient_nom, u.prenom AS patient_prenom,
                    u.email AS patient_email, f.id_fiche,
                    f.date_modification AS fiche_date
             FROM rendez_vous r
             JOIN `user` u ON u.id_user = r.id_patient
             LEFT JOIN fiche f ON f.id_rendez_vous = r.id_rendez_vous
             WHERE r.id_pro = :id
             ORDER BY r.date_rendez_vous DESC"
        );
        $stmt->execute([':id' => $proId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public static function trouver(int $id): ?array
    {
        $stmt = getPDO()->prepare('SELECT * FROM rendez_vous WHERE id_rendez_vous = :id');
        $stmt->execute([':id' => $id]);
        return $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
    }

    public static function annulerPatient(int $patientId, int $id): bool
    {
        $stmt = getPDO()->prepare(
            "UPDATE rendez_vous
             SET statut = 'annule'
             WHERE id_rendez_vous = :id
               AND id_patient = :patient
               AND statut = 'en_attente'"
        );
        $stmt->execute([':id' => $id, ':patient' => $patientId]);
        return $stmt->rowCount() > 0;
    }

    public static function changerStatutPro(int $proId, int $id, string $statut): bool
    {
        // Cycle de vie : en_attente -> confirme -> termine ; annulation avant la fin.
        $depuis = [
            'confirme' => "'en_attente'",
            'termine' => "'confirme'",
            'annule' => "'en_attente','confirme'",
        ][$statut] ?? "''";
        $stmt = getPDO()->prepare(
            "UPDATE rendez_vous
             SET statut = :statut
             WHERE id_rendez_vous = :id
               AND id_pro = :pro
               AND statut IN ($depuis)"
        );
        $stmt->execute([':statut' => $statut, ':id' => $id, ':pro' => $proId]);
        return $stmt->rowCount() > 0;
    }
}
