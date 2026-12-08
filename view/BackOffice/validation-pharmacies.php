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
$csrfToken = htmlspecialchars(app_csrf_token(), ENT_QUOTES, 'UTF-8');
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Validation des pharmacies — FADFED</title>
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
            <a class="pharmacy-back-link" href="pharmacies.php">← Retour à la liste des pharmacies</a>
            <div class="top pharmacy-admin-top">
                <div>
                    <p class="pharmacy-admin-eyebrow">ADMINISTRATION · PHARMACIES</p>
                    <h1>Validation des pharmacies</h1>
                    <p class="pharmacy-admin-description">Vérifiez les informations avant d’autoriser une pharmacie à publier ses disponibilités.</p>
                </div>
                <div class="pharmacy-pending-counter" aria-live="polite">
                    <span class="pharmacy-pending-icon" aria-hidden="true">⌛</span>
                    <span><strong id="pending-count">—</strong><small>demande(s) en attente</small></span>
                </div>
            </div>
            <div class="pharmacy-review-note">
                <span aria-hidden="true">i</span>
                <p>Une pharmacie approuvée devient visible dans la recherche de médicaments. Les demandes refusées ne sont pas publiées.</p>
            </div>
            <p id="approval-message" class="msg" role="status" aria-live="polite">Chargement des demandes…</p>
            <div class="wrap pharmacy-approval-wrap">
                <table class="pharmacy-approval-table">
                    <thead><tr><th>Pharmacie</th><th>Pharmacien</th><th>Contact</th><th>Demande reçue</th><th>Décision</th></tr></thead>
                    <tbody id="pending-pharmacies"></tbody>
                </table>
            </div>
            <p id="pending-empty" class="empty pharmacy-approval-empty" hidden>Aucune demande en attente.</p>
        </section>
    </main>
    <script>
        window.pharmacyApprovalCsrf = <?= json_encode($csrfToken, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) ?>;
    </script>
    <script src="../assets/js/profile-menu.js" defer></script>
    <script src="../assets/js/pharmacy-approval.js?v=20261201-2" defer></script>
</body>
</html>
