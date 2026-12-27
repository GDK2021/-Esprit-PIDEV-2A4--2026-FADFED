const API = "../../control/gardenControl.php";
const TAGS = { serenite: "Sérénité", sommeil: "Sommeil", hydratation: "Hydratation", humeur: "Humeur", energie: "Énergie" };
const RARETES = { commun: "Commun", rare: "Rare", epique: "Épique" };
const MOODS = { 1: "😞", 2: "🙁", 3: "😐", 4: "🙂", 5: "😄" };

const csrf = document.getElementById("garden-csrf").value;
const dailyCard = document.getElementById("daily-card");
const picker = document.getElementById("garden-tree-picker");
const treePanel = document.getElementById("garden-panel-tree");
const removeButton = document.getElementById("garden-remove");
const journal = document.getElementById("garden-journal");

let state = null;       // dernier état renvoyé par le serveur
let chosenType = null;  // type d'arbre choisi dans le sélecteur
let selectedTree = null;
let source = "daily";   // "daily" (free tree) or "stock" (bought tree)

const terrain = Terrain.create(document.getElementById("terrain"), { onCellClick });

function el(tag, className, text) {
    const node = document.createElement(tag);
    if (className) node.className = className;
    if (text !== undefined) node.textContent = text;
    return node;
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
    let json;
    try {
        const response = await fetch(`${API}?action=${action}`, options);
        json = await response.json();
        if (!response.ok || !json.success) {
            const error = new Error(json.message || "Une erreur est survenue.");
            error.payload = json;
            throw error;
        }
    } catch (error) {
        if (error instanceof SyntaxError || error instanceof TypeError) throw new Error("Impossible de contacter le serveur.");
        throw error;
    }
    return json;
}

const choices = () => source === "stock" ? state.stock : state.types;
const canPlant = () => !!state && !!state.map && (source === "stock" ? state.stock.length > 0 : state.daily.can_plant);
const typeOf = id => choices().find(t => t.id_type === id) || null;

/* ------------------------------ rendu ------------------------------ */

function applyState(next) {
    state = next;
    if (source === "stock" && !state.stock.length) source = "daily";
    if (!state.daily.can_plant && state.stock.length) source = "stock";
    if (!chosenType || !typeOf(chosenType)) chosenType = choices().length ? choices()[0].id_type : null;
    Daily.render(dailyCard, state.daily, { page: "garden" });
    const map = state.map;
    document.getElementById("garden-map-name").textContent = map ? map.nom : "Aucune map active";
    document.getElementById("garden-count").textContent = map
        ? `${state.trees.length} arbre${state.trees.length > 1 ? "s" : ""} planté${state.trees.length > 1 ? "s" : ""} · ${map.lignes * map.colonnes - map.bloquees.length} emplacements`
        : "L’administrateur n’a pas encore activé de map.";
    terrain.update({ map, trees: state.trees, locked: !canPlant(), ghost: canPlant() ? typeOf(chosenType) : null });
    renderPicker();
    renderTreePanel();
    renderJournal();
}

function renderPicker() {
    picker.replaceChildren();
    document.getElementById("garden-picker-hint").textContent = canPlant()
        ? "Choisissez une essence, puis cliquez sur un emplacement libre."
        : "Plantation verrouillée pour le moment — vous pouvez déjà choisir votre prochaine essence.";
    const all = [...state.types.map(t => [t, "daily"]), ...state.stock.map(t => [t, "stock"])];
    for (const [type, from] of all) {
        const option = el("button", "garden-tree-option");
        option.type = "button";
        option.setAttribute("role", "radio");
        option.setAttribute("aria-checked", String(chosenType === type.id_type && source === from));
        option.append(Terrain.treeVisual(type, "garden-tree-icon"));
        const text = el("span", "garden-tree-label");
        text.append(el("strong", "", type.nom));
        const meta = from === "stock" ? `Ma collection : ${type.quantite}` : [RARETES[type.rarete], TAGS[type.tag_bienetre]].filter(Boolean).join(" · ");
        if (meta) text.append(el("small", "rar-" + type.rarete, meta));
        option.append(text);
        if (type.description) option.title = type.description;
        option.addEventListener("click", () => {
            chosenType = type.id_type;
            source = from;
            terrain.update({ locked: !canPlant(), ghost: canPlant() ? type : null });
            renderPicker();
        });
        picker.append(option);
    }
}

function renderTreePanel() {
    selectedTree = selectedTree && state.trees.find(t => t.id_case === selectedTree.id_case) || null;
    treePanel.hidden = !selectedTree;
    if (!selectedTree) return;
    treePanel.querySelector(".garden-tree-title").textContent = `${selectedTree.nom} — case ${Terrain.cellName(selectedTree.ligne, selectedTree.colonne)}`;
    treePanel.querySelector(".garden-tree-info").textContent = selectedTree.description || "";
    treePanel.querySelector(".garden-tree-date").textContent = `Planté le ${selectedTree.date_plantation}`;
}

