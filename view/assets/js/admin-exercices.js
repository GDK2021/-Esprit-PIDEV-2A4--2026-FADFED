// Back-office : gestion des exercices et des catégories (liste + filtres + ajout / modification / suppression)
// Les données viennent de control/exerciceControl.php et control/categorieControl.php (réponses JSON).
// Le contrôle de saisie (JS) est dans controle-exercices.js ; le serveur (PHP) revalide tout.

const API_EXERCICES = '../../control/exerciceControl.php';
const API_CATEGORIES = '../../control/categorieControl.php';
const NIVEAUX = { debutant: 'Débutant', intermediaire: 'Intermédiaire', avance: 'Avancé' };
const csrfToken = document.getElementById('admin-ex').dataset.csrf;

// exercices
const corpsEx = document.getElementById('corps-ex');
const videEx = document.getElementById('vide-ex');
const msgEx = document.getElementById('msg-ex');
const compteurEx = document.getElementById('compteur-ex');
const filtreTitre = document.getElementById('filter-ex-titre');
const filtreCategorie = document.getElementById('filter-ex-categorie');
const filtreNiveau = document.getElementById('filter-ex-niveau');
const filtreStatut = document.getElementById('filter-ex-statut');
const dlgExercice = document.getElementById('dlg-exercice');
const formExercice = document.getElementById('form-exercice');
const msgDlgExercice = document.getElementById('msg-dlg-exercice');

// catégories
const corpsCat = document.getElementById('corps-cat');
const videCat = document.getElementById('vide-cat');
const msgCat = document.getElementById('msg-cat');
const dlgCategorie = document.getElementById('dlg-categorie');
const formCategorie = document.getElementById('form-categorie');
const msgDlgCategorie = document.getElementById('msg-dlg-categorie');

let exercices = [];
let categories = [];

// ---------- menu latéral (réduire / agrandir) ----------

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

// ---------- utilitaires ----------

function el(tag, className, text) {
    const element = document.createElement(tag);
    if (className) element.className = className;
    if (text !== undefined) element.textContent = text;
    return element;
}

function afficherMessage(zone, texte, ok) {
    zone.textContent = texte;
    zone.className = 'msg ' + (ok ? 'ok' : 'ko');
}

function viderMessage(zone) {
    zone.textContent = '';
    zone.className = 'msg';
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
    toastEl.classList.remove('show');
    void toastEl.offsetWidth; // relance l'animation
    toastEl.classList.add('show');
    toastTimer = setTimeout(() => toastEl.classList.remove('show'), 2000);
}

// envoi d'une action POST (avec le jeton CSRF) : renvoie toujours un objet { success, message }
async function envoyer(api, action, data) {
    data.append('csrf_token', csrfToken);
    try {
        const res = await fetch(`${api}?action=${action}`, { method: 'POST', body: data, credentials: 'same-origin' });
        return await res.json();
    } catch (err) {
        return { success: false, message: 'Impossible de contacter le serveur.' };
    }
}

// lecture d'une action GET
async function lire(api, action) {
    try {
        const res = await fetch(`${api}?action=${action}`, { credentials: 'same-origin' });
        return await res.json();
    } catch (err) {
        return { success: false, message: 'Impossible de contacter le serveur.' };
    }
}

