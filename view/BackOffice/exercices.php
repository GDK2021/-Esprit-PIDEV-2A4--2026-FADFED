<?php
/**
 * Vue : gestion des exercices et des catégories (back-office).
 * HTML uniquement : aucune requête SQL ici. Les données sont chargées par
 * assets/js/admin-exercices.js depuis control/exerciceControl.php et control/categorieControl.php (JSON).
 */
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
    <title>Gestion exercices</title>
    <link rel="stylesheet" href="../assets/css/navigation.css">
    <link rel="stylesheet" href="../assets/css/liste.css?v=20261130-3">
    <link rel="stylesheet" href="../assets/css/profile.css?v=20261129-2">
    <link rel="stylesheet" href="../assets/css/backoffice.css?v=20261130-1">
    <link rel="stylesheet" href="../assets/css/admin-exercices.css?v=20261204-1">
</head>
<body class="admin-dashboard">
<?php $activeAdminPage = 'exercices'; require __DIR__ . '/../includes/admin-sidebar.php'; ?>
<main id="admin-ex" data-csrf="<?= $csrfToken ?>">

    <!-- ===================== Exercices ===================== -->
    <section class="card">
        <div class="top">
            <h1>Gestion exercices</h1>
            <button type="button" id="btn-ex-ajout" class="btn-add">
                <span class="btn-add-icon" aria-hidden="true">
                    <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" focusable="false">
                        <path d="M12 5v14M5 12h14"/>
                    </svg>
                </span>
                Ajouter un exercice
            </button>
        </div>

        <form class="advanced-filters" id="form-filtres-ex" role="search" aria-label="Filtres exercices">
            <div class="filter-field">
                <label for="filter-ex-titre">Titre</label>
                <input type="search" id="filter-ex-titre" placeholder="Contient…">
            </div>
            <div class="filter-field">
                <label for="filter-ex-categorie">Catégorie</label>
                <select id="filter-ex-categorie">
                    <option value="">Toutes</option>
                </select>
            </div>
            <div class="filter-field">
                <label for="filter-ex-niveau">Niveau</label>
                <select id="filter-ex-niveau">
                    <option value="">Tous</option>
                    <option value="debutant">Débutant</option>
                    <option value="intermediaire">Intermédiaire</option>
                    <option value="avance">Avancé</option>
                </select>
            </div>
            <div class="filter-field">
                <label for="filter-ex-statut">Statut</label>
                <select id="filter-ex-statut">
                    <option value="">Tous</option>
                    <option value="1">Actif</option>
                    <option value="0">Désactivé</option>
                </select>
            </div>
            <div class="filter-actions">
                <button type="button" class="secondary" id="btn-ex-reset">Effacer les filtres</button>
                <span class="count" id="compteur-ex" aria-live="polite"></span>
            </div>
        </form>

        <div class="wrap">
            <table class="ex-admin-table">
                <thead>
                    <tr>
                        <th>ID</th><th>Titre</th><th>Catégorie</th><th>Niveau</th><th>Durée</th>
                        <th>Auteur</th><th>Statut</th><th>Action</th>
                    </tr>
                </thead>
                <tbody id="corps-ex"></tbody>
            </table>
        </div>
        <div class="empty" id="vide-ex" hidden>Aucun exercice à afficher.</div>
        <div class="msg" id="msg-ex" role="status" aria-live="polite"></div>
    </section>

    <!-- ===================== Catégories ===================== -->
    <section class="card">
        <div class="top">
            <h2>Catégories</h2>
            <button type="button" id="btn-cat-ajout" class="btn-add">
                <span class="btn-add-icon" aria-hidden="true">
                    <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" focusable="false">
                        <path d="M12 5v14M5 12h14"/>
                    </svg>
                </span>
                Ajouter une catégorie
            </button>
        </div>

        <div class="wrap">
            <table class="ex-admin-table">
                <thead>
                    <tr>
                        <th>ID</th><th>Nom</th><th>Description</th><th>Exercices</th><th>Action</th>
                    </tr>
                </thead>
                <tbody id="corps-cat"></tbody>
            </table>
        </div>
        <div class="empty" id="vide-cat" hidden>Aucune catégorie : créez-en une avant d’ajouter des exercices.</div>
        <div class="msg" id="msg-cat" role="status" aria-live="polite"></div>
    </section>
