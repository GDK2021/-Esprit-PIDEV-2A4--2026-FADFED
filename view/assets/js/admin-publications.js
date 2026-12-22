// Back-office : gestion des publications (liste + filtres + commentaires + suppression + statistiques)
const API = '../../control/publicationControl.php';
const csrfToken = document.getElementById('admin-pub').dataset.csrf;
const corps = document.getElementById('corps');
const vide = document.getElementById('vide');
const msg = document.getElementById('msg');
const compteur = document.getElementById('compteur');
const filtreTitre = document.getElementById('filter-titre');
const filtreAuteur = document.getElementById('filter-auteur');
const filtreDate = document.getElementById('filter-date');

<<<<<<< HEAD
=======
const moderation = document.getElementById('moderation');
const moderationListe = document.getElementById('moderation-list');
const motsListe = document.getElementById('mots-liste');
const motsForm = document.getElementById('mots-form');
const motInput = document.getElementById('mot-input');
const motErreur = document.getElementById('mot-erreur');

>>>>>>> 33a1e1b5bc757bd801dd7bf66f228b891ec66967
let publications = [];
const ouvertes = new Set(); // publications dont les commentaires sont dépliés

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



function showError(text) {
    msg.textContent = text;
    msg.className = 'msg ko';
}

let toastEl = null;
let toastTimer = null;
function showToast(text) {
    if (toastEl === null) {
        toastEl = document.createElement('div');
        toastEl.className = 'toast';
        toastEl.setAttribute('role', 'status');
        toastEl.innerHTML = '<svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor"'
            + ' stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">'
            + '<circle cx="12" cy="12" r="9"/><path d="M8.5 12.5l2.5 2.5 4.5-5"/></svg><span></span>';
        document.body.appendChild(toastEl);
    }
    toastEl.querySelector('span').textContent = text;
    clearTimeout(toastTimer);
    toastEl.classList.add('show');
    toastTimer = setTimeout(() => toastEl.classList.remove('show'), 2000);
}

async function sendAction(action, fields) {
    const data = new FormData();
    data.append('csrf_token', csrfToken);
    for (const name in fields) data.append(name, fields[name]);
    try {
        const res = await fetch(`${API}?action=${action}`, { method: 'POST', body: data, credentials: 'same-origin' });
        return await res.json();
    } catch (err) {
        return { success: false, message: 'Impossible de contacter le serveur.' };
    }
}

function el(tag, className, text) {
    const element = document.createElement(tag);
    if (className) element.className = className;
    if (text !== undefined) element.textContent = text;
    return element;
}

function formatDate(value) {
    const date = new Date(value.replace(' ', 'T'));
    return date.toLocaleDateString('fr-FR') + ' ' + date.toLocaleTimeString('fr-FR', { hour: '2-digit', minute: '2-digit' });
}

function authorName(item) {
    if (item.role === 'pro') return `Dr ${item.prenom} ${item.nom}`;
    if (item.role === 'admin') return `${item.prenom} ${item.nom} (admin)`;
    return `${item.prenom} ${item.nom}`;
}

// bouton poubelle (même style que la gestion des utilisateurs)
function trashButton(label, onClick) {
    const btn = el('button', 'del');
    btn.type = 'button';
    btn.innerHTML = '<svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor"'
        + ' stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">'
        + '<g class="del-lid"><path d="M4 7h16"/><path d="M9 7V4h6v3"/></g>'
        + '<path d="M6 7l1 13h10l1-13"/><path d="M10 11v6M14 11v6"/></svg>';
    btn.setAttribute('aria-label', label);
    btn.title = label;
    btn.addEventListener('click', () => onClick(btn));
    return btn;
}

<<<<<<< HEAD
=======
// bouton punaise : épingler / désépingler
const PIN_SVG = '<svg viewBox="0 0 24 24" width="19" height="19" fill="none" stroke="currentColor"'
    + ' stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">'
    + '<path d="M12 17v5"/><path d="M9 10.8a2 2 0 0 1-1.1 1.8l-1.8.9A2 2 0 0 0 5 15.2V17h14v-1.8a2 2 0 0 0-1.1-1.8l-1.8-.9'
    + 'A2 2 0 0 1 15 10.8V7a1 1 0 0 1 1-1 2 2 0 0 0 0-4H8a2 2 0 0 0 0 4 1 1 0 0 1 1 1z"/></svg>';

