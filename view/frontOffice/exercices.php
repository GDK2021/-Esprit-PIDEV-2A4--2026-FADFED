<?php
/**
 * Vue : page des exercices (front-office).
 * HTML uniquement : aucune requête SQL ici. Les données sont chargées par
 * assets/js/exercices.js depuis control/exerciceControl.php (réponses JSON).
 */
require_once __DIR__ . '/../../control/userControl.php';
require_once __DIR__ . '/../../control/exerciceControl.php';

$authUser = current_authenticated_user();
if ($authUser === null) {
    header('Location: login.php');
    exit;
}

$canCreate = ExerciceController::peutCreer($authUser['role']);
$csrfToken = htmlspecialchars(app_csrf_token(), ENT_QUOTES, 'UTF-8');
ob_start();
?>
<section class="garden-page exercices-page" id="exercices-page" data-csrf="<?= $csrfToken ?>">
    <header class="garden-heading">
        <p class="garden-eyebrow">Mon espace</p>
        <h1>Exercices guidés</h1>
        <p>Choisissez un exercice, lancez la séance et laissez le minuteur vous guider. La série se termine quand le temps est écoulé.</p>
    </header>

    <p id="ex-message" class="garden-message" role="status" aria-live="polite" hidden></p>

    <!-- ===================== Séance (3 étapes) ===================== -->
    <section id="seance-panel" class="garden-card seance-panel" aria-live="polite" hidden>
        <h2 id="seance-title" class="seance-title"></h2>

        <!-- Étape 1 : préparation -->
        <div id="seance-step-before" hidden>
            <p id="seance-desc" class="seance-desc"></p>
            <audio id="seance-audio" controls preload="none" hidden></audio>
            <ol id="seance-steps-before" class="seance-steps"></ol>
            <form id="seance-start-form" novalidate>
                <div class="garden-field">
                    <label for="stress_avant">Votre niveau de stress avant la séance : <strong id="stress_avant_out">5</strong> / 10</label>
                    <input id="stress_avant" name="stress_avant" type="range" min="1" max="10" step="1" value="5">
                </div>
                <div class="seance-actions">
                    <button type="submit" class="garden-button" id="seance-start-btn">Lancer la séance</button>
                    <button type="button" class="garden-button garden-button-ghost" id="seance-close-btn">Fermer</button>
                </div>
            </form>
        </div>

        <!-- Étape 2 : minuteur -->
        <div id="seance-step-timer" hidden>
            <div class="seance-clock" role="timer" aria-label="Temps restant">
                <span id="seance-time" class="seance-time">00:00</span>
                <div class="seance-progress" aria-hidden="true"><div id="seance-bar"></div></div>
                <p id="seance-hint" class="seance-hint">Respirez, suivez les étapes. Le bouton s’activera à la fin du minuteur.</p>
            </div>
            <ol id="seance-steps-timer" class="seance-steps"></ol>
            <div class="seance-actions">
                <button type="button" class="garden-button" id="seance-done-btn" disabled>Terminer la série</button>
                <button type="button" class="garden-button garden-button-ghost" id="seance-cancel-btn">Abandonner</button>
            </div>
        </div>

        <!-- Étape 3 : bilan -->
        <form id="seance-finish-form" novalidate hidden>
            <p class="seance-desc">Bravo, le temps est écoulé. Comment vous sentez-vous ?</p>
            <div class="garden-field">
                <label for="stress_apres">Votre niveau de stress après la séance : <strong id="stress_apres_out">5</strong> / 10</label>
                <input id="stress_apres" name="stress_apres" type="range" min="1" max="10" step="1" value="5">
            </div>
            <fieldset class="garden-field suivi-mood">
                <legend>Ressenti</legend>
                <div class="suivi-mood-options seance-ressenti">
                    <label><input type="radio" name="ressenti" value="pas_bien" required><span aria-hidden="true">😞</span><small>Pas bien</small></label>
                    <label><input type="radio" name="ressenti" value="neutre"><span aria-hidden="true">😐</span><small>Neutre</small></label>
                    <label><input type="radio" name="ressenti" value="bien"><span aria-hidden="true">🙂</span><small>Bien</small></label>
                    <label><input type="radio" name="ressenti" value="tres_bien"><span aria-hidden="true">😄</span><small>Très bien</small></label>
                </div>
            </fieldset>
            <div class="garden-field">
                <label for="seance_commentaire">Commentaire (facultatif)</label>
                <textarea id="seance_commentaire" name="commentaire" rows="3" maxlength="500" placeholder="Qu’avez-vous remarqué pendant cet exercice ?"></textarea>
            </div>
            <div class="seance-actions">
                <button type="submit" class="garden-button" id="seance-finish-btn">Enregistrer la séance</button>
            </div>
        </form>
    </section>

    <!-- ===================== Catalogue ===================== -->
    <div class="exercices-toolbar">
        <div class="garden-field">
            <label for="filtre-categorie">Catégorie</label>
            <select id="filtre-categorie">
                <option value="">Toutes les catégories</option>
            </select>
        </div>
        <div class="garden-field">
            <label for="filtre-niveau">Niveau</label>
            <select id="filtre-niveau">
                <option value="">Tous les niveaux</option>
                <option value="debutant">Débutant</option>
                <option value="intermediaire">Intermédiaire</option>
                <option value="avance">Avancé</option>
            </select>
        </div>
        <?php if ($canCreate): ?>
        <button type="button" class="garden-button garden-button-secondary" id="ex-new-btn">+ Créer un exercice</button>
        <?php endif; ?>
    </div>

    <div id="exercice-grid" class="exercice-grid" aria-live="polite"></div>
    <p id="exercice-empty" class="suivi-empty" hidden>Aucun exercice ne correspond à votre recherche.</p>

    <?php if ($canCreate): ?>
    <!-- ===================== Gestion (admin / professionnel) ===================== -->
    <section id="exercice-manage" class="garden-card exercice-manage" hidden>
        <h2 id="exercice-form-title">Nouvel exercice</h2>
        <form id="exercice-form" novalidate>
            <input type="hidden" name="id_exercice" value="">
            <div class="garden-field">
                <label for="titre_exercice">Titre</label>
                <input id="titre_exercice" name="titre_exercice" type="text" maxlength="100" required>
                <span class="exercice-error" data-error-for="titre_exercice"></span>
            </div>
            <div class="garden-field-row">
                <div class="garden-field">
                    <label for="id_categorie">Catégorie</label>
                    <select id="id_categorie" name="id_categorie" required>
                        <option value="">Choisir une catégorie…</option>
                    </select>
                    <span class="exercice-error" data-error-for="id_categorie"></span>
                </div>
                <div class="garden-field">
                    <label for="niveau">Niveau</label>
                    <select id="niveau" name="niveau" required>
                        <option value="debutant">Débutant</option>
                        <option value="intermediaire">Intermédiaire</option>
                        <option value="avance">Avancé</option>
                    </select>
                    <span class="exercice-error" data-error-for="niveau"></span>
                </div>
            </div>
            <div class="garden-field-row">
                <div class="garden-field">
                    <label for="duree_minutes">Durée (minutes, 1 à 60)</label>
                    <input id="duree_minutes" name="duree_minutes" type="number" min="1" max="60" step="1" value="5" required>
                    <span class="exercice-error" data-error-for="duree_minutes"></span>
                </div>
                <div class="garden-field">
                    <label for="url_audio">Lien audio (facultatif)</label>
                    <input id="url_audio" name="url_audio" type="url" maxlength="255" placeholder="https://…">
                    <span class="exercice-error" data-error-for="url_audio"></span>
                </div>
            </div>
            <div class="garden-field">
                <label for="description">Description</label>
                <textarea id="description" name="description" rows="3" maxlength="1000" required></textarea>
                <span class="exercice-error" data-error-for="description"></span>
            </div>
            <div class="garden-field">
                <label for="etapes">Étapes (une par ligne)</label>
                <textarea id="etapes" name="etapes" rows="5" maxlength="2000"></textarea>
                <span class="exercice-error" data-error-for="etapes"></span>
            </div>
            <div class="garden-field">
                <label class="exercice-check"><input type="checkbox" name="est_actif" value="1" checked> Exercice actif (visible par les patients)</label>
            </div>
            <div class="seance-actions">
                <button type="submit" class="garden-button" id="exercice-save-btn">Enregistrer</button>
                <button type="button" class="garden-button garden-button-ghost" id="exercice-cancel-btn">Annuler</button>
            </div>
        </form>
    </section>
    <?php endif; ?>

    <!-- ===================== Historique ===================== -->
    <section class="exercices-history">
        <h2 class="suivi-list-title">Mes séances</h2>
        <div id="seance-stats" class="suivi-summary" hidden></div>
        <ul id="seance-list" class="suivi-list"></ul>
        <p id="seance-empty" class="suivi-empty" hidden>Vous n’avez pas encore réalisé de séance.</p>
    </section>
</section>
<script src="../assets/js/controle-exercices.js?v=20261204-1" defer></script>
<script src="../assets/js/exercices.js?v=20261204-1" defer></script>
<?php
$pageContent = ob_get_clean();
require __DIR__ . '/../layout.php';
