<<<<<<< HEAD
// Page unique : filtres dynamiques + ajout (fenêtre) + suppression
=======
// Page unique : filtres dynamiques + gestion des utilisateurs
>>>>>>> 33a1e1b5bc757bd801dd7bf66f228b891ec66967

const corps     = document.getElementById('corps');
const msg       = document.getElementById('msg');
const vide      = document.getElementById('vide');
const compteur  = document.getElementById('compteur');
const filterControls = [...document.querySelectorAll('[data-user-filter]')];
const dlg       = document.getElementById('dlg-ajout');
const formAjout = document.getElementById('form-ajout');
<<<<<<< HEAD
const msgAjout  = document.getElementById('msg-ajout');
const sidebarToggle = document.getElementById('btn-sidebar-toggle');
const sidebarToggleIcon = sidebarToggle.querySelector('.sidebar-toggle-icon');
const sidebarToggleLabel = sidebarToggle.querySelector('.sidebar-toggle-label');

let users = [];
=======
const pharmacistFields = document.getElementById('fields-pharmacie');
const msgAjout  = document.getElementById('msg-ajout');
const titreFormulaire = document.getElementById('titre-ajout');
const champMotDePasse = document.getElementById('field-mdp');
const boutonSoumission = document.getElementById('btn-ajout');
const sidebarToggle = document.getElementById('btn-sidebar-toggle');
const sidebarToggleIcon = sidebarToggle.querySelector('.sidebar-toggle-icon');
const sidebarToggleLabel = sidebarToggle.querySelector('.sidebar-toggle-label');
const advancedFilters = document.getElementById('filtres-avances');
const filterToggle = document.getElementById('btn-toggle-filtres');

let users = [];
let editingUserId = null;
>>>>>>> 33a1e1b5bc757bd801dd7bf66f228b891ec66967

sidebarToggle.addEventListener('click', () => {
    const collapsed = document.body.classList.toggle('sidebar-collapsed');
    const label = collapsed ? 'Agrandir le menu' : 'Réduire le menu';
    sidebarToggle.setAttribute('aria-expanded', String(!collapsed));
    sidebarToggle.setAttribute('aria-label', label);
    sidebarToggle.title = label;
    sidebarToggleLabel.textContent = label;
    sidebarToggleIcon.textContent = collapsed ? '›' : '‹';
});

// ---------- utilitaires ----------
function showMessage(el, text, ok) {
    el.textContent = text;
    el.className = 'msg ' + (ok ? 'ok' : 'ko');
}

// ---------- notification (toast) ----------
const TOAST_DURATION_MS = 2000; // durée d'affichage de la notification
let toastEl = null;
let toastTimer = null;

function showToast(text) {
    if (toastEl === null) {
        toastEl = document.createElement('div');
        toastEl.className = 'toast';
        toastEl.setAttribute('role', 'status');
        toastEl.setAttribute('aria-live', 'polite');
        toastEl.innerHTML = '<svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor"'
            + ' stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">'
            + '<circle cx="12" cy="12" r="9"/><path d="M8.5 12.5l2.5 2.5 4.5-5"/></svg><span></span>';
        document.body.appendChild(toastEl);
    }
    toastEl.querySelector('span').textContent = text; // textContent : pas d'injection HTML
    clearTimeout(toastTimer);
    toastEl.classList.remove('show');
    void toastEl.offsetWidth; // relance l'animation si une notification est déjà affichée
    toastEl.classList.add('show');
    toastTimer = setTimeout(() => toastEl.classList.remove('show'), TOAST_DURATION_MS);
}

function connectionHint(err) {
    console.error('Erreur fetch :', err);
    return location.protocol === 'file:'
        ? "Ouvre la page via http://localhost/... (pas en double-cliquant sur le fichier)."
        : "Impossible de contacter le serveur. Vérifie qu'Apache/MySQL sont démarrés.";
}

async function parseJson(res) {
    try { return await res.json(); }
    catch { return { success: false, message: 'Réponse invalide du serveur.' }; }
}

