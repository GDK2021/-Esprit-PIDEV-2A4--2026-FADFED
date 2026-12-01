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
    <link rel="stylesheet" href="../assets/css/navigation.css">
    <link rel="stylesheet" href="../assets/css/profile.css?v=20261129-2">
    <link rel="stylesheet" href="../assets/css/pharmacy.css?v=20261201-2">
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
            <div class="pharmacy-panel">
                <div class="pharmacy-panel-heading">
                    <span class="pharmacy-step-label">GESTION DU STOCK</span>
                    <h2>Ajouter un médicament</h2>
                    <p>Renseignez son nom, son dosage et la quantité disponible.</p>
                </div>
                <form id="stock-add-form" class="pharmacy-form">
                    <input type="hidden" name="csrf_token" value="<?= $csrfToken ?>">
                    <label>Nom du médicament<input name="nom" maxlength="120" required></label>
                    <label>Dosage<input name="dosage" maxlength="60" placeholder="Ex. 500 mg"></label>
                    <label>Forme<input name="forme" maxlength="60" placeholder="Ex. comprimé"></label>
                    <label>Quantité à ajouter<input name="quantite" type="number" min="0" max="1000000" value="0" required></label>
                    <button class="pharmacy-button" type="submit">Ajouter au stock</button>
                </form>
            </div>
            <div class="pharmacy-panel">
                <div class="pharmacy-panel-heading">
                    <span class="pharmacy-step-label">VOTRE INVENTAIRE</span>
                    <h2>Stock de la pharmacie</h2>
                </div>
                <p class="pharmacy-note">Les quantités affichées sont les quantités disponibles; les réservations en cours sont déjà déduites.</p>
                <p id="stock-message" class="pharmacy-message" role="status" aria-live="polite"></p>
                <div class="pharmacy-table-wrap">
                    <table class="pharmacy-table">
                        <thead><tr><th>Médicament</th><th>Dosage</th><th>Forme</th><th>Quantité</th><th>Actualisé</th><th>Modifier</th></tr></thead>
                        <tbody id="stock-rows"></tbody>
                    </table>
                </div>
                <p id="stock-empty" class="pharmacy-empty" hidden>Aucun médicament dans le stock.</p>
            </div>
        </section>
    </main>
    <script src="../assets/js/pharmacy-stock.js" defer></script>
</body>
</html>
