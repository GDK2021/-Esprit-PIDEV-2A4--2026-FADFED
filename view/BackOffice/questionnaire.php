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
    <title>Gestion du questionnaire</title>
    <link rel="stylesheet" href="../assets/css/navigation.css?v=20261228-4">
    <link rel="stylesheet" href="../assets/css/liste.css?v=20261130-3">
    <link rel="stylesheet" href="../assets/css/profile.css?v=20261129-2">
    <link rel="stylesheet" href="../assets/css/backoffice.css?v=20261229-3">
    <link rel="stylesheet" href="../assets/css/ui-feedback.css?v=20261203-1">
</head>
<body class="admin-dashboard sidebar-collapsed">
<?php $activeAdminPage = 'questionnaire'; require __DIR__ . '/../includes/admin-sidebar.php'; ?>
<main>
    <section class="card">
        <div class="top">
            <h1>Gestion du questionnaire</h1>
        </div>

        <form id="form" novalidate>
            <input type="hidden" name="id">
            <div class="grid">
                <div class="field">
                    <label for="question_id">N° de question</label>
                    <input id="question_id" name="question_id" type="number" min="1">
                </div>
                <div class="field">
                    <label for="question_text">Texte de la question</label>
                    <input id="question_text" name="question_text" type="text" maxlength="255">
                </div>
                <div class="field">
                    <label for="option_text">Option (réponse)</label>
                    <input id="option_text" name="option_text" type="text" maxlength="255">
                </div>
                <div class="field">
                    <label for="specialty">Spécialité (optionnel)</label>
                    <input id="specialty" name="specialty" type="text" maxlength="100">
                </div>
                <div class="field">
                    <label for="weight">Poids (0 à 5)</label>
                    <input id="weight" name="weight" type="number" min="0" max="5">
                </div>
                <div class="field">
                    <label for="next_question_id">Question suivante (optionnel)</label>
                    <input id="next_question_id" name="next_question_id" type="number" min="1">
                </div>
            </div>
            <div class="actions">
                <button type="button" class="secondary" id="cancelBtn" hidden>Annuler</button>
                <button type="submit" id="submitBtn">Ajouter</button>
            </div>
        </form>

        <div class="wrap">
            <table>
                <thead>
                    <tr>
                        <th>ID</th><th>Question n°</th><th>Question</th><th>Option</th>
                        <th>Spécialité</th><th>Poids</th><th>Suivante</th><th>Action</th>
                    </tr>
                </thead>
                <tbody id="rows"></tbody>
            </table>
        </div>
        <div class="msg" id="msg" role="status" aria-live="polite"></div>
    </section>
</main>

<script src="../assets/js/ui-feedback.js?v=20261203-1" defer></script>
<script src="../assets/js/admin-questionnaire.js?v=20261229-1" defer></script>
</body>
</html>