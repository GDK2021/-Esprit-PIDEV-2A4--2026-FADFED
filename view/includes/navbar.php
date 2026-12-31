<?php $authenticatedUser = current_authenticated_user(); ?>
<link rel="stylesheet" href="../assets/css/design.css?v=9">
<script src="../assets/js/ui.js?v=1" defer></script>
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
        $navigationIcons = [
            'home' => '<path d="m3 10 9-7 9 7"/><path d="M5 9.5V21h14V9.5"/><path d="M9 21v-6h6v6"/>',
            'publications' => '<path d="M6 3h9l4 4v14H6z"/><path d="M14 3v5h5M9 12h7M9 16h7"/>',
            'medicine' => '<path d="M10.5 20.5a5.7 5.7 0 0 1-8-8l7-7a5.7 5.7 0 1 1 8 8l-7 7z"/><path d="m7.5 8.5 8 8"/>',
            'questionnaire' => '<rect x="5" y="4" width="14" height="18" rx="2"/><path d="M9 4V2h6v4H9zM9 12h6M9 16h6"/>',
            'login' => '<path d="m10 17 5-5-5-5M15 12H3"/><path d="M12 3h7a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-7"/>',
            'register' => '<circle cx="9" cy="8" r="4"/><path d="M3 21v-2a6 6 0 0 1 12 0v2M19 8v6m-3-3h6"/>',
            'garden' => '<path d="M12 21v-9"/><path d="M12 12C5 12 4 7 4 4c5 0 9 2 9 8"/><path d="M12 14c0-5 4-8 8-8 0 4-1 8-8 9"/>',
            'followup' => '<path d="M3 12h4l3-8 4 16 3-8h4"/>',
            'wellbeing' => '<circle cx="12" cy="12" r="9"/><path d="M8 14s1.5 2 4 2 4-2 4-2M9 9h.01M15 9h.01"/>',
            'shop' => '<path d="M5 8h14l-1 13H6L5 8zM9 8V6a3 3 0 0 1 6 0v2"/>',
            'exercise' => '<path d="M6 7v10M4 9v6M18 7v10M20 9v6M6 12h12"/>',
            'recommendations' => '<path d="m12 3 2.3 6.7L21 12l-6.7 2.3L12 21l-2.3-6.7L3 12l6.7-2.3L12 3z"/>',
            'appointment' => '<rect x="3" y="5" width="18" height="16" rx="2"/><path d="M16 3v4M8 3v4M3 10h18m-13 5 2 2 4-4"/>',
            'patients' => '<path d="M16 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="10" cy="7" r="4"/><path d="M20 21v-2a4 4 0 0 0-3-3.87M16 3.13a4 4 0 0 1 0 7.75"/>',
            'admin' => '<path d="M12 22s8-4 8-11V5l-8-3-8 3v6c0 7 8 11 8 11z"/><path d="m9 12 2 2 4-4"/>',
            'dashboard' => '<path d="M3 3v18h18"/><path d="m19 9-5 5-4-4-5 5"/><path d="M15 9h4v4"/>',
            'stock' => '<path d="m12 3 9 5-9 5-9-5 9-5z"/><path d="m3 12 9 5 9-5M3 16l9 5 9-5M12 8v5"/>',
            'reservations' => '<path d="M6 3h12v18H6z"/><path d="M9 8h6M9 12h6m-6 4 2 2 4-4"/>',
            'care' => '<path d="M20.8 8.6c0 5.4-8.8 11-8.8 11s-8.8-5.6-8.8-11A4.6 4.6 0 0 1 12 6.2a4.6 4.6 0 0 1 8.8 2.4z"/>',
        ];
        $navigationItems = [
            ['href' => '../frontOffice/index.php', 'label' => 'Accueil', 'icon' => 'home'],
            ['href' => '../frontOffice/publications.php', 'label' => 'Publications', 'icon' => 'publications'],
            ['href' => '../frontOffice/commande.php', 'label' => 'Médicaments', 'icon' => 'medicine'],
            ['href' => '../frontOffice/questionnaire.php', 'label' => 'Questionnaire', 'icon' => 'questionnaire'],
        ];
        if ($authenticatedUser === null) {
            $navigationItems[] = ['href' => '../frontOffice/login.php', 'label' => 'Connexion', 'icon' => 'login'];
            $navigationItems[] = ['href' => '../frontOffice/register.php', 'label' => 'Inscription', 'icon' => 'register'];
        } else {
            $navigationItems = array_merge($navigationItems, [
                ['href' => '../frontOffice/garden.php', 'label' => 'Mon jardin', 'icon' => 'garden'],
                ['href' => '../frontOffice/suivi.php', 'label' => 'Mon suivi', 'icon' => 'followup'],
                ['href' => '../frontOffice/bienetre.php', 'label' => 'Mon bien-être', 'icon' => 'wellbeing'],
                ['href' => '../frontOffice/boutique.php', 'label' => 'Boutique', 'icon' => 'shop'],
                ['href' => '../frontOffice/exercices.php', 'label' => 'Exercices', 'icon' => 'exercise'],
                ['href' => '../frontOffice/recommandations.php', 'label' => 'Mes recommandations', 'icon' => 'recommendations'],
            ]);
            if ($authenticatedUser['role'] === 'patient') {
                $navigationItems[] = ['href' => '../frontOffice/rendezVous.php', 'label' => 'Prendre rendez-vous', 'icon' => 'appointment'];
            } elseif ($authenticatedUser['role'] === 'pro') {
                $navigationItems[] = ['href' => '../frontOffice/rendezVousPro.php', 'label' => 'Rendez-vous patients', 'icon' => 'patients'];
            }
            if ($authenticatedUser['role'] === 'admin') {
                $navigationItems[] = ['href' => '../BackOffice/liste.php', 'label' => 'Espace admin', 'icon' => 'admin'];
            }
            if ($authenticatedUser['role'] === 'pharmacien') {
                $navigationItems = array_merge($navigationItems, [
                    ['href' => '../frontOffice/dashboard-pharmacien.php', 'label' => 'Tableau de bord', 'icon' => 'dashboard'],
                    ['href' => '../frontOffice/pharmacien.php', 'label' => 'Mon stock', 'icon' => 'stock'],
                    ['href' => '../frontOffice/reservations.php', 'label' => 'Réservations', 'icon' => 'reservations'],
                ]);
            }
        }
        ?>
        <a class="wordmark" href="../frontOffice/index.php#accueil" aria-label="FADFED, accueil"><svg class="wordmark-mark" viewBox="0 0 200 200" aria-hidden="true"><path fill="#7ab2d6" d="M100 26c53 0 90 32 90 74s-37 74-90 74c-13 0-25-2-36-6l-42 20 12-40C19 134 10 118 10 100c0-42 37-74 90-74z"/><path fill="#9dbf9f" d="M140 48c-4-30 18-46 54-44 2 34-20 52-54 44z"/><path fill="none" stroke="#33445b" stroke-width="11" stroke-linecap="round" d="M58 88q13-15 26 0M116 88q13-15 26 0M70 116q30 28 60 0"/></svg>FADFED<span>.</span></a>
        <?php
        $mainPages = [
            'patient' => ['index.php', 'suivi.php', 'garden.php', 'exercices.php', 'rendezVous.php'],
            'pro' => ['index.php', 'publications.php', 'rendezVousPro.php', 'exercices.php'],
            'pharmacien' => ['dashboard-pharmacien.php', 'pharmacien.php', 'reservations.php', 'publications.php'],
            'admin' => ['index.php', 'liste.php', 'publications.php', 'exercices.php'],
        ][$authenticatedUser['role'] ?? ''] ?? null;
        $mainItems = $mainPages === null ? $navigationItems
            : array_values(array_filter($navigationItems, fn ($item) => in_array(basename($item['href']), $mainPages, true)));
        $moreItems = $mainPages === null ? []
            : array_values(array_filter($navigationItems, fn ($item) => !in_array(basename($item['href']), $mainPages, true)));
        $currentPage = basename($_SERVER['SCRIPT_NAME']);
        $navLink = static function (array $item) use ($currentPage): void {
            printf('<a href="%s"%s>%s</a>', htmlspecialchars($item['href'], ENT_QUOTES, 'UTF-8'),
                basename($item['href']) === $currentPage ? ' aria-current="page"' : '',
                htmlspecialchars($item['label'], ENT_QUOTES, 'UTF-8'));
        };
        ?>
        <div class="nav-links">
            <?php foreach ($mainItems as $item) { $navLink($item); } ?>
            <?php if ($moreItems !== []): ?>
            <details class="nav-more">
                <summary<?= in_array($currentPage, array_map(fn ($item) => basename($item['href']), $moreItems), true) ? ' aria-current="true"' : '' ?>>Plus</summary>
                <div class="nav-more-list">
                    <?php foreach ($moreItems as $item) { $navLink($item); } ?>
                </div>
            </details>
            <?php endif; ?>
        </div>
        <button type="button" class="help-button" popovertarget="aide">Besoin d’aide ?</button>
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
        <?php endif; ?>
    </nav>
