(function () {
    "use strict";
    async function call(action, fields) {
        const options = { credentials: "same-origin" };
        if (fields) {
            options.method = "POST";
            options.body = new URLSearchParams({ ...fields, csrf_token: document.body.dataset.csrf });
        }
        const response = await fetch(`../../control/adminShopControl.php?action=${action}`, options);
        const json = await response.json();
        if (!response.ok || !json.success) throw new Error(json.message || "Une erreur est survenue.");
        return json;
    }
    const fail = error => Ui.toast(error.message, { type: "error" });
    const save = (action, fields) => call(action, fields).then(r => Ui.toast(r.message, { type: "success" })).catch(fail);
    const form = document.getElementById("form-rewards");

    function row(item) {
        const line = el("article", "shop-admin-card");
        const price = el("input");
        Object.assign(price, { type: "number", min: 1, max: 100000, value: item.prix ?? 150 });
        price.setAttribute("aria-label", `Prix de ${item.nom}`);
        const sold = el("input");
        Object.assign(sold, { type: "checkbox", checked: Number(item.actif) === 1 });
        const label = el("label");
        label.append(sold, " en vente ");
        const button = el("button", "btn-small", "Enregistrer");
        button.type = "button";
        button.addEventListener("click", () => save("item_save",
            { kind: item.kind, ref: item.ref, prix: price.value, actif: sold.checked ? 1 : 0 }));
        const field = el("label", "", "Prix (pièces)");
        field.append(price);
        line.append(el("small", "", item.kind === "map" ? "Terrain" : "Arbre"), el("strong", "", item.nom), field, label, button);
        return line;
    }

    call("state").then(data => {
        document.getElementById("shop-items").replaceChildren(...data.items.map(row));
        for (const [name, value] of Object.entries(data.rewards)) form.elements[name].value = value;
    }).catch(fail);
    form.addEventListener("submit", event => {
        event.preventDefault();
        save("rewards_save", Object.fromEntries(new FormData(form)));
    });
})();
