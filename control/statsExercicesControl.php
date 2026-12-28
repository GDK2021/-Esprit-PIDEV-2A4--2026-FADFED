<?php
declare(strict_types=1);

require_once __DIR__ . '/userControl.php';

class StatsExercicesController
{
    private PDO $db;

    public function __construct()
    {
        $this->db = getPDO();
    }

    public function getStats(): array
    {
        $resume = $this->db->query(
            'SELECT COUNT(*) AS nb_seances,
                    COUNT(DISTINCT id_user) AS nb_patients,
                    AVG(CAST(stress_avant AS SIGNED) - CAST(stress_apres AS SIGNED)) AS baisse_moyenne
             FROM seance_realisee'
        )->fetch();

        $exercices = (int) $this->db->query(
            'SELECT COUNT(*) FROM exercice WHERE est_actif = 1'
        )->fetchColumn();

        $categories = $this->db->query(
            'SELECT c.nom_categorie, COUNT(s.id_seance) AS total
             FROM categorie c
             LEFT JOIN exercice e ON e.id_categorie = c.id_categorie
             LEFT JOIN seance_realisee s ON s.id_exercice = e.id_exercice
             GROUP BY c.id_categorie, c.nom_categorie
             ORDER BY total DESC, c.nom_categorie ASC'
        )->fetchAll();

        $plusPratiques = $this->db->query(
            'SELECT e.titre_exercice, c.nom_categorie, COUNT(s.id_seance) AS total
             FROM exercice e
             INNER JOIN categorie c ON c.id_categorie = e.id_categorie
             LEFT JOIN seance_realisee s ON s.id_exercice = e.id_exercice
             GROUP BY e.id_exercice, e.titre_exercice, c.nom_categorie
             ORDER BY total DESC, e.titre_exercice ASC
             LIMIT 8'
        )->fetchAll();

        $baisseParExercice = $this->db->query(
            'SELECT e.titre_exercice, COUNT(s.id_seance) AS nb_seances,
                    AVG(CAST(s.stress_avant AS SIGNED) - CAST(s.stress_apres AS SIGNED)) AS baisse_moyenne
             FROM exercice e
             LEFT JOIN seance_realisee s ON s.id_exercice = e.id_exercice
             GROUP BY e.id_exercice, e.titre_exercice
             HAVING COUNT(s.id_seance) > 0
             ORDER BY baisse_moyenne DESC, nb_seances DESC
             LIMIT 8'
        )->fetchAll();

        $hebdomadaire = $this->db->query(
            "SELECT DATE_FORMAT(DATE_SUB(date_seance, INTERVAL WEEKDAY(date_seance) DAY), '%d/%m/%Y') AS semaine,
                    COUNT(*) AS total
             FROM seance_realisee
             WHERE date_seance >= DATE_SUB(CURDATE(), INTERVAL 7 WEEK)
             GROUP BY YEARWEEK(date_seance, 1), semaine
             ORDER BY YEARWEEK(date_seance, 1) ASC"
        )->fetchAll();

        return [
            'resume' => [
                'nb_seances' => (int) $resume['nb_seances'],
                'nb_patients' => (int) $resume['nb_patients'],
                'baisse_moyenne' => $resume['baisse_moyenne'] === null ? null : round((float) $resume['baisse_moyenne'], 1),
                'nb_exercices_actifs' => $exercices,
            ],
            'categories' => $categories,
            'plus_pratiques' => $plusPratiques,
            'baisse_par_exercice' => $baisseParExercice,
            'hebdomadaire' => $hebdomadaire,
        ];
    }
}

function statsExercicesRespond(int $status, array $data): never
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

function dispatchStatsExercicesControl(): void
{
    $user = current_authenticated_user();
    if ($user === null) {
        statsExercicesRespond(401, ['success' => false, 'message' => 'Connectez-vous pour accéder aux statistiques.']);
    }
    if ($user['role'] !== 'admin') {
        statsExercicesRespond(403, ['success' => false, 'message' => 'Accès réservé aux administrateurs.']);
    }

    try {
        $controller = new StatsExercicesController();
        statsExercicesRespond(200, ['success' => true] + $controller->getStats());
    } catch (PDOException $e) {
        error_log($e->getMessage());
        statsExercicesRespond(500, ['success' => false, 'message' => 'Impossible de charger les statistiques.']);
    }
}

$requestedScript = realpath($_SERVER['SCRIPT_FILENAME'] ?? '');
if ($requestedScript !== false && $requestedScript === __FILE__) {
    dispatchStatsExercicesControl();
}
