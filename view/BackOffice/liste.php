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
    <title>Gestion des utilisateurs</title>
    <link rel="stylesheet" href="../assets/css/navigation.css">
    <link rel="stylesheet" href="../assets/css/liste.css?v=20261130-3">
    <link rel="stylesheet" href="../assets/css/profile.css?v=20261129-2">
    <link rel="stylesheet" href="../assets/css/backoffice.css?v=20261130-1">
    <link rel="stylesheet" href="../assets/css/ui-feedback.css?v=20261203-1">
</head>
<body class="admin-dashboard">
<?php $activeAdminPage = 'users'; require __DIR__ . '/../includes/admin-sidebar.php'; ?>
<main>
    <section class="card">
        <div class="top">
            <h1>Gestion des utilisateurs</h1>
            <button type="button" id="btn-ouvrir" class="btn-add">
                <span class="btn-add-icon" aria-hidden="true">
                    <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" focusable="false">
                        <path d="M12 5v14M5 12h14"/>
                    </svg>
                </span>
                Ajouter un utilisateur
            </button>
        </div>

        <form class="advanced-filters" id="form-recherche" role="search" aria-label="Filtres utilisateurs">
            <div class="filter-field">
                <label for="filter-id">ID exact</label>
                <input type="search" id="filter-id" inputmode="numeric" data-user-filter="id_user" data-filter-match="exact" placeholder="ID">
            </div>
            <div class="filter-field">
                <label for="filter-nom">Nom</label>
                <input type="search" id="filter-nom" data-user-filter="nom" placeholder="Commence par…">
            </div>
            <div class="filter-field">
                <label for="filter-prenom">Prénom</label>
                <input type="search" id="filter-prenom" data-user-filter="prenom" placeholder="Commence par…">
            </div>
            <div class="filter-field">
                <label for="filter-age">Âge</label>
                <input type="search" id="filter-age" inputmode="numeric" data-user-filter="age" placeholder="Commence par…">
            </div>
            <div class="filter-field">
                <label for="filter-genre">Genre</label>
                <select id="filter-genre" data-user-filter="genre" data-filter-match="exact">
                    <option value="">Tous</option>
                    <option value="Homme">Homme</option>
                    <option value="Femme">Femme</option>
                </select>
            </div>
            <div class="filter-field">
                <label for="filter-bloodtype">Groupe sanguin</label>
                <select id="filter-bloodtype" data-user-filter="bloodtype" data-filter-match="exact">
                    <option value="">Tous</option>
                    <option>A+</option><option>A-</option>
                    <option>B+</option><option>B-</option>
                    <option>AB+</option><option>AB-</option>
                    <option>O+</option><option>O-</option>
                </select>
            </div>
            <div class="filter-field">
                <label for="filter-role">Rôle</label>
                <select id="filter-role" data-user-filter="role" data-filter-match="exact">
                    <option value="">Tous</option>
                    <option value="patient">Patient</option>
                    <option value="pro">Professionnel</option>
                    <option value="admin">Administrateur</option>
                </select>
            </div>
            <div class="filter-field">
                <label for="filter-email">E-mail</label>
                <input type="search" id="filter-email" data-user-filter="email" placeholder="Commence par…">
            </div>
            <div class="filter-field">
                <label for="filter-pseudo">Pseudo</label>
                <input type="search" id="filter-pseudo" data-user-filter="pseudo" placeholder="Commence par…">
            </div>
            <div class="filter-field">
                <label for="filter-login">Identifiant</label>
                <input type="search" id="filter-login" data-user-filter="login" placeholder="Commence par…">
            </div>
            <div class="filter-field">
                <label for="filter-phone">Téléphone</label>
                <input type="search" id="filter-phone" inputmode="numeric" data-user-filter="num_telephone" placeholder="Commence par…">
            </div>
            <div class="filter-field">
                <label for="filter-date">Inscription</label>
                <input type="search" id="filter-date" data-user-filter="date_inscription" placeholder="AAAA-MM-JJ">
            </div>
            <div class="filter-actions">
                <button type="button" class="secondary" id="btn-reset">Effacer les filtres</button>
                <span class="count" id="compteur" aria-live="polite"></span>
            </div>
        </form>

        <div class="wrap">
            <table>
                <thead>
                    <tr>
                        <th>ID</th><th>Nom</th><th>Prénom</th><th>Âge</th><th>Genre</th><th>Groupe</th>
                        <th>Rôle</th><th>Email</th><th>Pseudo</th><th>Login</th><th>Téléphone</th>
                        <th>Inscription</th><th>Action</th>
                    </tr>
                </thead>
                <tbody id="corps"></tbody>
            </table>
        </div>
        <div class="empty" id="vide" hidden>Aucun utilisateur à afficher.</div>
        <div class="msg" id="msg" role="status" aria-live="polite"></div>
    </section>
