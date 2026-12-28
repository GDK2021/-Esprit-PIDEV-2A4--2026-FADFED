// Back-office : gestion des maps (création, édition des emplacements, activation, suppression)
const THEME_LABELS = { prairie: 'Prairie', foret: 'Forêt', oasis: 'Oasis', jardin_zen: 'Jardin zen', automne: 'Automne' };
const MIN_FREE = 6;

const grid = document.getElementById('map-grid');
const vide = document.getElementById('vide');
const msg = document.getElementById('msg');
const dialog = document.getElementById('dlg-map');
const form = document.getElementById('form-map');
const formMsg = document.getElementById('msg-map');
const freeCount = document.getElementById('map-free-count');
let maps = [];
let editBlocked = new Set();   // "l-c"
let editId = 0;

const editor = Terrain.create(document.getElementById('map-editor'), { mode: 'editor', onCellClick: toggleCell });

async function charger() {
    try {
        maps = (await adminCall('admin_map_list')).maps;
        msg.textContent = '';
        render();
    } catch (error) {
        msg.textContent = error.message;
        msg.className = 'msg ko';
    }
}

function render() {
    grid.replaceChildren();
    for (const m of maps) grid.append(carte(m));
    vide.hidden = maps.length > 0;
}

function carte(m) {
    const card = el('article', 'map-card' + (m.is_active ? ' is-active' : ''));
    const preview = el('div', 'map-card-preview');
    preview.setAttribute('aria-hidden', 'true');
    card.append(preview);
    const t = Terrain.create(preview, { mode: 'garden' });
    t.setMap(m);
    preview.querySelectorAll('.t-cell').forEach(c => { c.tabIndex = -1; });

    const head = el('div', 'map-card-head');
    head.append(el('h2', '', m.nom));
    if (m.is_active) head.append(el('span', 'badge active', 'Active'));
    card.append(head);
    card.append(el('p', 'map-card-meta',
        `${THEME_LABELS[m.theme] || m.theme} · ${m.lignes} × ${m.colonnes} · ${m.lignes * m.colonnes - m.bloquees.length} emplacements`));
    card.append(el('p', 'map-card-meta', `${m.nb_arbres} arbre${m.nb_arbres > 1 ? 's' : ''} · ${m.nb_jardiniers} jardinier${m.nb_jardiniers > 1 ? 's' : ''}`));

    const actions = el('div', 'map-card-actions');
    if (!m.is_active) {
        const activate = el('button', '', 'Activer');
        activate.type = 'button';
        activate.addEventListener('click', event => activer(m, event.currentTarget));
        actions.append(activate);
    }
    actions.append(editButton(`Modifier ${m.nom}`, () => ouvrir(m)));
    if (!m.is_active) actions.append(trashButton(`Supprimer ${m.nom}`, btn => supprimer(m, btn)));
    card.append(actions);
    return card;
}

async function activer(m, button) {
    const ok = await Ui.confirm(`Activer « ${m.nom} » ? Tous les patients verront cette map.`, { anchor: button, confirmLabel: 'Activer' });
    if (!ok) return;
    try {
        const data = await adminCall('admin_map_activate', { id_map: m.id_map });
        Ui.toast(data.message, { type: 'success' });
        await charger();
    } catch (error) {
        Ui.toast(error.message, { type: 'error', anchor: button });
    }
}

async function supprimer(m, btn) {
    const detail = m.nb_arbres > 0 ? ` Les ${m.nb_arbres} arbres plantés dessus seront retirés (l’historique des plantations est conservé).` : '';
    const ok = await Ui.confirm(`Supprimer définitivement « ${m.nom} » ?${detail}`, { anchor: btn, confirmLabel: 'Supprimer', danger: true });
    if (!ok) return;
    try {
        await adminCall('admin_map_delete', { id_map: m.id_map });
        Ui.toast(`« ${m.nom} » supprimée.`, { type: 'success' });
        await charger();
    } catch (error) {
        Ui.toast(error.message, { type: 'error', anchor: btn });
    }
}

/* ---------- éditeur ---------- */

function clampInt(value, fallback) {
    const n = parseInt(value, 10);
    return Number.isFinite(n) ? Math.min(14, Math.max(3, n)) : fallback;
}

function currentMapDraft() {
    const lignes = clampInt(form.elements.lignes.value, 8);
    const colonnes = clampInt(form.elements.colonnes.value, 8);
    const bloquees = [...editBlocked].map(k => k.split('-').map(Number)).filter(([l, c]) => l <= lignes && c <= colonnes);
    return { id_map: editId || 99, theme: form.elements.theme.value, lignes, colonnes, bloquees };
}

function redraw() {
    const draft = currentMapDraft();
    editor.setMap(draft);
    const free = draft.lignes * draft.colonnes - draft.bloquees.length;
    freeCount.textContent = `${free} emplacement${free > 1 ? 's' : ''} plantable${free > 1 ? 's' : ''} (minimum ${MIN_FREE}).`;
    freeCount.classList.toggle('is-bad', free < MIN_FREE);
}

function toggleCell(cell) {
    const key = cell.ligne + '-' + cell.colonne;
    if (editBlocked.has(key)) editBlocked.delete(key); else editBlocked.add(key);
    redraw();
}

function ouvrir(m) {
    form.reset();
    formMsg.textContent = '';
    editId = m ? m.id_map : 0;
    document.getElementById('titre-map').textContent = m ? `Modifier « ${m.nom} »` : 'Nouvelle map';
    form.elements.id_map.value = m ? m.id_map : '';
    editBlocked = new Set(m ? m.bloquees.map(b => b[0] + '-' + b[1]) : []);
    if (m) {
        form.elements.nom.value = m.nom;
        form.elements.theme.value = m.theme;
        form.elements.lignes.value = m.lignes;
        form.elements.colonnes.value = m.colonnes;
    }
    dialog.showModal();
    redraw();
    form.elements.nom.focus();
}

for (const name of ['theme', 'lignes', 'colonnes']) form.elements[name].addEventListener('input', redraw);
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
    const draft = currentMapDraft();
    if (draft.lignes * draft.colonnes - draft.bloquees.length < MIN_FREE) {
        formMsg.textContent = `Il faut au moins ${MIN_FREE} emplacements libres.`;
        return;
    }
    const submit = document.getElementById('btn-enregistrer');
    submit.disabled = true;
    try {
        const data = await adminCall('admin_map_save', {
            id_map: editId || '', nom: form.elements.nom.value.trim(), theme: draft.theme,
            lignes: draft.lignes, colonnes: draft.colonnes, bloquees: JSON.stringify(draft.bloquees)
        });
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