function pinButton(pinned, label, onClick) {
    const btn = el('button', 'pin' + (pinned ? ' on' : ''));
    btn.type = 'button';
    btn.innerHTML = PIN_SVG;
    const text = `${pinned ? 'Désépingler' : 'Épingler'} ${label}`;
    btn.setAttribute('aria-label', text);
    btn.setAttribute('aria-pressed', String(pinned));
    btn.title = text;
    btn.addEventListener('click', () => onClick(btn));
    return btn;
}

function pinBadge() {
    return el('span', 'pin-badge', 'Épinglé');
}

>>>>>>> 33a1e1b5bc757bd801dd7bf66f228b891ec66967
// ---------- chargement ----------

async function charger() {
    try {
<<<<<<< HEAD
        const [resList, resStats] = await Promise.all([
            fetch(`${API}?action=list`, { credentials: 'same-origin' }),
            fetch(`${API}?action=stats`, { credentials: 'same-origin' }),
        ]);
        const list = await resList.json();
        const stats = await resStats.json();
=======
        const [resList, resStats, resModeration, resMots] = await Promise.all([
            fetch(`${API}?action=list`, { credentials: 'same-origin' }),
            fetch(`${API}?action=stats`, { credentials: 'same-origin' }),
            fetch(`${API}?action=moderation`, { credentials: 'same-origin' }),
            fetch(`${API}?action=mots_list`, { credentials: 'same-origin' }),
        ]);
        const list = await resList.json();
        const stats = await resStats.json();
        const mod = await resModeration.json();
        const mots = await resMots.json();
>>>>>>> 33a1e1b5bc757bd801dd7bf66f228b891ec66967
        if (!list.success) { showError(list.message); return; }
        publications = list.publications;
        remplirAuteurs();
        render();
        if (stats.success) afficherStats(stats.stats);
<<<<<<< HEAD
=======
        if (mod.success) afficherModeration(mod.publications, mod.commentaires);
        if (mots.success) afficherMots(mots.mots);
>>>>>>> 33a1e1b5bc757bd801dd7bf66f228b891ec66967
    } catch (err) {
        showError('Impossible de contacter le serveur.');
    }
}

function afficherStats(s) {
    document.getElementById('stat-publications').textContent = s.nb_publications;
    document.getElementById('stat-commentaires').textContent = s.nb_commentaires;
    document.getElementById('stat-medecin').textContent = s.medecin_actif
        ? `${s.medecin_actif.prenom} ${s.medecin_actif.nom} (${s.medecin_actif.nb_publications})`
        : '–';
    document.getElementById('stat-top').textContent = s.plus_commentee && Number(s.plus_commentee.nb_commentaires) > 0
        ? `${s.plus_commentee.titre} (${s.plus_commentee.nb_commentaires})`
        : '–';
}

function remplirAuteurs() {
    const actuel = filtreAuteur.value;
    const auteurs = new Map();
    for (const p of publications) auteurs.set(String(p.id_user), authorName(p));
    filtreAuteur.replaceChildren(el('option', '', 'Tous'));
    filtreAuteur.options[0].value = '';
    for (const [id, nom] of auteurs) {
        const option = el('option', '', nom);
        option.value = id;
        filtreAuteur.appendChild(option);
    }
    filtreAuteur.value = auteurs.has(actuel) ? actuel : '';
}

// ---------- filtres ----------

function filtrer() {
    const titre = filtreTitre.value.trim().toLowerCase();
    const auteur = filtreAuteur.value;
    const date = filtreDate.value.trim();
    return publications.filter(p => {
        if (titre && !p.titre.toLowerCase().includes(titre)) return false;
        if (auteur && String(p.id_user) !== auteur) return false;
        if (date && !p.date_publication.startsWith(date)) return false;
        return true;
    });
}

for (const control of [filtreTitre, filtreAuteur, filtreDate]) {
    control.addEventListener('input', render);
}
document.getElementById('form-filtres').addEventListener('submit', e => e.preventDefault());
document.getElementById('btn-reset').addEventListener('click', () => {
    filtreTitre.value = '';
    filtreAuteur.value = '';
    filtreDate.value = '';
    render();
});


