<?php
require_once __DIR__ . '/../../control/userControl.php';
start_app_session();
$isGuest = current_authenticated_user() === null;

ob_start();
?>
<link rel="stylesheet" href="../assets/css/home.css?v=1">
<div class="home">
    <section class="home-hero" id="accueil">
        <div>
            <h1>Tu as le droit de ne pas tout porter.</h1>
            <p class="home-lead">La santé mentale fait partie de la santé. Ici, tu trouves des repères et des ressources pour mieux te comprendre, à ton rythme et sans jugement.</p>
            <div class="home-actions">
                <a class="home-btn" href="questionnaire.php">Trouver mon spécialiste</a>
                <a class="home-btn home-btn-quiet" href="#notre-approche">Découvrir FADFED</a>
            </div>
        </div>

        <div class="talk">
            <div class="talk-top">
                <svg class="talk-mascot" viewBox="0 0 200 200" aria-hidden="true">
                    <path fill="#7ab2d6" d="M100 26c53 0 90 32 90 74s-37 74-90 74c-13 0-25-2-36-6l-42 20 12-40C19 134 10 118 10 100c0-42 37-74 90-74z"/>
                    <path fill="#9dbf9f" stroke="#fff" stroke-width="5" d="M140 48c-4-30 18-46 54-44 2 34-20 52-54 44z"/>
                    <path fill="none" stroke="#fff" stroke-width="4" stroke-linecap="round" d="m148 44 28-24"/>
                    <path class="face" d="M58 86q13-15 26 0M116 86q13-15 26 0"/>
                    <path class="face" id="talk-mouth" d="M70 112q30 30 60 0"/>
                </svg>
                <p class="talk-say" id="talk-say" aria-live="polite">Coucou. Comment tu te sens, là ?</p>
            </div>
            <fieldset class="talk-moods">
                <legend>Choisis une réponse. Rien n’est enregistré.</legend>
                <button type="button" data-mood="bien" aria-pressed="false">Plutôt bien</button>
                <button type="button" data-mood="stress" aria-pressed="false">Sous pression</button>
                <button type="button" data-mood="triste" aria-pressed="false">Pas le moral</button>
                <button type="button" data-mood="flou" aria-pressed="false">Je ne sais pas</button>
            </fieldset>
            <p class="talk-next" id="talk-next"></p>
        </div>
    </section>

    <section class="home-section" id="notre-approche">
        <h2>Commence par ce qui te parle.</h2>
        <div class="paths">
            <a class="path path-main" href="publications.php">
                <h3>Mettre des mots sur ce que tu ressens</h3>
                <p>Des publications de professionnels pour mieux écouter tes émotions et tes besoins.</p>
                <strong>Lire les publications</strong>
            </a>
            <a class="path path-reply" href="questionnaire.php">
                <h3>Savoir qui consulter</h3>
                <p>Quelques questions pour t’orienter vers un type de spécialiste. Ce n’est pas un diagnostic.</p>
                <strong>Répondre au questionnaire</strong>
            </a>
            <a class="path path-blue" href="commande.php">
                <h3>Trouver un médicament</h3>
                <p>Cherche les pharmacies qui l’ont en stock et réserve-le.</p>
                <strong>Chercher un médicament</strong>
            </a>
        </div>
    </section>

    <section class="home-section home-member" id="ressources">
        <div>
            <h2>Et au quotidien ?</h2>
            <p class="home-lead">Avec un compte, tu gardes un petit rendez-vous avec toi.</p>
            <?php if ($isGuest): ?>
            <div class="home-actions"><a class="home-btn" href="register.php">Créer mon compte</a></div>
            <?php endif; ?>
        </div>
        <ul>
            <li><h3>Mon suivi</h3><p>Note ton humeur, ton sommeil et ton hydratation, jour après jour.</p></li>
            <li><h3>Mon jardin</h3><p>Chaque suivi complété t’offre un arbre à planter.</p></li>
            <li><h3>Exercices guidés</h3><p>Choisis un exercice et laisse le minuteur te guider.</p></li>
            <li><h3>Rendez-vous</h3><p>Prends rendez-vous avec un professionnel.</p></li>
        </ul>
    </section>

    <section class="home-care">
        <h2>Demander de l’aide, c’est aussi prendre soin de soi.</h2>
        <p>FADFED partage des ressources de sensibilisation et ne remplace pas l’accompagnement d’un·e professionnel·le de santé. Tu n’as pas à rester seul·e : parle à une personne de confiance.</p>
    </section>
</div>
<script src="../assets/js/home.js?v=1" defer></script>
<?php
$pageContent = ob_get_clean();
require __DIR__ . '/../layout.php';
