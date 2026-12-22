<?php
require_once __DIR__ . '/../../control/userControl.php';

if (verified_authenticated_user() === null) {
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

    <input type="hidden" id="garden-csrf" value="<?= $csrfToken ?>">

    <section id="daily-card" class="daily-card" aria-label="Progression du jour" aria-live="polite"></section>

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
            <div class="garden-board-head">
                <div>
                    <h2 id="garden-map-name" class="garden-map-name">Chargement…</h2>
                    <p id="garden-count" class="garden-count"></p>
                </div>
                <button type="button" id="garden-journal-open" class="garden-button garden-button-ghost">📖 Journal du jardin</button>
            </div>
            <div id="terrain" role="group" aria-label="Terrain du jardin"></div>
        </div>

        <aside class="garden-panel">
            <div class="garden-panel-section">
                <h2>Arbre du jour</h2>
                <p class="garden-panel-hint" id="garden-picker-hint">Choisissez une essence, puis cliquez sur un emplacement libre.</p>
                <div id="garden-tree-picker" class="garden-tree-picker" role="radiogroup" aria-label="Type d'arbre"></div>
            </div>

            <div class="garden-panel-section" id="garden-panel-tree" hidden>
                <h2 class="garden-tree-title"></h2>
                <p class="garden-tree-info"></p>
                <p class="garden-tree-date"></p>
                <button type="button" id="garden-remove" class="garden-button garden-button-secondary">Retirer l’arbre</button>
            </div>
        </aside>
    </div>

    <dialog id="garden-journal" class="garden-journal" aria-labelledby="journal-title">
        <header class="journal-head">
            <h2 id="journal-title">Journal du jardin</h2>
            <button type="button" id="garden-journal-close" class="journal-close" aria-label="Fermer le journal">×</button>
        </header>
        <h3>Arbres plantés</h3>
        <ul id="journal-trees" class="journal-list"></ul>
        <p id="journal-trees-empty" class="journal-empty" hidden>Aucun arbre planté pour le moment.</p>
        <h3>Suivis récents</h3>
        <ul id="journal-suivis" class="journal-list"></ul>
        <p id="journal-suivis-empty" class="journal-empty" hidden>Aucun suivi pour le moment.</p>
        <a class="garden-link" href="suivi.php">Aller à mon suivi →</a>
    </dialog>
</section>
<script src="../assets/js/daily.js?v=20261203-1" defer></script>
<script src="../assets/js/terrain.js?v=20261203-1" defer></script>
<script src="../assets/js/garden.js?v=20261203-1" defer></script>
<?php
$pageContent = ob_get_clean();
require __DIR__ . '/../layout.php';
