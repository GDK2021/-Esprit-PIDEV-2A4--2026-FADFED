const API = "../../control/gardenControl.php";
const MOODS = { 1: "😞", 2: "🙁", 3: "😐", 4: "🙂", 5: "😄" };

const form = document.getElementById("suivi-form");
const dailyCard = document.getElementById("daily-card");
const list = document.getElementById("suivi-list");
const emptyText = document.getElementById("suivi-empty");
const summary = document.getElementById("suivi-summary");
const treeSelect = document.getElementById("id_case");
const saveButton = document.getElementById("suivi-save");

let entries = [];
let today = ""; // date du jour fournie par le serveur (jamais l'horloge du navigateur)

const cellName = (ligne, colonne) => String.fromCharCode(64 + colonne) + ligne;

function showMessage(text, success, options) {
    Ui.toast(text, Object.assign({ type: success ? "success" : "error" }, options || {}));
}

async function request(action, data) {
    const options = { credentials: "same-origin" };
    if (data) {
        options.method = "POST";
        options.body = data;
    }
    const response = await fetch(`${API}?action=${action}`, options);
    const json = await response.json();
    if (!response.ok || !json.success) throw new Error(json.message || "Une erreur est survenue.");
    return json;
}

function fillTreeSelect(trees) {
    const current = treeSelect.value;
    treeSelect.replaceChildren(new Option("Aucun", ""));
    for (const tree of trees) {
        treeSelect.append(new Option(
            `${tree.nom} (case ${cellName(tree.ligne, tree.colonne)})`,
            String(tree.id_case)
        ));
    }
    treeSelect.value = current;
}

function average(values) {
    return values.length ? values.reduce((a, b) => a + b, 0) / values.length : null;
}

function renderSummary() {
    summary.replaceChildren();
    if (entries.length === 0) {
        summary.hidden = true;
        return;
    }
    const recent = entries.slice(0, 7);
    const mood = average(recent.map(e => e.humeur));
    const sleep = average(recent.filter(e => e.heures_sommeil !== null).map(e => e.heures_sommeil));
    const water = average(recent.filter(e => e.eau_verres !== null).map(e => e.eau_verres));
    const items = [
        [mood === null ? "—" : mood.toFixed(1) + "/5", "humeur moyenne"],
        [sleep === null ? "—" : sleep.toFixed(1) + " h", "sommeil moyen"],
        [water === null ? "—" : water.toFixed(1), "verres d’eau / jour"]
    ];
    for (const [value, label] of items) {
        const box = document.createElement("div");
        const strong = document.createElement("strong");
        strong.textContent = value;
        const span = document.createElement("span");
        span.textContent = label;
        box.append(strong, span);
        summary.append(box);
    }
    summary.hidden = false;
}

function renderList() {
    list.replaceChildren();
    emptyText.hidden = entries.length > 0;
    for (const entry of entries) {
        const item = document.createElement("li");
        item.className = "suivi-item";

        const head = document.createElement("div");
        head.className = "suivi-item-head";
        const mood = document.createElement("span");
        mood.className = "suivi-item-mood";
        mood.textContent = MOODS[entry.humeur] ?? "";
        mood.setAttribute("role", "img");
        mood.setAttribute("aria-label", `Humeur ${entry.humeur} sur 5`);
        const date = document.createElement("span");
        date.className = "suivi-item-date";
        date.textContent = entry.date_suivi;
        head.append(mood, date);
        item.append(head);

        const meta = [];
        if (entry.heures_sommeil !== null) meta.push(`😴 ${entry.heures_sommeil} h`);
        if (entry.eau_verres !== null) meta.push(`💧 ${entry.eau_verres} verre${entry.eau_verres > 1 ? "s" : ""}`);
        if (entry.arbre) {
            meta.push(`🌳 ${entry.nom} (${cellName(entry.ligne, entry.colonne)})`);
        }
        if (meta.length) {
            const p = document.createElement("p");
            p.className = "suivi-item-meta";
            p.textContent = meta.join("  ·  ");
            item.append(p);
        }
        if (entry.note) {
            const p = document.createElement("p");
            p.className = "suivi-item-note";
            p.textContent = entry.note;
            item.append(p);
        }

        const actions = document.createElement("div");
        actions.className = "suivi-item-actions";
        const edit = document.createElement("button");
        edit.type = "button";
        edit.textContent = "Modifier";
        edit.addEventListener("click", () => loadIntoForm(entry));
        const del = document.createElement("button");
        del.type = "button";
        del.className = "danger";
        del.textContent = "Supprimer";
        del.addEventListener("click", event => removeEntry(entry, event.currentTarget));
        actions.append(edit, del);
        item.append(actions);

        list.append(item);
    }
}

function loadIntoForm(entry) {
    form.elements.date_suivi.value = entry.date_suivi;
    form.elements.humeur.value = String(entry.humeur);
    form.elements.heures_sommeil.value = entry.heures_sommeil ?? "";
    form.elements.eau_verres.value = entry.eau_verres ?? "";
    form.elements.note.value = entry.note ?? "";
    treeSelect.value = entry.id_case === null ? "" : String(entry.id_case);
    form.scrollIntoView({ behavior: "smooth", block: "start" });
}

function resetForm() {
    form.reset();
    form.elements.date_suivi.value = today;
}

async function refresh() {
    const data = await request("suivi_list");
    entries = data.entries;
    today = data.today;
    form.elements.date_suivi.max = today;
    Daily.render(dailyCard, data.daily, { page: "suivi" });
    fillTreeSelect(data.trees);
    renderSummary();
    renderList();
}

async function removeEntry(entry, anchor) {
    const ok = await Ui.confirm(`Supprimer l’entrée du ${entry.date_suivi} ?`, {
        anchor, confirmLabel: "Supprimer", danger: true
    });
    if (!ok) return;
    const body = new FormData();
    body.append("csrf_token", form.elements.csrf_token.value);
    body.append("id_suivi", entry.id_suivi);
    try {
        const result = await request("suivi_delete", body);
        showMessage(result.message, true);
        await refresh();
    } catch (error) {
        showMessage(error.message, false);
    }
}

form.addEventListener("submit", async event => {
    event.preventDefault();
    if (!form.elements.humeur.value) {
        showMessage("Choisissez votre humeur du jour.", false, { anchor: form.querySelector(".suivi-mood-options") });
        return;
    }
    if (!form.elements.date_suivi.value) {
        showMessage("Choisissez une date.", false, { anchor: form.elements.date_suivi });
        return;
    }
    saveButton.disabled = true;
    try {
        const result = await request("suivi_save", new FormData(form));
        const unlocked = form.elements.date_suivi.value === today && result.daily.can_plant;
        if (result.coins) Ui.toast(`+${result.coins} pièces pour votre suivi du jour`, { type: "success", action: { label: "Boutique", href: "boutique.php" } });
        showMessage(result.message, true, unlocked ? { action: { label: "Planter →", href: "garden.php" }, duration: 6000 } : {});
        await refresh();
        resetForm();
    } catch (error) {
        showMessage(error.message, false);
    } finally {
        saveButton.disabled = false;
    }
});

refresh().then(resetForm).catch(error => showMessage(error.message, false));
