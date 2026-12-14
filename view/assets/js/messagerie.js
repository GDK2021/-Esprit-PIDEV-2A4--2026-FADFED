// Messagerie flottante en bas à droite (style Instagram PC).
// On appelle notre contrôleur PHP avec fetch ; c'est lui qui parle à l'API TalkJS.
const MSG_API = '../../control/messagerieControl.php';
const msgw = document.getElementById('msgw');
const barre = document.getElementById('msgw-barre');
const panneau = document.getElementById('msgw-panneau');
const pastille = document.getElementById('msgw-pastille');
const titreMsg = document.getElementById('msgw-titre');
const retour = document.getElementById('msgw-retour');
const listeConv = document.getElementById('msgw-liste');
const fil = document.getElementById('msgw-fil');
const formMsg = document.getElementById('msgw-form');
const erreurMsg = document.getElementById('msgw-erreur');
let convOuverte = null; // null = on affiche la liste des conversations

function erreur(texte) {
    erreurMsg.textContent = texte;
    erreurMsg.hidden = false;
    setTimeout(() => { erreurMsg.hidden = true; }, 4000);
}

async function appeler(action, corps) {
    try {
        const options = corps ? { method: 'POST', body: corps } : {};
        return await (await fetch(`${MSG_API}?action=${action}`, options)).json();
    } catch (e) {
        return { success: false, message: 'Impossible de contacter le serveur.' };
    }
}

function creer(tag, classe, texte) {
    const element = document.createElement(tag);
    if (classe) element.className = classe;
    if (texte !== undefined) element.textContent = texte;
    return element;
}

// ---------- ouvrir / réduire le panneau ----------

function ouvrirPanneau() {
    panneau.hidden = false;
    barre.hidden = true;
    barre.setAttribute('aria-expanded', 'true');
    afficherListe();
}

function reduirePanneau() {
    panneau.hidden = true;
    barre.hidden = false;
    barre.setAttribute('aria-expanded', 'false');
    convOuverte = null;
    barre.focus();
}

barre.addEventListener('click', ouvrirPanneau);
document.getElementById('msgw-fermer').addEventListener('click', reduirePanneau);
retour.addEventListener('click', afficherListe);

// ---------- vue 1 : la liste des conversations ----------

function afficherListe() {
    convOuverte = null;
    titreMsg.textContent = 'Messages';
    retour.hidden = true;
    fil.hidden = true;
    formMsg.hidden = true;
    listeConv.hidden = false;
    chargerConversations();
}

async function chargerConversations() {
    const data = await appeler('conversations');
    if (!data.success) return;

    // pastille rouge sur la barre fermée
    pastille.hidden = data.total_non_lu === 0;
    pastille.textContent = data.total_non_lu;

    if (convOuverte !== null) return; // la liste n'est pas visible
    listeConv.replaceChildren();
    if (data.conversations.length === 0) {
        listeConv.appendChild(creer('li', 'msgw-vide',
            'Aucune conversation. Ouvrez la publication d’un médecin et cliquez sur « Contacter le médecin en privé ».'));
        return;
    }
    for (const c of data.conversations) {
        const bouton = creer('button', 'msgw-conv' + (c.non_lu > 0 ? ' non-lu' : ''));
        bouton.type = 'button';
        const avatar = creer('span', 'msgw-avatar');
        if (c.photo && c.photo.startsWith('assets/uploads/profiles/')) {
            const image = document.createElement('img');
            image.src = '../' + c.photo;
            image.alt = '';
            avatar.appendChild(image);
        } else {
            avatar.textContent = c.nom.replace('Dr ', '').charAt(0).toUpperCase();
        }
        const texte = creer('span', 'msgw-conv-texte');
        texte.append(creer('strong', '', c.nom), creer('span', '', c.dernier || 'Nouvelle conversation'));
        bouton.append(avatar, texte);
        bouton.addEventListener('click', () => ouvrirConversation(c.conv, c.nom));
        const li = document.createElement('li');
        li.appendChild(bouton);
        listeConv.appendChild(li);
    }
}

// ---------- vue 2 : une conversation ----------

function ouvrirConversation(conv, nom) {
    convOuverte = conv;
    titreMsg.textContent = nom || '…';
    retour.hidden = false;
    listeConv.hidden = true;
    fil.hidden = false;
    formMsg.hidden = false;
    formMsg.elements.conv.value = conv;
    fil.replaceChildren();
    chargerMessages().then(() => { fil.scrollTop = fil.scrollHeight; });
    formMsg.elements.texte.focus();
}

async function chargerMessages() {
    if (convOuverte === null) return;
    const conv = convOuverte;
    const data = await (await fetch(`${MSG_API}?action=messages&conv=${encodeURIComponent(conv)}`)).json();
    if (conv !== convOuverte) return; // on a changé de conversation entre-temps
    if (!data.success) return erreur(data.message);
    titreMsg.textContent = data.avec;
    const enBas = fil.scrollHeight - fil.scrollTop - fil.clientHeight < 40;
    fil.replaceChildren(...data.messages.map((m) => {
        const bulle = creer('p', m.moi ? 'msgw-bulle moi' : 'msgw-bulle', m.texte);
        bulle.appendChild(creer('small', '', new Date(m.date).toLocaleString('fr-FR',
            { day: 'numeric', month: 'short', hour: '2-digit', minute: '2-digit' })));
        return bulle;
    }));
    if (data.messages.length === 0) fil.appendChild(creer('p', 'msgw-vide', 'Écrivez le premier message.'));
    if (enBas) fil.scrollTop = fil.scrollHeight;
}

formMsg.addEventListener('submit', async (event) => {
    event.preventDefault();
    const champ = formMsg.elements.texte;
    if (champ.value.trim() === '') return;
    const corps = new FormData(formMsg);
    champ.value = '';
    const data = await appeler('send', corps);
    if (!data.success) {
        champ.value = corps.get('texte');
        return erreur(data.message);
    }
    await chargerMessages();
    fil.scrollTop = fil.scrollHeight;
});

// ---------- appelé par le bouton « Contacter le médecin en privé » ----------

window.contacterMedecin = async function (idMedecin) {
    ouvrirPanneau();
    const corps = new FormData();
    corps.append('csrf_token', msgw.dataset.csrf);
    corps.append('medecin', idMedecin);
    const data = await appeler('open', corps);
    if (data.success) ouvrirConversation(data.conv);
    else erreur(data.message);
};

chargerConversations();
setInterval(chargerMessages, 3000);       // nouveaux messages de la conversation ouverte
setInterval(chargerConversations, 10000); // pastille + liste
