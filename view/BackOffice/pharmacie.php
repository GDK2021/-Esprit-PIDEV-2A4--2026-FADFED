<?php
require_once __DIR__ . '/../../control/userControl.php';
$authenticatedUser = current_authenticated_user();
if ($authenticatedUser === null) {
    header('Location: login.php');
    exit;
}
if ($authenticatedUser['role'] !== 'admin') {
    http_response_code(403);
    exit('Accès réservé aux administrateurs.');
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="<?= htmlspecialchars(app_csrf_token(), ENT_QUOTES, 'UTF-8') ?>">
    <title>Détail de la pharmacie — FADFED</title>
    <link rel="stylesheet" href="../assets/css/navigation.css?v=20261228-4">
    <link rel="stylesheet" href="../assets/css/liste.css?v=20261202-1">
    <link rel="stylesheet" href="../assets/css/profile.css?v=20261208-1">
    <link rel="stylesheet" href="../assets/css/backoffice.css?v=20261229-3">
    <link rel="stylesheet" href="../assets/css/pharmacy.css?v=20261208-1">
    <link rel="stylesheet" href="../assets/css/theme.css?v=20261223-3">
</head>
<body class="admin-dashboard sidebar-collapsed pharmacy-admin-dashboard">
<?php $activeAdminPage = 'pharmacies'; require __DIR__ . '/../includes/admin-sidebar.php'; ?>
<main class="pharmacy-admin-main">
    <section class="card pharmacy-admin-card pharmacy-detail-card">
        <a class="pharmacy-back-link" href="pharmacies.php">← Retour à la liste des pharmacies</a>
        <p class="pharmacy-admin-eyebrow">ADMINISTRATION · PHARMACIES</p>
        <h1 id="pharmacy-title">Détail de la pharmacie</h1>
        <p id="pharmacy-detail-message" class="msg" role="status" aria-live="polite">Chargement des informations…</p>
        <div id="pharmacy-detail" hidden>
            <p id="pharmacy-action-message" class="msg admin-mutation-message" role="status" aria-live="polite"></p>
            <dl class="pharmacy-detail-summary">
                <div><dt>Statut</dt><dd id="pharmacy-status"></dd></div>
                <div><dt>Adresse</dt><dd id="pharmacy-address"></dd></div>
                <div><dt>Téléphone</dt><dd id="pharmacy-phone"></dd></div>
                <div><dt>Pharmacien</dt><dd id="pharmacy-owner"></dd></div>
                <div><dt>E-mail</dt><dd id="pharmacy-email"></dd></div>
                <div><dt>Inscription</dt><dd id="pharmacy-created"></dd></div>
            </dl>

            <section class="pharmacy-admin-section">
                <h2>Stock disponible</h2>
                <p class="pharmacy-note">La quantité de chaque arrivage correspond au stock non réservé. Les réservations actives sont suivies séparément. Les arrivages sans date ou périmés ne peuvent pas être réservés.</p>
                <div class="wrap pharmacy-approval-wrap">
                    <table class="pharmacy-approval-table">
                        <thead><tr><th>Médicament</th><th>Dosage</th><th>Forme</th><th>Quantité</th><th>Dernière mise à jour</th></tr></thead>
                        <tbody id="stock-rows"></tbody>
                    </table>
                </div>
                <p id="stock-empty" class="empty" hidden>Aucun médicament dans le stock.</p>
            </section>

            <section class="pharmacy-admin-section">
                <h2>Réservations en cours</h2>
                <p class="pharmacy-note">La quantité peut être ajustée pour cette pharmacie. Supprimer une réservation la supprime pour toutes les pharmacies qui y participent.</p>
                <div class="wrap pharmacy-approval-wrap">
                    <table class="pharmacy-approval-table">
                        <thead><tr><th>Réservation</th><th>Client</th><th>Médicaments</th><th>Créée le</th><th>Expire le</th><th>État</th><th>Actions</th></tr></thead>
                        <tbody id="active-reservation-rows"></tbody>
                    </table>
                </div>
                <p id="active-reservations-empty" class="empty" hidden>Aucune réservation en cours.</p>
            </section>

            <section class="pharmacy-admin-section">
                <h2>Réservations expirées à traiter</h2>
                <p class="pharmacy-note">Après expiration, choisissez si le client a récupéré les produits. « Récupérée » conserve le stock déduit; « Non récupérée » restitue les quantités de cette pharmacie.</p>
                <div class="wrap pharmacy-approval-wrap">
                    <table class="pharmacy-approval-table">
                        <thead><tr><th>Réservation</th><th>Client</th><th>Médicaments</th><th>Créée le</th><th>Expirée le</th><th>Actions</th></tr></thead>
                        <tbody id="pending-reservation-rows"></tbody>
                    </table>
                </div>
                <p id="pending-reservations-empty" class="empty" hidden>Aucune réservation expirée en attente de décision.</p>
            </section>

            <section class="pharmacy-admin-section">
                <h2>Historique des réservations traitées</h2>
                <p class="pharmacy-note">Les décisions sont enregistrées par pharmacie. Cet historique ne constitue pas un historique de ventes.</p>
                <div class="wrap pharmacy-approval-wrap">
                    <table class="pharmacy-approval-table">
                        <thead><tr><th>Réservation</th><th>Client</th><th>Médicaments</th><th>Créée le</th><th>Expirée le</th><th>Résultat</th><th>Actions</th></tr></thead>
                        <tbody id="processed-reservation-rows"></tbody>
                    </table>
                </div>
                <p id="processed-reservations-empty" class="empty" hidden>Aucune réservation traitée.</p>
            </section>
        </div>
    </section>
</main>
<dialog id="action-confirm-dialog" class="action-confirm-dialog" aria-labelledby="action-confirm-title" aria-describedby="action-confirm-message">
    <h2 id="action-confirm-title">Confirmer l’action</h2>
    <p id="action-confirm-message"></p>
    <form method="dialog" class="action-confirm-actions">
        <button type="submit" value="cancel" class="action-confirm-button secondary">Annuler</button>
        <button id="action-confirm-submit" type="submit" value="confirm" class="action-confirm-button">Confirmer</button>
    </form>
</dialog>
<script src="../assets/js/profile-menu.js?v=20261223-3" defer></script>
<script src="../assets/js/action-confirm.js?v=20261206-1" defer></script>
<script src="../assets/js/pharmacy-admin-detail.js?v=20261229-2" defer></script>
</body>
</html>
