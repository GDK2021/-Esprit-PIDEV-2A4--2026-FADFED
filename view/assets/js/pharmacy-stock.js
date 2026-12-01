const statusMessage = document.getElementById("pharmacy-status");
const workspace = document.getElementById("stock-workspace");
const stockRows = document.getElementById("stock-rows");
const stockEmpty = document.getElementById("stock-empty");
const stockMessage = document.getElementById("stock-message");
const addForm = document.getElementById("stock-add-form");

async function requestJson(url, options = {}) {
    const response = await fetch(url, { credentials: "same-origin", ...options });
    let data;
    try {
        data = await response.json();
    } catch {
        throw new Error("Le serveur a renvoyé une réponse invalide.");
    }
    if (!response.ok || !data.success) {
        throw new Error(data.message || "La demande n’a pas abouti.");
    }
    return data;
}

function showStockMessage(message, success = false) {
    stockMessage.textContent = message;
    stockMessage.classList.toggle("success", success);
}

async function loadStock() {
    const data = await requestJson("../../control/pharmacyControl.php?action=stock");
    stockRows.replaceChildren();
    for (const medicine of data.stock) {
        const row = document.createElement("tr");
        const label = `${medicine.nom}${medicine.dosage ? ` — ${medicine.dosage}` : ""}`;
        for (const value of [
            medicine.nom,
            medicine.dosage || "—",
            medicine.forme || "—",
            medicine.quantite,
            medicine.derniere_maj
        ]) {
            const cell = document.createElement("td");
            cell.textContent = value;
            row.appendChild(cell);
        }

        const actionCell = document.createElement("td");
        const form = document.createElement("form");
        form.className = "stock-update-form";
        const quantity = document.createElement("input");
        quantity.type = "number";
        quantity.name = "quantite";
        quantity.min = "0";
        quantity.max = "1000000";
        quantity.value = medicine.quantite;
        quantity.required = true;
        quantity.setAttribute("aria-label", `Nouvelle quantité de ${label}`);
        const medicineId = document.createElement("input");
        medicineId.type = "hidden";
        medicineId.name = "id_medicament";
        medicineId.value = medicine.id_medicament;
        const csrf = document.createElement("input");
        csrf.type = "hidden";
        csrf.name = "csrf_token";
        csrf.value = addForm.elements.csrf_token.value;
        const button = document.createElement("button");
        button.type = "submit";
        button.className = "pharmacy-button small";
        button.textContent = "Enregistrer";
        form.append(medicineId, csrf, quantity, button);
        form.addEventListener("submit", event => updateStock(event, form));
        actionCell.appendChild(form);
        row.appendChild(actionCell);
        stockRows.appendChild(row);
    }
    stockEmpty.hidden = data.stock.length > 0;
}

async function updateStock(event, form) {
    event.preventDefault();
    const button = form.querySelector("button");
    button.disabled = true;
    try {
        const data = await requestJson("../../control/pharmacyControl.php?action=stock-update", {
            method: "POST",
            body: new FormData(form)
        });
        showStockMessage(data.message, true);
        await loadStock();
    } catch (error) {
        showStockMessage(error.message);
    } finally {
        button.disabled = false;
    }
}

addForm.addEventListener("submit", async event => {
    event.preventDefault();
    const button = addForm.querySelector("button[type=submit]");
    button.disabled = true;
    showStockMessage("");
    try {
        const data = await requestJson("../../control/pharmacyControl.php?action=stock-add", {
            method: "POST",
            body: new FormData(addForm)
        });
        addForm.reset();
        showStockMessage(data.message, true);
        await loadStock();
    } catch (error) {
        showStockMessage(error.message);
    } finally {
        button.disabled = false;
    }
});

requestJson("../../control/pharmacyControl.php?action=pharmacy")
    .then(({ pharmacie }) => {
        statusMessage.textContent = `Pharmacie : ${pharmacie.nom} — statut : ${pharmacie.statut}.`;
        if (pharmacie.statut === "approved") {
            workspace.hidden = false;
            return loadStock();
        }
        statusMessage.classList.add("approval-pending");
        statusMessage.textContent += pharmacie.statut === "pending"
            ? " Un administrateur doit approuver votre demande avant que vous puissiez gérer le stock."
            : " La demande doit être validée par un administrateur.";
    })
    .catch(error => {
        statusMessage.textContent = error.message;
        statusMessage.classList.add("error");
    });