</main>

<!-- ===================== Fenêtre : exercice ===================== -->
<dialog id="dlg-exercice" aria-labelledby="titre-dlg-exercice">
    <h2 id="titre-dlg-exercice">Ajouter un exercice</h2>
    <form id="form-exercice" novalidate>
        <input type="hidden" name="id_exercice" value="">
        <div class="grid">
            <div class="field full">
                <label for="ex-titre">Titre</label>
                <input id="ex-titre" name="titre_exercice" type="text" maxlength="100" autocomplete="off">
                <span class="error" data-error-for="titre_exercice"></span>
            </div>
            <div class="field">
                <label for="ex-categorie">Catégorie</label>
                <select id="ex-categorie" name="id_categorie">
                    <option value="">Choisir une catégorie…</option>
                </select>
                <span class="error" data-error-for="id_categorie"></span>
            </div>
            <div class="field">
                <label for="ex-niveau">Niveau</label>
                <select id="ex-niveau" name="niveau">
                    <option value="debutant">Débutant</option>
                    <option value="intermediaire">Intermédiaire</option>
                    <option value="avance">Avancé</option>
                </select>
                <span class="error" data-error-for="niveau"></span>
            </div>
            <div class="field">
                <label for="ex-duree">Durée (minutes, 1 à 60)</label>
                <input id="ex-duree" name="duree_minutes" type="number" min="1" max="60" step="1" value="5">
                <span class="error" data-error-for="duree_minutes"></span>
            </div>
            <div class="field">
                <label for="ex-audio">Lien audio (facultatif)</label>
                <input id="ex-audio" name="url_audio" type="url" maxlength="255" placeholder="https://…" autocomplete="off">
                <span class="error" data-error-for="url_audio"></span>
            </div>
            <div class="field full">
                <label for="ex-description">Description</label>
                <textarea id="ex-description" name="description" rows="3" maxlength="1000"></textarea>
                <span class="error" data-error-for="description"></span>
            </div>
            <div class="field full">
                <label for="ex-etapes">Étapes (une par ligne)</label>
                <textarea id="ex-etapes" name="etapes" rows="5" maxlength="2000"></textarea>
                <span class="error" data-error-for="etapes"></span>
            </div>
            <div class="field full">
                <label class="check"><input type="checkbox" name="est_actif" value="1" checked> Exercice actif (visible par les patients)</label>
            </div>
        </div>
        <div class="msg ko" id="msg-dlg-exercice" role="status" aria-live="polite"></div>
        <div class="actions">
            <button type="button" class="secondary" id="btn-ex-annuler">Annuler</button>
            <button type="submit" id="btn-ex-enregistrer">Enregistrer</button>
        </div>
    </form>
</dialog>

<!-- ===================== Fenêtre : catégorie ===================== -->
<dialog id="dlg-categorie" aria-labelledby="titre-dlg-categorie">
    <h2 id="titre-dlg-categorie">Ajouter une catégorie</h2>
    <form id="form-categorie" novalidate>
        <input type="hidden" name="id_categorie" value="">
        <div class="grid">
            <div class="field full">
                <label for="cat-nom">Nom</label>
                <input id="cat-nom" name="nom_categorie" type="text" maxlength="50" autocomplete="off">
                <span class="error" data-error-for="nom_categorie"></span>
            </div>
            <div class="field full">
                <label for="cat-description">Description</label>
                <textarea id="cat-description" name="description" rows="3" maxlength="255"></textarea>
                <span class="error" data-error-for="description"></span>
            </div>
        </div>
        <div class="msg ko" id="msg-dlg-categorie" role="status" aria-live="polite"></div>
        <div class="actions">
            <button type="button" class="secondary" id="btn-cat-annuler">Annuler</button>
            <button type="submit" id="btn-cat-enregistrer">Enregistrer</button>
        </div>
    </form>
</dialog>

<script src="../assets/js/profile-menu.js" defer></script>
<script src="../assets/js/controle-exercices.js?v=20261204-1"></script>
<script src="../assets/js/admin-exercices.js?v=20261204-1"></script>
</body>
</html>