// ---------- affichage ----------
const COLS = ['id_user','nom','prenom','age','genre','bloodtype','role','email','pseudo','login','num_telephone','date_inscription'];

function normalizeFilterValue(value) {
    return String(value ?? '')
        .normalize('NFD')
        .replace(/[\u0300-\u036f]/g, '')
        .toLocaleLowerCase('fr')
        .trim();
}

function matchesFilter(user, control) {
    const filterValue = normalizeFilterValue(control.value);
    if (filterValue === '') return true;

    const key = control.dataset.userFilter;
    if (key === 'id_user') {
        return String(user.id_user) === filterValue;
    }

    let userValue = user[key] ?? '';
    if (key === 'num_telephone') {
        userValue = String(userValue).padStart(8, '0');
    }
    const normalizedUserValue = normalizeFilterValue(userValue);

    return control.dataset.filterMatch === 'exact'
        ? normalizedUserValue === filterValue
        : normalizedUserValue.startsWith(filterValue);
}

function render() {
    const activeFilters = filterControls.filter(control => control.value.trim() !== '');
    const liste = users.filter(user => activeFilters.every(control => matchesFilter(user, control)));

    corps.replaceChildren();
    for (const u of liste) {
        const tr = document.createElement('tr');
        for (const c of COLS) {
            const td = document.createElement('td');
<<<<<<< HEAD
            td.textContent = u[c];            // textContent : pas d'injection HTML
            tr.appendChild(td);
        }
        const tdAction = document.createElement('td');
=======
            if (c === 'role' && u[c] === 'pharmacien') {
                const badge = document.createElement('span');
                badge.className = 'role-badge role-pharmacien';
                badge.textContent = u[c];
                td.appendChild(badge);
            } else {
                td.textContent = u[c];            // textContent : pas d'injection HTML
            }
            tr.appendChild(td);
        }
        const tdAction = document.createElement('td');
        const actions = document.createElement('div');
        actions.className = 'row-actions';
        const editBtn = document.createElement('button');
        editBtn.type = 'button';
        editBtn.className = 'edit';
        editBtn.innerHTML = '<svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor"'
            + ' stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">'
            + '<path d="M12 20h9"/><path d="M16.5 3.5a2.1 2.1 0 0 1 3 3L8 18l-4 1 1-4Z"/></svg>';
        const editLabel = `Modifier ${u.prenom} ${u.nom}`;
        editBtn.setAttribute('aria-label', editLabel);
        editBtn.title = editLabel;
        editBtn.addEventListener('click', () => ouvrirModification(u));
        actions.appendChild(editBtn);

>>>>>>> 33a1e1b5bc757bd801dd7bf66f228b891ec66967
        const btn = document.createElement('button');
        btn.type = 'button';
        btn.className = 'del';
        // Icône poubelle (SVG statique) : le groupe .del-lid est le couvercle animé au survol
        btn.innerHTML = '<svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor"'
            + ' stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">'
            + '<g class="del-lid"><path d="M4 7h16"/><path d="M9 7V4h6v3"/></g>'
            + '<path d="M6 7l1 13h10l1-13"/><path d="M10 11v6M14 11v6"/></svg>';
        const label = `Supprimer ${u.prenom} ${u.nom}`;
        btn.setAttribute('aria-label', label);
        btn.title = label;
        btn.addEventListener('click', () => supprimer(u, btn));
<<<<<<< HEAD
        tdAction.appendChild(btn);
=======
        actions.appendChild(btn);
        tdAction.appendChild(actions);
>>>>>>> 33a1e1b5bc757bd801dd7bf66f228b891ec66967
        tr.appendChild(tdAction);
        corps.appendChild(tr);
    }

    vide.hidden = liste.length > 0;
    vide.textContent = activeFilters.length === 0
        ? 'Aucun utilisateur à afficher.'
        : 'Aucun utilisateur ne correspond aux filtres.';
    compteur.textContent = `${liste.length} / ${users.length} utilisateur(s)`;
}