function render() {
    const liste = filtrer();
    corps.replaceChildren();
    for (const p of liste) {
        corps.appendChild(ligne(p));
        if (ouvertes.has(p.id_publication)) corps.appendChild(ligneCommentaires(p));
    }
    vide.hidden = liste.length > 0;
    compteur.textContent = `${liste.length} / ${publications.length} publication(s)`;
}

function ligne(p) {
<<<<<<< HEAD
    const tr = el('tr');
    tr.appendChild(el('td', '', p.id_publication));

    const tdTitre = el('td', 'col-titre');
    tdTitre.appendChild(el('strong', '', p.titre));
=======
    const tr = el('tr', p.epingle ? 'pinned' : '');
    tr.appendChild(el('td', '', p.id_publication));

    const tdTitre = el('td', 'col-titre');
    const titre = el('strong', '', p.titre);
    if (p.epingle) titre.prepend(pinBadge());
    if (p.signale) titre.prepend(el('span', 'check-badge', 'À vérifier'));
    tdTitre.appendChild(titre);
>>>>>>> 33a1e1b5bc757bd801dd7bf66f228b891ec66967
    tdTitre.appendChild(el('span', 'apercu', p.contenu));
    tr.appendChild(tdTitre);

    tr.appendChild(el('td', '', authorName(p)));
    tr.appendChild(el('td', 'nowrap', formatDate(p.date_publication)));

    const tdCom = el('td');
    const nb = Number(p.nb_commentaires);
    const toggle = el('button', 'com-toggle' + (ouvertes.has(p.id_publication) ? ' open' : ''));
    toggle.type = 'button';
    toggle.textContent = `${nb} commentaire${nb > 1 ? 's' : ''}`;
    toggle.disabled = nb === 0;
    toggle.setAttribute('aria-expanded', String(ouvertes.has(p.id_publication)));
    toggle.addEventListener('click', () => {
        if (ouvertes.has(p.id_publication)) ouvertes.delete(p.id_publication);
        else ouvertes.add(p.id_publication);
        render();
    });
    tdCom.appendChild(toggle);
    tr.appendChild(tdCom);

<<<<<<< HEAD
    const tdAction = el('td');
=======
    const tdAction = el('td', 'actions');
    tdAction.appendChild(pinButton(p.epingle, `la publication « ${p.titre} »`, btn => basculerPublication(p, btn)));
>>>>>>> 33a1e1b5bc757bd801dd7bf66f228b891ec66967
    tdAction.appendChild(trashButton(`Supprimer la publication « ${p.titre} »`, btn => supprimerPublication(p, btn)));
    tr.appendChild(tdAction);
    return tr;
}

function ligneCommentaires(p) {
    const tr = el('tr', 'com-row');
    const td = el('td');
    td.colSpan = 6;
    const liste = el('ul', 'com-list');
    for (const c of p.commentaires) {
<<<<<<< HEAD
        const li = el('li', 'com-item');
        const texte = el('div', 'com-text');
        const meta = el('div', 'com-meta');
=======
        const li = el('li', 'com-item' + (c.epingle ? ' pinned' : ''));
        const texte = el('div', 'com-text');
        const meta = el('div', 'com-meta');
        if (c.epingle) meta.appendChild(pinBadge());
        if (c.signale) meta.appendChild(el('span', 'check-badge', 'À vérifier'));
>>>>>>> 33a1e1b5bc757bd801dd7bf66f228b891ec66967
        meta.appendChild(el('strong', '', authorName(c)));
        meta.appendChild(el('span', '', formatDate(c.date_commentaire)));
        texte.appendChild(meta);
        texte.appendChild(el('p', '', c.contenu));
        li.appendChild(texte);
<<<<<<< HEAD
=======
        li.appendChild(pinButton(c.epingle, 'ce commentaire', btn => basculerCommentaire(c, btn)));
>>>>>>> 33a1e1b5bc757bd801dd7bf66f228b891ec66967
        li.appendChild(trashButton('Supprimer ce commentaire', btn => supprimerCommentaire(c, btn)));
        liste.appendChild(li);
    }
    td.appendChild(liste);
    tr.appendChild(td);
    return tr;
}


