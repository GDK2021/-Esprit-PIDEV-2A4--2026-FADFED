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
    <link rel="stylesheet" href="../assets/css/navigation.css?v=20261228-4">
    <link rel="stylesheet" href="../assets/css/liste.css?v=20261206-1">
    <link rel="stylesheet" href="../assets/css/profile.css?v=20261129-2">
    <link rel="stylesheet" href="../assets/css/backoffice.css?v=20261229-3">
    <link rel="stylesheet" href="../assets/css/admin-publications.css?v=20261222-1">
    <link rel="stylesheet" href="../assets/css/theme.css?v=20261223-3">
</head>
<body class="admin-dashboard sidebar-collapsed">
<?php $activeAdminPage = 'publications'; require __DIR__ . '/../includes/admin-sidebar.php'; ?>
<main>
    <section class="card" id="admin-pub" data-csrf="<?= $csrfToken ?>">
        <div class="top">
            <h1>Gestion des publications</h1>
        </div>

        <!-- notification : publications contenant des mots interdits, en attente de décision -->
        <section class="moderation" id="moderation" aria-labelledby="moderation-titre" hidden>
            <div class="moderation-head">
                <span class="moderation-icon" aria-hidden="true">
                    <svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M6 8a6 6 0 0 1 12 0c0 7 3 9 3 9H3s3-2 3-9"/><path d="M10.3 21a1.94 1.94 0 0 0 3.4 0"/></svg>
                </span>
                <div>
                    <h2 id="moderation-titre">À vérifier</h2>
                    <p>Ces publications et commentaires contiennent des mots interdits, affichés en étoiles sur le site. Gardez-les pour rétablir le texte, ou supprimez-les.</p>
                </div>
            </div>
            <ul class="moderation-list" id="moderation-list"></ul>
        </section>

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

        <!-- liste des mots interdits -->
        <section class="mots" aria-labelledby="mots-titre">
            <h2 id="mots-titre">Mots interdits</h2>
            <p class="mots-aide">Les publications et commentaires qui contiennent un de ces mots (ou son pluriel / féminin) sont publiés avec le mot en étoiles et passent dans « À vérifier ».</p>
            <form class="mots-form" id="mots-form" novalidate>
                <label for="mot-input" class="pub-sr-only">Nouveau mot interdit</label>
                <input type="text" id="mot-input" name="mot" maxlength="50" placeholder="Ajouter un mot…" autocomplete="off">
                <button type="submit">Ajouter</button>
                <span class="mots-erreur" id="mot-erreur" role="alert"></span>
            </form>
            <ul class="mots-liste" id="mots-liste"></ul>
        </section>
    </section>
</main>

<!-- popup de confirmation (action-confirm.js) -->
<dialog id="action-confirm-dialog" class="action-confirm-dialog" aria-labelledby="action-confirm-title" aria-describedby="action-confirm-message">
    <h2 id="action-confirm-title">Confirmer l’action</h2>
    <p id="action-confirm-message"></p>
    <form method="dialog" class="action-confirm-actions">
        <button type="submit" value="cancel" class="action-confirm-button secondary">Annuler</button>
        <button id="action-confirm-submit" type="submit" value="confirm" class="action-confirm-button">Confirmer</button>
    </form>
</dialog>

<script src="../assets/js/profile-menu.js?v=20261223-3" defer></script>
<script src="../assets/js/action-confirm.js?v=20261206-1"></script>
<script src="../assets/js/admin-publications.js?v=20261229-2"></script>
</body>
</html>
