/**
 * Barre de progression quotidienne : étape 1 (suivi perso) → étape 2 (planter l'arbre du jour).
 * Daily.render(container, daily, { page: "garden" | "suivi" })
 * `daily` vient du serveur (gardenDailyStatus) : le navigateur n'invente jamais l'état.
 */
(function () {
    "use strict";

    function el(tag, className, text) {
        const node = document.createElement(tag);
        if (className) node.className = className;
        if (text !== undefined) node.textContent = text;
        return node;
    }

    function step(number, title, state, caption) {
        const li = el("li", "daily-step is-" + state);
        const dot = el("span", "daily-dot", state === "done" ? "✓" : state === "locked" ? "🔒" : String(number));
        dot.setAttribute("aria-hidden", "true");
        const text = el("span", "daily-step-text");
        text.append(el("strong", "", title), el("small", "", caption));
        li.append(dot, text);
        return li;
    }

    function render(container, daily, options) {
        const page = (options && options.page) || "garden";
        const reason = daily.reason;
        const planted = daily.planted_today >= daily.limit;
        const suiviDone = daily.suivi.complete || planted;

        const s1State = suiviDone ? "done" : "active";
        const s1Caption = suiviDone ? "Complété"
            : reason === "suivi_incomplete" ? "Incomplet : sommeil et eau à ajouter" : "À remplir aujourd’hui";
        const s2State = planted ? "done" : daily.can_plant ? "active" : "locked";
        const s2Caption = planted ? "Arbre planté" : daily.can_plant ? "Disponible" : "Verrouillé";
        const progress = planted ? 2 : suiviDone ? 1 : 0;

        container.replaceChildren();
        container.dataset.reason = reason;

        const steps = el("ol", "daily-steps");
        const bar = el("li", "daily-bar");
        bar.setAttribute("role", "progressbar");
        bar.setAttribute("aria-valuemin", "0");
        bar.setAttribute("aria-valuemax", "2");
        bar.setAttribute("aria-valuenow", String(progress));
        bar.setAttribute("aria-label", "Progression du jour");
        const fill = el("span");
        fill.style.width = progress * 50 + "%";
        bar.append(fill);
        steps.append(step(1, "Suivi perso", s1State, s1Caption), bar, step(2, "Planter l’arbre du jour", s2State, s2Caption));

        const status = el("div", "daily-status");
        status.append(
            el("span", "daily-chip " + (suiviDone ? "ok" : reason === "suivi_incomplete" ? "warn" : "todo"),
                suiviDone ? "Suivi complété" : reason === "suivi_incomplete" ? "Suivi incomplet" : "Suivi à remplir"),
            el("span", "daily-chip " + (planted ? "ok" : daily.can_plant ? "go" : "todo"),
                planted ? `${daily.planted_today}/${daily.limit} arbre planté aujourd’hui`
                    : daily.can_plant ? "1 arbre disponible à planter" : `${daily.planted_today}/${daily.limit} arbre planté aujourd’hui`)
        );

        const actions = el("div", "daily-actions");
        if (!suiviDone) {
            if (page === "garden") {
                const link = el("a", "garden-button", reason === "suivi_incomplete" ? "Compléter mon suivi →" : "Remplir mon suivi du jour →");
                link.href = "suivi.php";
                actions.append(link);
            }
        } else if (!planted && page === "suivi") {
            const link = el("a", "garden-button", "Planter mon arbre →");
            link.href = "garden.php";
            actions.append(link);
        }

        const lead = el("p", "daily-lead",
            planted ? "Belle journée de soin ! Votre prochain arbre sera disponible demain."
                : daily.can_plant ? "Votre suivi est validé : choisissez un emplacement pour planter l’arbre du jour."
                    : daily.message || "");
        container.append(steps, status, lead);
        if (actions.childElementCount) container.append(actions);
    }

    window.Daily = { render };
})();
