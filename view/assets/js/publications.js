// Page Publications : affichage (RIGHT JOIN + INNER JOIN côté serveur), CRUD publications et commentaires
const API = '../../control/publicationControl.php';
const page = document.getElementById('pub-page');
const csrfToken = page.dataset.csrf;
const isConnected = page.dataset.connected === '1';
const list = document.getElementById('pub-list');
const message = document.getElementById('pub-message');
const pubForm = document.getElementById('pub-form'); // null si l'utilisateur ne peut pas publier
<<<<<<< HEAD


function showError(text) {
=======
const filters = document.getElementById('pub-filters');
let categories = {};          // clé => libellé (envoyé par le serveur)
let currentFilter = 'tous';   // catégorie affichée
let allPublications = [];     // dernière liste reçue


function showError(text) {
    // fenêtre ouverte : le message de la page serait caché derrière, on utilise la notification
    if (dialog.open) {
        showToast(text);
        return;
    }
>>>>>>> 33a1e1b5bc757bd801dd7bf66f228b891ec66967
    message.textContent = text;
    message.hidden = false;
    message.scrollIntoView({ behavior: 'smooth', block: 'center' });
}

function hideError() {
    message.hidden = true;
}

// Notification qui disparaît seule
let toastEl = null;
let toastTimer = null;
function showToast(text) {
    if (toastEl === null) {
        toastEl = document.createElement('div');
        toastEl.className = 'pub-toast';
        toastEl.setAttribute('role', 'status');
<<<<<<< HEAD
        document.body.appendChild(toastEl);
    }
=======
    }
    // dans la fenêtre si elle est ouverte, sinon elle serait cachée derrière
    (dialog.open ? dialog : document.body).appendChild(toastEl);
>>>>>>> 33a1e1b5bc757bd801dd7bf66f228b891ec66967
    toastEl.textContent = text;
    clearTimeout(toastTimer);
    toastEl.classList.add('show');
    toastTimer = setTimeout(() => toastEl.classList.remove('show'), 2000);
}

// Envoie une action POST au contrôleur et renvoie la réponse JSON
async function sendAction(action, fields) {
    const data = new FormData();
    data.append('csrf_token', csrfToken);
    for (const name in fields) {
        data.append(name, fields[name]);
    }
    try {
        const response = await fetch(`${API}?action=${action}`, { method: 'POST', body: data, credentials: 'same-origin' });
        return await response.json();
    } catch (error) {
        return { success: false, message: 'Impossible de contacter le serveur.' };
    }
}

function formatDate(value) {
    const date = new Date(value.replace(' ', 'T'));
    return date.toLocaleDateString('fr-FR', { day: 'numeric', month: 'long', year: 'numeric' })
        + ' à ' + date.toLocaleTimeString('fr-FR', { hour: '2-digit', minute: '2-digit' });
}

function authorName(item) {
    if (item.role === 'pro') return `Dr ${item.prenom} ${item.nom}`;
    if (item.role === 'admin') return 'Équipe FADFED';
    return `${item.prenom} ${item.nom}`;
}

// Crée un élément HTML avec une classe et un texte (textContent : pas d'injection HTML)
function el(tag, className, text) {
    const element = document.createElement(tag);
    if (className) element.className = className;
    if (text !== undefined) element.textContent = text;
    return element;
}

function avatar(item) {
    const box = el('span', 'pub-avatar');
    if (item.photo_profil && item.photo_profil.startsWith('assets/uploads/profiles/')) {
        const image = document.createElement('img');
        image.src = '../' + item.photo_profil;
        image.alt = '';
        box.appendChild(image);
    } else {
        box.textContent = (item.prenom || '?').charAt(0).toUpperCase();
    }
    return box;
}

function smallButton(text, className, onClick) {
    const button = el('button', className, text);
    button.type = 'button';
    button.addEventListener('click', onClick);
    return button;
}

