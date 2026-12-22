<?php
require_once __DIR__ . '/../../control/userControl.php';
require_once __DIR__ . '/../../control/adminGardenControl.php';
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
    <title>Gestion des arbres</title>
    <link rel="stylesheet" href="../assets/css/navigation.css">
    <link rel="stylesheet" href="../assets/css/liste.css?v=20261130-3">
    <link rel="stylesheet" href="../assets/css/profile.css?v=20261129-2">
    <link rel="stylesheet" href="../assets/css/backoffice.css?v=20261130-1">
    <link rel="stylesheet" href="../assets/css/admin-publications.css?v=20261130-2">
    <link rel="stylesheet" href="../assets/css/ui-feedback.css?v=20261203-1">
    <link rel="stylesheet" href="../assets/css/admin-garden.css?v=20261203-1">
</head>
<body class="admin-dashboard" data-csrf="<?= $csrfToken ?>">
<?php $activeAdminPage = 'trees'; require __DIR__ . '/../includes/admin-sidebar.php'; ?>
<main>
    <section class="card">
        <div class="top">
            <h1>Gestion des arbres</h1>
            <button type="button" id="btn-ouvrir" class="btn-add">
                <span class="btn-add-icon" aria-hidden="true">
                    <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" focusable="false"><path d="M12 5v14M5 12h14"/></svg>
                </span>
                Nouveau type d’arbre
            </button>
        </div>

        <div class="stats" aria-live="polite">
            <div class="stat"><span class="stat-label">Types d’arbres</span><strong class="stat-value" id="stat-total">–</strong></div>
            <div class="stat"><span class="stat-label">Actifs (plantables)</span><strong class="stat-value" id="stat-actifs">–</strong></div>
            <div class="stat"><span class="stat-label">Arbres plantés</span><strong class="stat-value" id="stat-plantes">–</strong></div>
        </div>

        <div class="wrap">
            <table class="garden-admin-table">
                <thead>
                    <tr><th>Visuel</th><th>Nom</th><th>Rareté</th><th>Tag bien-être</th><th>Utilisation</th><th>État</th><th>Action</th></tr>
                </thead>
                <tbody id="corps"></tbody>
            </table>
        </div>
        <div class="empty" id="vide" hidden>Aucun type d’arbre.</div>
        <div class="msg" id="msg" role="status" aria-live="polite"></div>
    </section>
</main>

<dialog id="dlg-arbre" aria-labelledby="titre-arbre">
    <h2 id="titre-arbre">Nouveau type d’arbre</h2>
    <form id="form-arbre" novalidate enctype="multipart/form-data">
        <input type="hidden" name="id_type" value="">
        <div class="grid">
            <div class="field">
                <label for="a-nom">Nom</label>
                <input id="a-nom" name="nom" type="text" maxlength="40" autocomplete="off" required>
            </div>
            <div class="field">
                <label for="a-code">Code (identifiant, non modifiable ensuite)</label>
                <input id="a-code" name="code" type="text" maxlength="30" autocomplete="off" placeholder="généré depuis le nom">
            </div>
            <div class="field">
                <label for="a-icone">Icône (emoji)</label>
                <input id="a-icone" name="icone" type="text" maxlength="8" autocomplete="off" placeholder="🌳">
            </div>
            <div class="field">
                <label for="a-image">Image / sprite (facultatif)</label>
                <input id="a-image" name="image" type="file" accept="image/png,image/jpeg,image/webp">
                <span class="hint">PNG, JPEG ou WebP — 512 Ko et 1024 px maximum. Remplace l’icône.</span>
            </div>
            <div class="field">
                <label for="a-rarete">Rareté</label>
                <select id="a-rarete" name="rarete">
                    <?php foreach (AdminGardenController::RARETES as $value => $label): ?>
                    <option value="<?= htmlspecialchars($value, ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($label, ENT_QUOTES, 'UTF-8') ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="field">
                <label for="a-tag">Tag lié au bien-être</label>
                <select id="a-tag" name="tag_bienetre">
                    <option value="">Aucun</option>
                    <?php foreach (AdminGardenController::TAGS as $value => $label): ?>
                    <option value="<?= htmlspecialchars($value, ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($label, ENT_QUOTES, 'UTF-8') ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="field full">
                <label for="a-description">Description (200 caractères maximum)</label>
                <input id="a-description" name="description" type="text" maxlength="200" autocomplete="off">
            </div>
            <div class="field full check-row">
                <label class="check"><input type="checkbox" name="actif" value="1" checked> Actif (proposé aux patients)</label>
                <label class="check" id="row-remove-image" hidden><input type="checkbox" name="remove_image" value="1"> Retirer l’image actuelle</label>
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
<script src="../assets/js/ui-feedback.js?v=20261203-1"></script>
<script src="../assets/js/admin-common.js?v=20261203-1"></script>
<script src="../assets/js/admin-trees.js?v=20261203-1"></script>
</body>
</html>
