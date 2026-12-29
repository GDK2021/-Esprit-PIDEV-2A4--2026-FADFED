<?php
require_once __DIR__ . '/../../control/userControl.php';
start_app_session();
$authenticatedUser = current_authenticated_user();
if ($authenticatedUser !== null) {
    header('Location: ' . ($authenticatedUser['role'] === 'admin' ? '../BackOffice/liste.php' : 'index.php'));
    exit;
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Connexion — FADFED</title>
    <link rel="stylesheet" href="../assets/css/login.css">
    <link rel="stylesheet" href="../assets/css/navigation.css?v=20261228-4">
    <link rel="stylesheet" href="../assets/css/profile.css?v=20261129-2">
    <link rel="stylesheet" href="../assets/css/theme.css?v=20261223-3">
</head>
<body>
    <?php require_once __DIR__ . '/../includes/navbar.php'; ?>
    <main class="card">
        <h1>Content de te revoir</h1>
        <p class="sub">Connecte-toi pour retrouver ton espace.</p>

        <p id="error" class="error" role="alert" hidden></p>

        <form id="login-form" novalidate>
            <label for="login">Identifiant</label>
            <input type="text" id="login" name="login" autocomplete="username" autofocus>

            <label for="mdp">Mot de passe</label>
            <input type="password" id="mdp" name="mdp" autocomplete="current-password">

            <a class="forgot" href="forgot_password.html">Mot de passe oublié ?</a>

            <button type="submit" class="submit">Se connecter</button>
        </form>

        <p class="signup">Pas encore de compte ? <a href="register.php">Créer un compte</a></p>
    </main>

    <script src="../assets/js/login.js"></script>
</body>
</html>