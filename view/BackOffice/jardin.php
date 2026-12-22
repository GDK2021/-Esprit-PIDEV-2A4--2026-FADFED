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
    <title>Gestion du jardin</title>
    <link rel="stylesheet" href="../assets/css/navigation.css">
    <link rel="stylesheet" href="../assets/css/liste.css?v=20261130-3">
    <link rel="stylesheet" href="../assets/css/profile.css?v=20261129-2">
    <link rel="stylesheet" href="../assets/css/backoffice.css?v=20261207-1">
</head>
<body class="admin-dashboard">
<?php $activeAdminPage = 'jardin'; require __DIR__ . '/../includes/admin-sidebar.php'; ?>
<main>
    <section class="card" id="admin-jardin" data-csrf="<?= $csrfToken ?>">
        <div class="top">
            <h1>Gestion du jardin</h1>
            <button type="button" id="btn-ajouter" class="btn-add">
                <span class="btn-add-icon" aria-hidden="true">
                    <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" focusable="false">
                        <path d="M12 5v14M5 12h14"/>
                    </svg>
                </span>
                Ajouter un arbre
            </button>
        </div>

        <h2>Arbres</h2>
        <p class="jardin-help">Les arbres <strong>actifs</strong> sont proposés aux utilisateurs. Un arbre déjà planté ne peut pas être supprimé : désactivez-le.</p>
        <div class="wrap">
            <table class="jardin-table">
                <thead>
                    <tr><th>Icône</th><th>Nom</th><th>Description</th><th>Statut</th><th>Utilisations</th><th>Action</th></tr>
                </thead>
                <tbody id="corps-arbres"></tbody>
            </table>
        </div>
        <div class="empty" id="vide-arbres" hidden>Aucun arbre.</div>

        <h2>Questions du suivi</h2>
        <p class="jardin-help">Modifiez le texte des questions affichées dans « Mon suivi ». Le <em>libellé</em> est le titre du champ, l’<em>aide</em> est le texte d’exemple.</p>
        <div class="wrap">
            <table class="jardin-table">
                <thead>
                    <tr><th>Question</th><th>Libellé</th><th>Aide</th><th>Action</th></tr>
                </thead>
                <tbody id="corps-questions"></tbody>
            </table>
        </div>

        <div class="msg" id="msg" role="status" aria-live="polite"></div>
    </section>
</main>

<dialog id="dlg-arbre" aria-labelledby="titre-arbre">
    <h2 id="titre-arbre">Ajouter un arbre</h2>
    <form id="form-arbre" novalidate>
        <input type="hidden" name="id_type" id="id_type">
        <div class="grid">
            <div class="field">
                <label for="nom">Nom</label>
                <input id="nom" name="nom" type="text" maxlength="40" autocomplete="off">
            </div>
            <div class="field">
                <label for="icone">Icône (emoji)</label>
                <input id="icone" name="icone" type="text" maxlength="8" autocomplete="off" placeholder="🌳">
            </div>
            <div class="field full">
                <label for="description">Description (facultatif)</label>
                <input id="description" name="description" type="text" maxlength="200" autocomplete="off">
            </div>
            <div class="field full">
                <label class="jardin-check"><input id="actif" name="actif" type="checkbox" checked> Arbre actif (proposé aux utilisateurs)</label>
            </div>
        </div>
        <div class="msg ko" id="msg-arbre" role="status" aria-live="polite"></div>
        <div class="actions">
            <button type="button" class="secondary" id="btn-annuler">Annuler</button>
            <button type="submit" id="btn-enregistrer">Enregistrer</button>
        </div>
    </form>
</dialog>

<script src="../assets/js/profile-menu.js" defer></script>
<script src="../assets/js/admin-jardin.js?v=20261207-1"></script>
</body>
</html>
