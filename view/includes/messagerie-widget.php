<?php
// Messagerie flottante en bas à droite (style Instagram PC), pour les utilisateurs connectés.
// À inclure dans une page : require __DIR__ . '/../includes/messagerie-widget.php';
require_once __DIR__ . '/../../control/userControl.php';
if (current_authenticated_user() === null) {
    return;
}
$msgCsrf = htmlspecialchars(app_csrf_token(), ENT_QUOTES, 'UTF-8');
?>
<link rel="stylesheet" href="../assets/css/messagerie.css?v=20261204-3">

<div class="msgw" id="msgw" data-csrf="<?= $msgCsrf ?>">
    <!-- barre fermée : « Messages » + pastille de messages non lus -->
    <button type="button" class="msgw-barre" id="msgw-barre" aria-expanded="false" aria-controls="msgw-panneau">
        <svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M21 12a8 8 0 0 1-11.6 7.1L4 20l1.1-4.6A8 8 0 1 1 21 12z"/></svg>
        <span>Messages</span>
        <span class="msgw-pastille" id="msgw-pastille" hidden></span>
    </button>

    <!-- panneau ouvert -->
    <section class="msgw-panneau" id="msgw-panneau" aria-label="Messagerie privée" hidden>
        <header class="msgw-entete">
            <button type="button" class="msgw-icone" id="msgw-retour" aria-label="Retour aux conversations" hidden>
                <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="m15 18-6-6 6-6"/></svg>
            </button>
            <h2 id="msgw-titre">Messages</h2>
            <button type="button" class="msgw-icone" id="msgw-fermer" aria-label="Réduire la messagerie">
                <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" aria-hidden="true" focusable="false"><path d="m6 9 6 6 6-6"/></svg>
            </button>
        </header>

        <p class="msgw-erreur" id="msgw-erreur" role="alert" hidden></p>

        <!-- vue 1 : liste des conversations -->
        <ul class="msgw-liste" id="msgw-liste"></ul>

        <!-- vue 2 : une conversation -->
        <div class="msgw-fil" id="msgw-fil" aria-live="polite" hidden></div>
        <form class="msgw-form" id="msgw-form" hidden>
            <input type="hidden" name="csrf_token" value="<?= $msgCsrf ?>">
            <input type="hidden" name="conv" value="">
            <input name="texte" type="text" maxlength="1000" placeholder="Votre message…" aria-label="Votre message" autocomplete="off">
            <button type="submit" class="msgw-envoyer" aria-label="Envoyer">
                <svg viewBox="0 0 24 24" width="17" height="17" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M22 2 11 13"/><path d="M22 2 15 22l-4-9-9-4z"/></svg>
            </button>
        </form>
    </section>
</div>
<script src="../assets/js/messagerie.js?v=20261204-3" defer></script>
