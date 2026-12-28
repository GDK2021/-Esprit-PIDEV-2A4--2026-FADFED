<?php $authenticatedUser = current_authenticated_user(); ?>
<link rel="stylesheet" href="../assets/css/fadfed-ui.css?v=1">
<header class="site-header">
    <nav class="navigation" aria-label="Navigation principale">
        <?php
        $navProfile = null;
        if ($authenticatedUser !== null) {
            require_once __DIR__ . '/../../control/userControl.php';
            $profileStatement = getPDO()->prepare('SELECT pseudo, photo_profil FROM user WHERE id_user = :id');
            $profileStatement->execute([':id' => $authenticatedUser['id']]);
            $navProfile = $profileStatement->fetch() ?: null;
        }
        $profilePseudo = is_array($navProfile) ? (string) $navProfile['pseudo'] : 'Mon profil';
        $profilePhoto = is_array($navProfile) ? $navProfile['photo_profil'] : null;
        $profilePhotoUrl = is_string($profilePhoto)
            && preg_match('~^assets/uploads/profiles/profile_\d+_[a-f0-9]{32}\.(?:jpg|png|webp)$~', $profilePhoto)
                ? '../' . $profilePhoto
                : null;
        ?>
        <a class="wordmark" href="../frontOffice/index.php#accueil" aria-label="FADFED, accueil">FADFED<span>.</span></a>
        <div class="nav-links<?= $authenticatedUser !== null && $authenticatedUser['role'] === 'pharmacien' ? ' nav-links-pharmacien' : '' ?>">
            <a href="../frontOffice/index.php">Accueil</a>
            
            <a href="../frontOffice/publications.php">Publications</a>
            <a href="../frontOffice/commande.php">Médicaments</a>
            <a href="../frontOffice/questionnaire.php">Questionnaire</a>
            <?php if ($authenticatedUser === null): ?>
            <a href="../frontOffice/login.php">Connexion</a>
            <a href="../frontOffice/register.php">Inscription</a>
            <?php else: ?>
            <a href="../frontOffice/garden.php">Mon jardin</a>
            <a href="../frontOffice/suivi.php">Mon suivi</a>
            <a href="../frontOffice/bienetre.php">Mon bien-être</a>
            <a href="../frontOffice/boutique.php">Boutique</a>
            <a href="../frontOffice/exercices.php">Exercices</a>
            <?php if ($authenticatedUser['role'] === 'patient'): ?>
            <a href="../frontOffice/rendezVous.php">Prendre rendez-vous</a>
            <?php elseif ($authenticatedUser['role'] === 'pro'): ?>
            <a href="../frontOffice/rendezVousPro.php">Rendez-vous patients</a>
            <?php endif; ?>
            <?php if ($authenticatedUser['role'] === 'admin'): ?>
            <a href="../BackOffice/liste.php">Espace admin</a>
            <?php endif; ?>
            <?php if ($authenticatedUser['role'] === 'pharmacien'): ?>
            <a href="../frontOffice/dashboard-pharmacien.php">Tableau de bord</a>
            <a href="../frontOffice/pharmacien.php">Mon stock</a>
            <a href="../frontOffice/reservations.php">Réservations</a>
            <?php endif; ?>
            <?php endif; ?>
        </div>
        <?php if ($authenticatedUser !== null): ?>
        <a class="coin-badge" href="../frontOffice/boutique.php" hidden>🪙 <span></span></a>
        <details class="profile-menu">
            <summary class="profile-nav-link" aria-label="Ouvrir le menu de <?= htmlspecialchars($profilePseudo, ENT_QUOTES, 'UTF-8') ?>">
                <?php if ($profilePhotoUrl !== null): ?>
                <img class="profile-nav-image" src="<?= htmlspecialchars($profilePhotoUrl, ENT_QUOTES, 'UTF-8') ?>" alt="">
                <?php else: ?>
                <span class="profile-nav-avatar"><?= htmlspecialchars(strtoupper(substr($profilePseudo, 0, 1)), ENT_QUOTES, 'UTF-8') ?></span>
                <?php endif; ?>
                <span class="profile-nav-name"><?= htmlspecialchars($profilePseudo, ENT_QUOTES, 'UTF-8') ?></span>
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
        <?php else: ?>
        <a class="button button-small" href="../frontOffice/index.php#ressources">Prendre soin de moi <span aria-hidden="true">↗</span></a>
        <?php endif; ?>
    </nav>
</header>
<script>
document.querySelectorAll('.nav-links a').forEach(a => { if (a.pathname === location.pathname) a.setAttribute('aria-current', 'page'); });
(async () => {
    const badge = document.querySelector('.coin-badge');
    if (!badge) return;
    try {
        const d = await (await fetch('../../control/shopControl.php?action=shop_state', { credentials: 'same-origin' })).json();
        if (d.success) { badge.querySelector('span').textContent = d.balance; badge.hidden = false; }
    } catch (e) {}
})();
</script>
<script src="../assets/js/profile-menu.js?v=20261223-3" defer></script>