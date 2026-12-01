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
        <p>Choisissez une case du plateau pour y planter un arbre et faire grandir votre jardin, à votre rythme.</p>
    </header>

    <p id="garden-message" class="garden-message" role="status" aria-live="polite" hidden></p>

    <div class="garden-layout">
        <div class="garden-board-card">
            <div id="garden-board" class="garden-board" role="grid" aria-label="Plateau du jardin 8 par 8"></div>
            <p id="garden-count" class="garden-count"></p>
        </div>

        <aside class="garden-panel" aria-live="polite">
            <input type="hidden" id="garden-csrf" value="<?= $csrfToken ?>">
            <div id="garden-panel-empty" class="garden-panel-empty">
                <h2>Sélectionnez une case</h2>
                <p>Cliquez sur une case libre pour planter, ou sur un arbre pour le consulter.</p>
            </div>

            <div id="garden-panel-free" hidden>
                <h2>Case <span class="garden-cell-name"></span></h2>
                <p>Cette case est libre. Quel arbre souhaitez-vous planter&nbsp;?</p>
                <div id="garden-tree-picker" class="garden-tree-picker" role="radiogroup" aria-label="Type d'arbre"></div>
                <button type="button" id="garden-plant" class="garden-button" disabled>Planter cet arbre</button>
            </div>

            <div id="garden-panel-tree" hidden>
                <h2>Case <span class="garden-cell-name"></span></h2>
                <p class="garden-tree-info"></p>
                <p class="garden-tree-date"></p>
                <button type="button" id="garden-remove" class="garden-button garden-button-secondary">Retirer l’arbre</button>
                <a class="garden-link" href="suivi.php">Noter mon suivi du jour →</a>
            </div>
        </aside>
    </div>
</section>
<script src="../assets/js/garden.js?v=20261201-1" defer></script>
<?php
$pageContent = ob_get_clean();
require __DIR__ . '/../layout.php';
