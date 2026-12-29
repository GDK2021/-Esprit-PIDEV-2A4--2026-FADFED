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
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Liste des pharmacies — FADFED</title>
    <link rel="stylesheet" href="../assets/css/navigation.css?v=20261228-4">
    <link rel="stylesheet" href="../assets/css/liste.css?v=20261202-1">
    <link rel="stylesheet" href="../assets/css/profile.css?v=20261129-2">
    <link rel="stylesheet" href="../assets/css/backoffice.css?v=20261229-3">
    <link rel="stylesheet" href="../assets/css/pharmacy.css?v=20261202-1">
    <link rel="stylesheet" href="../assets/css/theme.css?v=20261223-3">
</head>
<body class="admin-dashboard sidebar-collapsed pharmacy-admin-dashboard">
<?php $activeAdminPage = 'pharmacies'; require __DIR__ . '/../includes/admin-sidebar.php'; ?>
<main class="pharmacy-admin-main">
    <section class="card pharmacy-admin-card">
        <div class="top pharmacy-admin-top">
            <div>
                <p class="pharmacy-admin-eyebrow">ADMINISTRATION · PHARMACIES</p>
                <h1>Liste des pharmacies</h1>
                <p class="pharmacy-admin-description">Consultez les pharmacies, leur statut, leur stock et leurs réservations.</p>
            </div>
            <a class="pharmacy-pending-counter pharmacy-pending-link" href="validation-pharmacies.php" aria-label="Ouvrir les demandes de pharmacies en attente">
                <span class="pharmacy-pending-icon" aria-hidden="true">⌛</span>
                <span><strong id="pending-count">—</strong><small>demande(s) en attente</small></span>
            </a>
        </div>

        <form class="filters-form pharmacy-filters" id="form-recherche" role="search" aria-label="Filtres pharmacies">
            <div class="primary-filters">
                <div class="filter-field">
                    <label for="filter-id">ID exact</label>
                    <input type="search" id="filter-id" inputmode="numeric" data-pharmacy-filter="id_pharmacie" data-filter-match="exact" placeholder="ID">
                </div>
                <div class="filter-field">
                    <label for="filter-name">Pharmacie</label>
                    <input type="search" id="filter-name" data-pharmacy-filter="nom" placeholder="Commence par…">
                </div>
                <div class="filter-field">
                    <label for="filter-address">Adresse</label>
                    <input type="search" id="filter-address" data-pharmacy-filter="adresse" placeholder="Commence par…">
                </div>
                <div class="filter-field">
                    <label for="filter-status">Statut</label>
                    <select id="filter-status" data-pharmacy-filter="statut" data-filter-match="exact">
                        <option value="">Tous</option>
                        <option value="pending">En attente</option>
                        <option value="approved">Approuvée</option>
                        <option value="rejected">Refusée</option>
                    </select>
                </div>
                <button type="button" class="secondary filter-toggle" id="btn-toggle-filtres"
                    aria-controls="filtres-avances" aria-expanded="false">Autres paramètres</button>
            </div>
            <div class="advanced-filters" id="filtres-avances" hidden>
                <div class="filter-field">
                    <label for="filter-phone">Téléphone pharmacie</label>
                    <input type="search" id="filter-phone" data-pharmacy-filter="telephone" placeholder="Commence par…">
                </div>
                <div class="filter-field">
                    <label for="filter-owner">Pharmacien</label>
                    <input type="search" id="filter-owner" data-pharmacy-filter="pharmacien" placeholder="Nom ou prénom…">
                </div>
                <div class="filter-field">
                    <label for="filter-email">E-mail</label>
                    <input type="search" id="filter-email" data-pharmacy-filter="pharmacien_email" placeholder="Commence par…">
                </div>
                <div class="filter-field">
                    <label for="filter-date">Inscription</label>
                    <input type="search" id="filter-date" data-pharmacy-filter="date_creation" placeholder="AAAA-MM-JJ">
                </div>
                <div class="filter-actions">
                    <button type="button" class="secondary" id="btn-reset">Effacer les filtres</button>
                </div>
            </div>
            <span class="count filter-count" id="compteur" aria-live="polite"></span>
        </form>

        <p id="pharmacy-list-message" class="msg" role="status" aria-live="polite">Chargement des pharmacies…</p>
        <div class="wrap pharmacy-approval-wrap" id="pharmacy-list-wrap" hidden>
            <table class="pharmacy-approval-table">
                <thead><tr><th>Pharmacie</th><th>Pharmacien</th><th>Contact</th><th>Statut</th><th>Inscription</th></tr></thead>
                <tbody id="pharmacy-rows"></tbody>
            </table>
        </div>
        <p id="pharmacy-list-empty" class="empty pharmacy-approval-empty" hidden>Aucune pharmacie ne correspond aux filtres.</p>
    </section>
</main>
<script src="../assets/js/profile-menu.js?v=20261223-3" defer></script>
<script src="../assets/js/pharmacy-admin-list.js?v=20261229-2" defer></script>
</body>
</html>
