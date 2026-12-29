<?php
require_once __DIR__ . '/../../control/userControl.php';
start_app_session();
$csrf = htmlspecialchars(app_csrf_token(), ENT_QUOTES, 'UTF-8');
$token = is_string($_GET['token'] ?? null) && preg_match('/^[a-f0-9]{64}$/', $_GET['token']) ? $_GET['token'] : '';
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="referrer" content="no-referrer">
    <title>Nouveau mot de passe — FADFED</title>
    <link rel="stylesheet" href="../assets/css/login.css">
    <link rel="stylesheet" href="../assets/css/navigation.css?v=20261228-4">
    <link rel="stylesheet" href="../assets/css/profile.css?v=20261129-2">
    <link rel="stylesheet" href="../assets/css/theme.css?v=20261223-3">
</head>
<body>
    <?php require_once __DIR__ . '/../includes/navbar.php'; ?>
    <main class="card">
        <h1>Nouveau mot de passe</h1>
        <p class="sub">8 caractères minimum.</p>
        <p id="reset-message" class="error" role="alert" hidden></p>
        <?php if ($token === ''): ?>
        <p>Ce lien est incomplet. <a href="forgot.php">Demande un nouveau lien</a>.</p>
        <?php else: ?>
        <form id="reset-form" class="reset-form" data-action="reset">
            <input type="hidden" name="csrf_token" value="<?= $csrf ?>">
            <input type="hidden" name="token" value="<?= $token ?>">
            <label for="mdp">Nouveau mot de passe</label>
            <input type="password" id="mdp" name="mdp" autocomplete="new-password" minlength="8" required>
            <label for="mdp_confirmation">Confirme le mot de passe</label>
            <input type="password" id="mdp_confirmation" name="mdp_confirmation" autocomplete="new-password" minlength="8" required>
            <button type="submit" class="submit">Changer mon mot de passe</button>
        </form>
        <?php endif; ?>
        <p class="signup"><a href="login.php">Retour à la connexion</a></p>
    </main>
    <script src="../assets/js/password-reset.js"></script>
</body>
</html>
