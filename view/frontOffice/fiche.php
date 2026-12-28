<?php
declare(strict_types=1);

require_once __DIR__ . '/../../control/userControl.php';
$auth = current_authenticated_user();
if ($auth === null) {
    header('Location: login.php');
    exit;
}
if (!in_array($auth['role'], ['patient', 'pro'], true)) {
    http_response_code(403);
    exit('Accès refusé.');
}

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!$id || $id < 1) {
    http_response_code(400);
    exit('Rendez-vous invalide.');
}

$csrf = htmlspecialchars(app_csrf_token(), ENT_QUOTES, 'UTF-8');
$role = htmlspecialchars($auth['role'], ENT_QUOTES, 'UTF-8');
$isPro = $auth['role'] === 'pro';
$appBaseUrl = rtrim(dirname($_SERVER['SCRIPT_NAME'] ?? '', 3), '/');
$assetsUrl = $appBaseUrl . '/view/assets';
$apiUrl = $appBaseUrl . '/control/ficheControl.php';
ob_start();
?>
<link rel="stylesheet" href="<?= htmlspecialchars($assetsUrl . '/css/rendez-vous-fiche.css', ENT_QUOTES, 'UTF-8') ?>">
<section class="rv-page" id="fiche-page"
         data-csrf="<?= $csrf ?>"
         data-id="<?= (int)$id ?>"
         data-role="<?= $role ?>"
         data-api="<?= htmlspecialchars($apiUrl, ENT_QUOTES, 'UTF-8') ?>">
    <header class="rv-heading">
        <p class="rv-eyebrow"><?= $isPro ? 'Espace professionnel' : 'Mon dossier' ?></p>
        <h1>Fiche de consultation</h1>
        <p><?= $isPro ? 'Complétez la fiche avec les informations de la consultation.' : 'Consultez les informations rédigées par votre professionnel.' ?></p>
    </header>
    <p id="fiche-message" class="rv-message" role="status" aria-live="polite" hidden></p>
    <div id="fiche-rv-info" class="rv-card rv-info">Chargement du rendez-vous…</div>
    <form id="fiche-form" class="rv-card" hidden>
        <div class="rv-field">
            <label for="fiche-medicaments">Médicaments / prescription</label>
            <textarea id="fiche-medicaments" name="medicaments" rows="5" maxlength="10000" <?= $isPro ? '' : 'readonly' ?>></textarea>
        </div>
        <div class="rv-field">
            <label for="fiche-conseils">Conseils et recommandations</label>
            <textarea id="fiche-conseils" name="conseils" rows="5" maxlength="10000" <?= $isPro ? '' : 'readonly' ?>></textarea>
        </div>
        <div class="rv-field">
            <label for="fiche-compte-rendu">Compte rendu de consultation</label>
            <textarea id="fiche-compte-rendu" name="compte_rendu" rows="7" maxlength="15000" <?= $isPro ? '' : 'readonly' ?>></textarea>
        </div>
        <?php if ($isPro): ?>
            <button class="rv-button" type="submit" id="fiche-save">Enregistrer la fiche</button>
        <?php endif; ?>
    </form>
    <button class="rv-button rv-button-light" type="button" onclick="window.print()">Imprimer / PDF</button>
    <div id="fiche-historique" class="rv-card" hidden><h2>Historique des consultations</h2><ul></ul></div>
    <a class="rv-back" href="<?= $isPro ? 'rendezVousPro.php' : 'rendezVous.php' ?>">← Retour aux rendez-vous</a>
</section>
<script src="<?= htmlspecialchars($assetsUrl . '/js/fiche-consultation.js', ENT_QUOTES, 'UTF-8') ?>" defer></script>
<?php
$pageContent = ob_get_clean();
require __DIR__ . '/../layout.php';
