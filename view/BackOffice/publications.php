<?php
require_once __DIR__ . '/../../control/userControl.php';
$authenticatedUser = current_authenticated_user();

if ($authenticatedUser === null) {
    header('Location: login.php');
    exit;
}

if ($authenticatedUser['role'] !== 'admin') {
    http_response_code(403);
    exit('Accès réservé aux administrateurs.');
}

$csrfToken = htmlspecialchars(app_csrf_token(), ENT_QUOTES, 'UTF-8');
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestion des publications</title>
    <link rel="stylesheet" href="../assets/css/navigation.css">
    <link rel="stylesheet" href="../assets/css/liste.css?v=20261130-3">
    <link rel="stylesheet" href="../assets/css/profile.css?v=20261129-2">
    <link rel="stylesheet" href="../assets/css/backoffice.css?v=20261130-1">
    <link rel="stylesheet" href="../assets/css/admin-publications.css?v=20261130-2">
    <link rel="stylesheet" href="../assets/css/ui-feedback.css?v=20261203-1">
</head>
<body class="admin-dashboard">
<?php $activeAdminPage = 'publications'; require __DIR__ . '/../includes/admin-sidebar.php'; ?>
<main>
    <section class="card" id="admin-pub" data-csrf="<?= $csrfToken ?>">
        <div class="top">
            <h1>Gestion des publications</h1>
        </div>

        <!-- statistiques (jointures RIGHT JOIN / INNER JOIN) -->
        <div class="stats" id="stats" aria-live="polite">
            <div class="stat"><span class="stat-label">Publications</span><strong class="stat-value" id="stat-publications">–</strong></div>
            <div class="stat"><span class="stat-label">Commentaires</span><strong class="stat-value" id="stat-commentaires">–</strong></div>
            <div class="stat"><span class="stat-label">Médecin le plus actif</span><strong class="stat-value stat-small" id="stat-medecin">–</strong></div>
            <div class="stat stat-wide"><span class="stat-label">Publication la plus commentée</span><strong class="stat-value stat-small" id="stat-top">–</strong></div>
        </div>

        <form class="advanced-filters" id="form-filtres" role="search" aria-label="Filtres publications">
            <div class="filter-field">
                <label for="filter-titre">Titre</label>
                <input type="search" id="filter-titre" placeholder="Contient…">
            </div>
            <div class="filter-field">
                <label for="filter-auteur">Auteur</label>
                <select id="filter-auteur">
                    <option value="">Tous</option>
                </select>
            </div>
            <div class="filter-field">
                <label for="filter-date">Date</label>
                <input type="search" id="filter-date" placeholder="AAAA-MM-JJ">
            </div>
            <div class="filter-actions">
                <button type="button" class="secondary" id="btn-reset">Effacer les filtres</button>
                <span class="count" id="compteur" aria-live="polite"></span>
            </div>
        </form>

        <div class="wrap">
            <table class="pub-admin-table">
                <thead>
                    <tr>
                        <th>ID</th><th>Titre</th><th>Auteur</th><th>Date</th><th>Commentaires</th><th>Action</th>
                    </tr>
                </thead>
                <tbody id="corps"></tbody>
            </table>
        </div>
        <div class="empty" id="vide" hidden>Aucune publication à afficher.</div>
        <div class="msg" id="msg" role="status" aria-live="polite"></div>
    </section>
</main>

<script src="../assets/js/profile-menu.js" defer></script>
<script src="../assets/js/ui-feedback.js?v=20261203-1"></script>
<script src="../assets/js/admin-publications.js?v=20261130-2"></script>
</body>
</html>
