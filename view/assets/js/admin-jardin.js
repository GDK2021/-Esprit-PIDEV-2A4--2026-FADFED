// Back-office : gestion du jardin (arbres : ajouter / modifier / supprimer ; questions du suivi : modifier le texte)
const API = '../../control/gardenControl.php';
const csrfToken = document.getElementById('admin-jardin').dataset.csrf;
const corpsArbres = document.getElementById('corps-arbres');
const corpsQuestions = document.getElementById('corps-questions');
const videArbres = document.getElementById('vide-arbres');
const msg = document.getElementById('msg');
const dlg = document.getElementById('dlg-arbre');
const form = document.getElementById('form-arbre');
const msgArbre = document.getElementById('msg-arbre');

const QUESTIONS = { humeur: 'Humeur', sommeil: 'Sommeil', eau: 'Eau', note: 'Note' };

const sidebarToggle = document.getElementById('btn-sidebar-toggle');
sidebarToggle.addEventListener('click', () => {
    const collapsed = document.body.classList.toggle('sidebar-collapsed');
    const label = collapsed ? 'Agrandir le menu' : 'Réduire le menu';
    sidebarToggle.setAttribute('aria-expanded', String(!collapsed));
    sidebarToggle.setAttribute('aria-label', label);
    sidebarToggle.title = label;
    sidebarToggle.querySelector('.sidebar-toggle-label').textContent = label;
    sidebarToggle.querySelector('.sidebar-toggle-icon').textContent = collapsed ? '›' : '‹';
});

function show(text, ok) {
    msg.textContent = text;
    msg.className = 'msg ' + (ok ? 'ok' : 'ko');
}

// GET si pas de champs, sinon POST avec le jeton CSRF
async function call(action, fields) {
    const options = { credentials: 'same-origin' };
    if (fields) {
        const data = new FormData();
        data.append('csrf_token', csrfToken);
        for (const name in fields) data.append(name, fields[name]);
        options.method = 'POST';
        options.body = data;
    }
    try {
        const res = await fetch(`${API}?action=${action}`, options);
        return await res.json();
    } catch (err) {
        return { success: false, message: 'Impossible de contacter le serveur.' };
    }
}

function cell(content, className) {
    const td = document.createElement('td');
    if (className) td.className = className;
    if (content instanceof Node) td.append(content);
    else td.textContent = content;
    return td;
}

function button(text, onClick, secondary = true) {
    const b = document.createElement('button');
    b.type = 'button';
    b.textContent = text;
    if (secondary) b.className = 'secondary';
    b.addEventListener('click', onClick);
    return b;
}

function renderTrees(trees) {
    corpsArbres.replaceChildren();
    videArbres.hidden = trees.length > 0;
    for (const t of trees) {
        const tr = document.createElement('tr');
        const actions = document.createElement('div');
        actions.className = 'jardin-actions';
        actions.append(button('Modifier', () => openDialog(t)), button('Supprimer', () => removeTree(t)));
        const actif = Number(t.actif) === 1;
        tr.append(
            cell(t.icone, 'jardin-icon'),
            cell(t.nom),
            cell(t.description ?? ''),
            cell(actif ? 'Actif' : 'Inactif', actif ? 'badge-on' : 'badge-off'),
            cell(String(t.utilisations)),
            cell(actions)
        );
        corpsArbres.append(tr);
    }
}

function renderQuestions(questions) {
    corpsQuestions.replaceChildren();
    for (const [code, q] of Object.entries(questions)) {
        const libelle = document.createElement('input');
        libelle.value = q.libelle;
        libelle.maxLength = 80;
        libelle.setAttribute('aria-label', `Libellé de la question ${QUESTIONS[code] ?? code}`);
        const aide = document.createElement('input');
        aide.value = q.aide ?? '';
        aide.maxLength = 120;
        aide.setAttribute('aria-label', `Aide de la question ${QUESTIONS[code] ?? code}`);
        const save = button('Enregistrer', async () => {
            const res = await call('admin_question_save', { code, libelle: libelle.value.trim(), aide: aide.value.trim() });
            show(res.message, res.success);
        }, false);
        const tr = document.createElement('tr');
        tr.append(cell(QUESTIONS[code] ?? code), cell(libelle), cell(aide), cell(save));
        corpsQuestions.append(tr);
    }
}

async function refresh() {
    const res = await call('admin_list');
    if (!res.success) {
        show(res.message, false);
        return;
    }
    renderTrees(res.trees);
    renderQuestions(res.questions);
}

function openDialog(tree) {
    form.reset();
    msgArbre.textContent = '';
    document.getElementById('titre-arbre').textContent = tree ? 'Modifier un arbre' : 'Ajouter un arbre';
    document.getElementById('id_type').value = tree ? tree.id_type : '';
    if (tree) {
        document.getElementById('nom').value = tree.nom;
        document.getElementById('icone').value = tree.icone;
        document.getElementById('description').value = tree.description ?? '';
        document.getElementById('actif').checked = Number(tree.actif) === 1;
    }
    dlg.showModal();
}

async function removeTree(tree) {
    if (!confirm(`Supprimer l’arbre « ${tree.nom} » ?`)) return;
    const res = await call('admin_tree_delete', { id_type: tree.id_type });
    show(res.message, res.success);
    if (res.success) refresh();
}

form.addEventListener('submit', async event => {
    event.preventDefault();
    const res = await call('admin_tree_save', {
        id_type: form.elements.id_type.value,
        nom: form.elements.nom.value.trim(),
        icone: form.elements.icone.value.trim(),
        description: form.elements.description.value.trim(),
        actif: form.elements.actif.checked ? '1' : '0'
    });
    if (!res.success) {
        msgArbre.textContent = res.message;
        return;
    }
    dlg.close();
    show(res.message, true);
    refresh();
});

document.getElementById('btn-ajouter').addEventListener('click', () => openDialog(null));
document.getElementById('btn-annuler').addEventListener('click', () => dlg.close());
refresh();
