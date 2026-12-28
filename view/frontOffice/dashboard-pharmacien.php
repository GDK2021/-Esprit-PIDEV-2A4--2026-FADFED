<?php
require_once __DIR__ . '/../../control/userControl.php';
$user = current_authenticated_user();
if ($user === null) {
    header('Location: login.php');
    exit;
}
if ($user['role'] !== 'pharmacien') {
    http_response_code(403);
    exit('Cette page est réservée aux pharmaciens.');
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tableau de bord — FADFED</title>
    <link rel="stylesheet" href="../assets/css/navigation.css?v=20261228-4">
    <link rel="stylesheet" href="../assets/css/profile.css?v=20261208-1">
    <link rel="stylesheet" href="../assets/css/pharmacy.css?v=20261227-1">
    <link rel="stylesheet" href="../assets/css/theme.css?v=20261223-3">
</head>
<body>
    <?php require_once __DIR__ . '/../includes/navbar.php'; ?>
    <main class="pharmacy-shell pharmacy-dashboard">
        <header class="pharmacy-dashboard-header">
            <div>
                <p class="eyebrow pharmacy-eyebrow"><span class="pharmacy-eyebrow-dot" aria-hidden="true"></span> Espace professionnel</p>
                <h1>Votre activité, <span>en un coup d’œil.</span></h1>
                <p class="pharmacy-intro">Suivez l’évolution de vos réservations et leur prise en charge.</p>
            </div>
            <a class="pharmacy-button secondary" href="reservations.php">Gérer les réservations</a>
        </header>
        <p id="dashboard-message" class="pharmacy-message" role="status" aria-live="polite">Chargement de votre tableau de bord…</p>
        <section id="dashboard-workspace" hidden aria-label="Statistiques de la pharmacie">
            <p class="dashboard-period">Indicateurs cumulés depuis le début de votre activité</p>
            <div class="dashboard-stat-grid">
                <article class="dashboard-stat-card dashboard-stat-total">
                    <span class="dashboard-stat-icon" aria-hidden="true">◎</span>
                    <p>Total des réservations</p>
                    <strong id="dashboard-total">0</strong>
                </article>
                <article class="dashboard-stat-card dashboard-stat-active">
                    <span class="dashboard-stat-icon" aria-hidden="true">◷</span>
                    <p>En cours</p>
                    <strong id="dashboard-active">0</strong>
                </article>
                <article class="dashboard-stat-card dashboard-stat-pickup">
                    <span class="dashboard-stat-icon" aria-hidden="true">⌛</span>
                    <p>Récupération à confirmer</p>
                    <strong id="dashboard-pending">0</strong>
                </article>
                <article class="dashboard-stat-card dashboard-stat-collected">
                    <span class="dashboard-stat-icon" aria-hidden="true">✓</span>
                    <p>Récupérées</p>
                    <strong id="dashboard-collected">0</strong>
                </article>
            </div>
            <div class="dashboard-chart-grid">
                <section class="pharmacy-panel dashboard-chart-panel">
                    <div class="pharmacy-panel-heading">
                        <span class="pharmacy-step-label">ÉVOLUTION</span>
                        <h2>Réservations sur les 7 derniers jours</h2>
                        <p>Nombre de nouvelles réservations par jour.</p>
                    </div>
                    <div id="dashboard-daily-chart" class="dashboard-chart" role="img" aria-label="Graphique des réservations quotidiennes">
                        <svg id="dashboard-daily-svg" viewBox="0 0 700 270" aria-hidden="true"></svg>
                    </div>
                </section>
                <section class="pharmacy-panel dashboard-chart-panel">
                    <div class="pharmacy-panel-heading">
                        <span class="pharmacy-step-label">RÉPARTITION</span>
                        <h2>État des réservations</h2>
                        <p>Répartition de toutes vos réservations.</p>
                    </div>
                    <div id="dashboard-status-chart" class="dashboard-status-chart" role="img" aria-label="Graphique de répartition des réservations"></div>
                </section>
            </div>
            <p class="pharmacy-note dashboard-disclaimer">Ces statistiques concernent les réservations enregistrées dans l’application. Elles ne représentent pas des ventes ni un chiffre d’affaires.</p>
        </section>
    </main>
    <?php require __DIR__ . '/../includes/messagerie-widget.php'; ?>
    <?php require __DIR__ . '/../includes/pharmacist-assistant.php'; ?>
    <script src="../assets/js/pharmacy-dashboard.js?v=20261227-1" defer></script>
</body>
</html>
