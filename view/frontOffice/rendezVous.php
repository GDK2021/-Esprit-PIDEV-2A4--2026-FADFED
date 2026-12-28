<?php
declare(strict_types=1);

require_once __DIR__ . '/../../control/userControl.php';
require_once __DIR__ . '/../../model/rendez_vous.php';

$auth = current_authenticated_user();
if ($auth === null) {
    header('Location: login.php');
    exit;
}
if ($auth['role'] !== 'patient') {
    http_response_code(403);
    exit('Cette page est réservée aux patients.');
}

$professionnels = RendezVous::professionnels();
$csrf = htmlspecialchars(app_csrf_token(), ENT_QUOTES, 'UTF-8');
$appBaseUrl = rtrim(dirname($_SERVER['SCRIPT_NAME'] ?? '', 3), '/');
$assetsUrl = $appBaseUrl . '/view/assets';
$apiUrl = $appBaseUrl . '/control/rendezVousControl.php';

ob_start();
?>
<link rel="stylesheet" href="<?= htmlspecialchars($assetsUrl . '/css/rendez-vous-fiche.css', ENT_QUOTES, 'UTF-8') ?>">

<section class="rv-page" id="patient-rv"
         data-csrf="<?= $csrf ?>"
         data-api="<?= htmlspecialchars($apiUrl, ENT_QUOTES, 'UTF-8') ?>">
    <header class="rv-heading">
        <p class="rv-eyebrow">Espace patient</p>
        <h1>Prendre un rendez-vous</h1>
        <p>Choisissez un professionnel et proposez une date pour votre consultation.</p>
    </header>

    <p id="rv-message" class="rv-message" role="status" aria-live="polite" hidden></p>

    <form id="rv-book-form" class="rv-card" method="post">
        <div class="rv-field">
            <label for="rv-pro">Professionnel</label>
            <select id="rv-pro" name="id_pro" required>
                <option value="">-- Sélectionnez un professionnel --</option>
                <?php foreach ($professionnels as $professionnel): ?>
                    <?php
                    $proId = filter_var($professionnel['pro_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
                    $nomComplet = trim((string)($professionnel['prenom'] ?? '') . ' ' . (string)($professionnel['nom'] ?? ''));
                    ?>
                    <?php if ($proId !== false && $nomComplet !== ''): ?>
                        <option value="<?= (int)$proId ?>"><?= htmlspecialchars($nomComplet, ENT_QUOTES, 'UTF-8') ?></option>
                    <?php endif; ?>
                <?php endforeach; ?>
            </select>
            <?php if ($professionnels === []): ?>
                <small>Aucun professionnel n'est enregistré avec le rôle « pro ».</small>
            <?php endif; ?>
        </div>

        <div class="rv-field">
            <label for="rv-motif">Motif du rendez-vous</label>
            <input id="rv-motif" name="motif" maxlength="180" required placeholder="Ex. Consultation de suivi">
        </div>

        <div class="rv-field">
            <label for="rv-jour">Jour souhaité (lundi à vendredi)</label>
            <input id="rv-jour" type="date" min="<?= date('Y-m-d') ?>" required>
            <label for="rv-date">Créneau disponible</label>
            <select id="rv-date" name="date_rendez_vous" required>
                <option value="">-- Choisissez un professionnel et un jour --</option>
            </select>
        </div>

        <div class="rv-field">
            <label for="rv-note">Message pour le professionnel (facultatif)</label>
            <textarea id="rv-note" name="message_patient" rows="3" maxlength="3000"></textarea>
        </div>

        <button class="rv-button" type="submit" id="rv-submit" <?= $professionnels === [] ? 'disabled' : '' ?>>
            Envoyer la demande
        </button>
    </form>

    <section class="rv-list-section">
        <h2>Mes demandes de rendez-vous</h2>
        <div id="rv-list" class="rv-list" aria-live="polite"></div>
        <p id="rv-empty" class="rv-empty" hidden>Vous n'avez pas encore de rendez-vous.</p>
    </section>
</section>

<script src="<?= htmlspecialchars($assetsUrl . '/js/rendez-vous-patient.js', ENT_QUOTES, 'UTF-8') ?>" defer></script>
<script src="<?= htmlspecialchars($assetsUrl . '/js/creneaux.js', ENT_QUOTES, 'UTF-8') ?>" defer></script>
<?php
$pageContent = ob_get_clean();
require __DIR__ . '/../layout.php';