// Bouton dégradé avec l'avion en papier (même style que « Publier »)
function sendButton(text) {
    const button = el('button', 'pub-btn pub-btn-small pub-btn-send');
    button.type = 'submit';
    button.appendChild(el('span', 'pub-btn-label', text));
    button.insertAdjacentHTML('beforeend',
        '<svg class="pub-send-icon" viewBox="0 0 24 24" width="15" height="15" fill="none" stroke="currentColor"'
        + ' stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">'
        + '<path d="M22 2 11 13"/><path d="M22 2 15 22l-4-9-9-4z"/></svg>');
    return button;
}

<<<<<<< HEAD
=======
// Petit badge « Épinglé » avec une punaise
function pinBadge() {
    const badge = el('span', 'pub-badge-pin', 'Épinglé');
    badge.insertAdjacentHTML('afterbegin',
        '<svg viewBox="0 0 24 24" width="12" height="12" fill="currentColor" stroke="currentColor" stroke-width="2"'
        + ' stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">'
        + '<path d="M12 17v5" fill="none"/><path d="M9 10.8a2 2 0 0 1-1.1 1.8l-1.8.9A2 2 0 0 0 5 15.2V17h14v-1.8a2 2 0 0 0-1.1-1.8l-1.8-.9'
        + 'A2 2 0 0 1 15 10.8V7a1 1 0 0 1 1-1 2 2 0 0 0 0-4H8a2 2 0 0 0 0 4 1 1 0 0 1 1 1z"/></svg>');
    return badge;
}

>>>>>>> 33a1e1b5bc757bd801dd7bf66f228b891ec66967
// ---------- contrôle de saisie ----------

function setFieldError(form, name, text) {
    const span = form.querySelector(`.pub-error[data-for="${name}"]`);
    const field = form.elements[name];
    if (span) span.textContent = text;
<<<<<<< HEAD
    if (field) field.classList.toggle('pub-invalid', text !== '');
}

function validatePublication(titre, contenu) {
    let ok = true;
    setFieldError(pubForm, 'titre', '');
    setFieldError(pubForm, 'contenu', '');
=======
    // (les boutons radio de la catégorie forment une liste, sans classList)
    if (field && field.classList) field.classList.toggle('pub-invalid', text !== '');
}

function validatePublication(titre, contenu, categorie) {
    let ok = true;
    setFieldError(pubForm, 'titre', '');
    setFieldError(pubForm, 'contenu', '');
    setFieldError(pubForm, 'categorie', '');
    if (!categorie) {
        setFieldError(pubForm, 'categorie', 'Choisissez une catégorie.');
        ok = false;
    }
>>>>>>> 33a1e1b5bc757bd801dd7bf66f228b891ec66967
    if (titre.length < 3 || titre.length > 150) {
        setFieldError(pubForm, 'titre', 'Le titre doit contenir entre 3 et 150 caractères.');
        ok = false;
    }
    if (contenu.length < 10 || contenu.length > 5000) {
        setFieldError(pubForm, 'contenu', 'Le contenu doit contenir entre 10 et 5000 caractères.');
        ok = false;
    }
    return ok;
}

function validateCommentaire(contenu, errorSpan) {
    if (contenu.length < 1 || contenu.length > 1000) {
        errorSpan.textContent = 'Le commentaire doit contenir entre 1 et 1000 caractères.';
        return false;
    }
    errorSpan.textContent = '';
    return true;
}

// ---------- affichage ----------

<<<<<<< HEAD
=======
// Fenêtre qui affiche une publication en entier avec ses commentaires
const dialog = document.getElementById('pub-dialog');
const dialogBody = document.getElementById('pub-dialog-body');
let openId = null; // id de la publication ouverte dans la fenêtre

