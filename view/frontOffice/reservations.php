<?php
require_once __DIR__ . '/../../control/userControl.php';
$user = current_authenticated_user();
if ($user === null) {
    header('Location: login.php');
    exit;
}
if ($user['role'] !== 'pharmacien') {
    http_response_code(403);
    exit('Cette page est réservée aux pharmaciens.');
}

$csrfToken = htmlspecialchars(app_csrf_token(), ENT_QUOTES, 'UTF-8');
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Réservations — FADFED</title>
    <link rel="stylesheet" href="../assets/css/navigation.css?v=20261228-4">
    <link rel="stylesheet" href="../assets/css/profile.css?v=20261129-2">
    <link rel="stylesheet" href="../assets/css/pharmacy.css?v=20261208-2">
    <link rel="stylesheet" href="../assets/css/theme.css?v=20261223-3">
</head>
<body>
    <?php require_once __DIR__ . '/../includes/navbar.php'; ?>
    <main class="pharmacy-shell reservation-page">
        <div class="reservation-page-header">
            <div class="reservation-page-header-copy">
                <p class="eyebrow pharmacy-eyebrow"><span class="pharmacy-eyebrow-dot" aria-hidden="true"></span> Espace professionnel</p>
                <h1>Suivi des <span>réservations.</span></h1>
                <p class="pharmacy-intro">Gérez les demandes des clients et confirmez la récupération des produits.</p>
            </div>
            <button id="pending-reservations-toggle" class="pharmacy-pending-counter reservation-pending-toggle"
                type="button" aria-controls="pending-reservations-panel" aria-expanded="false"
                aria-label="Afficher les réservations expirées à traiter">
                <span class="pharmacy-pending-icon" aria-hidden="true">⌛</span>
                <span>
                    <strong id="pending-reservation-count" aria-live="polite">—</strong>
                    <small>réservation(s) expirée(s) à traiter</small>
                </span>
            </button>
        </div>
        <p id="pharmacy-status" class="pharmacy-message" role="status" aria-live="polite">Chargement du statut de la pharmacie…</p>
        <input id="reservation-csrf-token" type="hidden" value="<?= $csrfToken ?>">
        <section id="reservation-workspace" hidden>
            <div class="pharmacy-panel">
                <div class="pharmacy-panel-heading">
                    <span class="pharmacy-step-label">SUIVI DES COMMANDES</span>
                    <h2>Réservations en cours</h2>
                    <p>Acceptez une réservation ou refusez-la pour remettre immédiatement les produits dans votre stock.</p>
                </div>
                <p id="active-reservation-message" class="pharmacy-message" role="status" aria-live="polite"></p>
                <div class="pharmacy-table-wrap">
                    <table class="pharmacy-table">
                        <thead><tr><th>Réservation</th><th>Client</th><th>Produits</th><th>Créée le</th><th>Expire le</th><th>État</th><th>Décision</th></tr></thead>
                        <tbody id="active-reservation-rows"></tbody>
                    </table>
                </div>
                <p id="active-reservation-empty" class="pharmacy-empty" hidden>Aucune réservation en cours.</p>
            </div>
            <div id="pending-reservations-panel" class="pharmacy-panel" hidden>
                <div class="pharmacy-panel-heading">
                    <span class="pharmacy-step-label">SUIVI DES COMMANDES</span>
                    <h2>Réservations expirées à traiter</h2>
                    <p>Indiquez si le client a récupéré les produits. S’ils n’ont pas été récupérés, ils seront remis dans votre stock.</p>
                </div>
                <p id="pickup-message" class="pharmacy-message" role="status" aria-live="polite"></p>
                <div class="pharmacy-table-wrap">
                    <table class="pharmacy-table">
                        <thead><tr><th>Réservation</th><th>Client</th><th>Produits</th><th>Expirée le</th><th>Récupération</th></tr></thead>
                        <tbody id="pickup-reservation-rows"></tbody>
                    </table>
                </div>
                <p id="pickup-empty" class="pharmacy-empty" hidden>Aucune réservation expirée en attente de décision.</p>
            </div>
            <div class="pharmacy-panel">
                <div class="pharmacy-panel-heading">
                    <span class="pharmacy-step-label">ARCHIVES</span>
                    <h2>Historique des réservations traitées</h2>
                    <p>Consultez les décisions enregistrées par pharmacie. Cet historique ne constitue pas un historique de ventes.</p>
                </div>
                <div class="pharmacy-table-wrap">
                    <table class="pharmacy-table">
                        <thead><tr><th>Réservation</th><th>Client</th><th>Produits</th><th>Créée le</th><th>Expirée le</th><th>Résultat</th></tr></thead>
                        <tbody id="history-reservation-rows"></tbody>
                    </table>
                </div>
                <p id="history-reservation-empty" class="pharmacy-empty" hidden>Aucune réservation traitée dans l’historique.</p>
            </div>
        </section>
    </main>
    <?php require __DIR__ . '/../includes/messagerie-widget.php'; ?>
    <?php require __DIR__ . '/../includes/pharmacist-assistant.php'; ?>
    <dialog id="action-confirm-dialog" class="action-confirm-dialog" aria-labelledby="action-confirm-title" aria-describedby="action-confirm-message">
        <h2 id="action-confirm-title">Confirmer l’action</h2>
        <p id="action-confirm-message"></p>
        <form method="dialog" class="action-confirm-actions">
            <button type="submit" value="cancel" class="action-confirm-button secondary">Annuler</button>
            <button id="action-confirm-submit" type="submit" value="confirm" class="action-confirm-button">Confirmer</button>
        </form>
    </dialog>
    <script src="../assets/js/action-confirm.js?v=20261206-1" defer></script>
    <script src="../assets/js/pharmacy-reservations.js?v=20261208-4" defer></script>
</body>
</html>