</header>
<div id="aide" class="help-panel" popover role="dialog" aria-labelledby="aide-titre">
    <h2 id="aide-titre">Tu n’as pas à rester seul·e.</h2>
    <p>Si tu es en danger ou si tu penses à te faire du mal, appelle maintenant.</p>
    <a class="help-call" href="tel:190">Appeler le SAMU : 190</a>
    <p>Tu peux aussi aller aux urgences les plus proches, ou parler tout de suite à une personne de confiance.</p>
    <button type="button" class="help-close" popovertarget="aide" popovertargetaction="hide">Fermer</button>
</div>
<?php
if ($authenticatedUser !== null && $authenticatedUser['role'] === 'patient') {
    require_once __DIR__ . '/../../model/wallet.php';
    try {
        $today = (new DateTimeImmutable('now', new DateTimeZone('Africa/Tunis')))->format('Y-m-d');
        $streak = (new wallet(getPDO()))->claimStreak((int) $authenticatedUser['id'], $today);
        if ($streak !== null) {
            printf('<div id="streak-info" hidden data-days="%d" data-coins="%d" data-next="%d" data-tree="%s"></div>'
                . '<script src="../assets/js/streak.js" defer></script>', $streak['days'], $streak['coins'], $streak['next'],
                htmlspecialchars($streak['tree'], ENT_QUOTES, 'UTF-8'));
        }
    } catch (PDOException $e) {
        error_log($e->getMessage()); // a reward problem must never block the page
    }
}
?>
<script src="../assets/js/profile-menu.js?v=20261229-1" defer></script>