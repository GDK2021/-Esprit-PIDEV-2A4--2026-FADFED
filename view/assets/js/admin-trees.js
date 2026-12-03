// Back-office : gestion des types d'arbres
const RARETE_LABELS = { commun: 'Commun', rare: 'Rare', epique: 'Épique' };
const TAG_LABELS = { serenite: 'Sérénité', sommeil: 'Sommeil', hydratation: 'Hydratation', humeur: 'Humeur', energie: 'Énergie' };

const corps = document.getElementById('corps');
const vide = document.getElementById('vide');
const msg = document.getElementById('msg');
const dialog = document.getElementById('dlg-arbre');
const form = document.getElementById('form-arbre');
const formMsg = document.getElementById('msg-arbre');
let trees = [];

function showError(text) {
    msg.textContent = text;
    msg.className = 'msg ko';
}

async function charger() {
    try {
        const data = await adminCall('admin_tree_list');
        trees = data.trees;
        msg.textContent = '';
        render();
    } catch (error) {
        showError(error.message);
    }
}

function render() {
    corps.replaceChildren();
    for (const t of trees) corps.append(ligne(t));
    vide.hidden = trees.length > 0;
    document.getElementById('stat-total').textContent = trees.length;
    document.getElementById('stat-actifs').textContent = trees.filter(t => t.actif).length;
    document.getElementById('stat-plantes').textContent = trees.reduce((n, t) => n + t.nb_arbres, 0);
}

function ligne(t) {
    const tr = el('tr', t.actif ? '' : 'is-inactive');
    const tdVisual = el('td');
    tdVisual.append(treeVisual(t, 'tree-cell-icon'));
    tr.append(tdVisual);

    const tdNom = el('td', 'col-nom');
    tdNom.append(el('strong', '', t.nom), el('span', 'apercu', t.description || ''), el('span', 'code', t.code));
    tr.append(tdNom);

    const tdRar = el('td');
    tdRar.append(el('span', 'badge rar-' + t.rarete, RARETE_LABELS[t.rarete] || t.rarete));
    tr.append(tdRar);

    tr.append(el('td', '', TAG_LABELS[t.tag_bienetre] || '—'));
    tr.append(el('td', '', `${t.nb_arbres} arbre${t.nb_arbres > 1 ? 's' : ''} · ${t.nb_plantations} plant.`));

    const tdEtat = el('td');
    const toggle = el('button', 'switch' + (t.actif ? ' on' : ''));
    toggle.type = 'button';
    toggle.setAttribute('role', 'switch');
    toggle.setAttribute('aria-checked', String(t.actif));
    toggle.setAttribute('aria-label', `${t.actif ? 'Désactiver' : 'Activer'} ${t.nom}`);
    toggle.append(el('span', 'switch-knob'));
    toggle.addEventListener('click', () => basculer(t, toggle));
    tdEtat.append(toggle, el('span', 'switch-label', t.actif ? 'Actif' : 'Inactif'));
    tr.append(tdEtat);

    const tdAction = el('td');
    const inner = el('div', 'row-actions');
    inner.append(editButton(`Modifier ${t.nom}`, () => ouvrir(t)),
        trashButton(`Supprimer ${t.nom}`, btn => supprimer(t, btn)));
    tdAction.append(inner);
    tr.append(tdAction);
    return tr;
}

async function basculer(t, button) {
    button.disabled = true;
    try {
        const data = await adminCall('admin_tree_toggle', { id_type: t.id_type });
        Ui.toast(`${t.nom} : ${data.tree.actif ? 'activé' : 'désactivé'}.`, { type: 'success', anchor: button });
        await charger();
    } catch (error) {
        Ui.toast(error.message, { type: 'error', anchor: button });
        button.disabled = false;
    }
}

async function supprimer(t, btn) {
    const ok = await Ui.confirm(`Supprimer définitivement « ${t.nom} » ?`, { anchor: btn, confirmLabel: 'Supprimer', danger: true });
    if (!ok) return;
    btn.disabled = true;
    try {
        await adminCall('admin_tree_delete', { id_type: t.id_type });
        Ui.toast(`« ${t.nom} » supprimé.`, { type: 'success' });
        await charger();
    } catch (error) {
        Ui.toast(error.message, { type: 'error', anchor: btn });
        btn.disabled = false;
    }
}

/* ---------- formulaire ---------- */

function ouvrir(t) {
    form.reset();
    formMsg.textContent = '';
    const edition = !!t;
    document.getElementById('titre-arbre').textContent = edition ? `Modifier « ${t.nom} »` : 'Nouveau type d’arbre';
    form.elements.id_type.value = edition ? t.id_type : '';
    form.elements.code.disabled = edition;
    document.getElementById('row-remove-image').hidden = !(edition && t.image);
    if (edition) {
        form.elements.nom.value = t.nom;
        form.elements.code.value = t.code;
        form.elements.icone.value = t.icone;
        form.elements.rarete.value = t.rarete;
        form.elements.tag_bienetre.value = t.tag_bienetre || '';
        form.elements.description.value = t.description || '';
        form.elements.actif.checked = t.actif;
    }
    dialog.showModal();
    form.elements.nom.focus();
}

document.getElementById('btn-ouvrir').addEventListener('click', () => ouvrir(null));
document.getElementById('btn-annuler').addEventListener('click', () => dialog.close());

form.addEventListener('submit', async event => {
    event.preventDefault();
    formMsg.textContent = '';
    if (form.elements.nom.value.trim().length < 2) {
        formMsg.textContent = 'Le nom doit contenir au moins 2 caractères.';
        form.elements.nom.focus();
        return;
    }
    const file = form.elements.image.files[0];
    if (file && file.size > 524288) {
        formMsg.textContent = 'L’image ne doit pas dépasser 512 Ko.';
        return;
    }
    const body = new FormData(form);
    if (!form.elements.actif.checked) body.set('actif', '0');
    if (form.elements.code.disabled) body.delete('code');
    const submit = document.getElementById('btn-enregistrer');
    submit.disabled = true;
    try {
        const data = await adminCall('admin_tree_save', body);
        dialog.close();
        Ui.toast(data.message, { type: 'success' });
        await charger();
    } catch (error) {
        formMsg.textContent = error.message;
    } finally {
        submit.disabled = false;
    }
});

charger();
