const statusMessage = document.getElementById("pharmacy-status");
const workspace = document.getElementById("stock-workspace");
const stockRows = document.getElementById("stock-rows");
const stockEmpty = document.getElementById("stock-empty");
const stockMessage = document.getElementById("stock-message");
const expirationAlert = document.getElementById("expiration-alert");
const addForm = document.getElementById("stock-add-form");
const addDialog = document.getElementById("stock-add-dialog");
const addToggle = document.getElementById("stock-add-toggle");
const addClose = document.getElementById("stock-add-close");
const formSelect = document.getElementById("stock-forme-select");
const customFormInput = document.getElementById("stock-forme-custom");
const expirationInput = addForm.elements.date_peremption;
let fieldErrorSequence = 0;

function localDateString() {
    const now = new Date();
    const month = String(now.getMonth() + 1).padStart(2, "0");
    const day = String(now.getDate()).padStart(2, "0");
    return `${now.getFullYear()}-${month}-${day}`;
}

expirationInput.min = localDateString();

addToggle.addEventListener("click", () => {
    addDialog.showModal();
});
addClose.addEventListener("click", () => addDialog.close());
addDialog.addEventListener("click", event => {
    if (event.target === addDialog) addDialog.close();
});

function isCustomFormSelected() {
    return formSelect.selectedOptions[0]?.dataset.customForm === "true";
}

function updateFormChoice(clearCustomValue = false) {
    const customSelected = isCustomFormSelected();
    customFormInput.hidden = !customSelected;
    if (customSelected) {
        if (clearCustomValue) customFormInput.value = "";
    } else {
        customFormInput.value = formSelect.value;
        setFieldError(customFormInput, "");
    }
}

function setFieldError(field, message) {
    let error = field.nextElementSibling;
    if (!error || !error.classList.contains("field-error")) {
        error = document.createElement("small");
        error.id = `stock-field-error-${++fieldErrorSequence}`;
        error.className = "field-error";
        error.setAttribute("aria-live", "polite");
        field.insertAdjacentElement("afterend", error);
    }
    error.textContent = message;
    error.hidden = message === "";
    if (message) {
        field.setAttribute("aria-invalid", "true");
        field.setAttribute("aria-describedby", error.id);
    } else {
        field.removeAttribute("aria-invalid");
        field.removeAttribute("aria-describedby");
    }
}

function watchField(field, validator) {
    const validate = () => validator(field);
    field.addEventListener("blur", validate);
    field.addEventListener("input", () => {
        if (field.hasAttribute("aria-invalid")) validate();
    });
    field.addEventListener("change", validate);
}

function validateText(field, label, maxLength) {
    const value = field.value.trim();
    const message = value === ""
        ? `${label} est obligatoire.`
        : value.length > maxLength
            ? `${label} ne peut pas dépasser ${maxLength} caractères.`
            : "";
    setFieldError(field, message);
    return message === "";
}

function validateNumber(field, minimum, maximum, label) {
    const value = field.value.trim();
    const number = Number(value);
    const message = value === "" || !Number.isInteger(number)
        ? `Saisissez ${label} sous forme de nombre entier.`
        : number < minimum || number > maximum
            ? `${label} doit être compris entre ${minimum} et ${maximum}.`
            : "";
    setFieldError(field, message);
    return message === "";
}

function validateDate(field, isMandatory) {
    const value = field.value;
    const message = isMandatory && value === ""
        ? "La date de péremption est obligatoire."
        : value !== "" && value < localDateString()
            ? "La date de péremption ne peut pas être passée."
            : "";
    setFieldError(field, message);
    return message === "";
}

function validateFields(validations) {
    let firstInvalidField = null;
    for (const [field, validator] of validations) {
        if (!validator(field) && firstInvalidField === null) firstInvalidField = field;
    }
    if (firstInvalidField) firstInvalidField.focus();
    return firstInvalidField === null;
}