// bouton poubelle (même style que la gestion des utilisateurs)
function boutonPoubelle(label, onClick) {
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

function boutonModifier(label, onClick) {
    const btn = el('button', 'secondary edit', 'Modifier');
    btn.type = 'button';
    btn.setAttribute('aria-label', label);
    btn.addEventListener('click', onClick);
    return btn;
}

// ---------- chargement ----------

async function chargerCategories() {
    const json = await lire(API_CATEGORIES, 'categorie_list');
    if (!json.success) { afficherMessage(msgCat, json.message, false); return; }
    categories = json.categories;
    remplirListesCategories();
    afficherCategories();
}

async function chargerExercices() {
    const json = await lire(API_EXERCICES, 'exercice_list');
    if (!json.success) { afficherMessage(msgEx, json.message, false); return; }
    exercices = json.exercices;
    afficherExercices();
}

// remplit les listes déroulantes (filtre + formulaire) en gardant le choix courant
function remplirListe(select) {
    const choix = select.value;
    while (select.options.length > 1) select.remove(1);
    for (const c of categories) {
        const option = el('option', '', c.nom_categorie);
        option.value = String(c.id_categorie);
        select.appendChild(option);
    }
    select.value = choix;
}

function remplirListesCategories() {
    remplirListe(filtreCategorie);
    remplirListe(formExercice.elements.id_categorie);
}

// ---------- exercices : tableau + filtres ----------

function filtrerExercices() {
    const titre = filtreTitre.value.trim().toLowerCase();
    return exercices.filter(ex => {
        if (titre && !ex.titre_exercice.toLowerCase().includes(titre)) return false;
        if (filtreCategorie.value && String(ex.id_categorie) !== filtreCategorie.value) return false;
        if (filtreNiveau.value && ex.niveau !== filtreNiveau.value) return false;
        if (filtreStatut.value && String(ex.est_actif ? 1 : 0) !== filtreStatut.value) return false;
        return true;
    });
}

function afficherExercices() {
    const liste = filtrerExercices();
    corpsEx.replaceChildren();
    for (const ex of liste) corpsEx.appendChild(ligneExercice(ex));
    videEx.hidden = liste.length > 0;
    compteurEx.textContent = `${liste.length} / ${exercices.length} exercice(s)`;
}

function ligneExercice(ex) {
    const tr = el('tr');
    tr.appendChild(el('td', '', ex.id_exercice));

    const tdTitre = el('td', 'col-texte');
    tdTitre.appendChild(el('strong', '', ex.titre_exercice));
    tdTitre.appendChild(el('span', 'apercu', ex.description));
    tr.appendChild(tdTitre);

    tr.appendChild(el('td', '', ex.nom_categorie));
    tr.appendChild(el('td', '', NIVEAUX[ex.niveau] || ex.niveau));
    tr.appendChild(el('td', '', `${ex.duree_minutes} min`));
    tr.appendChild(el('td', '', ex.auteur || '–'));

    const tdStatut = el('td');
    tdStatut.appendChild(el('span', 'badge' + (ex.est_actif ? '' : ' off'), ex.est_actif ? 'Actif' : 'Désactivé'));
    tr.appendChild(tdStatut);

    const tdAction = el('td');
    const actions = el('div', 'actions-cell');
    actions.appendChild(boutonModifier(`Modifier l’exercice « ${ex.titre_exercice} »`, () => ouvrirExercice(ex)));
    actions.appendChild(boutonPoubelle(`Supprimer l’exercice « ${ex.titre_exercice} »`, btn => supprimerExercice(ex, btn)));
    tdAction.appendChild(actions);
    tr.appendChild(tdAction);
    return tr;
}

for (const controle of [filtreTitre, filtreCategorie, filtreNiveau, filtreStatut]) {
    controle.addEventListener('input', afficherExercices);
}
document.getElementById('form-filtres-ex').addEventListener('submit', e => e.preventDefault());
document.getElementById('btn-ex-reset').addEventListener('click', () => {
    filtreTitre.value = '';
    filtreCategorie.value = '';
    filtreNiveau.value = '';
    filtreStatut.value = '';
    afficherExercices();
});

// ---------- exercices : fenêtre ajout / modification ----------

function ouvrirExercice(ex) {
    formExercice.reset();
    effacerErreurs(formExercice, reglesExercice);
    viderMessage(msgDlgExercice);
    formExercice.elements.id_exercice.value = ex ? String(ex.id_exercice) : '';
    document.getElementById('titre-dlg-exercice').textContent = ex ? 'Modifier l’exercice' : 'Ajouter un exercice';
    if (ex) {
        formExercice.elements.titre_exercice.value = ex.titre_exercice;
        formExercice.elements.id_categorie.value = String(ex.id_categorie);
        formExercice.elements.niveau.value = ex.niveau;
        formExercice.elements.duree_minutes.value = String(ex.duree_minutes);
        formExercice.elements.url_audio.value = ex.url_audio || '';
        formExercice.elements.description.value = ex.description;
        formExercice.elements.etapes.value = ex.etapes.join('\n');
        formExercice.elements.est_actif.checked = ex.est_actif;
    }
    dlgExercice.showModal();
}

function fermerExercice() {
    dlgExercice.close();
}

document.getElementById('btn-ex-ajout').addEventListener('click', () => ouvrirExercice(null));
document.getElementById('btn-ex-annuler').addEventListener('click', fermerExercice);
dlgExercice.addEventListener('cancel', e => { e.preventDefault(); fermerExercice(); }); // touche Échap
activerControle(formExercice, reglesExercice);

formExercice.addEventListener('submit', async e => {
    e.preventDefault();
    viderMessage(msgDlgExercice);

    // 1) contrôle de saisie JS avant l'envoi
    if (!validerFormulaire(formExercice, reglesExercice)) {
        afficherMessage(msgDlgExercice, 'Corrige les champs en rouge.', false);
        return;
    }

    // 2) envoi au contrôleur (qui revalide côté PHP)
    const btn = document.getElementById('btn-ex-enregistrer');
    btn.disabled = true;
    const modification = formExercice.elements.id_exercice.value !== '';
    const data = await envoyer(API_EXERCICES, 'exercice_save', new FormData(formExercice));
    btn.disabled = false;

    if (data.success) {
        fermerExercice();
        viderMessage(msgEx);
        showToast(modification ? 'Exercice modifié.' : 'Exercice ajouté.');
        await Promise.all([chargerExercices(), chargerCategories()]); // le nombre d'exercices par catégorie change
    } else {
        afficherMessage(msgDlgExercice, data.message, false);
    }
});

async function supprimerExercice(ex, btn) {
    if (!confirm(`Supprimer l’exercice « ${ex.titre_exercice} » ?`)) return;
    btn.disabled = true;
    const data = new FormData();
    data.append('id_exercice', String(ex.id_exercice));
    const json = await envoyer(API_EXERCICES, 'exercice_delete', data);
    if (json.success) {
        viderMessage(msgEx);
        showToast(`Exercice « ${ex.titre_exercice} » supprimé.`);
        await Promise.all([chargerExercices(), chargerCategories()]);
    } else {
        afficherMessage(msgEx, json.message, false);
        btn.disabled = false;
    }
}

// ---------- catégories : tableau ----------

function afficherCategories() {
    corpsCat.replaceChildren();
    for (const c of categories) corpsCat.appendChild(ligneCategorie(c));
    videCat.hidden = categories.length > 0;
}

function ligneCategorie(c) {
    const tr = el('tr');
    tr.appendChild(el('td', '', c.id_categorie));
    tr.appendChild(el('td', '', c.nom_categorie));
    tr.appendChild(el('td', 'col-texte', c.description));
    tr.appendChild(el('td', '', c.nb_exercices));

    const tdAction = el('td');
    const actions = el('div', 'actions-cell');
    actions.appendChild(boutonModifier(`Modifier la catégorie « ${c.nom_categorie} »`, () => ouvrirCategorie(c)));
    actions.appendChild(boutonPoubelle(`Supprimer la catégorie « ${c.nom_categorie} »`, btn => supprimerCategorie(c, btn)));
    tdAction.appendChild(actions);
    tr.appendChild(tdAction);
    return tr;
}

// ---------- catégories : fenêtre ajout / modification ----------

function ouvrirCategorie(c) {
    formCategorie.reset();
    effacerErreurs(formCategorie, reglesCategorie);
    viderMessage(msgDlgCategorie);
    formCategorie.elements.id_categorie.value = c ? String(c.id_categorie) : '';
    document.getElementById('titre-dlg-categorie').textContent = c ? 'Modifier la catégorie' : 'Ajouter une catégorie';
    if (c) {
        formCategorie.elements.nom_categorie.value = c.nom_categorie;
        formCategorie.elements.description.value = c.description;
    }
    dlgCategorie.showModal();
}

function fermerCategorie() {
    dlgCategorie.close();
}

document.getElementById('btn-cat-ajout').addEventListener('click', () => ouvrirCategorie(null));
document.getElementById('btn-cat-annuler').addEventListener('click', fermerCategorie);
dlgCategorie.addEventListener('cancel', e => { e.preventDefault(); fermerCategorie(); });
activerControle(formCategorie, reglesCategorie);

formCategorie.addEventListener('submit', async e => {
    e.preventDefault();
    viderMessage(msgDlgCategorie);

    if (!validerFormulaire(formCategorie, reglesCategorie)) {
        afficherMessage(msgDlgCategorie, 'Corrige les champs en rouge.', false);
        return;
    }

    const btn = document.getElementById('btn-cat-enregistrer');
    btn.disabled = true;
    const modification = formCategorie.elements.id_categorie.value !== '';
    const data = await envoyer(API_CATEGORIES, 'categorie_save', new FormData(formCategorie));
    btn.disabled = false;

    if (data.success) {
        fermerCategorie();
        viderMessage(msgCat);
        showToast(modification ? 'Catégorie modifiée.' : 'Catégorie ajoutée.');
        await Promise.all([chargerCategories(), chargerExercices()]); // les exercices affichent le nom de leur catégorie
    } else {
        afficherMessage(msgDlgCategorie, data.message, false);
    }
});

async function supprimerCategorie(c, btn) {
    if (!confirm(`Supprimer la catégorie « ${c.nom_categorie} » ?`)) return;
    btn.disabled = true;
    const data = new FormData();
    data.append('id_categorie', String(c.id_categorie));
    const json = await envoyer(API_CATEGORIES, 'categorie_delete', data);
    if (json.success) {
        viderMessage(msgCat);
        showToast(`Catégorie « ${c.nom_categorie} » supprimée.`);
        await chargerCategories();
    } else {
        afficherMessage(msgCat, json.message, false);
        btn.disabled = false;
    }
}

// ---------- démarrage ----------

chargerCategories().then(chargerExercices);
