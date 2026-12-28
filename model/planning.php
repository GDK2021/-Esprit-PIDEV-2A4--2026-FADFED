<?php
declare(strict_types=1);

/** Règles métier de l'agenda : horaires, créneaux libres, anti-conflit. */
final class Planning
{
    public const DUREE = 30; // minutes
    public const PLAGES = [['09:00', '12:00'], ['14:00', '17:00']];
    public const JOURS = [1, 2, 3, 4, 5]; // lundi à vendredi

    /** @return string[] heures libres (H:i) d'un professionnel pour un jour (Y-m-d) */
    public static function creneauxLibres(int $proId, string $jour): array
    {
        $date = DateTimeImmutable::createFromFormat('!Y-m-d', $jour);
        if ($date === false || $date->format('Y-m-d') !== $jour || !in_array((int)$date->format('N'), self::JOURS, true)) {
            return [];
        }
        $stmt = getPDO()->prepare(
            "SELECT date_rendez_vous FROM rendez_vous
             WHERE id_pro = :pro AND DATE(date_rendez_vous) = :jour AND statut <> 'annule'"
        );
        $stmt->execute([':pro' => $proId, ':jour' => $jour]);
        $pris = array_map('strtotime', $stmt->fetchAll(PDO::FETCH_COLUMN));

        $libres = [];
        foreach (self::PLAGES as [$debut, $fin]) {
            for ($t = strtotime("$jour $debut"); $t < strtotime("$jour $fin"); $t += self::DUREE * 60) {
                $conflit = array_filter($pris, static fn(int $p): bool => abs($p - $t) < self::DUREE * 60);
                if ($t > time() && !$conflit) {
                    $libres[] = date('H:i', $t);
                }
            }
        }
        return $libres;
    }
}
