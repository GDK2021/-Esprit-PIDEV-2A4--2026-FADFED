<?php
declare(strict_types=1);

final class Fiche
{
    public static function obtenirPourRendezVous(int $idRendezVous): ?array
    {
        $stmt=getPDO()->prepare('SELECT * FROM fiche WHERE id_rendez_vous=:id');
        $stmt->execute([':id'=>$idRendezVous]); return $stmt->fetch() ?: null;
    }

    public static function enregistrer(int $idRendezVous,int $idPro,string $medicaments,string $conseils,string $compteRendu): void
    {
        $sql="INSERT INTO fiche (id_rendez_vous,id_pro,medicaments,conseils,compte_rendu,date_creation,date_modification)
              VALUES (:rv,:pro,:med,:conseils,:cr,NOW(),NOW())
              ON DUPLICATE KEY UPDATE id_pro=VALUES(id_pro),medicaments=VALUES(medicaments),conseils=VALUES(conseils),compte_rendu=VALUES(compte_rendu),date_modification=NOW()";
        getPDO()->prepare($sql)->execute([':rv'=>$idRendezVous,':pro'=>$idPro,':med'=>$medicaments,':conseils'=>$conseils,':cr'=>$compteRendu]);
    }
}
