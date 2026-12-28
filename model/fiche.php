<?php
declare(strict_types=1);

final class Fiche
{
    public static function obtenirPourRendezVous(int $idRendezVous): ?array
    {
        $stmt=getPDO()->prepare('SELECT * FROM fiche WHERE id_rendez_vous=:id');
        $stmt->execute([':id'=>$idRendezVous]); return $stmt->fetch() ?: null;
    }

    /** Autres fiches du patient ; un professionnel ne voit que les siennes. */
    public static function historique(int $patientId, int $exclu, ?int $proId): array
    {
        $sql = 'SELECT r.id_rendez_vous, r.motif, r.date_rendez_vous
                FROM fiche f JOIN rendez_vous r ON r.id_rendez_vous = f.id_rendez_vous
                WHERE r.id_patient = :patient AND r.id_rendez_vous <> :exclu'
             . ($proId !== null ? ' AND r.id_pro = :pro' : '')
             . ' ORDER BY r.date_rendez_vous DESC';
        $params = [':patient' => $patientId, ':exclu' => $exclu];
        if ($proId !== null) $params[':pro'] = $proId;
        $stmt = getPDO()->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public static function enregistrer(int $idRendezVous,int $idPro,string $medicaments,string $conseils,string $compteRendu): void
    {
        $sql="INSERT INTO fiche (id_rendez_vous,id_pro,medicaments,conseils,compte_rendu,date_creation,date_modification)
              VALUES (:rv,:pro,:med,:conseils,:cr,NOW(),NOW())
              ON DUPLICATE KEY UPDATE id_pro=VALUES(id_pro),medicaments=VALUES(medicaments),conseils=VALUES(conseils),compte_rendu=VALUES(compte_rendu),date_modification=NOW()";
        getPDO()->prepare($sql)->execute([':rv'=>$idRendezVous,':pro'=>$idPro,':med'=>$medicaments,':conseils'=>$conseils,':cr'=>$compteRendu]);
    }
}