async function charger() {
    try {
        const res  = await fetch('../../control/userControl.php?action=list', { credentials: 'same-origin' });
        const data = await parseJson(res);
        if (!data.success) { showMessage(msg, data.message, false); return; }
        users = data.users;
        render();
    } catch (err) {
        showMessage(msg, connectionHint(err), false);
    }
}

// ---------- filtres dynamiques ----------
document.getElementById('form-recherche').addEventListener('submit', event => {
    event.preventDefault();
});

<<<<<<< HEAD
=======
filterToggle.addEventListener('click', () => {
    const expanded = filterToggle.getAttribute('aria-expanded') !== 'true';
    advancedFilters.hidden = !expanded;
    filterToggle.setAttribute('aria-expanded', String(expanded));
    filterToggle.textContent = expanded ? 'Masquer les paramètres' : 'Autres paramètres';
});

>>>>>>> 33a1e1b5bc757bd801dd7bf66f228b891ec66967
filterControls.forEach(control => {
    const eventName = control.tagName === 'SELECT' ? 'change' : 'input';
    control.addEventListener(eventName, () => {
        msg.textContent = '';
        render();
    });
});

document.getElementById('btn-reset').addEventListener('click', () => {
    filterControls.forEach(control => {
        control.value = '';
    });
    msg.textContent = '';
    render();
});

// ---------- suppression ----------
async function supprimer(u, btn) {
<<<<<<< HEAD
    if (!confirm(`Supprimer définitivement ${u.prenom} ${u.nom} (ID ${u.id_user}) ?`)) return;
=======
    if (!await window.confirmAction(`Supprimer définitivement ${u.prenom} ${u.nom} (ID ${u.id_user}) ?`, {
        title: "Supprimer l’utilisateur",
        confirmLabel: "Supprimer",
        danger: true
    })) return;
>>>>>>> 33a1e1b5bc757bd801dd7bf66f228b891ec66967

    btn.disabled = true;
    try {
        const fd = new FormData();
        fd.append('id_user', u.id_user);
<<<<<<< HEAD
=======
        fd.append('csrf_token', formAjout.elements.csrf_token.value);
>>>>>>> 33a1e1b5bc757bd801dd7bf66f228b891ec66967
        const res  = await fetch('../../control/userControl.php?action=delete', { method: 'POST', body: fd, credentials: 'same-origin' });
        const data = await parseJson(res);
        if (data.success) {
            msg.textContent = '';
            msg.className = 'msg';
            showToast(`Utilisateur ${u.prenom} ${u.nom} supprimé.`);
<<<<<<< HEAD
            users = users.filter(x => x.id_user !== u.id_user);
=======
            users = users.filter(x => String(x.id_user) !== String(u.id_user));
>>>>>>> 33a1e1b5bc757bd801dd7bf66f228b891ec66967
            render();
        } else {
            showMessage(msg, data.message, false);
            btn.disabled = false;
        }
    } catch (err) {
        showMessage(msg, connectionHint(err), false);
        btn.disabled = false;
    }
}

