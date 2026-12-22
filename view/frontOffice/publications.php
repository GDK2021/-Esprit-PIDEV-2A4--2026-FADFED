<?php
require_once __DIR__ . '/../../control/userControl.php';

// Page lisible par tout le monde ; publier = médecin (pro) ou admin ; commenter = utilisateur connecté
$currentUser = current_authenticated_user();
$canPublish = $currentUser !== null && in_array($currentUser['role'], ['pro', 'admin'], true);
$csrfToken = htmlspecialchars(app_csrf_token(), ENT_QUOTES, 'UTF-8');
ob_start();
?>
<link rel="stylesheet" href="../assets/css/publications.css?v=20261130-3">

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

    <div id="pub-list" class="pub-list" aria-live="polite">
        <p class="pub-empty">Chargement des publications…</p>
    </div>
</section>
<script src="../assets/js/publications.js?v=20261130-3" defer></script>
<?php
$pageContent = ob_get_clean();
require __DIR__ . '/../layout.php';
