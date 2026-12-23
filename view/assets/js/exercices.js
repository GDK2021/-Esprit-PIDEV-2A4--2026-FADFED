const API = "../../control/exerciceControl.php";
const API_CATEGORIES = "../../control/categorieControl.php";

const NIVEAUX = { debutant: "Débutant", intermediaire: "Intermédiaire", avance: "Avancé" };
const RESSENTIS = { tres_bien: "😄 Très bien", bien: "🙂 Bien", neutre: "😐 Neutre", pas_bien: "😞 Pas bien" };

const page = document.getElementById("exercices-page");
const csrf = page.dataset.csrf;
const message = document.getElementById("ex-message");
const grid = document.getElementById("exercice-grid");
const gridEmpty = document.getElementById("exercice-empty");
const filtreCategorie = document.getElementById("filtre-categorie");
const filtreNiveau = document.getElementById("filtre-niveau");

// panneau de séance
const panel = document.getElementById("seance-panel");
const seanceTitle = document.getElementById("seance-title");
const stepBefore = document.getElementById("seance-step-before");
const stepTimer = document.getElementById("seance-step-timer");
const finishForm = document.getElementById("seance-finish-form");
const startForm = document.getElementById("seance-start-form");
const seanceDesc = document.getElementById("seance-desc");
const seanceAudio = document.getElementById("seance-audio");
const stepsBefore = document.getElementById("seance-steps-before");
const stepsTimer = document.getElementById("seance-steps-timer");
const timeLabel = document.getElementById("seance-time");
const bar = document.getElementById("seance-bar");
const hint = document.getElementById("seance-hint");
const doneBtn = document.getElementById("seance-done-btn");
const cancelBtn = document.getElementById("seance-cancel-btn");
const closeBtn = document.getElementById("seance-close-btn");

// gestion (admin / pro) : ces éléments n'existent que pour ces rôles
const manage = document.getElementById("exercice-manage");
const manageForm = document.getElementById("exercice-form");
const manageTitle = document.getElementById("exercice-form-title");
const newBtn = document.getElementById("ex-new-btn");
const manageCancel = document.getElementById("exercice-cancel-btn");

// historique
const seanceList = document.getElementById("seance-list");
const seanceEmpty = document.getElementById("seance-empty");
const seanceStats = document.getElementById("seance-stats");

let categories = [];
let exercices = [];
let timer = null;
let endAt = 0;        // instant (ms) où le minuteur arrive à zéro, recalé sur le serveur
let totalSeconds = 0;
let currentExercice = null;

function showMessage(text, success) {
    message.textContent = text;
    message.classList.toggle("success", success);
    message.hidden = false;
    message.scrollIntoView({ block: "nearest", behavior: "smooth" });
}

async function request(action, data, query = "") {
    const options = { credentials: "same-origin" };
    if (data) {
        data.append("csrf_token", csrf);
        options.method = "POST";
        options.body = data;
    }
    const api = action.startsWith("categorie_") ? API_CATEGORIES : API;
    const response = await fetch(`${api}?action=${action}${query}`, options);
    let json;
    try {
        json = await response.json();
    } catch {
        throw new Error("Réponse invalide du serveur.");
    }
    if (!response.ok || !json.success) {
        const error = new Error(json.message || "Une erreur est survenue.");
        error.payload = json;
        throw error;
    }
    return json;
}

function el(tag, className, text) {
    const node = document.createElement(tag);
    if (className) node.className = className;
    if (text !== undefined) node.textContent = text;
    return node;
}

/* ------------------------------ Catégories ------------------------------ */

/** Remplit une liste déroulante avec les catégories (en gardant le premier choix « vide »). */
function fillCategorieSelect(select) {
    const previous = select.value;
    while (select.options.length > 1) select.remove(1);
    for (const categorie of categories) {
        const option = document.createElement("option");
        option.value = String(categorie.id_categorie);
        option.textContent = categorie.nom_categorie;
        select.append(option);
    }
    select.value = previous; // reste sur le même choix s'il existe encore
}

