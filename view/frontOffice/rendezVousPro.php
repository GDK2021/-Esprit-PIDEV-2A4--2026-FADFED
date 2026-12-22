<?php
declare(strict_types=1);

require_once __DIR__ . '/../../control/userControl.php';
$auth = current_authenticated_user();
if ($auth === null) {
    header('Location: login.php');
    exit;
}
if ($auth['role'] !== 'pro') {
    http_response_code(403);
    exit('Cette page est réservée aux professionnels.');
}

$csrf = htmlspecialchars(app_csrf_token(), ENT_QUOTES, 'UTF-8');
$appBaseUrl = rtrim(dirname($_SERVER['SCRIPT_NAME'] ?? '', 3), '/');
$assetsUrl = $appBaseUrl . '/view/assets';
$apiUrl = $appBaseUrl . '/control/rendezVousControl.php';
ob_start();
?>
<link rel="stylesheet" href="<?= htmlspecialchars($assetsUrl . '/css/rendez-vous-fiche.css', ENT_QUOTES, 'UTF-8') ?>">
<section class="rv-page" id="pro-rv"
         data-csrf="<?= $csrf ?>"
         data-api="<?= htmlspecialchars($apiUrl, ENT_QUOTES, 'UTF-8') ?>">
    <header class="rv-heading">
        <p class="rv-eyebrow">Espace professionnel</p>
        <h1>Rendez-vous des patients</h1>
        <p>Consultez les demandes, confirmez les rendez-vous et remplissez la fiche après la consultation.</p>
    </header>
    <p id="pro-rv-message" class="rv-message" role="status" aria-live="polite" hidden></p>
    <div id="pro-rv-list" class="rv-list" aria-live="polite"></div>
    <p id="pro-rv-empty" class="rv-empty" hidden>Aucun rendez-vous pour le moment.</p>
</section>
<script src="<?= htmlspecialchars($assetsUrl . '/js/rendez-vous-pro.js', ENT_QUOTES, 'UTF-8') ?>" defer></script>
<?php
$pageContent = ob_get_clean();
require __DIR__ . '/../layout.php';
