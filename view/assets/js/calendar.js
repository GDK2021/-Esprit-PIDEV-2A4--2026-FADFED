(function () {
    "use strict";
    const $ = id => document.getElementById(id);
    const MARK = { good: ["▲", "bien"], medium: ["■", "moyen"], low: ["▼", "bas"] };
    const node = (tag, text) => { const n = document.createElement(tag); n.textContent = text ?? ""; return n; };
    let month = null, data = null, ticket = 0;
    const TREE = '<svg viewBox="0 0 16 16" aria-hidden="true"><path d="M8 1 3.5 7h2L2.5 11.5H7V15h2v-3.500h4.500L10.500 7h2z"/></svg>';
    const longDate = d => new Date(`${d}T12:00:00`).toLocaleDateString("fr-FR", { day: "numeric", month: "long" });

    function progress() {
        const s = data.streak, box = $("wb-streak"), legend = $("cal-tree-legend");
        box.hidden = legend.hidden = !s;
        if (!s) return;
        let text = `Plus que ${s.remaining} jour${s.remaining > 1 ? "s" : ""} pour gagner un arbre gratuit !`;
        if (s.remaining === 0) text = s.won_today ? "Bravo, votre arbre gratuit est gagné !" : "Série complète, bonus du jour reçu.";
        const bar = node("progress");
        bar.max = s.goal;
        bar.value = s.day;
        bar.setAttribute("aria-label", "Progression vers l’arbre gratuit");
        box.replaceChildren(node("p", `Jour ${s.day}/${s.goal} — ${text}`), bar);
        legend.innerHTML = TREE;
        legend.append(` Arbre gratuit : ${longDate(s.target)}`);
    }

    function shift(value, step) {
        const [y, m] = value.split("-").map(Number);
        return new Date(Date.UTC(y, m - 1 + step, 1)).toISOString().slice(0, 7);
    }

    function select(date) {
        $("cal-grid").querySelectorAll("button").forEach(b => b.setAttribute("aria-pressed", String(b.dataset.date === date)));
        const day = data.days[date], visit = data.streak_days[date];
        const box = $("cal-detail");
        box.replaceChildren(node("h3", longDate(date)));
        if (visit) box.append(node("p", `Jour ${visit.j} de la série${visit.tree ? ", arbre gratuit gagné" : ""}`));
        if (date === data.streak?.target) box.append(node("p", "Arbre gratuit à gagner ce jour-là si vous revenez chaque jour."));
        if (date > data.today) return;
        if (!day) return box.append(node("p", "Aucun suivi ce jour-là."));
        box.append(node("p", `🙂 ${day.average}/5 en moyenne   🪙 ${day.coins} pièces`));
        for (const e of day.entries) {
            const parts = [`🙂 Humeur ${e.humeur}/5`];
            if (e.heures_sommeil !== null) parts.push(`🌙 Sommeil ${e.heures_sommeil} h`);
            if (e.eau_verres !== null) parts.push(`💧 Eau ${e.eau_verres} verres`);
            box.append(node("p", parts.join(", ")));
            if (e.note) box.append(node("p", e.note));
        }
    }

    async function load(wanted, pick) {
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
        $("cal-next").disabled = month >= data.max_month;
        progress();
        const grid = $("cal-grid");
        grid.replaceChildren(...["Lu", "Ma", "Me", "Je", "Ve", "Sa", "Di"].map(d => node("strong", d)));
        for (let i = (new Date(y, m - 1, 1).getDay() + 6) % 7; i > 0; i--) grid.append(node("span"));
        for (let d = 1; d <= new Date(y, m, 0).getDate(); d++) {
            const date = `${month}-${String(d).padStart(2, "0")}`;
            const day = data.days[date];
            const button = node("button", d);
            button.type = "button";
            button.dataset.date = date;
            const visit = data.streak_days[date];
            const target = date === data.streak?.target;
            button.disabled = date > data.today && !target;
            button.className = day ? day.level : "";
            const meta = [day ? MARK[day.level][0] : "", visit ? `J${visit.j}` : ""].join(" ").trim();
            if (meta) button.append(node("small", meta));
            const label = [longDate(date), day ? `humeur ${MARK[day.level][1]}` : date > data.today ? "" : "pas de suivi"];
            if (visit) label.push(`jour ${visit.j} de la série`);
            if (target || visit?.tree) {
                button.classList.add(target ? "tree-next" : "tree-won");
                button.insertAdjacentHTML("beforeend", TREE);
                label.push(target ? "Arbre gratuit" : "Arbre gratuit gagné");
                button.title = label.filter(Boolean).join(", ");
            }
            button.setAttribute("aria-label", label.filter(Boolean).join(", "));
            button.addEventListener("click", () => select(date));
            grid.append(button);
        }
        const inMonth = d => d?.startsWith(month);
        select(pick || (inMonth(data.today) ? data.today : inMonth(data.streak?.target) ? data.streak.target : `${month}-01`));
    }

    // server month is printed by PHP in the report form
    const current = document.querySelector('input[name="month"]').value;
    $("cal-prev").addEventListener("click", () => load(shift(month || current, -1)));
    $("cal-next").addEventListener("click", () => load(shift(month || current, 1)));
    $("cal-tree-legend").addEventListener("click", () => load(data.streak.target.slice(0, 7), data.streak.target));
    load(current);
})();
