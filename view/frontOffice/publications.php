<?php
require_once __DIR__ . '/../../control/userControl.php';
require_once __DIR__ . '/../../model/publication.php';

// Page lisible par tout le monde ; publier = médecin (pro) ou admin ; commenter = utilisateur connecté
$currentUser = current_authenticated_user();
$canPublish = $currentUser !== null && in_array($currentUser['role'], ['pro', 'admin'], true);
$csrfToken = htmlspecialchars(app_csrf_token(), ENT_QUOTES, 'UTF-8');
ob_start();
?>
<link rel="stylesheet" href="../assets/css/publications.css?v=20261222-1">

<section class="pub-page" id="pub-page"
         data-csrf="<?= $csrfToken ?>"
         data-connected="<?= $currentUser !== null ? '1' : '0' ?>">
    <h1 class="pub-sr-only">Publications</h1>

    <p id="pub-message" class="profile-message" role="alert" hidden></p>

    <?php if ($canPublish): ?>
    <form id="pub-form" class="pub-card pub-form" novalidate>
        <h2 id="pub-form-title">Nouvelle publication</h2>
        <input type="hidden" name="id_publication" value="">

        <div class="pub-field">
            <label for="titre">Titre</label>
            <input id="titre" name="titre" type="text" autocomplete="off">
            <span class="pub-error" data-for="titre"></span>
        </div>

        <div class="pub-field">
            <label for="contenu">Contenu</label>
            <textarea id="contenu" name="contenu" rows="5"></textarea>
            <span class="pub-error" data-for="contenu"></span>
        </div>

        <fieldset class="pub-field pub-cat-field">
            <legend>Catégorie</legend>
            <div class="pub-cat-group">
                <?php foreach (publication::CATEGORIES as $cle => $libelle): ?>
                <label class="pub-cat-btn pub-cat-<?= $cle ?>">
                    <input type="radio" name="categorie" value="<?= $cle ?>">
                    <span><?= htmlspecialchars($libelle, ENT_QUOTES, 'UTF-8') ?></span>
                </label>
                <?php endforeach; ?>
            </div>
            <span class="pub-error" data-for="categorie"></span>
        </fieldset>

        <div class="pub-form-actions">
            <button type="button" class="pub-btn-secondary" id="pub-cancel" hidden>Annuler</button>
            <button type="submit" class="pub-btn pub-btn-send" id="pub-submit">
                <span class="pub-btn-label">Publier</span>
                <svg class="pub-send-icon" viewBox="0 0 24 24" width="17" height="17" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">
                    <path d="M22 2 11 13"/><path d="M22 2 15 22l-4-9-9-4z"/>
                </svg>
            </button>
        </div>
    </form>
    <?php endif; ?>

    <!-- filtres : une seule catégorie affichée à la fois -->
    <div class="pub-filters" id="pub-filters" role="group" aria-label="Filtrer par catégorie">
        <button type="button" class="pub-filter is-active" data-categorie="tous" aria-pressed="true">Tous</button>
        <?php foreach (publication::CATEGORIES as $cle => $libelle): ?>
        <button type="button" class="pub-filter pub-cat-<?= $cle ?>" data-categorie="<?= $cle ?>" aria-pressed="false"><?= htmlspecialchars($libelle, ENT_QUOTES, 'UTF-8') ?></button>
        <?php endforeach; ?>
        <?php if ($currentUser !== null): ?>
        <!-- les publications que l'utilisateur connecté a aimées -->
        <button type="button" class="pub-filter pub-filter-aimees" data-categorie="aimees" aria-pressed="false">
            <svg viewBox="0 0 24 24" width="14" height="14" fill="currentColor" aria-hidden="true" focusable="false"><path d="M12 21s-7.5-4.6-9.6-9.2C.9 8.4 3 4.5 6.7 4.5c2.1 0 3.6 1.1 5.3 3 1.7-1.9 3.2-3 5.3-3 3.7 0 5.8 3.9 4.3 7.3C19.5 16.4 12 21 12 21z"/></svg>
            Aimées
        </button>
        <?php endif; ?>
    </div>

    <div id="pub-list" class="pub-list pub-masonry" aria-live="polite">
        <p class="pub-empty">Chargement des publications…</p>
    </div>

    <!-- fenêtre : la publication en entier + ses commentaires -->
    <dialog id="pub-dialog" class="pub-dialog" aria-labelledby="pub-dialog-title">
        <button type="button" class="pub-dialog-close" id="pub-dialog-close" aria-label="Fermer">
            <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" aria-hidden="true" focusable="false"><path d="M18 6 6 18M6 6l12 12"/></svg>
        </button>
        <div id="pub-dialog-body"></div>
    </dialog>
</section>
<?php require __DIR__ . '/../includes/messagerie-widget.php'; ?>
<!-- popup de confirmation (action-confirm.js) -->
<dialog id="action-confirm-dialog" class="action-confirm-dialog" aria-labelledby="action-confirm-title" aria-describedby="action-confirm-message">
    <h2 id="action-confirm-title">Confirmer l’action</h2>
    <p id="action-confirm-message"></p>
    <form method="dialog" class="action-confirm-actions">
        <button type="submit" value="cancel" class="action-confirm-button secondary">Annuler</button>
        <button id="action-confirm-submit" type="submit" value="confirm" class="action-confirm-button">Confirmer</button>
    </form>
</dialog>
<script src="../assets/js/action-confirm.js?v=20261206-1" defer></script>
<script src="../assets/js/publications.js?v=20261222-1" defer></script>
<?php
$pageContent = ob_get_clean();
require __DIR__ . '/../layout.php';
