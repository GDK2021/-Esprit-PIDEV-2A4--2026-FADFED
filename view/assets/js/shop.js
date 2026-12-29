(function () {
    "use strict";
    const $ = id => document.getElementById(id);
    const node = (tag, text, cls) => { const n = document.createElement(tag); n.textContent = text ?? ""; if (cls) n.className = cls; return n; };
    let busy = false;

    async function call(action, fields) {
        const options = { credentials: "same-origin" };
        if (fields) {
            options.method = "POST";
            options.body = new URLSearchParams({ csrf_token: $("shop-csrf").value, ...fields });
        }
        const response = await fetch(`../../control/shopControl.php?action=${action}`, options);
        const json = await response.json();
        if (!response.ok || !json.success) throw new Error(json.message || "Une erreur est survenue.");
        return json;
    }

    async function act(action, fields) {
        if (busy) return;
        busy = true;
        try {
            const result = await call(action, fields);
            render(result);
            Ui.toast(result.message, { type: "success" });
        } catch (error) {
            Ui.toast(error.message, { type: "error" });
        } finally {
            busy = false;
        }
    }

    const requestId = () => Array.from(crypto.getRandomValues(new Uint8Array(16)), b => b.toString(16).padStart(2, "0")).join("");

    function card(title, info, label, onClick, disabled, icon = "🗺️") {
        const box = node("article", null, "garden-card wb-stat");
        const button = node("button", label, "garden-button");
        button.type = "button";
        button.disabled = !!disabled;
        button.addEventListener("click", onClick);
        const parts = [].concat(info).map(([text, cls]) => node("p", text, cls));
        box.append(node("span", icon, "shop-preview"), node("h3", title), ...parts, button);
        return box;
    }

    function render(data) {
        $("shop-balance").textContent = data.balance;
        const trees = [], maps = [];
        for (const item of data.items) {
            const missing = item.prix - data.balance;
            const price = `${item.prix} pièces` + (missing > 0 ? `, encore ${missing}` : "");
            const buy = async event => {
                const ok = await Ui.confirm(`Acheter « ${item.nom} » pour ${item.prix} pièces ?`, { anchor: event.target, confirmLabel: "Acheter" });
                if (ok) act("shop_buy", { id_item: item.id_item, prix: item.prix, request_id: requestId() });
            };
            const cantBuy = missing > 0 || !item.actif;
            if (item.kind === "arbre") {
                trees.push(card(item.nom, [[`🪙 ${price}`, "shop-price"], [`En réserve : ${item.quantite}`, "shop-stock"]], !item.actif ? "🔒 Indisponible" : missing > 0 ? "🔒 Pas assez de pièces" : "Acheter", buy, cantBuy, item.icone));
                continue;
            }
            const owned = item.quantite > 0 || item.id_map === data.default_map;
            const current = item.id_map === data.current_map;
            maps.push(card(item.nom, [[owned ? "Débloqué" : `🪙 ${price}`, "shop-price"], [`${item.lignes} × ${item.colonnes} cases`, "shop-meta"]],
                current ? "Terrain actuel" : owned ? "Utiliser" : cantBuy ? "🔒 " + (missing > 0 ? "Pas assez de pièces" : "Indisponible") : "Acheter",
                owned ? () => act("map_select", { id_map: item.id_map }) : buy,
                current || (!owned && cantBuy)));
        }
        if (data.current_map !== data.default_map) {
            maps.unshift(card("Terrain d’origine", [["Gratuit", "shop-price"]], "Utiliser", () => act("map_select", { id_map: data.default_map })));
        }
        $("shop-trees").replaceChildren(...trees);
        $("shop-maps").replaceChildren(...maps);
    }

    call("shop_state").then(render).catch(error => Ui.toast(error.message, { type: "error" }));
})();