async function supprimerPublication(p, btn) {
    const nb = Number(p.nb_commentaires);
    const suite = nb > 0 ? ` et ses ${nb} commentaire(s)` : '';
<<<<<<< HEAD
    if (!confirm(`Supprimer définitivement « ${p.titre} »${suite} ?`)) return;
=======
    if (!await window.confirmAction(`Supprimer définitivement « ${p.titre} »${suite} ?`, {
        title: 'Supprimer la publication', confirmLabel: 'Supprimer', danger: true,
    })) return;
>>>>>>> 33a1e1b5bc757bd801dd7bf66f228b891ec66967
    btn.disabled = true;
    const data = await sendAction('delete', { id_publication: p.id_publication });
    if (data.success) {
        msg.textContent = '';
        msg.className = 'msg';
        ouvertes.delete(p.id_publication);
        showToast(`Publication « ${p.titre} » supprimée.`);
        charger();
    } else {
        showError(data.message);
        btn.disabled = false;
    }
}

async function supprimerCommentaire(c, btn) {
<<<<<<< HEAD
    if (!confirm(`Supprimer le commentaire de ${authorName(c)} ?`)) return;
=======
    if (!await window.confirmAction(`Supprimer le commentaire de ${authorName(c)} ?`, {
        title: 'Supprimer le commentaire', confirmLabel: 'Supprimer', danger: true,
    })) return;
>>>>>>> 33a1e1b5bc757bd801dd7bf66f228b891ec66967
    btn.disabled = true;
    const data = await sendAction('comment_delete', { id_commentaire: c.id_commentaire });
    if (data.success) {
        msg.textContent = '';
        msg.className = 'msg';
        showToast('Commentaire supprimé.');
        charger();
    } else {
        showError(data.message);
        btn.disabled = false;
    }
}

<<<<<<< HEAD
=======
async function basculer(action, fields, btn) {
    btn.disabled = true;
    const data = await sendAction(action, fields);
    if (data.success) {
        msg.textContent = '';
        msg.className = 'msg';
        showToast(data.message);
        charger();
    } else {
        showError(data.message);
        btn.disabled = false;
    }
}

function basculerPublication(p, btn) {
    basculer('pin', { id_publication: p.id_publication }, btn);
}

function basculerCommentaire(c, btn) {
    basculer('comment_pin', { id_commentaire: c.id_commentaire }, btn);
}

// ---------- modération : mots interdits ----------

// Met les mots interdits en surbrillance (<mark>), le reste reste du texte simple
function surligner(texte, mots) {
    const fragment = document.createDocumentFragment();
    if (mots.length === 0) {
        fragment.append(texte);
        return fragment;
    }
    const echappes = mots.map(m => m.replace(/[.*+?^${}()|[\]\\]/g, '\\$&'));
    const regex = new RegExp(`(?<![\\p{L}\\p{N}])(?:${echappes.join('|')})(?![\\p{L}\\p{N}])`, 'giu');
    let debut = 0;
    for (const match of texte.matchAll(regex)) {
        fragment.append(texte.slice(debut, match.index));
        fragment.appendChild(el('mark', '', match[0]));
        debut = match.index + match[0].length;
    }
    fragment.append(texte.slice(debut));
    return fragment;
}

// Une carte de la notification (publication ou commentaire)
function carteModeration(type, auteur, date, titreTexte, contenuTexte, mots, garder, supprimer) {
    const li = el('li', 'moderation-item');

    const meta = el('div', 'moderation-meta');
    meta.appendChild(el('span', 'chip chip-type', type));
    meta.appendChild(el('strong', '', auteur));
    meta.appendChild(el('span', '', formatDate(date)));
    li.appendChild(meta);

    if (titreTexte !== null) {
        const titre = el('h3');
        titre.appendChild(surligner(titreTexte, mots));
        li.appendChild(titre);
    }
    const contenu = el('p', 'moderation-contenu');
    contenu.appendChild(surligner(contenuTexte, mots));
    li.appendChild(contenu);

    const zoneMots = el('div', 'moderation-mots');
    zoneMots.appendChild(el('span', '', 'Mots détectés :'));
    for (const mot of mots) zoneMots.appendChild(el('span', 'chip', mot));
    li.appendChild(zoneMots);

    const actions = el('div', 'moderation-actions');
    const btnGarder = el('button', '', type === 'Commentaire' ? 'Garder le commentaire' : 'Garder la publication');
    btnGarder.type = 'button';
    btnGarder.addEventListener('click', () => garder(btnGarder));
    const btnSupprimer = el('button', 'danger', 'Supprimer');
    btnSupprimer.type = 'button';
    btnSupprimer.addEventListener('click', () => supprimer(btnSupprimer));
    actions.append(btnGarder, btnSupprimer);
    li.appendChild(actions);
    return li;
}

