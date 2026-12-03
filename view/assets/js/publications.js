// Page Publications : affichage (RIGHT JOIN + INNER JOIN côté serveur), CRUD publications et commentaires
const API = '../../control/publicationControl.php';
const page = document.getElementById('pub-page');
const csrfToken = page.dataset.csrf;
const isConnected = page.dataset.connected === '1';
const list = document.getElementById('pub-list');
const message = document.getElementById('pub-message');
const pubForm = document.getElementById('pub-form'); // null si l'utilisateur ne peut pas publier


function showError(text) {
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
        document.body.appendChild(toastEl);
    }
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

// ---------- contrôle de saisie ----------

function setFieldError(form, name, text) {
    const span = form.querySelector(`.pub-error[data-for="${name}"]`);
    const field = form.elements[name];
    if (span) span.textContent = text;
    if (field) field.classList.toggle('pub-invalid', text !== '');
}

function validatePublication(titre, contenu) {
    let ok = true;
    setFieldError(pubForm, 'titre', '');
    setFieldError(pubForm, 'contenu', '');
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

async function loadPublications() {
    try {
        const response = await fetch(`${API}?action=list`, { credentials: 'same-origin' });
        const data = await response.json();
        if (!data.success) {
            showError(data.message || 'Impossible de charger les publications.');
            return;
        }
        renderPublications(data.publications);
    } catch (error) {
        showError('Impossible de contacter le serveur.');
    }
}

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

    // en-tête : auteur + date
    const head = el('header', 'pub-head');
    head.appendChild(avatar(p));
    const meta = el('div', 'pub-meta');
    meta.appendChild(el('strong', '', authorName(p)));
    let dateText = formatDate(p.date_publication);
    if (p.date_modification) dateText += ' · modifié';
    meta.appendChild(el('span', '', dateText));
    head.appendChild(meta);
    card.appendChild(head);

    card.appendChild(el('h2', 'pub-title', p.titre));
    card.appendChild(el('p', 'pub-content', p.contenu));

    // actions sur la publication
    if (p.can_edit || p.can_delete) {
        const actions = el('div', 'pub-actions');
        if (p.can_edit) actions.appendChild(smallButton('Modifier', 'pub-link', () => startEditPublication(p)));
        if (p.can_delete) actions.appendChild(smallButton('Supprimer', 'pub-link pub-danger', event => deletePublication(p, event.currentTarget)));
        card.appendChild(actions);
    }

    // commentaires (nb_commentaires vient du RIGHT JOIN, la liste de l'INNER JOIN)
    const section = el('section', 'pub-comments');
    const count = Number(p.nb_commentaires);
    section.appendChild(el('h3', '', count === 0 ? 'Aucun commentaire' : `${count} commentaire${count > 1 ? 's' : ''}`));
    for (const c of p.commentaires) {
        section.appendChild(renderCommentaire(c));
    }
    section.appendChild(renderCommentForm(p));
    card.appendChild(section);
    return card;
}

function renderCommentaire(c) {
    const item = el('div', 'pub-comment');
    item.appendChild(avatar(c));
    const body = el('div', 'pub-comment-body');
    const meta = el('div', 'pub-comment-meta');
    meta.appendChild(el('strong', '', authorName(c)));
    meta.appendChild(el('span', '', formatDate(c.date_commentaire)));
    body.appendChild(meta);
    const text = el('p', 'pub-comment-text', c.contenu);
    body.appendChild(text);

    if (c.can_edit || c.can_delete) {
        const actions = el('div', 'pub-actions');
        if (c.can_edit) actions.appendChild(smallButton('Modifier', 'pub-link', () => startEditCommentaire(c, body, text, actions)));
        if (c.can_delete) actions.appendChild(smallButton('Supprimer', 'pub-link pub-danger', event => deleteCommentaire(c, event.currentTarget)));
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
        if (!validatePublication(titre, contenu)) return;

        submitButton.disabled = true;
        const data = id === ''
            ? await sendAction('add', { titre, contenu })
            : await sendAction('edit', { id_publication: id, titre, contenu });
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
    pubForm.elements.id_publication.value = p.id_publication;
    pubForm.elements.titre.value = p.titre;
    pubForm.elements.contenu.value = p.contenu;
    document.getElementById('pub-form-title').textContent = 'Modifier la publication';
    document.querySelector('#pub-submit .pub-btn-label').textContent = 'Enregistrer';
    document.getElementById('pub-cancel').hidden = false;
    pubForm.scrollIntoView({ behavior: 'smooth', block: 'start' });
    pubForm.elements.titre.focus();
}

async function deletePublication(p, anchor) {
    const ok = await Ui.confirm(`Supprimer la publication « ${p.titre} » et tous ses commentaires ?`, { anchor, confirmLabel: 'Supprimer', danger: true });
    if (!ok) return;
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
    textarea.value = c.contenu;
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

async function deleteCommentaire(c, anchor) {
    const ok = await Ui.confirm('Supprimer ce commentaire ?', { anchor, confirmLabel: 'Supprimer', danger: true });
    if (!ok) return;
    const data = await sendAction('comment_delete', { id_commentaire: c.id_commentaire });
    if (data.success) {
        showToast('Commentaire supprimé.');
        loadPublications();
    } else {
        showError(data.message);
    }
}

loadPublications();
