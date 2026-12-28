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
    <link rel="stylesheet" href="../assets/css/backoffice.css?v=20261130-1">
</head>
<body class="admin-dashboard">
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

<script src="../assets/js/profile-menu.js" defer></script>
<script>
const API = '../../control/questionnaireControl.php';
const form = document.getElementById('form');
const msg = document.getElementById('msg');

function show(text, ok) {
    msg.textContent = text;
    msg.className = 'msg ' + (ok ? 'ok' : 'ko');
}

async function load() {
    const res = await fetch(API + '?action=list');
    const data = await res.json();
    const tbody = document.getElementById('rows');
    tbody.innerHTML = '';
    if (!data.success) { show(data.message, false); return; }

    data.options.forEach(o => {
        const tr = document.createElement('tr');
        [o.id, o.question_id, o.question_text, o.option_text,
         o.specialty ?? '', o.weight, o.next_question_id ?? ''].forEach(v => {
            const td = document.createElement('td');
            td.textContent = v;
            tr.appendChild(td);
        });

        const td = document.createElement('td');
        const edit = document.createElement('button');
        edit.type = 'button';
        edit.textContent = 'Modifier';
        edit.onclick = () => startEdit(o);
        const del = document.createElement('button');
        del.type = 'button';
        del.textContent = 'Supprimer';
        del.onclick = () => remove(o.id);
        td.append(edit, del);
        tr.appendChild(td);
        tbody.appendChild(tr);
    });
}

function startEdit(o) {
    form.id.value = o.id;
    form.question_id.value = o.question_id;
    form.question_text.value = o.question_text;
    form.option_text.value = o.option_text;
    form.specialty.value = o.specialty ?? '';
    form.weight.value = o.weight;
    form.next_question_id.value = o.next_question_id ?? '';
    document.getElementById('submitBtn').textContent = 'Enregistrer';
    document.getElementById('cancelBtn').hidden = false;
    window.scrollTo({ top: 0, behavior: 'smooth' });
}

function resetForm() {
    form.reset();
    form.id.value = '';
    document.getElementById('submitBtn').textContent = 'Ajouter';
    document.getElementById('cancelBtn').hidden = true;
}

document.getElementById('cancelBtn').onclick = resetForm;

// JavaScript validation (PHP validates again on the server)
function validate() {
    const qid = Number(form.question_id.value);
    const qtext = form.question_text.value.trim();
    const opt = form.option_text.value.trim();
    const w = form.weight.value;
    if (!Number.isInteger(qid) || qid < 1) return 'Numéro de question invalide.';
    if (qtext.length < 3 || qtext.length > 255) return 'La question doit avoir entre 3 et 255 caractères.';
    if (opt === '' || opt.length > 255) return "L'option est obligatoire.";
    if (w === '' || Number(w) < 0 || Number(w) > 5) return 'Le poids doit être entre 0 et 5.';
    return '';
}

form.onsubmit = async (e) => {
    e.preventDefault();
    const error = validate();
    if (error) { show(error, false); return; }

    const action = form.id.value ? 'update' : 'add';
    const res = await fetch(API + '?action=' + action, { method: 'POST', body: new FormData(form) });
    const data = await res.json();
    show(data.message, data.success);
    if (data.success) { resetForm(); load(); }
};

async function remove(id) {
    if (!confirm('Supprimer cette option ?')) return;
    const body = new FormData();
    body.append('id', id);
    const res = await fetch(API + '?action=delete', { method: 'POST', body });
    const data = await res.json();
    show(data.message, data.success);
    if (data.success) load();
}

load();
</script>
</body>
</html>