function afficherModeration(pubs, commentaires) {
    moderationListe.replaceChildren();
    const total = pubs.length + commentaires.length;
    moderation.hidden = total === 0;
    document.getElementById('moderation-titre').textContent = total > 1
        ? `${total} éléments à vérifier`
        : '1 élément à vérifier';
    for (const p of pubs) {
        moderationListe.appendChild(carteModeration('Publication', authorName(p),
            p.date_modification || p.date_publication, p.titre, p.contenu, p.mots_detectes,
            btn => garderPublication(p, btn), btn => supprimerPublication(p, btn)));
    }
    for (const c of commentaires) {
        const li = carteModeration('Commentaire', authorName(c), c.date_commentaire,
            null, c.contenu, c.mots_detectes,
            btn => garderCommentaire(c, btn), btn => supprimerCommentaire(c, btn));
        li.querySelector('.moderation-meta').appendChild(el('span', 'moderation-sur', `sur « ${c.titre} »`));
        moderationListe.appendChild(li);
    }
}

async function garderCommentaire(c, btn) {
    btn.disabled = true;
    const data = await sendAction('moderation_keep_comment', { id_commentaire: c.id_commentaire });
    if (data.success) {
        msg.textContent = '';
        msg.className = 'msg';
        showToast('Commentaire gardé.');
        charger();
    } else {
        showError(data.message);
        btn.disabled = false;
    }
}

async function garderPublication(p, btn) {
    btn.disabled = true;
    const data = await sendAction('moderation_keep', { id_publication: p.id_publication });
    if (data.success) {
        msg.textContent = '';
        msg.className = 'msg';
        showToast(`« ${p.titre} » gardée.`);
        charger();
    } else {
        showError(data.message);
        btn.disabled = false;
    }
}

// ---------- liste des mots interdits ----------

function afficherMots(mots) {
    motsListe.replaceChildren();
    if (mots.length === 0) {
        motsListe.appendChild(el('li', 'mots-vide', 'Aucun mot interdit pour le moment.'));
        return;
    }
    for (const m of mots) {
        const li = el('li', 'chip chip-mot');
        li.appendChild(el('span', '', m.mot));
        const retirer = el('button', 'chip-retirer', '×');
        retirer.type = 'button';
        retirer.setAttribute('aria-label', `Retirer « ${m.mot} »`);
        retirer.title = `Retirer « ${m.mot} »`;
        retirer.addEventListener('click', () => retirerMot(m, retirer));
        li.appendChild(retirer);
        motsListe.appendChild(li);
    }
}

motInput.addEventListener('input', () => { motErreur.textContent = ''; });

motsForm.addEventListener('submit', async (e) => {
    e.preventDefault();
    const mot = motInput.value.trim().toLowerCase();
    if (!/^[\p{L}\p{N}' -]{2,50}$/u.test(mot)) {
        motErreur.textContent = 'Le mot doit contenir entre 2 et 50 lettres.';
        return;
    }
    const bouton = motsForm.querySelector('button');
    bouton.disabled = true;
    const data = await sendAction('mot_add', { mot });
    bouton.disabled = false;
    if (data.success) {
        motInput.value = '';
        showToast(data.message);
        charger();
    } else {
        motErreur.textContent = data.message;
    }
});

async function retirerMot(m, btn) {
    if (!await window.confirmAction(`Retirer « ${m.mot} » des mots interdits ?`, {
        title: 'Retirer le mot interdit', confirmLabel: 'Retirer', danger: true,
    })) return;
    btn.disabled = true;
    const data = await sendAction('mot_delete', { id_mot: m.id_mot });
    if (data.success) {
        showToast(data.message);
        charger();
    } else {
        showError(data.message);
        btn.disabled = false;
    }
}

>>>>>>> 33a1e1b5bc757bd801dd7bf66f228b891ec66967
charger();
