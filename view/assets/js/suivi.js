const API = "../../control/gardenControl.php";
const MOODS = { 1: "😞", 2: "🙁", 3: "😐", 4: "🙂", 5: "😄" };

const form = document.getElementById("suivi-form");
const message = document.getElementById("suivi-message");
const list = document.getElementById("suivi-list");
const emptyText = document.getElementById("suivi-empty");
const summary = document.getElementById("suivi-summary");
const treeSelect = document.getElementById("id_case");
const saveButton = document.getElementById("suivi-save");
const dailyCard = {
    suivi: document.getElementById("daily-step-suivi"),
    arbre: document.getElementById("daily-step-arbre"),
    text: document.getElementById("daily-text"),
    link: document.getElementById("daily-link")
};

let entries = [];
let today = ""; // date du jour fournie par le serveur (jamais l'horloge du navigateur)

function showMessage(text, success) {
    message.textContent = text;
    message.classList.toggle("success", success);
    message.hidden = false;
}

async function request(action, data) {
    const options = { credentials: "same-origin" };
    if (data) {
        options.method = "POST";
        options.body = data;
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

function fillTreeSelect(trees) {
    const current = treeSelect.value;
    treeSelect.replaceChildren(new Option("Aucun", ""));
    for (const tree of trees) {
        treeSelect.append(new Option(
            `${tree.nom} (planté le ${tree.date_plantation})`,
            String(tree.id_case)
        ));
    }
    treeSelect.value = current;
}

/** Textes des questions modifiables par l'admin : [data-q] = libellé, [data-q-aide] = aide / placeholder. */
function renderQuestions(questions) {
    for (const [code, q] of Object.entries(questions)) {
        document.querySelectorAll(`[data-q="${code}"]`).forEach(el => (el.textContent = q.libelle));
        document.querySelectorAll(`[data-q-aide="${code}"]`).forEach(el => {
            if (el.matches("input, textarea")) el.placeholder = q.aide ?? "";
            else el.textContent = q.aide ?? "";
        });
    }
}

/** Carte « progression du jour » : étape 1 = suivi complet, étape 2 = arbre planté. */
function renderDaily(daily) {
    const steps = [
        [dailyCard.suivi, daily.suivi_complete || daily.planted_today ? "done" : "active"],
        [dailyCard.arbre, daily.planted_today ? "done" : daily.can_plant ? "active" : "locked"]
    ];
    for (const [li, state] of steps) {
        li.className = "daily-step is-" + state;
        li.querySelector(".daily-dot").textContent = { done: "✓", locked: "🔒" }[state] ?? li.dataset.n;
    }
    dailyCard.text.textContent = daily.message;
    dailyCard.link.hidden = !daily.can_plant; // lien vers le jardin seulement si l'arbre est débloqué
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
            meta.push(`🌳 ${entry.nom}`);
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
        del.addEventListener("click", () => removeEntry(entry));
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
    renderDaily(data.daily);
    renderQuestions(data.questions);
    fillTreeSelect(data.trees);
    renderSummary();
    renderList();
}

async function removeEntry(entry) {
    if (!confirm(`Supprimer l’entrée du ${entry.date_suivi} ?`)) return;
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
    message.hidden = true;
    if (!form.elements.humeur.value) {
        showMessage("Choisissez votre humeur du jour.", false);
        return;
    }
    if (!form.elements.date_suivi.value) {
        showMessage("Choisissez une date.", false);
        return;
    }
    saveButton.disabled = true;
    try {
        const result = await request("suivi_save", new FormData(form));
        showMessage(result.message, true);
        await refresh();
        resetForm();
    } catch (error) {
        showMessage(error.message, false);
    } finally {
        saveButton.disabled = false;
    }
});

refresh().then(resetForm).catch(error => showMessage(error.message, false));
