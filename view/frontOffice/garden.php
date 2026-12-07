<?php
require_once __DIR__ . '/../../control/userControl.php';

if (current_authenticated_user() === null) {
    header('Location: login.php');
    exit;
}

$csrfToken = htmlspecialchars(app_csrf_token(), ENT_QUOTES, 'UTF-8');
ob_start();
?>
<section class="garden-page">
    <header class="garden-heading">
        <p class="garden-eyebrow">Mon espace</p>
        <h1>Mon jardin</h1>
        <p>Chaque jour, prenez soin de vous : un suivi complété vous offre un arbre à planter.</p>
    </header>

    <p id="garden-message" class="garden-message" role="status" aria-live="polite" hidden></p>

    <section id="daily-card" class="daily-card" aria-label="Progression du jour" aria-live="polite">
        <ol class="daily-steps">
            <li id="daily-step-suivi" data-n="1"><span class="daily-dot" aria-hidden="true"></span>Suivi du jour</li>
            <li id="daily-step-arbre" data-n="2"><span class="daily-dot" aria-hidden="true"></span>Arbre du jour</li>
        </ol>
        <p id="daily-text" class="daily-text"></p>
        <a id="daily-link" class="garden-button" href="suivi.php" hidden>Remplir mon suivi →</a>
    </section>

    <div class="garden-layout">
        <div class="garden-board-card">
            <div id="garden-board" class="garden-board" role="group" aria-label="Plateau du jardin"></div>
            <p id="garden-count" class="garden-count"></p>
        </div>

        <aside class="garden-panel" aria-live="polite">
            <input type="hidden" id="garden-csrf" value="<?= $csrfToken ?>">
            <div id="garden-panel-empty" class="garden-panel-empty">
                <h2>Sélectionnez un cercle</h2>
                <p>Cliquez sur un cercle libre pour planter, ou sur un arbre pour le consulter.</p>
            </div>

            <div id="garden-panel-free" hidden>
                <h2>Emplacement libre</h2>
                <div id="garden-plant-form">
                    <p>Ce cercle est libre. Quel arbre souhaitez-vous planter&nbsp;?</p>
                    <div id="garden-tree-picker" class="garden-tree-picker" role="radiogroup" aria-label="Type d'arbre"></div>
                    <button type="button" id="garden-plant" class="garden-button" disabled>Planter cet arbre</button>
                </div>
                <p id="garden-locked" class="garden-hint" hidden></p>
            </div>

            <div id="garden-panel-tree" hidden>
                <h2>Votre arbre</h2>
                <p class="garden-tree-info"></p>
                <p class="garden-tree-date"></p>
                <button type="button" id="garden-remove" class="garden-button garden-button-secondary">Retirer l’arbre</button>
            </div>
        </aside>
    </div>

    <section class="garden-history">
        <h2>Mes plantations récentes</h2>
        <ul id="garden-history" class="garden-history-list"></ul>
        <p id="garden-history-empty" class="garden-history-empty" hidden>Aucun arbre planté pour le moment.</p>
    </section>
</section>
<script src="../assets/js/garden.js?v=20261207-1" defer></script>
<?php
$pageContent = ob_get_clean();
require __DIR__ . '/../layout.php';
