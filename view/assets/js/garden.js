const API = "../../control/gardenControl.php";
const SIZE = 8;
const TREES = {
    olivier:    { label: "Olivier",    emoji: "🌳" },
    palmier:    { label: "Palmier",    emoji: "🌴" },
    oranger:    { label: "Oranger",    emoji: "🍊" },
    citronnier: { label: "Citronnier", emoji: "🍋" },
    figuier:    { label: "Figuier",    emoji: "🌿" },
    cypres:     { label: "Cyprès",     emoji: "🌲" },
    amandier:   { label: "Amandier",   emoji: "🌸" },
    grenadier:  { label: "Grenadier",  emoji: "🌺" }
};

const board = document.getElementById("garden-board");
const message = document.getElementById("garden-message");
const csrf = document.getElementById("garden-csrf").value;
const panels = {
    empty: document.getElementById("garden-panel-empty"),
    free: document.getElementById("garden-panel-free"),
    tree: document.getElementById("garden-panel-tree")
};
const picker = document.getElementById("garden-tree-picker");
const plantButton = document.getElementById("garden-plant");
const removeButton = document.getElementById("garden-remove");

let trees = [];          // arbres de l'utilisateur
let selected = null;     // { ligne, colonne }
let chosenTree = null;   // clé de l'arbre choisi dans le sélecteur

const cellName = (ligne, colonne) => String.fromCharCode(64 + colonne) + ligne; // A1 … H8
const findTree = (ligne, colonne) => trees.find(t => t.ligne === ligne && t.colonne === colonne);

function showMessage(text, success) {
    message.textContent = text;
    message.classList.toggle("success", success);
    message.hidden = false;
}

function renderBoard() {
    board.replaceChildren();
    board.append(document.createElement("span"));
    for (let c = 1; c <= SIZE; c++) {
        const axis = document.createElement("span");
        axis.className = "garden-axis";
        axis.textContent = String.fromCharCode(64 + c);
        board.append(axis);
    }
    for (let l = 1; l <= SIZE; l++) {
        const axis = document.createElement("span");
        axis.className = "garden-axis";
        axis.textContent = l;
        board.append(axis);
        for (let c = 1; c <= SIZE; c++) {
            const tree = findTree(l, c);
            const cell = document.createElement("button");
            cell.type = "button";
            cell.className = "garden-cell " + ((l + c) % 2 === 0 ? "light" : "dark");
            if (tree) cell.classList.add("planted");
            if (selected && selected.ligne === l && selected.colonne === c) cell.classList.add("selected");
            cell.textContent = tree ? (TREES[tree.arbre]?.emoji ?? "🌳") : "";
            cell.setAttribute("aria-label",
                `Case ${cellName(l, c)}, ` + (tree ? (TREES[tree.arbre]?.label ?? tree.arbre) : "libre"));
            cell.addEventListener("click", () => selectCell(l, c));
            board.append(cell);
        }
    }
    document.getElementById("garden-count").textContent =
        `${trees.length} arbre${trees.length > 1 ? "s" : ""} planté${trees.length > 1 ? "s" : ""} sur ${SIZE * SIZE} cases`;
}

function showPanel(name) {
    for (const [key, el] of Object.entries(panels)) el.hidden = key !== name;
}

function renderPicker() {
    picker.replaceChildren();
    for (const [key, info] of Object.entries(TREES)) {
        const option = document.createElement("button");
        option.type = "button";
        option.className = "garden-tree-option";
        option.setAttribute("role", "radio");
        option.setAttribute("aria-checked", String(chosenTree === key));
        const emoji = document.createElement("span");
        emoji.textContent = info.emoji;
        const label = document.createElement("span");
        label.textContent = info.label;
        option.append(emoji, label);
        option.addEventListener("click", () => {
            chosenTree = key;
            plantButton.disabled = false;
            renderPicker();
        });
        picker.append(option);
    }
}

function selectCell(ligne, colonne) {
    selected = { ligne, colonne };
    message.hidden = true;
    const name = cellName(ligne, colonne);
    const tree = findTree(ligne, colonne);
    document.querySelectorAll(".garden-cell-name").forEach(el => (el.textContent = name));
    if (tree) {
        const info = TREES[tree.arbre] ?? { label: tree.arbre, emoji: "🌳" };
        panels.tree.querySelector(".garden-tree-info").textContent = `${info.emoji} ${info.label}`;
        panels.tree.querySelector(".garden-tree-date").textContent = `Planté le ${tree.date_plantation}`;
        showPanel("tree");
    } else {
        chosenTree = null;
        plantButton.disabled = true;
        renderPicker();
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
    const response = await fetch(`${API}?action=${action}`, options);
    const json = await response.json();
    if (!response.ok || !json.success) throw new Error(json.message || "Une erreur est survenue.");
    return json;
}

plantButton.addEventListener("click", async () => {
    if (!selected || !chosenTree) return;
    plantButton.disabled = true;
    try {
        const result = await call("map_plant", { ...selected, arbre: chosenTree });
        trees = result.trees;
        showMessage(result.message, true);
        selectCell(selected.ligne, selected.colonne);
    } catch (error) {
        showMessage(error.message, false);
        plantButton.disabled = false;
    }
});

removeButton.addEventListener("click", async () => {
    const tree = selected && findTree(selected.ligne, selected.colonne);
    if (!tree || !confirm("Retirer cet arbre de votre jardin ?")) return;
    try {
        const result = await call("map_remove", { id_case: tree.id_case });
        trees = result.trees;
        showMessage(result.message, true);
        selectCell(selected.ligne, selected.colonne);
    } catch (error) {
        showMessage(error.message, false);
    }
});

(async function init() {
    renderBoard();
    try {
        trees = (await call("map_list")).trees;
    } catch (error) {
        showMessage(error.message, false);
    }
    renderBoard();
})();