const addNameInput = addForm.elements.nom;
const addQuantityInput = addForm.elements.quantite;
const addCustomFormValidator = field => {
    if (!isCustomFormSelected()) {
        setFieldError(field, "");
        return true;
    }
    return validateText(field, "La forme", 60);
};
watchField(addNameInput, field => validateText(field, "Le nom du médicament", 120));
watchField(expirationInput, field => validateDate(field, true));
watchField(addQuantityInput, field => validateNumber(field, 1, 1000000, "La quantité"));
watchField(customFormInput, addCustomFormValidator);

function addCell(row, value, className = "") {
    const cell = document.createElement("td");
    cell.textContent = value;
    if (className) cell.className = className;
    row.appendChild(cell);
    return cell;
}

function expiryDescription(arrival) {
    if (arrival.date_peremption === null) return "Date inconnue";
    const days = Number(arrival.jours_avant_peremption);
    if (days < 0) return `Périmé depuis ${Math.abs(days)} jour(s)`;
    if (days === 0) return "Périme aujourd’hui";
    return `${days} jour(s)`;
}

function renderArrivalDetails(medicine) {
    const detailRow = document.createElement("tr");
    detailRow.id = `stock-details-${medicine.id_medicament}`;
    detailRow.className = "stock-details-row";
    detailRow.hidden = true;
    const detailCell = document.createElement("td");
    detailCell.colSpan = 6;

    const heading = document.createElement("h3");
    heading.textContent = `Arrivages — ${medicine.nom}${medicine.dosage ? ` (${medicine.dosage})` : ""}`;
    detailCell.appendChild(heading);

    const tableWrap = document.createElement("div");
    tableWrap.className = "pharmacy-table-wrap";
    const table = document.createElement("table");
    table.className = "pharmacy-table stock-arrivals-table";
    const thead = document.createElement("thead");
    const headingRow = document.createElement("tr");
    for (const title of [
        "Médicament",
        "Date de péremption",
        "Jours avant péremption",
        "Quantité de l’arrivage",
        "Reclassification"
    ]) {
        const cell = document.createElement("th");
        cell.textContent = title;
        headingRow.appendChild(cell);
    }
    thead.appendChild(headingRow);
    const tbody = document.createElement("tbody");

    for (const arrival of medicine.arrivages) {
        const row = document.createElement("tr");
        addCell(row, medicine.nom);
        const dateCell = addCell(row, arrival.date_peremption || "À renseigner");
        const days = arrival.jours_avant_peremption;
        const daysCell = addCell(row, expiryDescription(arrival));
        if (arrival.date_peremption !== null && Number(days) < 0) {
            daysCell.className = "stock-expiry-status expired";
        } else if (arrival.date_peremption !== null && Number(days) <= 30) {
            daysCell.className = "stock-expiry-status approaching";
        } else if (arrival.date_peremption === null) {
            dateCell.className = "stock-expiry-status unknown";
        }
        addCell(row, arrival.quantite);

        const actionCell = addCell(row, "");
        if (arrival.date_peremption === null && Number(arrival.quantite) > 0) {
            const form = document.createElement("form");
            form.className = "stock-reclassify-form";
            const id = document.createElement("input");
            id.type = "hidden";
            id.name = "id_arrivage";
            id.value = arrival.id_arrivage;
            const csrf = document.createElement("input");
            csrf.type = "hidden";
            csrf.name = "csrf_token";
            csrf.value = addForm.elements.csrf_token.value;
            const quantityLabel = document.createElement("label");
            quantityLabel.textContent = "Quantité à reclasser";
            const quantity = document.createElement("input");
            quantity.type = "number";
            quantity.name = "quantite";
            quantity.min = "1";
            quantity.max = String(arrival.quantite);
            quantity.value = String(arrival.quantite);
            quantityLabel.appendChild(quantity);
            const expiryLabel = document.createElement("label");
            expiryLabel.textContent = "Date";
            const expiry = document.createElement("input");
            expiry.type = "date";
            expiry.name = "date_peremption";
            expiry.min = localDateString();
            expiryLabel.appendChild(expiry);
            form.noValidate = true;
            watchField(quantity, field => validateNumber(field, 1, Number(field.max), "La quantité"));
            watchField(expiry, field => validateDate(field, true));
            const button = document.createElement("button");
            button.type = "submit";
            button.className = "pharmacy-button small";
            button.textContent = "Attribuer la date";
            form.append(id, csrf, quantityLabel, expiryLabel, button);
            form.addEventListener("submit", event => reclassifyArrival(event, form));
            actionCell.appendChild(form);
        } else if (arrival.date_peremption === null) {
            actionCell.textContent = "Stock reclassé";
        } else {
            actionCell.textContent = "—";
        }
        tbody.appendChild(row);
    }

    table.append(thead, tbody);
    tableWrap.appendChild(table);
    detailCell.appendChild(tableWrap);
    if (medicine.arrivages.length === 0) {
        const empty = document.createElement("p");
        empty.className = "pharmacy-empty";
        empty.textContent = "Aucun arrivage enregistré.";
        detailCell.appendChild(empty);
    }
    detailRow.appendChild(detailCell);
    return detailRow;
}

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
    const previousForm = formSelect.value;
    const previouslyCustom = isCustomFormSelected();
    formSelect.replaceChildren();

    const placeholder = document.createElement("option");
    placeholder.value = "";
    placeholder.textContent = "Choisir une forme (facultatif)";
    formSelect.appendChild(placeholder);

    for (const form of data.formes) {
        const option = document.createElement("option");
        option.value = form;
        option.textContent = form;
        formSelect.appendChild(option);
    }

    const customOption = document.createElement("option");
    customOption.value = "__custom_form__";
    customOption.dataset.customForm = "true";
    customOption.textContent = "Autre forme…";
    formSelect.appendChild(customOption);

    if (previouslyCustom) {
        customOption.selected = true;
    } else if (data.formes.includes(previousForm)) {
        formSelect.value = previousForm;
    }
    updateFormChoice();

    stockRows.replaceChildren();
    const expiringArrivals = [];
    const expiredArrivals = [];
    let unknownQuantity = 0;
    for (const medicine of data.stock) {
        const row = document.createElement("tr");
        const label = `${medicine.nom}${medicine.dosage ? ` — ${medicine.dosage}` : ""}`;
        const nameCell = addCell(row, "");
        const name = document.createElement("strong");
        name.textContent = medicine.nom;
        const detailsButton = document.createElement("button");
        detailsButton.type = "button";
        detailsButton.className = "stock-details-toggle";
        detailsButton.setAttribute("aria-controls", `stock-details-${medicine.id_medicament}`);
        detailsButton.setAttribute("aria-expanded", "false");
        detailsButton.setAttribute("aria-label", `Afficher les arrivages de ${label}`);
        const arrow = document.createElement("span");
        arrow.className = "stock-details-arrow";
        arrow.setAttribute("aria-hidden", "true");
        arrow.textContent = "⌄";
        const detailsText = document.createElement("span");
        detailsText.textContent = "Détails";
        detailsButton.append(arrow, detailsText);
        nameCell.append(name, detailsButton);
        detailsButton.addEventListener("click", () => {
            const detailsRow = document.getElementById(`stock-details-${medicine.id_medicament}`);
            const expanded = detailsButton.getAttribute("aria-expanded") !== "true";
            detailsRow.hidden = !expanded;
            detailsButton.setAttribute("aria-expanded", String(expanded));
            detailsButton.setAttribute("aria-label", `${expanded ? "Masquer" : "Afficher"} les arrivages de ${label}`);
        });

        addCell(row, medicine.dosage || "—");
        addCell(row, medicine.forme || "—");
        const quantityCell = addCell(row, "");
        const total = document.createElement("strong");
        total.textContent = String(medicine.quantite);
        const available = document.createElement("small");
        available.textContent = `${medicine.quantite_disponible} disponible(s)`;
        quantityCell.append(total, available);
        if (Number(medicine.quantite_date_inconnue) > 0) {
            const unknown = document.createElement("small");
            unknown.textContent = `${medicine.quantite_date_inconnue} à reclasser`;
            quantityCell.appendChild(unknown);
            unknownQuantity += Number(medicine.quantite_date_inconnue);
        }
        if (Number(medicine.quantite_perimee) > 0) {
            const expired = document.createElement("small");
            expired.className = "stock-expiry-status expired";
            expired.textContent = `${medicine.quantite_perimee} périmé(s)`;
            quantityCell.appendChild(expired);
        }
        addCell(row, medicine.derniere_maj);

        const actionCell = document.createElement("td");
        const form = document.createElement("form");
        form.className = "stock-update-form";
        const quantity = document.createElement("input");
        quantity.type = "number";
        quantity.name = "quantite";
        quantity.min = "0";
        quantity.max = String(medicine.quantite);
        quantity.value = medicine.quantite;
        quantity.setAttribute("aria-label", `Nouvelle quantité de ${label}`);
        form.noValidate = true;
        watchField(quantity, field => validateNumber(field, 0, Number(field.max), "La quantité"));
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

        const detailsRow = renderArrivalDetails(medicine);
        stockRows.appendChild(detailsRow);
        for (const arrival of medicine.arrivages) {
            if (Number(arrival.quantite) === 0 || arrival.jours_avant_peremption === null) continue;
            if (Number(arrival.jours_avant_peremption) < 0) expiredArrivals.push(arrival);
            else if (Number(arrival.jours_avant_peremption) <= 30) expiringArrivals.push(arrival);
        }
    }
    stockEmpty.hidden = data.stock.length > 0;

    const alerts = [];
    if (expiredArrivals.length > 0) {
        alerts.push(`${expiredArrivals.length} arrivage(s) périmé(s)`);
    }
    if (expiringArrivals.length > 0) {
        alerts.push(`${expiringArrivals.length} arrivage(s) périment dans les 30 jours`);
    }
    if (unknownQuantity > 0) {
        alerts.push(`${unknownQuantity} unité(s) à date inconnue, indisponibles avant reclassification`);
    }
    expirationAlert.textContent = alerts.length > 0 ? `Alerte stock : ${alerts.join(" ; ")}.` : "";
    expirationAlert.hidden = alerts.length === 0;
}

