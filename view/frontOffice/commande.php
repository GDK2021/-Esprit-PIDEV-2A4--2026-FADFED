<?php
require_once __DIR__ . '/../../control/userControl.php';
$authenticatedUser = current_authenticated_user();
$canReserve = $authenticatedUser !== null && in_array($authenticatedUser['role'], ['patient', 'pro'], true);
$csrfToken = htmlspecialchars(app_csrf_token(), ENT_QUOTES, 'UTF-8');
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Rechercher un médicament — FADFED</title>
    <link rel="stylesheet" href="../assets/css/navigation.css?v=20261228-4">
    <link rel="stylesheet" href="../assets/css/profile.css?v=20261129-2">
    <link rel="stylesheet" href="../assets/css/pharmacy.css?v=20261201-2">
    <link rel="stylesheet" href="../assets/css/theme.css?v=20261223-3">
</head>
<body>
    <?php require_once __DIR__ . '/../includes/navbar.php'; ?>
    <main class="pharmacy-shell order-page">
        <section class="pharmacy-hero">
            <div class="pharmacy-hero-copy">
                <p class="eyebrow pharmacy-eyebrow"><span class="pharmacy-eyebrow-dot" aria-hidden="true"></span> Disponibilités en pharmacie</p>
                <h1>Trouvez vos médicaments <span>sans faire le tour des pharmacies.</span></h1>
                <p class="pharmacy-intro">Composez votre liste, comparez les stocks autour de vous et réservez avant de vous déplacer.</p>
                <div class="pharmacy-benefits" aria-label="Avantages du service">
                    <span><b>01</b> Une recherche centralisée</span>
                    <span><b>02</b> Moins d’arrêts si possible</span>
                    <span><b>03</b> Stock réservé 30 minutes</span>
                </div>
            </div>
            <div class="pharmacy-hero-art" aria-hidden="true">
                <div class="pharmacy-hero-glow"></div>
                <div class="pharmacy-cross-card">
                    <span class="pharmacy-cross">+</span>
                    <span>Votre recherche<br>commence ici</span>
                </div>
                <div class="pharmacy-float-card pharmacy-float-top"><span>✓</span> Disponibilités vérifiées</div>
                <div class="pharmacy-float-card pharmacy-float-bottom"><span>↗</span> Itinéraire prêt à partir</div>
            </div>
        </section>

        <div class="pharmacy-order-layout">
        <?php if (!$canReserve): ?>
        <section class="pharmacy-panel pharmacy-auth-prompt">
            <span class="pharmacy-auth-icon" aria-hidden="true">↗</span>
            <div>
                <p class="pharmacy-step-label">PRÊT À COMMENCER ?</p>
                <h2>Connectez-vous pour rechercher.</h2>
                <p>Votre compte vous permet de sélectionner les médicaments, réserver les quantités disponibles et retrouver votre itinéraire.</p>
                <div class="pharmacy-auth-actions">
                    <a class="pharmacy-button" href="login.php">Se connecter</a>
                    <a class="pharmacy-button secondary" href="register.php">Créer un compte</a>
                </div>
            </div>
        </section>
        <?php else: ?>
        <form id="medicine-search-form" class="pharmacy-panel">
            <input type="hidden" name="csrf_token" value="<?= $csrfToken ?>">
            <div class="pharmacy-panel-heading">
                <span class="pharmacy-step-label">ÉTAPE 1 — VOTRE LISTE</span>
                <h2>Quels médicaments recherchez-vous ?</h2>
                <p>Cochez les médicaments et indiquez la quantité souhaitée.</p>
            </div>
            <div class="pharmacy-location">
                <button type="button" class="pharmacy-button secondary" id="locate-me"><span aria-hidden="true">⌖</span> Utiliser ma position</button>
                <span id="location-status" aria-live="polite">Position facultative, utilisée pour rapprocher les pharmacies proposées et préparer l’itinéraire.</span>
            </div>
            <div id="medicine-list" class="medicine-list" aria-live="polite"></div>
            <p id="catalog-message" class="pharmacy-message" role="status"></p>
            <div class="pharmacy-search-actions">
                <span>Vous pourrez confirmer la réservation après avoir consulté le résultat.</span>
                <button type="submit" class="pharmacy-button">Rechercher les disponibilités <span aria-hidden="true">→</span></button>
            </div>
        </form>
        <section id="search-results" class="pharmacy-panel" hidden aria-live="polite">
            <div class="pharmacy-panel-heading">
                <span class="pharmacy-step-label">ÉTAPE 2 — DISPONIBILITÉS</span>
                <h2>Votre résultat</h2>
            </div>
            <p id="search-message" class="pharmacy-message"></p>
            <div id="pharmacy-results"></div>
            <button id="reserve-button" class="pharmacy-button pharmacy-reserve-button" type="button" hidden>Confirmer la réservation <span aria-hidden="true">→</span></button>
            <p id="reservation-message" class="pharmacy-message" role="status"></p>
            <a id="maps-link" class="pharmacy-button maps-button" href="#" target="_blank" rel="noopener noreferrer" hidden>Ouvrir l’itinéraire dans Google Maps</a>
            <p class="pharmacy-note">La réservation est conservée pendant 30 minutes. Pour les médicaments soumis à prescription, la réservation ne remplace ni la vérification de l’ordonnance ni la décision du pharmacien.</p>
        </section>
        <?php endif; ?>
        </div>
    </main>
    <?php if ($canReserve): ?>
    <script src="../assets/js/pharmacy-search.js" defer></script>
    <?php endif; ?>
</body>
</html>
