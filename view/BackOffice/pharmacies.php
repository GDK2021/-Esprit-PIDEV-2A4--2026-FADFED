<?php
require_once __DIR__ . '/../../control/userControl.php';
$user = current_authenticated_user();
if ($user === null) {
    header('Location: login.php');
    exit;
}
if ($user['role'] !== 'admin') {
    http_response_code(403);
    exit('Accès réservé aux administrateurs.');
}
$adminProfileStatement = getPDO()->prepare('SELECT pseudo, photo_profil FROM user WHERE id_user = :id');
$adminProfileStatement->execute([':id' => $user['id']]);
$adminProfile = $adminProfileStatement->fetch() ?: null;
$adminProfilePseudo = is_array($adminProfile) ? (string) $adminProfile['pseudo'] : 'Mon profil';
$adminProfilePhoto = is_array($adminProfile) ? $adminProfile['photo_profil'] : null;
$adminProfilePhotoUrl = is_string($adminProfilePhoto)
    && preg_match('~^assets/uploads/profiles/profile_\d+_[a-f0-9]{32}\.(?:jpg|png|webp)$~', $adminProfilePhoto)
        ? '../' . $adminProfilePhoto
        : null;
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Liste des pharmacies — FADFED</title>
    <link rel="stylesheet" href="../assets/css/navigation.css">
    <link rel="stylesheet" href="../assets/css/liste.css?v=20261202-1">
    <link rel="stylesheet" href="../assets/css/profile.css?v=20261129-2">
    <link rel="stylesheet" href="../assets/css/backoffice.css?v=20261201-2">
    <link rel="stylesheet" href="../assets/css/pharmacy.css?v=20261202-1">
</head>
<body class="admin-dashboard pharmacy-admin-dashboard">
<aside class="admin-sidebar" id="admin-sidebar" aria-label="Navigation du back-office">
    <div class="admin-sidebar-header">
        <a class="wordmark" href="liste.php" aria-label="FADFED, administration">FADFED<span>.</span></a>
        <button type="button" class="sidebar-toggle" id="btn-sidebar-toggle" aria-controls="admin-sidebar" aria-expanded="true" aria-label="Réduire le menu" title="Réduire le menu">
            <span class="sidebar-toggle-icon" aria-hidden="true">‹</span>
            <span class="sidebar-toggle-label">Réduire le menu</span>
        </button>
    </div>
    <p class="admin-sidebar-title">Administration</p>
    <nav class="admin-sidebar-links" aria-label="Fonctionnalités admin">
        <a href="liste.php" aria-label="Gestion des utilisateurs" title="Gestion des utilisateurs">
            <svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                <path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"></path><circle cx="9" cy="7" r="4"></circle>
                <path d="M22 21v-2a4 4 0 0 0-3-3.87"></path><path d="M16 3.13a4 4 0 0 1 0 7.75"></path>
            </svg>
            <span class="sidebar-link-label">Gestion des utilisateurs</span>
        </a>
        <a href="pharmacies.php" aria-current="page" aria-label="Liste des pharmacies" title="Liste des pharmacies">
            <svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                <path d="M3 10h18M5 10v10h14V10M4 10l2-6h12l2 6M9 14h6M9 20v-4h6v4"></path>
            </svg>
            <span class="sidebar-link-label">Liste des pharmacies</span>
        </a>
        <a href="../frontOffice/index.php" aria-label="Voir le site" title="Voir le site">
            <svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                <path d="m3 10 9-7 9 7"></path><path d="M5 9v12h14V9"></path><path d="M9 21v-7h6v7"></path>
            </svg>
            <span class="sidebar-link-label">Voir le site</span>
        </a>
    </nav>
    <details class="profile-menu">
        <summary class="profile-nav-link" aria-label="Ouvrir le menu de <?= htmlspecialchars($adminProfilePseudo, ENT_QUOTES, 'UTF-8') ?>">
            <?php if ($adminProfilePhotoUrl !== null): ?>
            <img class="profile-nav-image" src="<?= htmlspecialchars($adminProfilePhotoUrl, ENT_QUOTES, 'UTF-8') ?>" alt="">
            <?php else: ?>
            <span class="profile-nav-avatar"><?= htmlspecialchars(strtoupper(substr($adminProfilePseudo, 0, 1)), ENT_QUOTES, 'UTF-8') ?></span>
            <?php endif; ?>
            <span class="profile-nav-name"><?= htmlspecialchars($adminProfilePseudo, ENT_QUOTES, 'UTF-8') ?></span>
        </summary>
        <div class="profile-menu-dropdown" role="group" aria-label="Options du profil">
            <a href="../frontOffice/profile.php">Mon profil</a>
            <a href="../../control/userControl.php?action=logout">Déconnexion</a>
        </div>
    </details>
</aside>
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
<script src="../assets/js/profile-menu.js" defer></script>
<script src="../assets/js/pharmacy-admin-list.js?v=20261202-1" defer></script>
</body>
</html>