>>>>>>> 33a1e1b5bc757bd801dd7bf66f228b891ec66967
async function loadPublications() {
    try {
        const response = await fetch(`${API}?action=list`, { credentials: 'same-origin' });
        const data = await response.json();
        if (!data.success) {
            showError(data.message || 'Impossible de charger les publications.');
            return;
        }
<<<<<<< HEAD
        renderPublications(data.publications);
=======
        categories = data.categories || {};
        allPublications = data.publications;
        renderPublications();
        refreshDialog(data.publications);
>>>>>>> 33a1e1b5bc757bd801dd7bf66f228b891ec66967
    } catch (error) {
        showError('Impossible de contacter le serveur.');
    }
}

<<<<<<< HEAD
function renderPublications(publications) {
    list.replaceChildren();
    if (publications.length === 0) {
        list.appendChild(el('p', 'pub-empty', 'Aucune publication pour le moment.'));
        return;
    }
    for (const publication of publications) {
        list.appendChild(renderPublication(publication));
    }
}

function renderPublication(p) {
    const card = el('article', 'pub-card pub-item');
=======
// Mosaïque : une petite carte pastel par publication (filtrée par catégorie)
function renderPublications() {
    let publications = allPublications;
    if (currentFilter === 'aimees') {
        publications = allPublications.filter((p) => p.aime_par_moi);
    } else if (currentFilter !== 'tous') {
        publications = allPublications.filter((p) => p.categorie === currentFilter);
    }
    list.replaceChildren();
    if (publications.length === 0) {
        let vide = 'Aucune publication dans cette catégorie.';
        if (currentFilter === 'tous') vide = 'Aucune publication pour le moment.';
        if (currentFilter === 'aimees') vide = 'Vous n’avez encore aimé aucune publication. Cliquez sur le cœur d’une publication pour la retrouver ici.';
        list.appendChild(el('p', 'pub-empty', vide));
        return;
    }
    for (const publication of publications) {
        list.appendChild(renderTile(publication));
    }
}

// Petite étiquette de la catégorie
function categoryBadge(p) {
    return el('span', `pub-badge-cat pub-cat-${p.categorie}`, categories[p.categorie] || 'Autre');
}

// Boutons de filtre : un seul actif à la fois
filters.addEventListener('click', (event) => {
    const button = event.target.closest('.pub-filter');
    if (!button) return;
    currentFilter = button.dataset.categorie;
    for (const b of filters.querySelectorAll('.pub-filter')) {
        const active = b === button;
        b.classList.toggle('is-active', active);
        b.setAttribute('aria-pressed', active ? 'true' : 'false');
    }
    renderPublications();
});

function renderTile(p) {
    // 4 couleurs pastel de la template, choisies selon l'id (toujours la même pour une publication)
    const tile = el('article', `pub-tile pub-tone-${p.id_publication % 4}` + (p.epingle ? ' pub-pinned' : ''));

    const head = el('div', 'pub-tile-author');
    head.appendChild(avatar(p));
    head.appendChild(el('span', '', authorName(p)));
    if (p.epingle) head.appendChild(pinBadge());
    // badge sable « Nouveau » pendant 24 heures
    const ageMs = Date.now() - new Date(p.date_publication.replace(' ', 'T')).getTime();
    if (ageMs < 24 * 60 * 60 * 1000) head.appendChild(el('span', 'pub-badge-new', 'Nouveau'));
    tile.appendChild(head);

    // le titre est un bouton : clic ou touche Entrée pour ouvrir
    const title = el('h2', 'pub-tile-title');
    const open = el('button', 'pub-tile-open', p.titre);
    open.type = 'button';
    open.addEventListener('click', () => openPublication(p));
    title.appendChild(open);
    tile.appendChild(title);
    tile.appendChild(categoryBadge(p));

    tile.appendChild(el('p', 'pub-tile-excerpt', p.contenu));

    const foot = el('div', 'pub-tile-foot');
    foot.appendChild(el('span', '', new Date(p.date_publication.replace(' ', 'T'))
        .toLocaleDateString('fr-FR', { day: 'numeric', month: 'short' })));
    const count = Number(p.nb_commentaires);
    const comments = el('span', 'pub-tile-count', String(count));
    comments.setAttribute('aria-label', `${count} commentaire${count > 1 ? 's' : ''}`);
    comments.insertAdjacentHTML('afterbegin',
        '<svg viewBox="0 0 24 24" width="15" height="15" fill="none" stroke="currentColor" stroke-width="2"'
        + ' stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">'
        + '<path d="M21 12a8 8 0 0 1-11.6 7.1L4 20l1.1-4.6A8 8 0 1 1 21 12z"/></svg>');
    const counters = el('span', 'pub-tile-counters');
    counters.append(likeButton(p), comments);
    foot.appendChild(counters);
    tile.appendChild(foot);

    // toute la carte est cliquable (sauf le cœur, et sauf si on sélectionne du texte)
    tile.addEventListener('click', (event) => {
        if (event.target.closest('.pub-like')) return;
        if (event.target !== open && window.getSelection().toString() === '') openPublication(p);
    });
    return tile;
}

// ---------- j'aime ----------

const HEART_SVG = '<svg viewBox="0 0 24 24" width="15" height="15" stroke="currentColor" stroke-width="2"'
    + ' stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">'
    + '<path d="M12 21s-7.5-4.6-9.6-9.2C.9 8.4 3 4.5 6.7 4.5c2.1 0 3.6 1.1 5.3 3 1.7-1.9 3.2-3 5.3-3 3.7 0 5.8 3.9 4.3 7.3C19.5 16.4 12 21 12 21z"/></svg>';

// Cœur + nombre de j'aime. Bouton (plein si déjà aimé) si on peut aimer ;
// simple compteur pour un visiteur non connecté ou pour l'auteur de la publication.
function likeButton(p) {
    const button = el(p.can_like ? 'button' : 'span', 'pub-like');
    button.dataset.id = p.id_publication;
    button.insertAdjacentHTML('afterbegin', HEART_SVG);
    button.appendChild(el('span', 'pub-like-count'));
    if (p.can_like) {
        button.type = 'button';
        button.addEventListener('click', (event) => {
            event.stopPropagation(); // ne pas ouvrir la publication
            toggleLike(p);
        });
    }
    updateLikeButton(button, p);
    return button;
}

function updateLikeButton(button, p) {
    button.classList.toggle('is-liked', p.aime_par_moi);
    button.querySelector('.pub-like-count').textContent = String(p.nb_aime);
    const label = `${p.nb_aime} j’aime`;
    if (button.tagName === 'BUTTON') {
        button.setAttribute('aria-pressed', p.aime_par_moi ? 'true' : 'false');
        button.setAttribute('aria-label', (p.aime_par_moi ? 'Ne plus aimer' : 'Aimer') + ` la publication (${label})`);
    } else {
        button.setAttribute('aria-label', label);
    }
}

async function toggleLike(p) {
    const buttons = document.querySelectorAll(`.pub-like[data-id="${p.id_publication}"]`);
    buttons.forEach((b) => { b.disabled = true; });
    const data = await sendAction('like', { id_publication: p.id_publication });
    buttons.forEach((b) => { b.disabled = false; });
    if (!data.success) {
        showError(data.message);
        return;
    }
    p.aime_par_moi = data.aime;
    p.nb_aime = data.nb_aime;
    // met à jour le cœur sur la carte ET dans la fenêtre ouverte (sans tout recharger)
    document.querySelectorAll(`.pub-like[data-id="${p.id_publication}"]`).forEach((b) => updateLikeButton(b, p));
    // dans le filtre « Aimées », une publication qu'on n'aime plus disparaît de la liste
    if (currentFilter === 'aimees') renderPublications();
}

// « Aimé par… » : l'auteur (ou l'admin) clique pour voir la liste des personnes
function likesSection(p) {
    const section = el('div', 'pub-likes');
    if (p.nb_aime === 0) {
        section.appendChild(el('p', 'pub-likes-empty', 'Personne n’a encore aimé cette publication.'));
        return section;
    }
    const people = el('ul', 'pub-likes-list');
    people.hidden = true;
    const toggle = smallButton(`Voir qui a aimé (${p.nb_aime})`, 'pub-link', async () => {
        if (!people.hidden) {
            people.hidden = true;
            toggle.textContent = `Voir qui a aimé (${p.nb_aime})`;
            toggle.setAttribute('aria-expanded', 'false');
            return;
        }
        toggle.disabled = true;
        let data;
        try {
            const response = await fetch(`${API}?action=likes_list&id_publication=${p.id_publication}`, { credentials: 'same-origin' });
            data = await response.json();
        } catch (error) {
            data = { success: false, message: 'Impossible de contacter le serveur.' };
        }
        toggle.disabled = false;
        if (!data.success) {
            showError(data.message);
            return;
        }
        people.replaceChildren(...data.aimes.map((u) => {
            const li = el('li', 'pub-likes-item');
            li.append(avatar(u), el('strong', '', authorName(u)), el('span', '', formatDate(u.date_aime)));
            return li;
        }));
        people.hidden = false;
        toggle.textContent = 'Masquer la liste';
        toggle.setAttribute('aria-expanded', 'true');
    });
    toggle.setAttribute('aria-expanded', 'false');
    section.append(toggle, people);
    return section;
}

function openPublication(p) {
    openId = p.id_publication;
    dialogBody.replaceChildren(renderPublication(p));
    if (!dialog.open) dialog.showModal();
}

function closePublication() {
    openId = null;
    if (dialog.open) dialog.close();
}

// Après un ajout / une modification, on remet à jour la publication ouverte
function refreshDialog(publications) {
    if (openId === null) return;
    const p = publications.find((item) => item.id_publication === openId);
    if (p) {
        dialogBody.replaceChildren(renderPublication(p));
    } else {
        closePublication();
    }
}

document.getElementById('pub-dialog-close').addEventListener('click', closePublication);
dialog.addEventListener('close', () => { openId = null; });
// clic sur le fond sombre = fermer
dialog.addEventListener('click', (event) => {
    if (event.target === dialog) closePublication();
});

function renderPublication(p) {
    const card = el('article', `pub-card pub-item pub-tone-${p.id_publication % 4}`);
>>>>>>> 33a1e1b5bc757bd801dd7bf66f228b891ec66967

    // en-tête : auteur + date
    const head = el('header', 'pub-head');
    head.appendChild(avatar(p));
    const meta = el('div', 'pub-meta');
    meta.appendChild(el('strong', '', authorName(p)));
    let dateText = formatDate(p.date_publication);
    if (p.date_modification) dateText += ' · modifié';
    meta.appendChild(el('span', '', dateText));
    head.appendChild(meta);
<<<<<<< HEAD
    card.appendChild(head);

    card.appendChild(el('h2', 'pub-title', p.titre));
    card.appendChild(el('p', 'pub-content', p.contenu));

    // actions sur la publication
    if (p.can_edit || p.can_delete) {
        const actions = el('div', 'pub-actions');
=======
    if (p.epingle) head.appendChild(pinBadge());
    card.appendChild(head);

    // mots interdits masqués en attendant la décision de l'admin
    if (p.signale) {
        card.appendChild(el('p', 'pub-moderation-note', p.can_edit
            ? 'Certains mots de votre publication sont masqués (*) en attendant la vérification d’un administrateur.'
            : 'Certains mots sont masqués (*) en attendant la vérification d’un administrateur.'));
    }

    const title = el('h2', 'pub-title', p.titre);
    title.id = 'pub-dialog-title';
    card.appendChild(title);
    card.appendChild(categoryBadge(p));
    card.appendChild(el('p', 'pub-content', p.contenu));
    card.appendChild(likeButton(p));
    if (p.can_see_likes) card.appendChild(likesSection(p));

    // actions sur la publication
    if (p.can_edit || p.can_delete || p.can_pin) {
        const actions = el('div', 'pub-actions');
        if (p.can_pin) actions.appendChild(smallButton(p.epingle ? 'Désépingler' : 'Épingler', 'pub-link', () => togglePinPublication(p)));
>>>>>>> 33a1e1b5bc757bd801dd7bf66f228b891ec66967
        if (p.can_edit) actions.appendChild(smallButton('Modifier', 'pub-link', () => startEditPublication(p)));
        if (p.can_delete) actions.appendChild(smallButton('Supprimer', 'pub-link pub-danger', () => deletePublication(p)));
        card.appendChild(actions);
    }

<<<<<<< HEAD
=======
    // publication d'un médecin : un utilisateur connecté (autre que l'auteur) peut lui écrire en privé
    if (isConnected && p.role === 'pro' && !p.can_edit) {
        // ferme la publication et ouvre la conversation dans la messagerie en bas à droite
        card.appendChild(smallButton('Contacter le médecin en privé', 'pub-btn pub-btn-small pub-contact', () => {
            closePublication();
            window.contacterMedecin(p.id_user);
        }));
    }

>>>>>>> 33a1e1b5bc757bd801dd7bf66f228b891ec66967
    // commentaires (nb_commentaires vient du RIGHT JOIN, la liste de l'INNER JOIN)
    const section = el('section', 'pub-comments');
    const count = Number(p.nb_commentaires);
    section.appendChild(el('h3', '', count === 0 ? 'Aucun commentaire' : `${count} commentaire${count > 1 ? 's' : ''}`));
    for (const c of p.commentaires) {
<<<<<<< HEAD
        section.appendChild(renderCommentaire(c));
=======
        section.appendChild(renderCommentaire(c, p));
>>>>>>> 33a1e1b5bc757bd801dd7bf66f228b891ec66967
    }
    section.appendChild(renderCommentForm(p));
    card.appendChild(section);
    return card;
}

<<<<<<< HEAD
function renderCommentaire(c) {
    const item = el('div', 'pub-comment');
=======
function renderCommentaire(c, p) {
    // la réponse de l'auteur de la publication est mise en valeur (vert sauge)
    const isAuthor = Number(c.id_user) === Number(p.id_user);
    const item = el('div', (isAuthor ? 'pub-comment pub-comment-author' : 'pub-comment') + (c.epingle ? ' pub-comment-pinned' : ''));
>>>>>>> 33a1e1b5bc757bd801dd7bf66f228b891ec66967
    item.appendChild(avatar(c));
    const body = el('div', 'pub-comment-body');
    const meta = el('div', 'pub-comment-meta');
    meta.appendChild(el('strong', '', authorName(c)));
<<<<<<< HEAD
=======
    if (isAuthor) meta.appendChild(el('span', 'pub-badge-author', 'Auteur'));
    if (c.epingle) meta.appendChild(pinBadge());
>>>>>>> 33a1e1b5bc757bd801dd7bf66f228b891ec66967
    meta.appendChild(el('span', '', formatDate(c.date_commentaire)));
    body.appendChild(meta);
    const text = el('p', 'pub-comment-text', c.contenu);
    body.appendChild(text);
<<<<<<< HEAD

    if (c.can_edit || c.can_delete) {
        const actions = el('div', 'pub-actions');
=======
    if (c.signale) {
        body.appendChild(el('p', 'pub-comment-moderation', 'Mots masqués en attendant la vérification d’un administrateur.'));
    }

    if (c.can_edit || c.can_delete || c.can_pin) {
        const actions = el('div', 'pub-actions');
        if (c.can_pin) actions.appendChild(smallButton(c.epingle ? 'Désépingler' : 'Épingler', 'pub-link', () => togglePinCommentaire(c)));
>>>>>>> 33a1e1b5bc757bd801dd7bf66f228b891ec66967
        if (c.can_edit) actions.appendChild(smallButton('Modifier', 'pub-link', () => startEditCommentaire(c, body, text, actions)));
        if (c.can_delete) actions.appendChild(smallButton('Supprimer', 'pub-link pub-danger', () => deleteCommentaire(c)));
        body.appendChild(actions);
    }
    item.appendChild(body);
    return item;
}

function renderCommentForm(p) {
    if (!isConnected) {
        const info = el('p', 'pub-login-hint');
        const link = el('a', '', 'Connectez-vous');
        link.href = 'login.php';
        info.append(link, ' pour commenter.');
        return info;
    }
    const form = el('form', 'pub-comment-form');
    form.noValidate = true;
    const textarea = el('textarea');
    textarea.rows = 2;
    textarea.placeholder = 'Écrire un commentaire…';
    textarea.setAttribute('aria-label', 'Votre commentaire');
    const error = el('span', 'pub-error');
    const button = sendButton('Commenter');
    form.append(textarea, button, error);

    form.addEventListener('submit', async (event) => {
        event.preventDefault();
        const contenu = textarea.value.trim();
        if (!validateCommentaire(contenu, error)) return;
        button.disabled = true;
        const data = await sendAction('comment_add', { id_publication: p.id_publication, contenu });
        button.disabled = false;
        if (data.success) {
            showToast('Commentaire ajouté.');
            loadPublications();
        } else {
            error.textContent = data.message;
        }
    });
    return form;
}

// ---------- publication : ajouter / modifier ----------

// Remet le formulaire en mode « Nouvelle publication »
function resetPublicationForm() {
    pubForm.reset();
    pubForm.elements.id_publication.value = '';
    document.getElementById('pub-form-title').textContent = 'Nouvelle publication';
    document.querySelector('#pub-submit .pub-btn-label').textContent = 'Publier';
    document.getElementById('pub-cancel').hidden = true;
    setFieldError(pubForm, 'titre', '');
    setFieldError(pubForm, 'contenu', '');
<<<<<<< HEAD
=======
    setFieldError(pubForm, 'categorie', '');
>>>>>>> 33a1e1b5bc757bd801dd7bf66f228b891ec66967
}

if (pubForm) {
    const submitButton = document.getElementById('pub-submit');
    document.getElementById('pub-cancel').addEventListener('click', resetPublicationForm);

    // l'erreur rouge disparaît dès qu'on corrige le champ
    pubForm.addEventListener('input', (event) => {
        if (event.target.name) setFieldError(pubForm, event.target.name, '');
    });

    pubForm.addEventListener('submit', async (event) => {
        event.preventDefault();
        hideError();
        const id = pubForm.elements.id_publication.value;
        const titre = pubForm.elements.titre.value.trim();
        const contenu = pubForm.elements.contenu.value.trim();
<<<<<<< HEAD
        if (!validatePublication(titre, contenu)) return;

        submitButton.disabled = true;
        const data = id === ''
            ? await sendAction('add', { titre, contenu })
            : await sendAction('edit', { id_publication: id, titre, contenu });
=======
        const categorie = pubForm.elements.categorie.value; // bouton radio coché ('' si aucun)
        if (!validatePublication(titre, contenu, categorie)) return;

        submitButton.disabled = true;
        const data = id === ''
            ? await sendAction('add', { titre, contenu, categorie })
            : await sendAction('edit', { id_publication: id, titre, contenu, categorie });
>>>>>>> 33a1e1b5bc757bd801dd7bf66f228b891ec66967
        submitButton.disabled = false;

        if (data.success) {
            showToast(data.message);
            resetPublicationForm();
            loadPublications();
        } else {
            showError(data.message);
        }
    });
}

function startEditPublication(p) {
    if (!pubForm) return;
<<<<<<< HEAD
    pubForm.elements.id_publication.value = p.id_publication;
    pubForm.elements.titre.value = p.titre;
    pubForm.elements.contenu.value = p.contenu;
=======
    closePublication();
    pubForm.elements.id_publication.value = p.id_publication;
    // texte d'origine (sans étoiles) si la publication est en vérification
    pubForm.elements.titre.value = p.titre_original ?? p.titre;
    pubForm.elements.contenu.value = p.contenu_original ?? p.contenu;
    pubForm.elements.categorie.value = p.categorie;
>>>>>>> 33a1e1b5bc757bd801dd7bf66f228b891ec66967
    document.getElementById('pub-form-title').textContent = 'Modifier la publication';
    document.querySelector('#pub-submit .pub-btn-label').textContent = 'Enregistrer';
    document.getElementById('pub-cancel').hidden = false;
    pubForm.scrollIntoView({ behavior: 'smooth', block: 'start' });
    pubForm.elements.titre.focus();
}

async function deletePublication(p) {
<<<<<<< HEAD
    if (!confirm(`Supprimer la publication « ${p.titre} » et tous ses commentaires ?`)) return;
=======
    if (!await window.confirmAction(`Supprimer la publication « ${p.titre} » et tous ses commentaires ?`, {
        title: 'Supprimer la publication', confirmLabel: 'Supprimer', danger: true,
    })) return;
>>>>>>> 33a1e1b5bc757bd801dd7bf66f228b891ec66967
    const data = await sendAction('delete', { id_publication: p.id_publication });
    if (data.success) {
        showToast('Publication supprimée.');
        loadPublications();
    } else {
        showError(data.message);
    }
}

// ---------- commentaire : modifier / supprimer ----------

function startEditCommentaire(c, body, text, actions) {
    const form = el('form', 'pub-comment-form');
    form.noValidate = true;
    const textarea = el('textarea');
    textarea.rows = 2;
<<<<<<< HEAD
    textarea.value = c.contenu;
=======
    textarea.value = c.contenu_original ?? c.contenu; // texte d'origine, sans étoiles
>>>>>>> 33a1e1b5bc757bd801dd7bf66f228b891ec66967
    textarea.setAttribute('aria-label', 'Modifier le commentaire');
    const save = el('button', 'pub-btn pub-btn-small', 'Enregistrer');
    save.type = 'submit';
    const cancel = smallButton('Annuler', 'pub-link', () => {
        form.replaceWith(text);
        actions.hidden = false;
    });
    const error = el('span', 'pub-error');
    form.append(textarea, save, cancel, error);

    text.replaceWith(form);
    actions.hidden = true;
    textarea.focus();

    form.addEventListener('submit', async (event) => {
        event.preventDefault();
        const contenu = textarea.value.trim();
        if (!validateCommentaire(contenu, error)) return;
        save.disabled = true;
        const data = await sendAction('comment_edit', { id_commentaire: c.id_commentaire, contenu });
        save.disabled = false;
        if (data.success) {
            showToast('Commentaire modifié.');
            loadPublications();
        } else {
            error.textContent = data.message;
        }
    });
}

async function deleteCommentaire(c) {
<<<<<<< HEAD
    if (!confirm('Supprimer ce commentaire ?')) return;
=======
    if (!await window.confirmAction('Supprimer ce commentaire ?', {
        title: 'Supprimer le commentaire', confirmLabel: 'Supprimer', danger: true,
    })) return;
>>>>>>> 33a1e1b5bc757bd801dd7bf66f228b891ec66967
    const data = await sendAction('comment_delete', { id_commentaire: c.id_commentaire });
    if (data.success) {
        showToast('Commentaire supprimé.');
        loadPublications();
    } else {
        showError(data.message);
    }
}

<<<<<<< HEAD
=======
// ---------- épingler / désépingler ----------

async function togglePin(action, fields) {
    const data = await sendAction(action, fields);
    if (data.success) {
        showToast(data.message);
        loadPublications();
    } else {
        showError(data.message);
    }
}

function togglePinPublication(p) {
    togglePin('pin', { id_publication: p.id_publication });
}

function togglePinCommentaire(c) {
    togglePin('comment_pin', { id_commentaire: c.id_commentaire });
}

>>>>>>> 33a1e1b5bc757bd801dd7bf66f228b891ec66967
loadPublications();
