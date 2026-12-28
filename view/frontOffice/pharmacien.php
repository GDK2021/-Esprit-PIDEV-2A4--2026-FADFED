<?php
require_once __DIR__ . '/../../control/userControl.php';
$user = current_authenticated_user();
if ($user === null) {
    header('Location: login.php');
    exit;
}
if ($user['role'] !== 'pharmacien') {
    http_response_code(403);
    exit('Cette page est réservée aux pharmaciens.');
}

$csrfToken = htmlspecialchars(app_csrf_token(), ENT_QUOTES, 'UTF-8');
require_once __DIR__ . '/../../model/user.php';
$statement = getPDO()->prepare(
    'SELECT u.id_user, u.nom, u.prenom, u.age, u.genre, u.bloodtype, u.role,
            u.email, u.pseudo, u.login, u.num_telephone, u.date_inscription,
            p.id_pharmacie, p.statut
     FROM user u
     JOIN pharmacien ph ON ph.id_user = u.id_user
     JOIN pharmacie p ON p.id_pharmacie = ph.id_pharmacie
     WHERE u.id_user = :id'
);
$statement->execute([':id' => $user['id']]);
$row = $statement->fetch();
if ($row === false) {
    http_response_code(404);
    exit('Aucune pharmacie n’est associée à ce compte.');
}
$account = new user(
    (int) $row['id_user'],
    $row['nom'],
    $row['prenom'],
    (int) $row['age'],
    $row['genre'],
    $row['bloodtype'],
    $row['role'],
    $row['email'],
    $row['pseudo'],
    $row['login'],
    '',
    $row['num_telephone'],
    $row['date_inscription']
);
$pharmacien = new Pharmacien($account, (int) $row['id_pharmacie'], $row['statut']);
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Espace pharmacien — FADFED</title>
    <link rel="stylesheet" href="../assets/css/navigation.css?v=20261228-4">
    <link rel="stylesheet" href="../assets/css/profile.css?v=20261208-1">
    <link rel="stylesheet" href="../assets/css/pharmacy.css?v=20261208-1">
    <link rel="stylesheet" href="../assets/css/theme.css?v=20261223-3">
</head>
<body>
    <?php require_once __DIR__ . '/../includes/navbar.php'; ?>
    <main class="pharmacy-shell stock-page">
        <p class="eyebrow pharmacy-eyebrow"><span class="pharmacy-eyebrow-dot" aria-hidden="true"></span> Espace professionnel</p>
        <h1>Votre pharmacie, <span>votre stock.</span></h1>
        <p class="pharmacy-intro">Actualisez vos disponibilités pour aider les patients à préparer leur visite.</p>
        <p id="pharmacy-status" class="pharmacy-message" role="status" aria-live="polite">
            Statut de la pharmacie : <?= htmlspecialchars($pharmacien->getStatutPharmacie(), ENT_QUOTES, 'UTF-8') ?>.
        </p>
        <section id="stock-workspace" hidden>
            <div class="pharmacy-stock-add-actions">
                <button id="stock-add-toggle" class="pharmacy-button secondary" type="button"
                    aria-controls="stock-add-dialog" aria-haspopup="dialog">Ajouter un arrivage</button>
            </div>
            <dialog id="stock-add-dialog" class="stock-add-dialog" aria-labelledby="stock-add-title" aria-describedby="stock-add-description">
                <div class="stock-add-dialog-heading">
                    <div>
                        <h2 id="stock-add-title">Ajouter un arrivage</h2>
                        <p id="stock-add-description">Ajoutez un médicament ou un nouvel arrivage daté à votre stock.</p>
                    </div>
                    <button id="stock-add-close" class="stock-add-dialog-close" type="button" aria-label="Fermer">×</button>
                </div>
                <form id="stock-add-form" class="pharmacy-form" novalidate>
                    <input type="hidden" name="csrf_token" value="<?= $csrfToken ?>">
                    <label>Nom du médicament<input name="nom" maxlength="120" autocomplete="off" autofocus></label>
                    <label>Dosage<input name="dosage" maxlength="60" placeholder="Ex. 500 mg"></label>
                    <label>Forme
                        <select id="stock-forme-select" aria-label="Forme du médicament">
                            <option value="">Choisir une forme (facultatif)</option>
                        </select>
                        <input id="stock-forme-custom" name="forme" maxlength="60" placeholder="Saisir une autre forme" hidden>
                    </label>
                    <label>Date de péremption<input name="date_peremption" type="date"></label>
                    <label>Quantité de l’arrivage<input name="quantite" type="number" min="1" max="1000000" value="1"></label>
                    <button class="pharmacy-button" type="submit">Ajouter au stock</button>
                </form>
            </dialog>
            <div class="pharmacy-panel">
                <div class="pharmacy-panel-heading">
                    <span class="pharmacy-step-label">VOTRE INVENTAIRE</span>
                    <h2>Stock de la pharmacie</h2>
                </div>
                <p class="pharmacy-note">Le total inclut tous les arrivages. Seuls les arrivages datés et non périmés peuvent être réservés.</p>
                <p id="expiration-alert" class="pharmacy-expiration-alert" role="alert" hidden></p>
                <p id="stock-message" class="pharmacy-message" role="status" aria-live="polite"></p>
                <div class="pharmacy-table-wrap">
                    <table class="pharmacy-table">
                        <thead><tr><th>Médicament</th><th>Dosage</th><th>Forme</th><th>Quantité totale</th><th>Actualisé</th><th>Modifier</th></tr></thead>
                        <tbody id="stock-rows"></tbody>
                    </table>
                </div>
                <p id="stock-empty" class="pharmacy-empty" hidden>Aucun médicament dans le stock.</p>
            </div>
        </section>
    </main>
    <?php require __DIR__ . '/../includes/messagerie-widget.php'; ?>
    <?php require __DIR__ . '/../includes/pharmacist-assistant.php'; ?>
    <dialog id="action-confirm-dialog" class="action-confirm-dialog" aria-labelledby="action-confirm-title" aria-describedby="action-confirm-message">
        <h2 id="action-confirm-title">Confirmer l’action</h2>
        <p id="action-confirm-message"></p>
        <form method="dialog" class="action-confirm-actions">
            <button type="submit" value="cancel" class="action-confirm-button secondary">Annuler</button>
            <button id="action-confirm-submit" type="submit" value="confirm" class="action-confirm-button">Confirmer</button>
        </form>
    </dialog>
    <script src="../assets/js/action-confirm.js?v=20261206-1" defer></script>
    <script src="../assets/js/pharmacy-stock.js?v=20261208-1" defer></script>
</body>
</html>
