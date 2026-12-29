<?php
require_once __DIR__ . '/../../control/userControl.php';
$authenticatedUser = verified_authenticated_user();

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
    <title>Boutique et récompenses</title>
    <link rel="stylesheet" href="../assets/css/navigation.css?v=20261228-4">
    <link rel="stylesheet" href="../assets/css/liste.css?v=20261130-3">
    <link rel="stylesheet" href="../assets/css/profile.css?v=20261129-2">
    <link rel="stylesheet" href="../assets/css/backoffice.css?v=20261229-3">
    <link rel="stylesheet" href="../assets/css/terrain.css?v=20261203-1">
    <link rel="stylesheet" href="../assets/css/ui-feedback.css?v=20261203-1">
    <link rel="stylesheet" href="../assets/css/admin-garden.css?v=20261203-1">
</head>
<body class="admin-dashboard sidebar-collapsed" data-csrf="<?= $csrfToken ?>">
<?php $activeAdminPage = 'shop'; require __DIR__ . '/../includes/admin-sidebar.php'; ?>
<main>
    <section class="card">
        <h1>Boutique et récompenses</h1>
        <p class="page-intro">Pour créer ou modifier une essence, utilisez <a href="trees.php">Gestion des arbres</a>, puis mettez-la en vente ici.</p>
        <h2>Articles</h2>
        <div id="shop-items"></div>
        <h2>Bonus de visite quotidienne</h2>
        <form id="form-rewards">
            <label>Jour 1 <input name="depart" type="number" min="1" max="1000" required></label>
            <label>Ajout par jour <input name="palier" type="number" min="0" max="1000" required></label>
            <label>Maximum <input name="maximum" type="number" min="1" max="10000" required></label>
            <label>Jours de série pour gagner un arbre gratuit <input name="jour_arbre" type="number" min="2" max="30" required></label>
            <button type="submit">Enregistrer</button>
        </form>
    </section>
</main>
<script src="../assets/js/profile-menu.js" defer></script>
<script src="../assets/js/ui-feedback.js?v=20261203-1"></script>
<script src="../assets/js/admin-common.js?v=20261229-2"></script>
<script src="../assets/js/admin-shop.js"></script>
</body>
</html>
