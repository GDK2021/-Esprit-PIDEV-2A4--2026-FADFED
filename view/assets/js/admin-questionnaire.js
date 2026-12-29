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
        del.onclick = () => remove(o.id, del);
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

async function remove(id, button) {
    const confirmed = await Ui.confirm('Supprimer cette option du questionnaire ?', {
        anchor: button, title: 'Supprimer l’option', confirmLabel: 'Supprimer', danger: true
    });
    if (!confirmed) return;
    const body = new FormData();
    body.append('id', id);
    const res = await fetch(API + '?action=delete', { method: 'POST', body });
    const data = await res.json();
    show(data.message, data.success);
    if (data.success) load();
}

load();