</main>

<dialog id="dlg-ajout" aria-labelledby="titre-ajout">
    <h2 id="titre-ajout">Ajouter un utilisateur</h2>
    <form id="form-ajout" novalidate>
        <div class="grid">
            <div class="field">
                <label for="nom">Nom</label>
                <input id="nom" name="nom" type="text" autocomplete="off">
                <span class="error" data-for="nom"></span>
            </div>
            <div class="field">
                <label for="prenom">Prénom</label>
                <input id="prenom" name="prenom" type="text" autocomplete="off">
                <span class="error" data-for="prenom"></span>
            </div>
            <div class="field">
                <label for="age">Âge</label>
                <input id="age" name="age" type="number" min="0" max="120">
                <span class="error" data-for="age"></span>
            </div>
            <div class="field">
                <label for="genre">Genre</label>
                <select id="genre" name="genre">
                    <option value="">Choisir…</option>
                    <option value="Homme">Homme</option>
                    <option value="Femme">Femme</option>
                </select>
                <span class="error" data-for="genre"></span>
            </div>
            <div class="field">
                <label for="bloodtype">Groupe sanguin</label>
                <select id="bloodtype" name="bloodtype">
                    <option value="">Choisir…</option>
                    <option>A+</option><option>A-</option>
                    <option>B+</option><option>B-</option>
                    <option>AB+</option><option>AB-</option>
                    <option>O+</option><option>O-</option>
                </select>
                <span class="error" data-for="bloodtype"></span>
            </div>
            <div class="field">
                <label for="role">Rôle</label>
                <select id="role" name="role">
                    <option value="">Choisir…</option>
                    <option value="patient">Patient</option>
                    <option value="pro">Professionnel</option>
                    <option value="admin">Administrateur</option>
                </select>
                <span class="error" data-for="role"></span>
            </div>
            <div class="field">
                <label for="email">Email</label>
                <input id="email" name="email" type="email" autocomplete="off">
                <span class="error" data-for="email"></span>
            </div>
            <div class="field">
                <label for="num_telephone">Téléphone (8 chiffres)</label>
                <input id="num_telephone" name="num_telephone" type="tel" inputmode="numeric" maxlength="8" autocomplete="off">
                <span class="error" data-for="num_telephone"></span>
            </div>
            <div class="field">
                <label for="pseudo">Pseudo</label>
                <input id="pseudo" name="pseudo" type="text" autocomplete="off">
                <span class="error" data-for="pseudo"></span>
            </div>
            <div class="field">
                <label for="login">Login</label>
                <input id="login" name="login" type="text" autocomplete="off">
                <span class="error" data-for="login"></span>
            </div>
            <div class="field full">
                <label for="mdp">Mot de passe (8 caractères minimum)</label>
                <input id="mdp" name="mdp" type="password" autocomplete="new-password">
                <span class="error" data-for="mdp"></span>
            </div>
        </div>
        <div class="msg ko" id="msg-ajout" role="status" aria-live="polite"></div>
        <div class="actions">
            <button type="button" class="secondary" id="btn-annuler">Annuler</button>
            <button type="submit" id="btn-ajout">Ajouter l'utilisateur</button>
        </div>
    </form>
</dialog>

<script src="../assets/js/profile-menu.js" defer></script>
<script src="../assets/js/ui-feedback.js?v=20261203-1"></script>
<script src="../assets/js/liste.js?v=20261130-3"></script>
</body>
</html>