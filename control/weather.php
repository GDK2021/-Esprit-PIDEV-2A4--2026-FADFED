<?php
declare(strict_types=1);

/* Météo du jour via Open-Meteo (sans clé). Position fixe (Tunis) : aucune donnée du patient n'est envoyée. */
const WEATHER_URL = 'https://api.open-meteo.com/v1/forecast?latitude=36.8065&longitude=10.1815'
    . '&daily=weather_code,temperature_2m_max&timezone=Africa%2FTunis&forecast_days=1';

/** Complète la ligne du jour. Un échec réseau n'empêche jamais l'enregistrement du suivi. */
function save_today_weather(PDO $db, int $userId, string $today): void
{
    try {
        $check = $db->prepare('SELECT 1 FROM suivi_perso WHERE id_user = :id AND date_suivi = :d AND temperature IS NULL');
        $check->execute([':id' => $userId, ':d' => $today]);
        if ($check->fetchColumn() === false) {
            return;
        }
        $raw = @file_get_contents(WEATHER_URL, false, stream_context_create(['http' => ['timeout' => 3]]));
        $data = $raw === false ? null : json_decode($raw, true);
        $temp = $data['daily']['temperature_2m_max'][0] ?? null;
        $code = $data['daily']['weather_code'][0] ?? null;
        if (!is_numeric($temp) || !is_numeric($code)) {
            return;
        }
        $db->prepare('UPDATE suivi_perso SET temperature = :t, meteo_code = :c WHERE id_user = :id AND date_suivi = :d')
            ->execute([':t' => round((float) $temp, 1), ':c' => (int) $code, ':id' => $userId, ':d' => $today]);
    } catch (PDOException $e) {
        error_log($e->getMessage());
    }
}
