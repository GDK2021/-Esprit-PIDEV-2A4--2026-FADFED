<?php
require_once __DIR__ . '/../../control/userControl.php';
if (verified_authenticated_user() === null) {
    header('Location: login.php');
    exit;
}
$csrfToken = htmlspecialchars(app_csrf_token(), ENT_QUOTES, 'UTF-8');
$appointment = is_file(__DIR__ . '/rendezVous.php');
$month = (new DateTimeImmutable('now', new DateTimeZone('Africa/Tunis')))->format('Y-m');
ob_start();
?>
<link rel="stylesheet" href="../assets/css/bienetre.css?v=20261229-1">
<section class="garden-page wb wb-page">
    <header class="garden-heading">
        <p class="garden-eyebrow">Mon espace</p>
        <h1>Mon bien-être</h1>
    </header>

    <div id="wb-alert" class="garden-card wb-alert" role="status" hidden>
        <h2>Ces derniers jours semblent difficiles</h2>
        <p>Vous n’avez pas à traverser cela en restant seul(e). Parler à une personne de confiance ou à un professionnel peut aider.</p>
        <p>En cas de danger immédiat, appelez le SAMU au <a href="tel:190"><strong>190</strong></a>.</p>
        <?php if ($appointment): ?><p><a class="garden-button" href="rendezVous.php">Prendre rendez-vous</a></p><?php endif; ?>
    </div>

    <div class="wb-dash">
    <div class="garden-card cal">
        <div class="cal-head">
            <button type="button" id="cal-prev" aria-label="Mois précédent">‹</button>
            <h2 id="cal-title"></h2>
            <button type="button" id="cal-next" aria-label="Mois suivant">›</button>
        </div>
        <div id="cal-grid" class="cal-grid"></div>
        <p class="garden-hint"><span class="lg good" title="Humeur de 3,5 à 5">▲ Bien</span> <span class="lg medium" title="Humeur de 2,5 à 3,4">■ Moyen</span> <span class="lg low" title="Humeur sous 2,5">▼ Bas</span>
            <button type="button" class="lg tree" id="cal-tree-legend" hidden></button></p>
    </div>
    <div class="wb-side">
    <div class="garden-card wb-day">
        <div id="wb-streak" hidden></div>
        <div id="cal-detail" aria-live="polite"></div>
    </div>

    <div class="wb-tabs">
        <button type="button" data-days="7" aria-pressed="true">7 jours</button>
        <button type="button" data-days="30" aria-pressed="false">30 jours</button>
    </div>
    <div id="wb-cards" class="wb-grid"></div>
    </div>
    </div>
    <div id="wb-charts" class="wb-grid"></div>
    <div id="wb-tip" role="tooltip" hidden></div>

    <div class="garden-card">
        <h2>Constats</h2>
        <ul id="wb-insights"></ul>
        <p class="garden-hint">Basés sur vos 90 derniers jours. Ce sont des tendances observées, pas des causes ni un diagnostic.</p>
    </div>

    <form class="garden-card" action="../../control/reportControl.php" method="get">
        <h2>Rapport mensuel</h2>
        <label>Mois <input type="month" name="month" value="<?= $month ?>" max="<?= $month ?>" required></label>
        <label><input type="checkbox" name="notes" value="1"> Inclure mes notes</label>
        <button class="garden-button" type="submit">Télécharger le PDF</button>
    </form>

    <div class="garden-card">
        <label><input type="checkbox" id="wb-reminder" data-csrf="<?= $csrfToken ?>"> M’envoyer un e-mail les jours où mon suivi n’est pas rempli</label>
    </div>
</section>
<script src="../assets/js/bienetre.js?v=20261229-1" defer></script>
<script src="../assets/js/calendar.js?v=20261229-1" defer></script>
<?php
$pageContent = ob_get_clean();
require __DIR__ . '/../layout.php';
