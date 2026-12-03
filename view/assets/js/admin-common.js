// Outils communs du back-office jardin (arbres + maps)
const ADMIN_API = '../../control/adminGardenControl.php';

const sidebarToggle = document.getElementById('btn-sidebar-toggle');
if (sidebarToggle) {
    sidebarToggle.addEventListener('click', () => {
        const collapsed = document.body.classList.toggle('sidebar-collapsed');
        const label = collapsed ? 'Agrandir le menu' : 'Réduire le menu';
        sidebarToggle.setAttribute('aria-expanded', String(!collapsed));
        sidebarToggle.setAttribute('aria-label', label);
        sidebarToggle.title = label;
        sidebarToggle.querySelector('.sidebar-toggle-label').textContent = label;
        sidebarToggle.querySelector('.sidebar-toggle-icon').textContent = collapsed ? '›' : '‹';
    });
}

function el(tag, className, text) {
    const node = document.createElement(tag);
    if (className) node.className = className;
    if (text !== undefined) node.textContent = text;
    return node;
}

async function adminCall(action, data) {
    const options = { credentials: 'same-origin' };
    if (data) {
        const body = data instanceof FormData ? data : new FormData();
        if (!(data instanceof FormData)) for (const [k, v] of Object.entries(data)) body.append(k, v);
        body.set('csrf_token', document.body.dataset.csrf);
        options.method = 'POST';
        options.body = body;
    }
    try {
        const response = await fetch(`${ADMIN_API}?action=${action}`, options);
        const json = await response.json();
        if (!response.ok || !json.success) throw new Error(json.message || 'Une erreur est survenue.');
        return json;
    } catch (error) {
        if (error instanceof SyntaxError || error instanceof TypeError) throw new Error('Impossible de contacter le serveur.');
        throw error;
    }
}

function treeVisual(tree, className) {
    if (tree.image) {
        const img = el('img', className + ' is-img');
        img.src = '../' + tree.image;
        img.alt = '';
        return img;
    }
    const span = el('span', className, tree.icone || '🌳');
    span.setAttribute('aria-hidden', 'true');
    return span;
}

function trashButton(label, onClick) {
    const btn = el('button', 'del');
    btn.type = 'button';
    btn.innerHTML = '<svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor"'
        + ' stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">'
        + '<g class="del-lid"><path d="M4 7h16"/><path d="M9 7V4h6v3"/></g>'
        + '<path d="M6 7l1 13h10l1-13"/><path d="M10 11v6M14 11v6"/></svg>';
    btn.setAttribute('aria-label', label);
    btn.title = label;
    btn.addEventListener('click', event => onClick(event.currentTarget));
    return btn;
}

function editButton(label, onClick) {
    const btn = el('button', 'secondary btn-small', 'Modifier');
    btn.type = 'button';
    btn.setAttribute('aria-label', label);
    btn.addEventListener('click', event => onClick(event.currentTarget));
    return btn;
}
