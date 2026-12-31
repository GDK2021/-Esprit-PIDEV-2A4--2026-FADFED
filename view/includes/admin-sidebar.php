<?php


$adminProfileStatement = getPDO()->prepare('SELECT pseudo, photo_profil FROM user WHERE id_user = :id');
$adminProfileStatement->execute([':id' => $authenticatedUser['id']]);
$adminProfile = $adminProfileStatement->fetch() ?: null;
$adminProfilePseudo = is_array($adminProfile) ? (string) $adminProfile['pseudo'] : 'Mon profil';
$adminProfilePhoto = is_array($adminProfile) ? $adminProfile['photo_profil'] : null;
$adminProfilePhotoUrl = is_string($adminProfilePhoto)
    && preg_match('~^assets/uploads/profiles/profile_\d+_[a-f0-9]{32}\.(?:jpg|png|webp)$~', $adminProfilePhoto)
        ? '../' . $adminProfilePhoto
        : null;
$activeAdminPage = $activeAdminPage ?? '';
$adminNbSignalees = null;
try {
    $adminNbSignalees = (int) getPDO()->query(
        'SELECT (SELECT COUNT(*) FROM publication WHERE signale = 1) + (SELECT COUNT(*) FROM commentaire WHERE signale = 1)'
    )->fetchColumn();
} catch (PDOException $e) {
    error_log('admin-sidebar signalement count: ' . $e->getMessage());
}
?>
<link rel="stylesheet" href="../assets/css/theme.css">
<link rel="stylesheet" href="../assets/css/fadfed-ui.css?v=1">
<link rel="stylesheet" href="../assets/css/design.css?v=9">
<link rel="stylesheet" href="../assets/css/admin.css?v=5">
<aside class="admin-sidebar" id="admin-sidebar" aria-label="Navigation du back-office">
    <div class="admin-sidebar-header">
        <a class="wordmark" href="liste.php" aria-label="FADFED, administration"><svg class="wordmark-mark" viewBox="0 0 200 200" aria-hidden="true"><path fill="#7ab2d6" d="M100 26c53 0 90 32 90 74s-37 74-90 74c-13 0-25-2-36-6l-42 20 12-40C19 134 10 118 10 100c0-42 37-74 90-74z"/><path fill="#9dbf9f" d="M140 48c-4-30 18-46 54-44 2 34-20 52-54 44z"/><path fill="none" stroke="#33445b" stroke-width="11" stroke-linecap="round" d="M58 88q13-15 26 0M116 88q13-15 26 0M70 116q30 28 60 0"/></svg>FADFED<span>.</span></a>
        <button type="button" class="sidebar-toggle" aria-controls="admin-sidebar" aria-expanded="true" aria-label="Réduire le menu">
            <span class="sidebar-toggle-icon" aria-hidden="true">‹</span>
        </button>
    </div>
    <p class="admin-sidebar-title">Administration</p>
    <nav class="admin-sidebar-links" aria-label="Fonctionnalités admin">
        <a href="liste.php"<?= $activeAdminPage === 'users' ? ' aria-current="page"' : '' ?> aria-label="Gestion des utilisateurs">
            <svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                <path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"></path>
                <circle cx="9" cy="7" r="4"></circle>
                <path d="M22 21v-2a4 4 0 0 0-3-3.87"></path>
                <path d="M16 3.13a4 4 0 0 1 0 7.75"></path>
            </svg>
            <span class="sidebar-link-label">Gestion des utilisateurs</span>
        </a>
        <a href="publications.php"<?= $activeAdminPage === 'publications' ? ' aria-current="page"' : '' ?> aria-label="Gestion des publications">
            <svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                <path d="M14 3H6a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V9z"></path>
                <path d="M14 3v6h6"></path>
                <path d="M8 13h8M8 17h5"></path>
            </svg>
            <span class="sidebar-link-label">Gestion des publications</span>
            <?php if ($adminNbSignalees === null): ?>
            <span class="sidebar-badge" title="Vérification des signalements indisponible">!<span class="sidebar-badge-sr"> Vérification des signalements indisponible</span></span>
            <?php elseif ($adminNbSignalees > 0): ?>
            <span class="sidebar-badge" title="<?= $adminNbSignalees ?> élément(s) à vérifier"><?= $adminNbSignalees ?><span class="sidebar-badge-sr"> élément(s) à vérifier</span></span>
            <?php endif; ?>
        </a>
        <a href="exercices.php"<?= $activeAdminPage === 'exercices' ? ' aria-current="page"' : '' ?> aria-label="Gestion exercices">
            <svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                <path d="M22 12h-4l-3 9L9 3l-3 9H2"></path>
            </svg>
            <span class="sidebar-link-label">Gestion exercices</span>
        </a>
        <a href="stats-exercices.php"<?= $activeAdminPage === 'stats-exercices' ? ' aria-current="page"' : '' ?> aria-label="Statistiques exercices">
            <svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                <path d="M3 3v18h18"></path><path d="M7 15l4-4 3 3 5-6"></path>
            </svg>
            <span class="sidebar-link-label">Statistiques exercices</span>
        </a>
        <a href="pharmacies.php"<?= $activeAdminPage === 'pharmacies' ? ' aria-current="page"' : '' ?> aria-label="Liste des pharmacies">
            <svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                <path d="M3 10h18M5 10v10h14V10M4 10l2-6h12l2 6M9 14h6M9 20v-4h6v4"></path>
            </svg>
            <span class="sidebar-link-label">Liste des pharmacies</span>
        </a>
        <a href="questionnaire.php"<?= $activeAdminPage === 'questionnaire' ? ' aria-current="page"' : '' ?> aria-label="Gestion du questionnaire">
            <svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                <path d="M9 11l3 3L22 4"></path>
                <path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11"></path>
            </svg>
            <span class="sidebar-link-label">Gestion du questionnaire</span>
        </a>
        <a href="trees.php"<?= $activeAdminPage === 'trees' ? ' aria-current="page"' : '' ?> aria-label="Gestion des arbres">
            <svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                <path d="M12 22v-6"></path>
                <path d="M12 16c-4 0-7-2.6-7-6 0-2.2 1.5-4 3.4-4.6C9 3.6 10.3 2 12 2s3 1.600 3.600 3.400C17.500 6 19 7.800 19 10c0 3.400-3 6-7 6z"></path>
            </svg>
            <span class="sidebar-link-label">Gestion des arbres</span>
        </a>
        <a href="maps.php"<?= $activeAdminPage === 'maps' ? ' aria-current="page"' : '' ?> aria-label="Gestion des maps">
            <svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                <path d="M9 4 3 6v14l6-2 6 2 6-2V4l-6 2z"></path>
                <path d="M9 4v14M15 6v14"></path>
            </svg>
            <span class="sidebar-link-label">Gestion des maps</span>
        </a>
        <a href="shop.php"<?= $activeAdminPage === 'shop' ? ' aria-current="page"' : '' ?> aria-label="Boutique et récompenses">
            <svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M4 8h16l-1 13H5zM9 8V6a3 3 0 0 1 6 0v2"></path></svg>
            <span class="sidebar-link-label">Boutique et récompenses</span>
        </a>
        <a href="../frontOffice/index.php" aria-label="Voir le site">
            <svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                <path d="m3 10 9-7 9 7"></path>
                <path d="M5 9v12h14V9"></path>
                <path d="M9 21v-7h6v7"></path>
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
            <button type="button" class="theme-switch" data-theme-toggle role="switch" aria-label="Thème sombre" aria-checked="false">
                <span class="theme-switch-label">Thème sombre</span>
                <span class="theme-switch-track" aria-hidden="true">
                    <span class="theme-switch-thumb">
                        <svg class="theme-switch-icon theme-switch-sun" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><circle cx="12" cy="12" r="4"></circle><path d="M12 2v2m0 16v2M4.93 4.93l1.42 1.42m11.3 11.3 1.42 1.42M2 12h2m16 0h2M4.93 19.07l1.42-1.42m11.3-11.3 1.42-1.42"></path></svg>
                        <svg class="theme-switch-icon theme-switch-moon" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M20.9 13.1A8.5 8.5 0 0 1 10.9 3.1 8.5 8.5 0 1 0 20.9 13.1Z"></path></svg>
                    </span>
                </span>
            </button>
            <a href="../../control/userControl.php?action=logout">Déconnexion</a>
        </div>
    </details>
</aside>
<div id="admin-sidebar-tooltip" class="admin-sidebar-tooltip" role="tooltip" hidden></div>
<script src="../assets/js/admin-sidebar-tooltip.js?v=20261230-1" defer></script>
