(function () {
    "use strict";
    const $ = id => document.getElementById(id);
    const MARK = { good: ["▲", "bien"], medium: ["■", "moyen"], low: ["▼", "bas"] };
    const node = (tag, text) => { const n = document.createElement(tag); n.textContent = text ?? ""; return n; };
    let month = null, data = null, ticket = 0;

    function shift(value, step) {
        const [y, m] = value.split("-").map(Number);
        return new Date(Date.UTC(y, m - 1 + step, 1)).toISOString().slice(0, 7);
    }

    function select(date) {
        $("cal-grid").querySelectorAll("button").forEach(b => b.setAttribute("aria-pressed", String(b.dataset.date === date)));
        const day = data.days[date];
        const box = $("cal-detail");
        box.replaceChildren(node("h3", date));
        if (!day) return box.append(node("p", "Aucun suivi ce jour-là."));
        box.append(node("p", `Humeur moyenne : ${day.average}/5. Pièces gagnées : ${day.coins}.`));
        for (const e of day.entries) {
            const parts = [`Humeur ${e.humeur}/5`];
            if (e.heures_sommeil !== null) parts.push(`sommeil ${e.heures_sommeil} h`);
            if (e.eau_verres !== null) parts.push(`eau ${e.eau_verres} verres`);
            box.append(node("p", parts.join(", ")));
            if (e.note) box.append(node("p", e.note));
        }
    }

    async function load(wanted) {
        const mine = ++ticket;
        try {
            const response = await fetch(`../../control/wellbeingControl.php?action=calendar&month=${wanted}`, { credentials: "same-origin" });
            const json = await response.json();
            if (!response.ok || !json.success) throw new Error(json.message);
            if (mine !== ticket) return;
            data = json;
            month = wanted;
        } catch (error) {
            return Ui.toast(error.message || "Calendrier indisponible.", { type: "error" });
        }
        const [y, m] = month.split("-").map(Number);
        $("cal-title").textContent = new Date(y, m - 1).toLocaleDateString("fr-FR", { month: "long", year: "numeric" });
        $("cal-next").disabled = month >= data.today.slice(0, 7);
        const grid = $("cal-grid");
        grid.replaceChildren(...["Lu", "Ma", "Me", "Je", "Ve", "Sa", "Di"].map(d => node("strong", d)));
        for (let i = (new Date(y, m - 1, 1).getDay() + 6) % 7; i > 0; i--) grid.append(node("span"));
        for (let d = 1; d <= new Date(y, m, 0).getDate(); d++) {
            const date = `${month}-${String(d).padStart(2, "0")}`;
            const day = data.days[date];
            const button = node("button", d);
            button.type = "button";
            button.dataset.date = date;
            button.disabled = date > data.today;
            button.className = day ? day.level : "";
            if (day) button.append(node("small", MARK[day.level][0]));
            button.setAttribute("aria-label", day ? `${date}, humeur ${MARK[day.level][1]}` : `${date}, pas de suivi`);
            button.addEventListener("click", () => select(date));
            grid.append(button);
        }
        select(month === data.today.slice(0, 7) ? data.today : `${month}-01`);
    }

    // server month is printed by PHP in the report form
    const current = document.querySelector('input[name="month"]').value;
    $("cal-prev").addEventListener("click", () => load(shift(month || current, -1)));
    $("cal-next").addEventListener("click", () => load(shift(month || current, 1)));
    load(current);
})();
