<?php
require_once __DIR__ . '/../../control/userControl.php';
if (verified_authenticated_user() === null) {
    header('Location: login.php');
    exit;
}
$csrfToken = htmlspecialchars(app_csrf_token(), ENT_QUOTES, 'UTF-8');
ob_start();
?>
<link rel="stylesheet" href="../assets/css/bienetre.css">
<section class="garden-page wb">
    <header class="garden-heading">
        <h1>Boutique du jardin</h1>
        <p>Chaque suivi complet du jour rapporte 25 pièces, et chaque jour de visite d’affilée ajoute un bonus.</p>
    </header>
    <input type="hidden" id="shop-csrf" value="<?= $csrfToken ?>">
    <div class="garden-card coin-banner">
        <span class="coin">🪙</span>
        <p>Votre solde<br><strong id="shop-balance">…</strong> pièces</p>
        <a class="garden-button" href="suivi.php">Gagner des pièces</a>
    </div>
    <h2>Arbres</h2>
    <div id="shop-trees" class="wb-grid"></div>
    <h2>Terrains</h2>
    <div id="shop-maps" class="wb-grid"></div>
    <p><a class="garden-button" href="garden.php">Aller à mon jardin</a></p>
</section>
<script src="../assets/js/shop.js" defer></script>
<?php
$pageContent = ob_get_clean();
require __DIR__ . '/../layout.php';
