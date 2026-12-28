<?php
require_once __DIR__ . '/../../control/userControl.php';
start_app_session();

ob_start();
?>
        <section class="hero section-shell" id="accueil">
            <div class="hero-copy">
                <p class="eyebrow"><span class="eyebrow-dot"></span> Un espace pour souffler</p>
                <h1>Tu as le droit<br>de <span>ne pas tout porter.</span></h1>
                <p class="hero-description">La santé mentale fait partie de la santé. Ici, tu trouveras des repères et des ressources pour mieux te comprendre, à ton rythme et sans jugement.</p>
                 <div class="hero-actions">
                    <a class="button" href="questionnaire.php">Trouver mon spécialiste <span aria-hidden="true">→</span></a>
                    <a class="text-link" href="#notre-approche">Découvrir FADFED <span aria-hidden="true">↓</span></a>
                </div> 
                <div class="reassurance"><span class="reassurance-mark" aria-hidden="true">♡</span> Un premier pas, c’est déjà beaucoup.</div>
            </div>
            <div class="hero-art">
                <div class="art-orbit orbit-one"></div>
                <div class="art-orbit orbit-two"></div>
                <div class="hero-image-card">
                    <img src="../assets/img/image.png" alt="Logo FADFED : une bulle bleue souriante avec une feuille verte">
                </div>
                <div class="floating-note note-top"><span class="note-icon note-icon-green" aria-hidden="true">✳</span> À ton rythme</div>
                <div class="floating-note note-bottom"><span class="note-icon note-icon-peach" aria-hidden="true">♡</span> Sans jugement</div>
            </div>
        </section>

        <section class="approach section-shell" id="notre-approche">
            <div class="section-heading">
                <p class="eyebrow">On commence simplement</p>
                <h2>Un petit espace<br>pour <span>toi.</span></h2>
                <p>Pas besoin d’avoir les bons mots ni de savoir par où commencer. Prends ce qui te fait du bien, laisse le reste.</p>
            </div>
            <div class="approach-grid">
                <article class="approach-card card-blue">
                    <span class="card-symbol" aria-hidden="true">◌</span>
                    <p class="card-kicker">01 — Comprendre</p>
                    <h3>Mettre des mots<br>sur ce que tu ressens.</h3>
                    <p>Des informations accessibles pour mieux écouter tes émotions et tes besoins.</p>
                    <a href="#ressources" aria-label="Découvrir les ressources pour comprendre">En savoir plus <span aria-hidden="true">↗</span></a>
                </article>
                <article class="approach-card card-green">
                    <span class="card-symbol" aria-hidden="true">✳</span>
                    <p class="card-kicker">02 — Prendre soin</p>
                    <h3>Avancer à<br>ton propre rythme.</h3>
                    <p>Des idées simples pour t’accorder une pause et trouver tes repères au quotidien.</p>
                    <a href="#ressources" aria-label="Découvrir les ressources pour prendre soin de soi">En savoir plus <span aria-hidden="true">↗</span></a>
                </article>
                <article class="approach-card card-lilac">
                    <span class="card-symbol" aria-hidden="true">♡</span>
                    <p class="card-kicker">03 — En parler</p>
                    <h3>Tu n’as pas<br>à rester seul·e.</h3>
                    <p>Des pistes pour chercher du soutien et ouvrir la conversation avec une personne de confiance.</p>
                    <a href="#ressources" aria-label="Découvrir les ressources pour parler">En savoir plus <span aria-hidden="true">↗</span></a>
                </article>
            </div>
        </section>

        <section class="gentle-reminder section-shell" id="ressources">
            <div class="reminder-sparkle" aria-hidden="true">✳</div>
            <div>
                <p class="eyebrow">Un rappel tout doux</p>
                <h2>Demander de l’aide,<br>c’est aussi <span>prendre soin de soi.</span></h2>
                <p>FADFED partage des ressources de sensibilisation et ne remplace pas l’accompagnement d’un·e professionnel·le de santé.</p>
            </div>
            <a class="button button-light" href="#accueil">Je prends mon temps <span aria-hidden="true">↑</span></a>
        </section>
<?php
$pageContent = ob_get_clean();
require __DIR__ . '/../layout.php';