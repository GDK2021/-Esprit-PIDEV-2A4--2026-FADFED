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
    <meta name="csrf-token" content="<?= htmlspecialchars(app_csrf_token(), ENT_QUOTES, 'UTF-8') ?>">
    <title>Détail de la pharmacie — FADFED</title>
    <link rel="stylesheet" href="../assets/css/navigation.css">
    <link rel="stylesheet" href="../assets/css/liste.css?v=20261202-1">
    <link rel="stylesheet" href="../assets/css/profile.css?v=20261129-2">
    <link rel="stylesheet" href="../assets/css/backoffice.css?v=20261201-2">
    <link rel="stylesheet" href="../assets/css/pharmacy.css?v=20261206-3">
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
    <section class="card pharmacy-admin-card pharmacy-detail-card">
        <a class="pharmacy-back-link" href="pharmacies.php">← Retour à la liste des pharmacies</a>
        <p class="pharmacy-admin-eyebrow">ADMINISTRATION · PHARMACIES</p>
        <h1 id="pharmacy-title">Détail de la pharmacie</h1>
        <p id="pharmacy-detail-message" class="msg" role="status" aria-live="polite">Chargement des informations…</p>
        <div id="pharmacy-detail" hidden>
            <p id="pharmacy-action-message" class="msg admin-mutation-message" role="status" aria-live="polite"></p>
            <dl class="pharmacy-detail-summary">
                <div><dt>Statut</dt><dd id="pharmacy-status"></dd></div>
                <div><dt>Adresse</dt><dd id="pharmacy-address"></dd></div>
                <div><dt>Téléphone</dt><dd id="pharmacy-phone"></dd></div>
                <div><dt>Pharmacien</dt><dd id="pharmacy-owner"></dd></div>
                <div><dt>E-mail</dt><dd id="pharmacy-email"></dd></div>
                <div><dt>Inscription</dt><dd id="pharmacy-created"></dd></div>
            </dl>

            <section class="pharmacy-admin-section">
                <h2>Stock disponible</h2>
                <p class="pharmacy-note">La quantité de chaque arrivage correspond au stock non réservé. Les réservations actives sont suivies séparément. Les arrivages sans date ou périmés ne peuvent pas être réservés.</p>
                <div class="wrap pharmacy-approval-wrap">
                    <table class="pharmacy-approval-table">
                        <thead><tr><th>Médicament</th><th>Dosage</th><th>Forme</th><th>Quantité</th><th>Dernière mise à jour</th></tr></thead>
                        <tbody id="stock-rows"></tbody>
                    </table>
                </div>
                <p id="stock-empty" class="empty" hidden>Aucun médicament dans le stock.</p>
            </section>

            <section class="pharmacy-admin-section">
                <h2>Réservations en cours</h2>
                <p class="pharmacy-note">La quantité peut être ajustée pour cette pharmacie. Supprimer une réservation la supprime pour toutes les pharmacies qui y participent.</p>
                <div class="wrap pharmacy-approval-wrap">
                    <table class="pharmacy-approval-table">
                        <thead><tr><th>Réservation</th><th>Client</th><th>Médicaments</th><th>Créée le</th><th>Expire le</th><th>État</th><th>Actions</th></tr></thead>
                        <tbody id="active-reservation-rows"></tbody>
                    </table>
                </div>
                <p id="active-reservations-empty" class="empty" hidden>Aucune réservation en cours.</p>
            </section>

            <section class="pharmacy-admin-section">
                <h2>Réservations expirées à traiter</h2>
                <p class="pharmacy-note">Après expiration, choisissez si le client a récupéré les produits. « Récupérée » conserve le stock déduit; « Non récupérée » restitue les quantités de cette pharmacie.</p>
                <div class="wrap pharmacy-approval-wrap">
                    <table class="pharmacy-approval-table">
                        <thead><tr><th>Réservation</th><th>Client</th><th>Médicaments</th><th>Créée le</th><th>Expirée le</th><th>Actions</th></tr></thead>
                        <tbody id="pending-reservation-rows"></tbody>
                    </table>
                </div>
                <p id="pending-reservations-empty" class="empty" hidden>Aucune réservation expirée en attente de décision.</p>
            </section>

            <section class="pharmacy-admin-section">
                <h2>Historique des réservations traitées</h2>
                <p class="pharmacy-note">Les décisions sont enregistrées par pharmacie. Cet historique ne constitue pas un historique de ventes.</p>
                <div class="wrap pharmacy-approval-wrap">
                    <table class="pharmacy-approval-table">
                        <thead><tr><th>Réservation</th><th>Client</th><th>Médicaments</th><th>Créée le</th><th>Expirée le</th><th>Résultat</th><th>Actions</th></tr></thead>
                        <tbody id="processed-reservation-rows"></tbody>
                    </table>
                </div>
                <p id="processed-reservations-empty" class="empty" hidden>Aucune réservation traitée.</p>
            </section>
        </div>
    </section>
</main>
<dialog id="action-confirm-dialog" class="action-confirm-dialog" aria-labelledby="action-confirm-title" aria-describedby="action-confirm-message">
    <h2 id="action-confirm-title">Confirmer l’action</h2>
    <p id="action-confirm-message"></p>
    <form method="dialog" class="action-confirm-actions">
        <button type="submit" value="cancel" class="action-confirm-button secondary">Annuler</button>
        <button id="action-confirm-submit" type="submit" value="confirm" class="action-confirm-button">Confirmer</button>
    </form>
</dialog>
<script src="../assets/js/profile-menu.js" defer></script>
<script src="../assets/js/action-confirm.js?v=20261206-1" defer></script>
<script src="../assets/js/pharmacy-admin-detail.js?v=20261206-5" defer></script>
</body>
</html>
