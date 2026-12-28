<?php
declare(strict_types=1);

require_once __DIR__ . '/userControl.php';

class RecommandationController
{
    private PDO $db;

    public function __construct()
    {
        $this->db = getPDO();
    }

    public function recommander(int $idUser, int $stress): array
    {
        $historique = $this->db->prepare(
            'SELECT COUNT(*) AS nb_seances,
                    AVG(CAST(stress_avant AS SIGNED) - CAST(stress_apres AS SIGNED)) AS baisse_moyenne
             FROM seance_realisee WHERE id_user = :uid'
        );
        $historique->execute([':uid' => $idUser]);
        $stats = $historique->fetch();
        $aHistorique = (int) $stats['nb_seances'] > 0;

        $sql = "SELECT e.id_exercice, e.titre_exercice, e.niveau, e.duree_minutes,
                       e.description, e.etapes, c.nom_categorie,
                       COUNT(s.id_seance) AS nb_seances_personnelles,
                       AVG(CAST(s.stress_avant AS SIGNED) - CAST(s.stress_apres AS SIGNED)) AS baisse_personnelle,
                       CASE
                           WHEN LOWER(c.nom_categorie) LIKE '%respir%' THEN 1
                           WHEN LOWER(c.nom_categorie) LIKE '%souffle%' THEN 1
                           WHEN LOWER(c.nom_categorie) LIKE '%ancrage%' THEN 1
                           WHEN LOWER(c.nom_categorie) LIKE '%ground%' THEN 1
                           WHEN LOWER(c.nom_categorie) LIKE '%relax%' THEN 1
                           ELSE 0
                       END AS categorie_apaise
                FROM exercice e
                INNER JOIN categorie c ON c.id_categorie = e.id_categorie
                LEFT JOIN seance_realisee s ON s.id_exercice = e.id_exercice AND s.id_user = :uid
                WHERE e.est_actif = 1
                GROUP BY e.id_exercice, e.titre_exercice, e.niveau, e.duree_minutes,
                         e.description, e.etapes, c.nom_categorie
                ORDER BY ";

        if ($stress >= 7) {
            $sql .= 'categorie_apaise DESC, ';
        }
        if ($aHistorique) {
            $sql .= 'CASE WHEN COUNT(s.id_seance) > 0 THEN 0 ELSE 1 END ASC,
                     COALESCE(AVG(CAST(s.stress_avant AS SIGNED) - CAST(s.stress_apres AS SIGNED)), -999) DESC,
                     COUNT(s.id_seance) DESC, ';
        }
        $sql .= 'e.niveau ASC, e.duree_minutes ASC, e.titre_exercice ASC LIMIT 6';

        $statement = $this->db->prepare($sql);
        $statement->execute([':uid' => $idUser]);
        $exercices = $statement->fetchAll();

        foreach ($exercices as &$exercice) {
            $exercice['id_exercice'] = (int) $exercice['id_exercice'];
            $exercice['duree_minutes'] = (int) $exercice['duree_minutes'];
            $exercice['nb_seances_personnelles'] = (int) $exercice['nb_seances_personnelles'];
            $exercice['baisse_personnelle'] = $exercice['baisse_personnelle'] === null
                ? null : round((float) $exercice['baisse_personnelle'], 1);
            unset($exercice['categorie_apaise']);
        }
        unset($exercice);

        return [
            'stress' => $stress,
            'nb_seances_personnelles' => (int) $stats['nb_seances'],
            'baisse_moyenne_personnelle' => $stats['baisse_moyenne'] === null ? null : round((float) $stats['baisse_moyenne'], 1),
            'a_historique' => $aHistorique,
            'exercices' => $exercices,
            'message' => $exercices === []
                ? 'Aucun exercice actif n’est disponible pour le moment.'
                : ($aHistorique
                    ? 'Suggestions classées à partir de vos séances précédentes.'
                    : 'Vous n’avez pas encore d’historique : voici des exercices actifs pour commencer.'),
        ];
    }
}

function recommandationRespond(int $status, array $data): never
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

function dispatchRecommandationControl(): void
{
    $user = current_authenticated_user();
    if ($user === null) {
        recommandationRespond(401, ['success' => false, 'message' => 'Connectez-vous pour obtenir des recommandations.']);
    }

    $rawStress = $_GET['stress'] ?? '5';
    if (!is_string($rawStress) || !ctype_digit($rawStress) || (int) $rawStress < 1 || (int) $rawStress > 10) {
        recommandationRespond(422, ['success' => false, 'message' => 'Le niveau de stress doit être compris entre 1 et 10.']);
    }

    try {
        $controller = new RecommandationController();
        recommandationRespond(200, ['success' => true] + $controller->recommander($user['id'], (int) $rawStress));
    } catch (PDOException $e) {
        error_log($e->getMessage());
        recommandationRespond(500, ['success' => false, 'message' => 'Impossible de charger les recommandations.']);
    }
}

$requestedScript = realpath($_SERVER['SCRIPT_FILENAME'] ?? '');
if ($requestedScript !== false && $requestedScript === __FILE__) {
    dispatchRecommandationControl();
}