// ---------- ajout : validation ----------
const rules = {
    nom:    v => /^[A-Za-zÀ-ÿ' -]{2,50}$/.test(v) || 'Nom invalide (2 à 50 lettres).',
    prenom: v => /^[A-Za-zÀ-ÿ' -]{2,50}$/.test(v) || 'Prénom invalide (2 à 50 lettres).',
    age:    v => (/^\d+$/.test(v) && +v >= 0 && +v <= 120) || 'Âge invalide (0 à 120).',
    genre:  v => v !== '' || 'Choisis un genre.',
    bloodtype: v => v !== '' || 'Choisis un groupe sanguin.',
    role:   v => v !== '' || 'Choisis un rôle.',
    email:  v => /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(v) || 'Email invalide.',
    num_telephone: v => /^\d{8}$/.test(v) || 'Le numéro doit contenir 8 chiffres.',
    pseudo: v => /^[\w.-]{3,30}$/.test(v) || 'Pseudo invalide (3 à 30 caractères : lettres, chiffres, . _ -).',
    login:  v => /^[\w.-]{3,30}$/.test(v) || 'Login invalide (3 à 30 caractères : lettres, chiffres, . _ -).',
    mdp:    v => v.length >= 8 || 'Mot de passe trop court (8 caractères minimum).',
};

<<<<<<< HEAD
=======
const pharmacyRules = {
    pharmacie_nom: v => (v !== '' && v.length <= 120) || 'Nom de pharmacie obligatoire (120 caractères maximum).',
    pharmacie_adresse: v => (v !== '' && v.length <= 255) || 'Adresse de pharmacie obligatoire (255 caractères maximum).',
    pharmacie_telephone: v => /^[0-9+(). -]{6,20}$/.test(v) || 'Téléphone de pharmacie invalide.',
};

>>>>>>> 33a1e1b5bc757bd801dd7bf66f228b891ec66967
function setError(name, message) {
    const input = formAjout.elements[name];
    const span  = formAjout.querySelector(`.error[data-for="${name}"]`);
    if (span)  span.textContent = message;
    if (input) input.classList.toggle('invalid', message !== '');
}

<<<<<<< HEAD
function validateAjout() {
    let valid = true;
    for (const [name, rule] of Object.entries(rules)) {
=======
function validateForm(isEditing) {
    let valid = true;
    for (const [name, rule] of Object.entries(rules)) {
        if (isEditing && name === 'mdp') continue;
>>>>>>> 33a1e1b5bc757bd801dd7bf66f228b891ec66967
        const raw = formAjout.elements[name].value;
        const result = rule(name === 'mdp' ? raw : raw.trim());
        setError(name, result === true ? '' : result);
        if (result !== true) valid = false;
    }
<<<<<<< HEAD
=======
    if (isEditing && formAjout.elements.role.value === 'pharmacien') {
        for (const [name, rule] of Object.entries(pharmacyRules)) {
            const result = rule(formAjout.elements[name].value.trim());
            setError(name, result === true ? '' : result);
            if (result !== true) valid = false;
        }

        const latitude = formAjout.elements.pharmacie_latitude.value.trim();
        const longitude = formAjout.elements.pharmacie_longitude.value.trim();
        const coordinatesValid = (latitude === '' && longitude === '')
            || (latitude !== ''
                && longitude !== ''
                && Number.isFinite(Number(latitude))
                && Number(latitude) >= -90
                && Number(latitude) <= 90
                && Number(longitude) >= -180
                && Number(longitude) <= 180);
        const coordinateError = coordinatesValid ? '' : 'Renseignez une latitude et une longitude valides.';
        setError('pharmacie_latitude', coordinateError);
        setError('pharmacie_longitude', coordinateError);
        if (!coordinatesValid) valid = false;
    }
>>>>>>> 33a1e1b5bc757bd801dd7bf66f228b891ec66967
    return valid;
}

formAjout.addEventListener('input', e => { if (e.target.name) setError(e.target.name, ''); });

// ---------- ajout : fenêtre ----------
function fermerFenetre() {
    dlg.close();
    formAjout.reset();
    msgAjout.textContent = '';
<<<<<<< HEAD
    for (const name of Object.keys(rules)) setError(name, '');
}

document.getElementById('btn-ouvrir').addEventListener('click', () => dlg.showModal());
=======
    for (const name of [...Object.keys(rules), ...Object.keys(pharmacyRules), 'pharmacie_latitude', 'pharmacie_longitude']) {
        setError(name, '');
    }
    editingUserId = null;
    pharmacistFields.hidden = true;
    champMotDePasse.hidden = false;
    titreFormulaire.textContent = 'Ajouter un utilisateur';
    boutonSoumission.textContent = "Ajouter l'utilisateur";
}

function ouvrirModification(user) {
    formAjout.reset();
    for (const name of [...Object.keys(rules), ...Object.keys(pharmacyRules), 'pharmacie_latitude', 'pharmacie_longitude']) {
        setError(name, '');
    }
    editingUserId = String(user.id_user);
    pharmacistFields.hidden = user.role !== 'pharmacien';
    const pharmacistOption = [...formAjout.elements.role.options]
        .find(option => option.value === 'pharmacien');
    pharmacistOption.hidden = user.role !== 'pharmacien';
    for (const name of Object.keys(rules)) {
        if (name !== 'mdp') {
            const value = String(user[name] ?? '');
            formAjout.elements[name].value = name === 'num_telephone'
                ? value.padStart(8, '0')
                : value;
        }
    }
    if (user.role === 'pharmacien') {
        for (const name of [...Object.keys(pharmacyRules), 'pharmacie_latitude', 'pharmacie_longitude']) {
            formAjout.elements[name].value = String(user[name] ?? '');
        }
    }
    formAjout.elements.id_user.value = editingUserId;
    champMotDePasse.hidden = true;
    titreFormulaire.textContent = `Modifier ${user.prenom} ${user.nom}`;
    boutonSoumission.textContent = 'Enregistrer les modifications';
    msgAjout.textContent = '';
    dlg.showModal();
}

formAjout.elements.role.addEventListener('change', () => {
    pharmacistFields.hidden = editingUserId === null || formAjout.elements.role.value !== 'pharmacien';
});

document.getElementById('btn-ouvrir').addEventListener('click', () => {
    editingUserId = null;
    pharmacistFields.hidden = true;
    const pharmacistOption = [...formAjout.elements.role.options]
        .find(option => option.value === 'pharmacien');
    pharmacistOption.hidden = true;
    champMotDePasse.hidden = false;
    titreFormulaire.textContent = 'Ajouter un utilisateur';
    boutonSoumission.textContent = "Ajouter l'utilisateur";
    dlg.showModal();
});
>>>>>>> 33a1e1b5bc757bd801dd7bf66f228b891ec66967
document.getElementById('btn-annuler').addEventListener('click', fermerFenetre);
dlg.addEventListener('cancel', e => { e.preventDefault(); fermerFenetre(); }); // touche Échap

// ---------- ajout : envoi ----------
formAjout.addEventListener('submit', async e => {
    e.preventDefault();
    const btn = document.getElementById('btn-ajout');
<<<<<<< HEAD
    msgAjout.textContent = '';

    if (!validateAjout()) {
=======
    const isEditing = editingUserId !== null;
    msgAjout.textContent = '';

    if (!validateForm(isEditing)) {
>>>>>>> 33a1e1b5bc757bd801dd7bf66f228b891ec66967
        showMessage(msgAjout, 'Corrige les champs en rouge.', false);
        return;
    }

    btn.disabled = true;
    try {
<<<<<<< HEAD
        const res  = await fetch('../../control/userControl.php?action=add', { method: 'POST', body: new FormData(formAjout), credentials: 'same-origin' });
        const data = await parseJson(res);
        if (data.success) {
            // lire le nom avant fermerFenetre(), qui vide le formulaire
            const nomComplet = `${formAjout.elements.prenom.value.trim()} ${formAjout.elements.nom.value.trim()}`;
            fermerFenetre();
            msg.textContent = '';
            msg.className = 'msg';
            showToast(`Utilisateur ${nomComplet} ajouté.`);
            await charger();                       // recharge la liste avec le nouvel utilisateur
=======
        const formData = new FormData(formAjout);
        const nomComplet = `${formAjout.elements.prenom.value.trim()} ${formAjout.elements.nom.value.trim()}`;
        const action = isEditing ? 'update' : 'add';
        const res  = await fetch(`../../control/userControl.php?action=${action}`, { method: 'POST', body: formData, credentials: 'same-origin' });
        const data = await parseJson(res);
        if (data.success) {
            fermerFenetre();
            msg.textContent = '';
            msg.className = 'msg';
            showToast(isEditing
                ? `Les informations de ${nomComplet} ont été modifiées.`
                : `Utilisateur ${nomComplet} ajouté.`);
            await charger();
>>>>>>> 33a1e1b5bc757bd801dd7bf66f228b891ec66967
        } else {
            showMessage(msgAjout, data.message, false);
        }
    } catch (err) {
        showMessage(msgAjout, connectionHint(err), false);
    } finally {
        btn.disabled = false;
    }
});

charger();