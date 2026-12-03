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
?>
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
        <a href="liste.php"<?= $activeAdminPage === 'users' ? ' aria-current="page"' : '' ?> aria-label="Gestion des utilisateurs" title="Gestion des utilisateurs">
            <svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                <path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"></path>
                <circle cx="9" cy="7" r="4"></circle>
                <path d="M22 21v-2a4 4 0 0 0-3-3.87"></path>
                <path d="M16 3.13a4 4 0 0 1 0 7.75"></path>
            </svg>
            <span class="sidebar-link-label">Gestion des utilisateurs</span>
        </a>
        <a href="publications.php"<?= $activeAdminPage === 'publications' ? ' aria-current="page"' : '' ?> aria-label="Gestion des publications" title="Gestion des publications">
            <svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                <path d="M14 3H6a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V9z"></path>
                <path d="M14 3v6h6"></path>
                <path d="M8 13h8M8 17h5"></path>
            </svg>
            <span class="sidebar-link-label">Gestion des publications</span>
        </a>
        <a href="trees.php"<?= $activeAdminPage === 'trees' ? ' aria-current="page"' : '' ?> aria-label="Gestion des arbres" title="Gestion des arbres">
            <svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                <path d="M12 22v-6"></path>
                <path d="M12 16c-4 0-7-2.6-7-6 0-2.2 1.5-4 3.4-4.6C9 3.6 10.3 2 12 2s3 1.600 3.600 3.400C17.500 6 19 7.800 19 10c0 3.400-3 6-7 6z"></path>
            </svg>
            <span class="sidebar-link-label">Gestion des arbres</span>
        </a>
        <a href="maps.php"<?= $activeAdminPage === 'maps' ? ' aria-current="page"' : '' ?> aria-label="Gestion des maps" title="Gestion des maps">
            <svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                <path d="M9 4 3 6v14l6-2 6 2 6-2V4l-6 2z"></path>
                <path d="M9 4v14M15 6v14"></path>
            </svg>
            <span class="sidebar-link-label">Gestion des maps</span>
        </a>
        <a href="../frontOffice/index.php" aria-label="Voir le site" title="Voir le site">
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
            <a href="../../control/userControl.php?action=logout">Déconnexion</a>
        </div>
    </details>
</aside>
