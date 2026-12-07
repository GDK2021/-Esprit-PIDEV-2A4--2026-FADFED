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
        <h1>Mon suivi personnel</h1>
        <p>Notez votre humeur, votre sommeil et votre hydratation. Une entrée par jour, modifiable à tout moment.</p>
    </header>

    <section id="daily-card" class="daily-card" aria-label="Progression du jour" aria-live="polite">
        <ol class="daily-steps">
            <li id="daily-step-suivi" data-n="1"><span class="daily-dot" aria-hidden="true"></span>Suivi du jour</li>
            <li id="daily-step-arbre" data-n="2"><span class="daily-dot" aria-hidden="true"></span>Arbre du jour</li>
        </ol>
        <p id="daily-text" class="daily-text"></p>
        <a id="daily-link" class="garden-button" href="garden.php" hidden>Planter mon arbre →</a>
    </section>

    <p id="suivi-message" class="garden-message" role="status" aria-live="polite" hidden></p>

    <div class="suivi-layout">
        <form id="suivi-form" class="garden-card" novalidate>
            <input type="hidden" name="csrf_token" value="<?= $csrfToken ?>">

            <div class="garden-field">
                <label for="date_suivi">Jour</label>
                <input id="date_suivi" name="date_suivi" type="date" required>
            </div>

            <fieldset class="garden-field suivi-mood">
                <legend data-q="humeur">Humeur</legend>
                <small class="garden-question-hint" data-q-aide="humeur"></small>
                <div class="suivi-mood-options">
                    <label><input type="radio" name="humeur" value="1" required><span aria-hidden="true">😞</span><small>Très bas</small></label>
                    <label><input type="radio" name="humeur" value="2"><span aria-hidden="true">🙁</span><small>Bas</small></label>
                    <label><input type="radio" name="humeur" value="3"><span aria-hidden="true">😐</span><small>Neutre</small></label>
                    <label><input type="radio" name="humeur" value="4"><span aria-hidden="true">🙂</span><small>Bien</small></label>
                    <label><input type="radio" name="humeur" value="5"><span aria-hidden="true">😄</span><small>Très bien</small></label>
                </div>
            </fieldset>

            <div class="garden-field-row">
                <div class="garden-field">
                    <label for="heures_sommeil" data-q="sommeil">Heures de sommeil</label>
                    <input id="heures_sommeil" name="heures_sommeil" type="number" min="0" max="24" step="0.5" placeholder="ex. 7.5" data-q-aide="sommeil">
                </div>
                <div class="garden-field">
                    <label for="eau_verres" data-q="eau">Verres d’eau</label>
                    <input id="eau_verres" name="eau_verres" type="number" min="0" max="30" step="1" placeholder="ex. 6" data-q-aide="eau">
                </div>
            </div>

            <div class="garden-field">
                <label for="id_case">Arbre lié (facultatif)</label>
                <select id="id_case" name="id_case">
                    <option value="">Aucun</option>
                </select>
            </div>

            <div class="garden-field">
                <label for="note" data-q="note">Note (facultatif)</label>
                <textarea id="note" name="note" rows="3" maxlength="500" placeholder="Comment s’est passée votre journée ?" data-q-aide="note"></textarea>
            </div>

            <p class="garden-hint">Pour débloquer l’arbre du jour : humeur, sommeil et verres d’eau d’aujourd’hui sont requis.</p>

            <button type="submit" id="suivi-save" class="garden-button">Enregistrer</button>
        </form>

        <div>
            <div id="suivi-summary" class="suivi-summary" hidden></div>
            <h2 class="suivi-list-title">Mes dernières entrées</h2>
            <ul id="suivi-list" class="suivi-list"></ul>
            <p id="suivi-empty" class="suivi-empty" hidden>Aucune entrée pour le moment.</p>
        </div>
    </div>
</section>
<script src="../assets/js/suivi.js?v=20261207-1" defer></script>
<?php
$pageContent = ob_get_clean();
require __DIR__ . '/../layout.php';