formSelect.addEventListener("change", () => updateFormChoice(true));
addForm.addEventListener("reset", () => {
    customFormInput.hidden = true;
    for (const field of [addNameInput, expirationInput, addQuantityInput, customFormInput]) {
        setFieldError(field, "");
    }
});

async function updateStock(event, form) {
    event.preventDefault();
    const quantity = form.elements.quantite;
    if (!validateFields([[quantity, field => validateNumber(field, 0, Number(field.max), "La quantité")]])) return;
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

async function reclassifyArrival(event, form) {
    event.preventDefault();
    const quantity = form.elements.quantite;
    const expiry = form.elements.date_peremption;
    if (!validateFields([
        [quantity, field => validateNumber(field, 1, Number(field.max), "La quantité")],
        [expiry, field => validateDate(field, true)]
    ])) return;
    const button = form.querySelector("button");
    button.disabled = true;
    try {
        const data = await requestJson("../../control/pharmacyControl.php?action=stock-reclassify", {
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
    const validations = [
        [addNameInput, field => validateText(field, "Le nom du médicament", 120)],
        [expirationInput, field => validateDate(field, true)],
        [addQuantityInput, field => validateNumber(field, 1, 1000000, "La quantité")]
    ];
    if (isCustomFormSelected()) validations.push([customFormInput, addCustomFormValidator]);
    if (!validateFields(validations)) return;
    const button = addForm.querySelector("button[type=submit]");
    button.disabled = true;
    showStockMessage("");
    try {
        const data = await requestJson("../../control/pharmacyControl.php?action=stock-add", {
            method: "POST",
            body: new FormData(addForm)
        });
        addForm.reset();
        addDialog.close();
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
