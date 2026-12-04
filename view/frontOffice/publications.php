<?php
require_once __DIR__ . '/../../control/userControl.php';
require_once __DIR__ . '/../../model/publication.php';

// Page lisible par tout le monde ; publier = médecin (pro) ou admin ; commenter = utilisateur connecté
$currentUser = current_authenticated_user();
$canPublish = $currentUser !== null && in_array($currentUser['role'], ['pro', 'admin'], true);
$csrfToken = htmlspecialchars(app_csrf_token(), ENT_QUOTES, 'UTF-8');
ob_start();
?>
<link rel="stylesheet" href="../assets/css/publications.css?v=20261204-2">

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
<script src="../assets/js/publications.js?v=20261204-3" defer></script>
<?php
$pageContent = ob_get_clean();
require __DIR__ . '/../layout.php';