async function loadCategories() {
    try {
        const json = await request("categorie_list");
        categories = json.categories;
        fillCategorieSelect(filtreCategorie);
        if (manageForm) fillCategorieSelect(manageForm.elements.id_categorie);
    } catch (error) {
        showMessage(error.message, false);
    }
}

/* ------------------------------ Catalogue ------------------------------ */

async function loadExercices() {
    const query = `&categorie=${encodeURIComponent(filtreCategorie.value)}&niveau=${encodeURIComponent(filtreNiveau.value)}`;
    try {
        const json = await request("exercice_list", null, query);
        exercices = json.exercices;
        renderGrid();
    } catch (error) {
        showMessage(error.message, false);
    }
}

function renderGrid() {
    grid.replaceChildren();
    gridEmpty.hidden = exercices.length > 0;

    for (const ex of exercices) {
        const card = el("article", "exercice-card" + (ex.est_actif ? "" : " inactive"));
        const head = el("div", "exercice-card-head");
        head.append(el("span", "exercice-badge", ex.nom_categorie));
        head.append(el("span", "exercice-badge level", NIVEAUX[ex.niveau] ?? ex.niveau));
        if (!ex.est_actif) head.append(el("span", "exercice-badge off", "Désactivé"));

        const meta = `${ex.duree_minutes} min` + (ex.nb_seances > 0 ? ` · réalisé ${ex.nb_seances} fois` : "");
        card.append(head, el("h3", "exercice-card-title", ex.titre_exercice), el("p", "exercice-card-desc", ex.description));
        card.append(el("p", "exercice-card-meta", meta));
        if (ex.auteur) card.append(el("p", "exercice-card-meta", `Par ${ex.auteur}`));

        const actions = el("div", "exercice-card-actions");
        if (ex.est_actif) {
            const start = el("button", "garden-button", "Commencer");
            start.type = "button";
            start.addEventListener("click", () => openSeance(ex));
            actions.append(start);
        }
        if (ex.peut_gerer) {
            const edit = el("button", "exercice-link", "Modifier");
            edit.type = "button";
            edit.addEventListener("click", () => openManage(ex));
            const del = el("button", "exercice-link danger", "Supprimer");
            del.type = "button";
            del.addEventListener("click", () => removeExercice(ex));
            actions.append(edit, del);
        }
        card.append(actions);
        grid.append(card);
    }
}

filtreCategorie.addEventListener("change", loadExercices);
filtreNiveau.addEventListener("change", loadExercices);

/* ------------------------------ Séance ------------------------------ */

function fillSteps(list, steps) {
    list.replaceChildren();
    for (const step of steps) list.append(el("li", "", step));
    list.hidden = steps.length === 0;
}

function showStep(step) {
    stepBefore.hidden = step !== "before";
    stepTimer.hidden = step !== "timer";
    finishForm.hidden = step !== "finish";
    panel.hidden = false;
    panel.scrollIntoView({ block: "start", behavior: "smooth" });
}

function prepareAudio(url) {
    seanceAudio.pause();
    if (url && /^https?:\/\//i.test(url)) {
        seanceAudio.src = url;
        seanceAudio.hidden = false;
    } else {
        seanceAudio.removeAttribute("src");
        seanceAudio.hidden = true;
    }
}

function openSeance(ex) {
    message.hidden = true;
    currentExercice = ex;
    seanceTitle.textContent = ex.titre_exercice;
    seanceDesc.textContent = `${ex.description} (${ex.duree_minutes} min)`;
    fillSteps(stepsBefore, ex.etapes);
    prepareAudio(ex.url_audio);
    startForm.elements.stress_avant.value = "5";
    document.getElementById("stress_avant_out").textContent = "5";
    showStep("before");
}

closeBtn.addEventListener("click", () => {
    seanceAudio.pause();
    panel.hidden = true;
});

startForm.elements.stress_avant.addEventListener("input", (event) => {
    document.getElementById("stress_avant_out").textContent = event.target.value;
});
finishForm.elements.stress_apres.addEventListener("input", (event) => {
    document.getElementById("stress_apres_out").textContent = event.target.value;
});

