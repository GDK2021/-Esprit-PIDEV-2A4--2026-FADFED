<?php
require_once __DIR__ . '/../../control/userControl.php';
$assistantUser = current_authenticated_user();
if ($assistantUser === null || $assistantUser['role'] !== 'pharmacien') {
    return;
}
$assistantCsrf = htmlspecialchars(app_csrf_token(), ENT_QUOTES, 'UTF-8');
?>
<link rel="stylesheet" href="../assets/css/pharmacist-assistant.css?v=20261227-1">
<div class="pharmacist-ai" id="pharmacist-ai" data-csrf="<?= $assistantCsrf ?>">
    <button class="pharmacist-ai-toggle" id="pharmacist-ai-toggle" type="button"
        aria-label="Ouvrir le conseiller IA pour pharmaciens" aria-expanded="false"
        aria-controls="pharmacist-ai-panel" title="Conseiller IA stock">
        <svg viewBox="0 0 24 24" width="27" height="27" fill="none" stroke="currentColor" stroke-width="1.8"
            stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">
            <path d="M12 3a7 7 0 0 0-4 12.75V19h8v-3.25A7 7 0 0 0 12 3Z"/>
            <path d="M9 22h6m-3-19V1m8.2 3.8 1.4-1.4M4.4 4.8 3 3.4M5 11H2m20 0h-3"/>
            <path d="m10 11 1.3 1.3L14 9.5"/>
        </svg>
    </button>
    <section class="pharmacist-ai-panel" id="pharmacist-ai-panel" role="dialog"
        aria-labelledby="pharmacist-ai-title" aria-modal="false" hidden>
        <header class="pharmacist-ai-header">
            <span class="pharmacist-ai-mark" aria-hidden="true">✦</span>
            <div>
                <h2 id="pharmacist-ai-title">Conseiller stock</h2>
                <p>Assistant IA pour votre pharmacie</p>
            </div>
            <button class="pharmacist-ai-close" id="pharmacist-ai-close" type="button"
                aria-label="Fermer le conseiller">×</button>
        </header>
        <p class="pharmacist-ai-privacy">
            Le stock, les réservations agrégées et vos échanges sont transmis à Gemini. Aucune donnée personnelle n’est ajoutée automatiquement ; évitez d’en saisir dans vos questions.
        </p>
        <div class="pharmacist-ai-messages" id="pharmacist-ai-messages" aria-live="polite">
            <article class="pharmacist-ai-message assistant">
                <span>Conseiller IA</span>
                <p>Bonjour ! Je peux analyser votre stock, les dates de péremption et les médicaments les plus réservés. Que souhaitez-vous savoir ?</p>
            </article>
        </div>
        <div class="pharmacist-ai-prompts" aria-label="Questions suggérées">
            <button type="button" data-ai-prompt="Quels sont les médicaments les plus réservés ?">Médicaments les plus réservés</button>
            <button type="button" data-ai-prompt="Quels produits devraient être réapprovisionnés en priorité ?">Priorités de stock</button>
            <button type="button" data-ai-prompt="Quels arrivages approchent de leur date de péremption ?">Dates de péremption</button>
        </div>
        <form class="pharmacist-ai-form" id="pharmacist-ai-form">
            <label class="visually-hidden" for="pharmacist-ai-input">Votre question au conseiller IA</label>
            <textarea id="pharmacist-ai-input" name="message" maxlength="1000" rows="1"
                placeholder="Posez une question sur votre stock…" required></textarea>
            <button type="submit" id="pharmacist-ai-send" aria-label="Envoyer la question">
                <svg viewBox="0 0 24 24" width="19" height="19" fill="none" stroke="currentColor" stroke-width="2"
                    stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">
                    <path d="m22 2-7 20-4-9-9-4Z"/><path d="M22 2 11 13"/>
                </svg>
            </button>
        </form>
        <p class="pharmacist-ai-disclaimer">Conseils de gestion uniquement, pas de conseil médical ni de donnée de vente.</p>
    </section>
</div>
<script src="../assets/js/pharmacist-assistant.js?v=20261227-1" defer></script>
