<?php
require_once __DIR__ . '/../../control/userControl.php';
start_app_session();
$csrf = htmlspecialchars(app_csrf_token(), ENT_QUOTES, 'UTF-8');
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="referrer" content="no-referrer">
    <title>Mot de passe oublié — FADFED</title>
    <link rel="stylesheet" href="../assets/css/login.css">
    <link rel="stylesheet" href="../assets/css/navigation.css?v=20261228-4">
    <link rel="stylesheet" href="../assets/css/profile.css?v=20261129-2">
    <link rel="stylesheet" href="../assets/css/theme.css?v=20261223-3">
</head>
<body>
    <?php require_once __DIR__ . '/../includes/navbar.php'; ?>
    <main class="card">
        <h1>Mot de passe oublié</h1>
        <p class="sub">Indique ton adresse e-mail. On t’envoie un lien pour en choisir un nouveau.</p>
        <p id="reset-message" class="error" role="alert" hidden></p>
        <form id="reset-form" class="reset-form" data-action="request">
            <input type="hidden" name="csrf_token" value="<?= $csrf ?>">
            <label for="email">Adresse e-mail</label>
            <input type="email" id="email" name="email" autocomplete="email" required>
            <button type="submit" class="submit">Recevoir le lien</button>
        </form>
        <p class="signup"><a href="login.php">Retour à la connexion</a></p>
    </main>
    <script src="../assets/js/password-reset.js"></script>
</body>
</html>
