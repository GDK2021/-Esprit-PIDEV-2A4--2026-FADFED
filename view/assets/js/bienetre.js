const API = "../../control/wellbeingControl.php";
const METRICS = [
    { key: "humeur", label: "Humeur", unit: "/5", max: 5 },
    { key: "heures_sommeil", label: "Sommeil", unit: " h", max: 12 },
    { key: "eau_verres", label: "Eau", unit: " verres", max: 12 }
];
const $ = id => document.getElementById(id);

function el(tag, text, attrs = {}, ns) {
    const node = ns ? document.createElementNS(ns, tag) : document.createElement(tag);
    if (text !== null) node.textContent = text;
    for (const [k, v] of Object.entries(attrs)) node.setAttribute(k, v);
    return node;
}

function chart(data, metric) {
    const NS = "http://www.w3.org/2000/svg";
    const box = el("figure", null, { class: "garden-card" });
    box.append(el("figcaption", metric.label));
    const svg = el("svg", null, { viewBox: "0 0 300 100", role: "img", "aria-label": `${metric.label} sur ${data.days} jours` }, NS);
    const width = 300 / data.days;
    const start = Date.parse(data.from);
    const max = Math.max(metric.max, ...data.entries.map(e => e[metric.key] ?? 0));
    for (const entry of data.entries) {
        const value = entry[metric.key];
        if (value === null) continue;
        const index = Math.round((Date.parse(entry.date_suivi) - start) / 86400000);
        const height = Math.max(2, 96 * value / max);
        const bar = el("rect", null, { x: index * width + 1, y: 100 - height, width: width - 2, height, rx: 2 }, NS);
        // full-height hit area, so short bars are easy to hover or tap
        const hit = el("rect", null, { x: index * width, y: 0, width, height: 100, class: "wb-hit" }, NS);
        const day = new Date(`${entry.date_suivi}T12:00:00`).toLocaleDateString("fr-FR", { day: "numeric", month: "short" });
        const show = event => {
            const tip = $("wb-tip");
            tip.textContent = `${day} : ${value}${metric.unit}`;
            tip.hidden = false;
            tip.style.left = `${Math.min(event.clientX, innerWidth - 80)}px`;
            tip.style.top = `${event.clientY - 40}px`;
        };
        hit.addEventListener("pointermove", show);
        hit.addEventListener("pointerdown", show);
        hit.addEventListener("pointerleave", () => { $("wb-tip").hidden = true; });
        hit.setAttribute("aria-label", `${day} : ${value}${metric.unit}`);
        svg.append(bar, hit);
    }
    box.append(svg);
    return box;
}

async function request(query, options = {}) {
    const response = await fetch(`${API}?${query}`, { credentials: "same-origin", ...options });
    const json = await response.json();
    if (!response.ok || !json.success) throw new Error(json.message || "Une erreur est survenue.");
    return json;
}

async function load(days) {
    try {
        const data = await request(`action=dashboard&days=${days}`);
        $("wb-alert").hidden = !data.alert;
        $("wb-reminder").checked = data.reminder;
        $("wb-cards").replaceChildren(...METRICS.map(m => {
            const now = data.current[m.key];
            const before = data.previous[m.key];
            const card = el("div", null, { class: "garden-card wb-stat" });
            card.append(el("strong", now === null ? "—" : now + m.unit), el("span", `${m.label} (moyenne)`));
            let trend = "Pas de période précédente à comparer";
            if (now !== null && before !== null) {
                const diff = Math.round((now - before) * 10) / 10;
                trend = diff === 0 ? "Stable" : `${diff > 0 ? "▲ +" : "▼ "}${diff} par rapport à avant`;
            }
            card.append(el("small", trend));
            return card;
        }));
        $("wb-charts").replaceChildren(...METRICS.map(m => chart(data, m)));
        const lines = data.insights.length ? data.insights : ["Pas encore de tendance nette. Continuez votre suivi."];
        $("wb-insights").replaceChildren(...lines.map(t => el("li", t)));
    } catch (error) {
        Ui.toast(error.message, { type: "error" });
    }
}

document.querySelectorAll("[data-days]").forEach(button => button.addEventListener("click", () => {
    document.querySelectorAll("[data-days]").forEach(b => b.setAttribute("aria-pressed", String(b === button)));
    load(button.dataset.days);
}));

$("wb-reminder").addEventListener("change", async event => {
    const box = event.target;
    const body = new FormData();
    body.append("csrf_token", box.dataset.csrf);
    body.append("rappel_email", box.checked ? "1" : "0");
    try {
        const result = await request("action=reminder_save", { method: "POST", body });
        Ui.toast(result.message, { type: "success" });
    } catch (error) {
        box.checked = !box.checked;
        Ui.toast(error.message, { type: "error" });
    }
});

load(7);
