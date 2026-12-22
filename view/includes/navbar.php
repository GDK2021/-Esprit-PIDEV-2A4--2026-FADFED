<?php $authenticatedUser = current_authenticated_user(); ?>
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
        <div class="nav-links">
<<<<<<< HEAD
            <a href="../frontOffice/index.php">Accueil</a>
            <a href="../frontOffice/publications.php">Publications</a>
            <?php if ($authenticatedUser === null): ?>
            <a href="../frontOffice/login.php">Connexion</a>
            <a href="../frontOffice/register.php">Inscription</a>
            <a href="../BackOffice/login.php">Espace admin</a>
            <?php else: ?>
            <a href="../frontOffice/garden.php">Mon jardin</a>
            <a href="../frontOffice/suivi.php">Mon suivi</a>
            <a href="../frontOffice/exercices.php">Exercices</a>
            <?php if ($authenticatedUser['role'] === 'patient'): ?>
            <a href="../frontOffice/rendezVous.php">Prendre rendez-vous</a>
            <?php elseif ($authenticatedUser['role'] === 'pro'): ?>
            <a href="../frontOffice/rendezVousPro.php">Rendez-vous patients</a>
            <?php endif; ?>
            <?php if ($authenticatedUser['role'] === 'admin'): ?>
            <a href="../BackOffice/liste.php">Administration</a>
            <?php endif; ?>
=======

                       <a href="../frontOffice/publications.php">Publications</a>
            <a href="../frontOffice/commande.php">Médicaments</a>

            <?php if ($authenticatedUser === null): ?>
            <a href="../frontOffice/login.php">Connexion</a>
            <a href="../frontOffice/register.php">Inscription</a>
            <?php else: ?>
            <?php if ($authenticatedUser['role'] === 'admin'): ?>
            <a href="../BackOffice/liste.php">Administration</a>
            <?php endif; ?>
            <?php if ($authenticatedUser['role'] === 'pharmacien'): ?>
            <a href="../frontOffice/pharmacien.php">Mon stock</a>
            <a href="../frontOffice/reservations.php">Réservations</a>
            <?php endif; ?>
>>>>>>> 33a1e1b5bc757bd801dd7bf66f228b891ec66967
            <?php endif; ?>
        </div>
        <?php if ($authenticatedUser !== null): ?>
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
                <a href="../../control/userControl.php?action=logout">Déconnexion</a>
            </div>
        </details>
        <?php else: ?>
        <a class="button button-small" href="../frontOffice/index.php#ressources">Prendre soin de moi <span aria-hidden="true">↗</span></a>
        <?php endif; ?>
    </nav>
</header>
<script src="../assets/js/profile-menu.js" defer></script>