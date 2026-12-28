<?php
require_once __DIR__ . '/../../control/userControl.php';

if (current_authenticated_user() === null) {
    header('Location: login.php');
    exit;
}

ob_start();
?>
<section class="profile-page">
    <header class="profile-heading">
        <p class="profile-eyebrow">Orientation</p>
        <h1>Trouvez le bon spécialiste</h1>
        <p>Répondez à quelques questions pour savoir quel type de spécialiste peut vous aider.
           Ce questionnaire n'est pas un diagnostic.</p>
    </header>

    <p id="msg" class="profile-message" role="status" aria-live="polite" hidden></p>

            <div id="intro" style="text-align:center;">
        <label for="problem">Décrivez en quelques mots ce qui vous préoccupe en ce moment :</label><br>
        <textarea id="problem" rows="3" maxlength="500" style="width:100%; max-width:600px; margin:10px 0;"></textarea><br>
        <button type="button" class="profile-save-button" id="startBtn">Commencer</button>
    </div>

    <div id="emergency" class="profile-card" hidden>
        <h2>Besoin d'aide tout de suite</h2>
        <p id="emergencyText"></p>
        <div class="profile-actions">
            <button type="button" class="profile-save-button" id="emergencyBack">Retour</button>
        </div>
    </div>

    <form id="form" class="profile-card" hidden>
        <h2 id="questionText"></h2>
        <div id="options"></div>
        <div class="profile-actions">
            <button type="submit" class="profile-save-button">Suivant</button>
        </div>
    </form>

    <div id="result" class="profile-card" hidden>
        <h2>Spécialités recommandées</h2>
        <ol id="ranking"></ol>
        <h2>Médecins correspondants</h2>
        <ul id="doctors"></ul>
                <p><em>Ces recommandations sont une suggestion basée sur vos réponses. Elles ne constituent pas un diagnostic médical. En cas de doute ou d'urgence, contactez un professionnel de santé.</em></p>
        <div class="profile-actions">
            <button type="button" class="profile-save-button" id="restartBtn">Recommencer</button>
        </div>
    </div>
</section>

<script src="../assets/js/questionnaire.js" defer></script>
<?php
$pageContent = ob_get_clean();
require __DIR__ . '/../layout.php';