startForm.addEventListener("submit", async (event) => {
    event.preventDefault();
    if (!currentExercice) return;
    const data = new FormData();
    data.append("id_exercice", String(currentExercice.id_exercice));
    data.append("stress_avant", startForm.elements.stress_avant.value);
    const button = document.getElementById("seance-start-btn");
    button.disabled = true;
    try {
        beginTimer(await request("seance_start", data));
    } catch (error) {
        showMessage(error.message, false);
    } finally {
        button.disabled = false;
    }
});

function formatTime(seconds) {
    const s = Math.max(0, Math.ceil(seconds));
    return `${String(Math.floor(s / 60)).padStart(2, "0")}:${String(s % 60).padStart(2, "0")}`;
}

/** Démarre l'affichage du minuteur à partir du temps restant calculé par le SERVEUR. */
function beginTimer(state) {
    clearInterval(timer);
    currentExercice = state.exercice;
    totalSeconds = state.duree_secondes;
    endAt = Date.now() + state.restant * 1000;

    seanceTitle.textContent = state.exercice.titre_exercice;
    fillSteps(stepsTimer, state.exercice.etapes);
    prepareAudio(state.exercice.url_audio);
    doneBtn.disabled = true;
    hint.textContent = "Respirez, suivez les étapes. Le bouton s’activera à la fin du minuteur.";
    showStep("timer");
    tick();
    timer = setInterval(tick, 250);
}

function tick() {
    const remaining = (endAt - Date.now()) / 1000;
    timeLabel.textContent = formatTime(remaining);
    const elapsed = totalSeconds > 0 ? 1 - Math.max(0, remaining) / totalSeconds : 1;
    bar.style.width = `${Math.min(100, Math.max(0, elapsed * 100))}%`;

    if (remaining <= 0) {
        clearInterval(timer);
        timer = null;
        doneBtn.disabled = false;
        hint.textContent = "Temps écoulé. Vous pouvez terminer la série.";
    }
}

doneBtn.addEventListener("click", () => {
    if (doneBtn.disabled) return;
    finishForm.reset();
    document.getElementById("stress_apres_out").textContent = "5";
    showStep("finish");
});

cancelBtn.addEventListener("click", async () => {
    if (!confirm("Abandonner la séance ? Rien ne sera enregistré.")) return;
    clearInterval(timer);
    seanceAudio.pause();
    try {
        const json = await request("seance_cancel", new FormData());
        panel.hidden = true;
        showMessage(json.message, true);
    } catch (error) {
        showMessage(error.message, false);
    }
});

finishForm.addEventListener("submit", async (event) => {
    event.preventDefault();
    const data = new FormData(finishForm);
    const button = document.getElementById("seance-finish-btn");
    button.disabled = true;
    try {
        const json = await request("seance_finish", data);
        seanceAudio.pause();
        panel.hidden = true;
        const diff = json.stress_avant - json.stress_apres;
        const detail = diff > 0 ? ` Votre stress a baissé de ${diff} point${diff > 1 ? "s" : ""}.` : "";
        showMessage(json.message + detail, true);
        await Promise.all([loadExercices(), loadSeances()]);
    } catch (error) {
        // le serveur dit que le temps n'est pas écoulé : on recale le minuteur sur son horloge
        if (error.payload && typeof error.payload.restant === "number") {
            beginTimer({
                exercice: currentExercice,
                duree_secondes: totalSeconds,
                restant: error.payload.restant
            });
        }
        showMessage(error.message, false);
    } finally {
        button.disabled = false;
    }
});

/** Reprise après rechargement de la page : le temps restant vient du serveur. */
async function resumeSeance() {
    try {
        const json = await request("seance_status");
        if (json.en_cours) beginTimer(json);
    } catch {
        /* pas de séance à reprendre */
    }
}

/* ------------------------------ Historique ------------------------------ */

