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

// ---------- chargement ----------

async function charger() {
    try {
        const [resList, resStats] = await Promise.all([
            fetch(`${API}?action=list`, { credentials: 'same-origin' }),
            fetch(`${API}?action=stats`, { credentials: 'same-origin' }),
        ]);
        const list = await resList.json();
        const stats = await resStats.json();
        if (!list.success) { showError(list.message); return; }
        publications = list.publications;
        remplirAuteurs();
        render();
        if (stats.success) afficherStats(stats.stats);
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
    const tr = el('tr');
    tr.appendChild(el('td', '', p.id_publication));

    const tdTitre = el('td', 'col-titre');
    tdTitre.appendChild(el('strong', '', p.titre));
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

    const tdAction = el('td');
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
        const li = el('li', 'com-item');
        const texte = el('div', 'com-text');
        const meta = el('div', 'com-meta');
        meta.appendChild(el('strong', '', authorName(c)));
        meta.appendChild(el('span', '', formatDate(c.date_commentaire)));
        texte.appendChild(meta);
        texte.appendChild(el('p', '', c.contenu));
        li.appendChild(texte);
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
    const ok = await Ui.confirm(`Supprimer définitivement « ${p.titre} »${suite} ?`, { anchor: btn, confirmLabel: 'Supprimer', danger: true });
    if (!ok) return;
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
    const ok = await Ui.confirm(`Supprimer le commentaire de ${authorName(c)} ?`, { anchor: btn, confirmLabel: 'Supprimer', danger: true });
    if (!ok) return;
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

charger();
