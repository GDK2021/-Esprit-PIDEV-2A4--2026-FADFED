<?php
require_once __DIR__ . '/../../control/userControl.php';
$authUser = current_authenticated_user();
if ($authUser === null) {
    header('Location: login.php');
    exit;
}
$csrfToken = htmlspecialchars(app_csrf_token(), ENT_QUOTES, 'UTF-8');
ob_start();
?>
<link rel="stylesheet" href="../assets/css/recommandations.css?v=20261228-1">
<section class="garden-page recommandations-page" id="recommandations-page" data-csrf="<?= $csrfToken ?>">
    <header class="garden-heading">
        <p class="garden-eyebrow">Mon espace</p>
        <h1>Mes recommandations</h1>
        <p>Indiquez votre niveau de stress pour obtenir des suggestions à partir de vos séances précédentes.</p>
    </header>
    <section class="garden-card recommandations-form-card">
        <form id="recommandations-form">
            <div class="garden-field">
                <label for="reco-stress">Votre niveau de stress actuel : <strong id="reco-stress-value">5</strong> / 10</label>
                <input id="reco-stress" type="range" min="1" max="10" step="1" value="5">
            </div>
            <button type="submit" class="garden-button" id="reco-submit">Voir mes recommandations</button>
        </form>
    </section>
    <p id="reco-message" class="garden-message" role="status" aria-live="polite"></p>
    <div id="reco-summary" class="reco-summary" hidden></div>
    <section id="reco-list" class="reco-list" aria-live="polite"></section>
</section>
<script src="../assets/js/recommandations.js?v=20261228-1" defer></script>
<?php
$pageContent = ob_get_clean();
require __DIR__ . '/../layout.php';