async function loadSeances() {
    try {
        renderSeances(await request("seance_list"));
    } catch (error) {
        showMessage(error.message, false);
    }
}

function formatDate(iso) {
    const [y, m, d] = iso.split("-");
    return `${d}/${m}/${y}`;
}

function renderSeances({ seances, stats }) {
    seanceList.replaceChildren();
    seanceEmpty.hidden = seances.length > 0;
    seanceStats.replaceChildren();
    seanceStats.hidden = stats.nb_seances === 0;

    if (stats.nb_seances > 0) {
        const baisse = stats.baisse_stress_moyenne;
        const items = [
            [String(stats.nb_seances), "séances"],
            [`${stats.minutes_total} min`, "d’exercices"],
            [baisse === null ? "–" : (baisse > 0 ? "−" : baisse < 0 ? "+" : "") + Math.abs(baisse), "stress moyen"]
        ];
        for (const [value, label] of items) {
            const box = el("div");
            box.append(el("strong", "", value), el("span", "", label));
            seanceStats.append(box);
        }
    }

    for (const s of seances) {
        const item = el("li", "suivi-item");
        const head = el("div", "suivi-item-head");
        head.append(el("strong", "", s.titre_exercice), el("span", "suivi-item-date", formatDate(s.date_seance)));
        const meta = `${s.nom_categorie} · ${s.duree_reelle_minutes} min · stress ${s.stress_avant} → ${s.stress_apres} · ${RESSENTIS[s.ressenti] ?? s.ressenti}`;
        item.append(head, el("p", "suivi-item-meta", meta));
        if (s.commentaire) item.append(el("p", "suivi-item-note", s.commentaire));
        seanceList.append(item);
    }
}

/* ------------------------------ Gestion (admin / pro) ------------------------------ */

function openManage(ex) {
    if (!manage) return;
    message.hidden = true;
    manageForm.reset();
    effacerErreurs(manageForm, reglesExercice);
    manageForm.elements.id_exercice.value = ex ? String(ex.id_exercice) : "";
    manageTitle.textContent = ex ? "Modifier l’exercice" : "Nouvel exercice";
    if (ex) {
        manageForm.elements.titre_exercice.value = ex.titre_exercice;
        manageForm.elements.id_categorie.value = String(ex.id_categorie);
        manageForm.elements.niveau.value = ex.niveau;
        manageForm.elements.duree_minutes.value = String(ex.duree_minutes);
        manageForm.elements.url_audio.value = ex.url_audio ?? "";
        manageForm.elements.description.value = ex.description;
        manageForm.elements.etapes.value = ex.etapes.join("\n");
        manageForm.elements.est_actif.checked = ex.est_actif;
    }
    manage.hidden = false;
    manage.scrollIntoView({ block: "start", behavior: "smooth" });
}

if (manage) {
    newBtn.addEventListener("click", () => openManage(null));
    manageCancel.addEventListener("click", () => { manage.hidden = true; });

    activerControle(manageForm, reglesExercice);

    manageForm.addEventListener("submit", async (event) => {
        event.preventDefault();
        if (!validerFormulaire(manageForm, reglesExercice)) return; // contrôle de saisie JS avant l'envoi
        const data = new FormData(manageForm);
        const button = document.getElementById("exercice-save-btn");
        button.disabled = true;
        try {
            const json = await request("exercice_save", data);
            manage.hidden = true;
            showMessage(json.message, true);
            await loadExercices();
        } catch (error) {
            showMessage(error.message, false);
        } finally {
            button.disabled = false;
        }
    });
}

async function removeExercice(ex) {
    if (!confirm(`Supprimer l’exercice « ${ex.titre_exercice} » ?`)) return;
    const data = new FormData();
    data.append("id_exercice", String(ex.id_exercice));
    try {
        const json = await request("exercice_delete", data);
        showMessage(json.message, true);
        await loadExercices();
    } catch (error) {
        showMessage(error.message, false);
    }
}

/* ------------------------------ Démarrage ------------------------------ */

loadCategories().then(loadExercices);
loadSeances();
resumeSeance();
