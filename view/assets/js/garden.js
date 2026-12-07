const API = "../../control/gardenControl.php";
const SIZE = 8;

const board = document.getElementById("garden-board");
const message = document.getElementById("garden-message");
const csrf = document.getElementById("garden-csrf").value;
const panels = {
    empty: document.getElementById("garden-panel-empty"),
    free: document.getElementById("garden-panel-free"),
    tree: document.getElementById("garden-panel-tree")
};
const dailyCard = {
    suivi: document.getElementById("daily-step-suivi"),
    arbre: document.getElementById("daily-step-arbre"),
    text: document.getElementById("daily-text"),
    link: document.getElementById("daily-link")
};
const plantForm = document.getElementById("garden-plant-form");
const lockedText = document.getElementById("garden-locked");
const historyList = document.getElementById("garden-history");
const picker = document.getElementById("garden-tree-picker");
const plantButton = document.getElementById("garden-plant");
const removeButton = document.getElementById("garden-remove");

let types = [];          // arbres plantables, gérés par l'admin (table tree_type)
let trees = [];          // arbres de l'utilisateur
let plantings = [];     // journal des plantations (arbres retirés inclus)
let daily = null;       // état du jour renvoyé par le serveur : le navigateur ne décide jamais
let selected = null;     // { ligne, colonne } : position interne du cercle choisi (jamais affichée)
let loadError = null;    // dernier échec de chargement, gardé visible tant que le jardin n'est pas chargé
let chosenTree = null;   // clé de l'arbre choisi dans le sélecteur

const findTree = (ligne, colonne) => trees.find(t => t.ligne === ligne && t.colonne === colonne);
const canPlant = () => daily !== null && daily.can_plant;

function showMessage(text, success) {
    message.textContent = text;
    message.classList.toggle("success", success);
    message.hidden = false;
}

function renderBoard() {
    board.replaceChildren();
    for (let l = 1; l <= SIZE; l++) {
        for (let c = 1; c <= SIZE; c++) {
            const tree = findTree(l, c);
            const cell = document.createElement("button");
            cell.type = "button";
            cell.className = "garden-cell";
            if (tree) cell.classList.add("planted");
            else if (!canPlant()) cell.classList.add("locked");
            if (selected && selected.ligne === l && selected.colonne === c) cell.classList.add("selected");
            cell.textContent = tree ? tree.icone : "";
            cell.setAttribute("aria-label", tree ? tree.nom : "Emplacement libre");
            cell.addEventListener("click", () => selectCell(l, c));
            board.append(cell);
        }
    }
    document.getElementById("garden-count").textContent =
        `${trees.length} arbre${trees.length > 1 ? "s" : ""} planté${trees.length > 1 ? "s" : ""} sur ${SIZE * SIZE} emplacements`;
}

/** Carte « progression du jour » : étape 1 = suivi complet, étape 2 = arbre planté. */
function renderDaily() {
    const steps = [
        [dailyCard.suivi, daily.suivi_complete || daily.planted_today ? "done" : "active"],
        [dailyCard.arbre, daily.planted_today ? "done" : daily.can_plant ? "active" : "locked"]
    ];
    for (const [li, state] of steps) {
        li.className = "daily-step is-" + state;
        li.querySelector(".daily-dot").textContent = { done: "✓", locked: "🔒" }[state] ?? li.dataset.n;
    }
    dailyCard.text.textContent = daily.message;
    dailyCard.link.hidden = daily.suivi_complete || daily.planted_today;
    dailyCard.link.textContent = daily.reason === "suivi_incomplete" ? "Compléter mon suivi →" : "Remplir mon suivi →";
}

function renderHistory() {
    historyList.replaceChildren();
    document.getElementById("garden-history-empty").hidden = plantings.length > 0;
    for (const h of plantings) {
        const item = document.createElement("li");
        item.textContent = `${h.icone} ${h.nom} · ${h.date_plantation}`;
        historyList.append(item);
    }
}

