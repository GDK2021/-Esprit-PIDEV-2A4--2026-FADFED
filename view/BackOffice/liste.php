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

$adminProfileStatement = getPDO()->prepare('SELECT pseudo, photo_profil FROM user WHERE id_user = :id');
$adminProfileStatement->execute([':id' => $authenticatedUser['id']]);
$adminProfile = $adminProfileStatement->fetch() ?: null;
$adminProfilePseudo = is_array($adminProfile) ? (string) $adminProfile['pseudo'] : 'Mon profil';
$adminProfilePhoto = is_array($adminProfile) ? $adminProfile['photo_profil'] : null;
$adminProfilePhotoUrl = is_string($adminProfilePhoto)
    && preg_match('~^assets/uploads/profiles/profile_\d+_[a-f0-9]{32}\.(?:jpg|png|webp)$~', $adminProfilePhoto)
        ? '../' . $adminProfilePhoto
        : null;
$csrfToken = app_csrf_token();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestion des utilisateurs</title>
    <link rel="stylesheet" href="../assets/css/navigation.css">
    <link rel="stylesheet" href="../assets/css/liste.css?v=20261206-1">
    <link rel="stylesheet" href="../assets/css/profile.css?v=20261129-2">
    <link rel="stylesheet" href="../assets/css/backoffice.css?v=20261130-1">
</head>
<body class="admin-dashboard">
<aside class="admin-sidebar" id="admin-sidebar" aria-label="Navigation du back-office">
    <div class="admin-sidebar-header">
        <a class="wordmark" href="liste.php" aria-label="FADFED, administration">FADFED<span>.</span></a>
        <button type="button" class="sidebar-toggle" id="btn-sidebar-toggle" aria-controls="admin-sidebar" aria-expanded="true" aria-label="Réduire le menu" title="Réduire le menu">
            <span class="sidebar-toggle-icon" aria-hidden="true">‹</span>
            <span class="sidebar-toggle-label">Réduire le menu</span>
        </button>
    </div>
    <p class="admin-sidebar-title">Administration</p>
    <nav class="admin-sidebar-links" aria-label="Fonctionnalités admin">
        <a href="liste.php" aria-current="page" aria-label="Gestion des utilisateurs" title="Gestion des utilisateurs">
            <svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                <path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"></path>
                <circle cx="9" cy="7" r="4"></circle>
                <path d="M22 21v-2a4 4 0 0 0-3-3.87"></path>
                <path d="M16 3.13a4 4 0 0 1 0 7.75"></path>
            </svg>
            <span class="sidebar-link-label">Gestion des utilisateurs</span>
        </a>
        <a href="pharmacies.php" aria-label="Liste des pharmacies" title="Liste des pharmacies">
            <svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                <path d="M3 10h18M5 10v10h14V10M4 10l2-6h12l2 6M9 14h6M9 20v-4h6v4"></path>
            </svg>
            <span class="sidebar-link-label">Liste des pharmacies</span>
        </a>
        <a href="../frontOffice/index.php" aria-label="Voir le site" title="Voir le site">
            <svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                <path d="m3 10 9-7 9 7"></path>
                <path d="M5 9v12h14V9"></path>
                <path d="M9 21v-7h6v7"></path>
            </svg>
            <span class="sidebar-link-label">Voir le site</span>
        </a>
    </nav>
    <details class="profile-menu">
        <summary class="profile-nav-link" aria-label="Ouvrir le menu de <?= htmlspecialchars($adminProfilePseudo, ENT_QUOTES, 'UTF-8') ?>">
            <?php if ($adminProfilePhotoUrl !== null): ?>
            <img class="profile-nav-image" src="<?= htmlspecialchars($adminProfilePhotoUrl, ENT_QUOTES, 'UTF-8') ?>" alt="">
            <?php else: ?>
            <span class="profile-nav-avatar"><?= htmlspecialchars(strtoupper(substr($adminProfilePseudo, 0, 1)), ENT_QUOTES, 'UTF-8') ?></span>
            <?php endif; ?>
            <span class="profile-nav-name"><?= htmlspecialchars($adminProfilePseudo, ENT_QUOTES, 'UTF-8') ?></span>
        </summary>
        <div class="profile-menu-dropdown" role="group" aria-label="Options du profil">
            <a href="../frontOffice/profile.php">Mon profil</a>
            <a href="../../control/userControl.php?action=logout">Déconnexion</a>
        </div>
    </details>
</aside>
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

        <form class="filters-form" id="form-recherche" role="search" aria-label="Filtres utilisateurs">
            <div class="primary-filters">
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
                <button type="button" class="secondary filter-toggle" id="btn-toggle-filtres"
                    aria-controls="filtres-avances" aria-expanded="false">Autres paramètres</button>
            </div>
            <div class="advanced-filters" id="filtres-avances" hidden>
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
                        <option value="pharmacien">Pharmacien</option>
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
                </div>
            </div>
            <span class="count filter-count" id="compteur" aria-live="polite"></span>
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
        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
        <input type="hidden" name="id_user">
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
                    <option value="pharmacien">Pharmacien</option>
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
            <div class="field full pharmacist-fields" id="fields-pharmacie" hidden>
                <h3>Informations de la pharmacie</h3>
                <div class="grid">
                    <div class="field">
                        <label for="pharmacie_nom">Nom de la pharmacie</label>
                        <input id="pharmacie_nom" name="pharmacie_nom" type="text" maxlength="120">
                        <span class="error" data-for="pharmacie_nom"></span>
                    </div>
                    <div class="field">
                        <label for="pharmacie_telephone">Téléphone de la pharmacie</label>
                        <input id="pharmacie_telephone" name="pharmacie_telephone" type="tel" maxlength="20">
                        <span class="error" data-for="pharmacie_telephone"></span>
                    </div>
                    <div class="field full">
                        <label for="pharmacie_adresse">Adresse complète</label>
                        <input id="pharmacie_adresse" name="pharmacie_adresse" type="text" maxlength="255">
                        <span class="error" data-for="pharmacie_adresse"></span>
                    </div>
                    <div class="field">
                        <label for="pharmacie_latitude">Latitude (facultative)</label>
                        <input id="pharmacie_latitude" name="pharmacie_latitude" type="number" step="any" min="-90" max="90">
                        <span class="error" data-for="pharmacie_latitude"></span>
                    </div>
                    <div class="field">
                        <label for="pharmacie_longitude">Longitude (facultative)</label>
                        <input id="pharmacie_longitude" name="pharmacie_longitude" type="number" step="any" min="-180" max="180">
                        <span class="error" data-for="pharmacie_longitude"></span>
                    </div>
                </div>
            </div>
            <div class="field full" id="field-mdp">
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

<dialog id="action-confirm-dialog" class="action-confirm-dialog" aria-labelledby="action-confirm-title" aria-describedby="action-confirm-message">
    <h2 id="action-confirm-title">Confirmer l’action</h2>
    <p id="action-confirm-message"></p>
    <form method="dialog" class="action-confirm-actions">
        <button type="submit" value="cancel" class="action-confirm-button secondary">Annuler</button>
        <button id="action-confirm-submit" type="submit" value="confirm" class="action-confirm-button">Confirmer</button>
    </form>
</dialog>
<script src="../assets/js/profile-menu.js" defer></script>
<script src="../assets/js/action-confirm.js?v=20261206-1"></script>
<script src="../assets/js/liste.js?v=20261206-4"></script>
</body>
</html>