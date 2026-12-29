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
$csrfToken = htmlspecialchars(app_csrf_token(), ENT_QUOTES, 'UTF-8');
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Validation des pharmacies — FADFED</title>
    <link rel="stylesheet" href="../assets/css/navigation.css?v=20261228-4">
    <link rel="stylesheet" href="../assets/css/liste.css?v=20261202-1">
    <link rel="stylesheet" href="../assets/css/profile.css?v=20261129-2">
    <link rel="stylesheet" href="../assets/css/backoffice.css?v=20261229-3">
    <link rel="stylesheet" href="../assets/css/pharmacy.css?v=20261202-1">
    <link rel="stylesheet" href="../assets/css/theme.css?v=20261223-3">
</head>
<body class="admin-dashboard sidebar-collapsed pharmacy-admin-dashboard">
    <?php $activeAdminPage = 'pharmacies'; require __DIR__ . '/../includes/admin-sidebar.php'; ?>
    <main class="pharmacy-admin-main">
        <section class="card pharmacy-admin-card">
            <a class="pharmacy-back-link" href="pharmacies.php">← Retour à la liste des pharmacies</a>
            <div class="top pharmacy-admin-top">
                <div>
                    <p class="pharmacy-admin-eyebrow">ADMINISTRATION · PHARMACIES</p>
                    <h1>Validation des pharmacies</h1>
                    <p class="pharmacy-admin-description">Vérifiez les informations avant d’autoriser une pharmacie à publier ses disponibilités.</p>
                </div>
                <div class="pharmacy-pending-counter" aria-live="polite">
                    <span class="pharmacy-pending-icon" aria-hidden="true">⌛</span>
                    <span><strong id="pending-count">—</strong><small>demande(s) en attente</small></span>
                </div>
            </div>
            <div class="pharmacy-review-note">
                <span aria-hidden="true">i</span>
                <p>Une pharmacie approuvée devient visible dans la recherche de médicaments. Les demandes refusées ne sont pas publiées.</p>
            </div>
            <p id="approval-message" class="msg" role="status" aria-live="polite">Chargement des demandes…</p>
            <div class="wrap pharmacy-approval-wrap">
                <table class="pharmacy-approval-table">
                    <thead><tr><th>Pharmacie</th><th>Pharmacien</th><th>Contact</th><th>Demande reçue</th><th>Décision</th></tr></thead>
                    <tbody id="pending-pharmacies"></tbody>
                </table>
            </div>
            <p id="pending-empty" class="empty pharmacy-approval-empty" hidden>Aucune demande en attente.</p>
        </section>
    </main>
    <script>
        window.pharmacyApprovalCsrf = <?= json_encode($csrfToken, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) ?>;
    </script>
    <script src="../assets/js/profile-menu.js?v=20261223-3" defer></script>
    <script src="../assets/js/pharmacy-approval.js?v=20261229-2" defer></script>
</body>
</html>
