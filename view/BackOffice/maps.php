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
    <title>Gestion des maps</title>
    <link rel="stylesheet" href="../assets/css/navigation.css">
    <link rel="stylesheet" href="../assets/css/liste.css?v=20261130-3">
    <link rel="stylesheet" href="../assets/css/profile.css?v=20261129-2">
    <link rel="stylesheet" href="../assets/css/backoffice.css?v=20261130-1">
    <link rel="stylesheet" href="../assets/css/admin-publications.css?v=20261130-2">
    <link rel="stylesheet" href="../assets/css/terrain.css?v=20261203-1">
    <link rel="stylesheet" href="../assets/css/ui-feedback.css?v=20261203-1">
    <link rel="stylesheet" href="../assets/css/admin-garden.css?v=20261203-1">
</head>
<body class="admin-dashboard" data-csrf="<?= $csrfToken ?>">
<?php $activeAdminPage = 'maps'; require __DIR__ . '/../includes/admin-sidebar.php'; ?>
<main>
    <section class="card">
        <div class="top">
            <h1>Gestion des maps</h1>
            <button type="button" id="btn-ouvrir" class="btn-add">
                <span class="btn-add-icon" aria-hidden="true">
                    <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" focusable="false"><path d="M12 5v14M5 12h14"/></svg>
                </span>
                Nouvelle map
            </button>
        </div>
        <p class="page-intro">La map <strong>active</strong> est celle que tous les patients voient et utilisent pour planter. Les arbres déjà plantés restent attachés à leur map.</p>
        <div class="map-grid" id="map-grid" aria-live="polite"></div>
        <div class="empty" id="vide" hidden>Aucune map.</div>
        <div class="msg" id="msg" role="status" aria-live="polite"></div>
    </section>
</main>

<dialog id="dlg-map" class="dlg-wide" aria-labelledby="titre-map">
    <h2 id="titre-map">Nouvelle map</h2>
    <form id="form-map" novalidate>
        <input type="hidden" name="id_map" value="">
        <div class="grid">
            <div class="field full">
                <label for="m-nom">Nom</label>
                <input id="m-nom" name="nom" type="text" maxlength="60" autocomplete="off" required>
            </div>
            <div class="field">
                <label for="m-theme">Thème visuel</label>
                <select id="m-theme" name="theme">
                    <?php foreach (AdminGardenController::THEMES as $value => $label): ?>
                    <option value="<?= htmlspecialchars($value, ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($label, ENT_QUOTES, 'UTF-8') ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="field two">
                <div class="field">
                    <label for="m-lignes">Lignes (<?= AdminGardenController::MIN_TAILLE ?>–<?= AdminGardenController::MAX_TAILLE ?>)</label>
                    <input id="m-lignes" name="lignes" type="number" min="<?= AdminGardenController::MIN_TAILLE ?>" max="<?= AdminGardenController::MAX_TAILLE ?>" value="8">
                </div>
                <div class="field">
                    <label for="m-colonnes">Colonnes (<?= AdminGardenController::MIN_TAILLE ?>–<?= AdminGardenController::MAX_TAILLE ?>)</label>
                    <input id="m-colonnes" name="colonnes" type="number" min="<?= AdminGardenController::MIN_TAILLE ?>" max="<?= AdminGardenController::MAX_TAILLE ?>" value="8">
                </div>
            </div>
            <div class="field full">
                <label>Emplacements disponibles</label>
                <span class="hint">Cliquez sur une parcelle pour la bloquer (rocher / mare) ou la rendre à nouveau plantable.</span>
                <div id="map-editor" role="group" aria-label="Aperçu et édition des emplacements"></div>
                <span class="hint" id="map-free-count"></span>
            </div>
        </div>
        <div class="msg ko" id="msg-map" role="status" aria-live="polite"></div>
        <div class="actions">
            <button type="button" class="secondary" id="btn-annuler">Annuler</button>
            <button type="submit" id="btn-enregistrer">Enregistrer</button>
        </div>
    </form>
</dialog>

<script src="../assets/js/profile-menu.js" defer></script>
<script src="../assets/js/ui-feedback.js?v=20261203-1"></script>
<script src="../assets/js/terrain.js?v=20261203-1"></script>
<script src="../assets/js/admin-common.js?v=20261203-1"></script>
<script src="../assets/js/admin-maps.js?v=20261203-1"></script>
</body>
</html>
