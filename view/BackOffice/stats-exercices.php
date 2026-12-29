<?php
require_once __DIR__ . '/../../control/userControl.php';
$authenticatedUser = current_authenticated_user();
if ($authenticatedUser === null) {
    header('Location: ../frontOffice/login.php');
    exit;
}
if ($authenticatedUser['role'] !== 'admin') {
    http_response_code(403);
    exit('Accès réservé aux administrateurs.');
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Statistiques des exercices</title>
    <link rel="stylesheet" href="../assets/css/navigation.css?v=20261228-4">
    <link rel="stylesheet" href="../assets/css/liste.css">
    <link rel="stylesheet" href="../assets/css/profile.css">
    <link rel="stylesheet" href="../assets/css/backoffice.css?v=20261229-3">
    <link rel="stylesheet" href="../assets/css/stats-exercices.css">
    <script src="../assets/js/stats-exercices.js" defer></script>
</head>
<body class="admin-dashboard sidebar-collapsed">
<?php $activeAdminPage = 'stats-exercices'; require __DIR__ . '/../includes/admin-sidebar.php'; ?>
<main id="stats-exercices-page">
    <section class="stats-header">
        <p>Back-Office</p>
        <h1>Statistiques des exercices</h1>
        <p>Suivi global des séances réalisées et des exercices pratiqués.</p>
    </section>
    <p id="stats-message" class="stats-message" role="status" aria-live="polite">Chargement des statistiques…</p>
    <section class="stats-cards" aria-label="Résumé">
        <article class="stats-card"><span>Séances réalisées</span><strong id="stat-seances">—</strong></article>
        <article class="stats-card"><span>Patients ayant pratiqué</span><strong id="stat-patients">—</strong></article>
        <article class="stats-card"><span>Exercices actifs</span><strong id="stat-exercices">—</strong></article>
        <article class="stats-card"><span>Baisse moyenne du stress</span><strong id="stat-baisse">—</strong></article>
    </section>
    <section class="stats-grid">
        <article class="stats-panel"><h2>Séances par catégorie</h2><div class="stats-chart"><canvas id="chart-categories"></canvas></div></article>
        <article class="stats-panel"><h2>Évolution hebdomadaire</h2><div class="stats-chart"><canvas id="chart-semaines"></canvas></div></article>
        <article class="stats-panel"><h2>Exercices les plus pratiqués</h2><div class="stats-chart"><canvas id="chart-pratiques"></canvas></div></article>
        <article class="stats-panel"><h2>Baisse moyenne du stress par exercice</h2><div class="stats-chart"><canvas id="chart-baisse"></canvas></div><p class="stats-note">Valeurs descriptives calculées à partir des niveaux déclarés avant et après les séances. Elles ne constituent pas une mesure d’efficacité médicale.</p></article>
    </section>
</main>
</body>
</html>