function renderJournal() {
    const trees = document.getElementById("journal-trees");
    trees.replaceChildren();
    document.getElementById("journal-trees-empty").hidden = state.history.length > 0;
    for (const h of state.history) {
        const li = el("li", "journal-item");
        li.append(Terrain.treeVisual(h, "journal-icon"));
        const text = el("span", "journal-text");
        text.append(el("strong", "", h.nom), el("small", "", `${h.date_plantation} · case ${Terrain.cellName(h.ligne, h.colonne)}${h.map_nom ? " · " + h.map_nom : ""}`));
        li.append(text);
        trees.append(li);
    }
    const suivis = document.getElementById("journal-suivis");
    suivis.replaceChildren();
    document.getElementById("journal-suivis-empty").hidden = state.suivis.length > 0;
    for (const s of state.suivis) {
        const li = el("li", "journal-item");
        const mood = el("span", "journal-icon", MOODS[s.humeur] || "");
        mood.setAttribute("role", "img");
        mood.setAttribute("aria-label", `Humeur ${s.humeur} sur 5`);
        const text = el("span", "journal-text");
        const meta = [];
        if (s.heures_sommeil !== null) meta.push(`😴 ${s.heures_sommeil} h`);
        if (s.eau_verres !== null) meta.push(`💧 ${s.eau_verres}`);
        text.append(el("strong", "", s.date_suivi), el("small", "", meta.join("  ·  ") || "Humeur seule"));
        li.append(mood, text);
        suivis.append(li);
    }
}

/* ------------------------------ interactions ------------------------------ */

async function onCellClick(cell, element, event) {
    if (cell.tree) {
        selectedTree = cell.tree;
        terrain.select({ ligne: cell.ligne, colonne: cell.colonne });
        renderTreePanel();
        return;
    }
    selectedTree = null;
    terrain.select({ ligne: cell.ligne, colonne: cell.colonne });
    renderTreePanel();

    if (!canPlant()) {
        const daily = state.daily;
        const actions = [{ label: "Compris" }];
        if (daily.reason === "suivi_missing" || daily.reason === "suivi_incomplete") {
            actions.push({ label: "Aller au suivi", href: "suivi.php", primary: true });
        }
        Ui.popover({
            title: daily.reason === "already_planted" ? "Arbre du jour planté" : "Plantation verrouillée",
            message: state.map ? daily.message : "Aucune map n’est active pour le moment.",
            anchor: element,
            actions
        });
        return;
    }
    const type = typeOf(chosenType);
    if (!type) {
        Ui.toast("Choisissez d’abord un arbre dans la liste.", { type: "info", anchor: element });
        return;
    }
    const name = Terrain.cellName(cell.ligne, cell.colonne);
    const ok = await Ui.confirm(`Planter « ${type.nom} » en ${name} ?${source === "daily" ? " C’est votre arbre gratuit du jour." : ""}`, {
        anchor: element, title: "Planter un arbre", confirmLabel: "Planter", cancelLabel: "Annuler"
    });
    if (!ok) return;
    try {
        const result = await call("map_plant", { ligne: cell.ligne, colonne: cell.colonne, id_type: type.id_type, source });
        selectedTree = null;
        terrain.select(null);
        applyState(result);
        terrain.pop(result.planted.ligne, result.planted.colonne);
        Ui.toast(result.message, { type: "success" });
    } catch (error) {
        Ui.toast(error.message, { type: "error", anchor: element });
        refreshQuietly();
    }
}

removeButton.addEventListener("click", async event => {
    if (!selectedTree) return;
    const tree = selectedTree;
    const ok = await Ui.confirm(`Retirer « ${tree.nom} » de votre jardin ?`, {
        anchor: event.currentTarget, confirmLabel: "Retirer", danger: true
    });
    if (!ok) return;
    try {
        const result = await call("map_remove", { id_case: tree.id_case });
        selectedTree = null;
        terrain.select(null);
        applyState(result);
        Ui.toast(result.message, { type: "success", anchor: removeButton });
    } catch (error) {
        Ui.toast(error.message, { type: "error", anchor: removeButton });
    }
});

document.getElementById("garden-journal-open").addEventListener("click", () => journal.showModal());
document.getElementById("garden-journal-close").addEventListener("click", () => journal.close());
journal.addEventListener("click", event => { if (event.target === journal) journal.close(); });

async function refreshQuietly() {
    try { applyState(await call("garden_state")); } catch (error) { /* l'erreur initiale est déjà affichée */ }
}

(async function init() {
    try {
        applyState(await call("garden_state"));
    } catch (error) {
        Ui.toast(error.message, { type: "error" });
        document.getElementById("garden-map-name").textContent = "Jardin indisponible";
    }
})();