/** Applique l'état envoyé par le serveur (après chargement, plantation ou retrait). */
function applyState(state) {
    types = state.types;
    trees = state.trees;
    plantings = state.history;
    daily = state.daily;
    loadError = null;
    renderDaily();
    renderHistory();
    renderBoard();
}

function showPanel(name) {
    for (const [key, el] of Object.entries(panels)) el.hidden = key !== name;
}

function renderPicker() {
    picker.replaceChildren();
    if (types.length === 0) picker.textContent = "Aucun arbre n’est disponible pour le moment.";
    for (const type of types) {
        const option = document.createElement("button");
        option.type = "button";
        option.className = "garden-tree-option";
        option.setAttribute("role", "radio");
        option.setAttribute("aria-checked", String(chosenTree === type.code));
        option.title = type.description ?? "";
        const emoji = document.createElement("span");
        emoji.textContent = type.icone;
        const label = document.createElement("span");
        label.textContent = type.nom;
        option.append(emoji, label);
        option.addEventListener("click", () => {
            chosenTree = type.code;
            plantButton.disabled = false;
            renderPicker();
        });
        picker.append(option);
    }
}

function selectCell(ligne, colonne) {
    selected = { ligne, colonne };
    const tree = findTree(ligne, colonne);
    if (tree) {
        message.hidden = true;
        panels.tree.querySelector(".garden-tree-info").textContent = `${tree.icone} ${tree.nom}`;
        panels.tree.querySelector(".garden-tree-date").textContent = `Planté le ${tree.date_plantation}`;
        showPanel("tree");
    } else {
        if (loadError === null) message.hidden = true;
        chosenTree = null;
        plantButton.disabled = true;
        renderPicker();
        // plantation verrouillée : on explique pourquoi (ou on montre l'erreur de chargement) au lieu du sélecteur
        plantForm.hidden = !canPlant();
        lockedText.hidden = canPlant();
        lockedText.textContent = canPlant() ? "" : (loadError ?? daily?.message ?? "Chargement en cours…");
        showPanel("free");
    }
    renderBoard();
}

async function call(action, data) {
    const options = { credentials: "same-origin" };
    if (data) {
        const body = new FormData();
        body.append("csrf_token", csrf);
        for (const [k, v] of Object.entries(data)) body.append(k, v);
        options.method = "POST";
        options.body = body;
    }
    let response, json;
    try {
        response = await fetch(`${API}?action=${action}`, options);
        json = await response.json();
    } catch {
        throw new Error("Impossible de contacter le serveur.");
    }
    if (!response.ok || !json.success) throw new Error(json.message || "Une erreur est survenue.");
    return json;
}

plantButton.addEventListener("click", async () => {
    if (!selected || !chosenTree || !canPlant()) return;
    const label = types.find(t => t.code === chosenTree)?.nom ?? "cet arbre";
    if (!confirm(`Planter « ${label} » ici ? Vous n’aurez plus d’arbre à planter aujourd’hui.`)) return;
    plantButton.disabled = true;
    try {
        const result = await call("map_plant", { ...selected, arbre: chosenTree });
        applyState(result);
        selectCell(selected.ligne, selected.colonne);
        showMessage(result.message, true); // après selectCell, qui efface les anciens messages
    } catch (error) {
        await refresh(); // l'état a peut-être changé (autre onglet) : on se resynchronise avec le serveur
        selectCell(selected.ligne, selected.colonne);
        showMessage(error.message, false);
    }
});

removeButton.addEventListener("click", async () => {
    const tree = selected && findTree(selected.ligne, selected.colonne);
    if (!tree || !confirm("Retirer cet arbre de votre jardin ? Votre arbre du jour restera compté.")) return;
    try {
        const result = await call("map_remove", { id_case: tree.id_case });
        applyState(result);
        selectCell(selected.ligne, selected.colonne);
        showMessage(result.message, true);
    } catch (error) {
        showMessage(error.message, false);
    }
});

async function refresh() {
    try {
        applyState(await call("map_list"));
    } catch (error) {
        loadError = error.message;
        showMessage(error.message, false);
    }
}

renderBoard();
refresh();
