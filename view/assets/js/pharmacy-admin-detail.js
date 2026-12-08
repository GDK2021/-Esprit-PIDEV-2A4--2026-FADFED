const detailMessage = document.getElementById("pharmacy-detail-message");
const pharmacyDetail = document.getElementById("pharmacy-detail");
const actionMessage = document.getElementById("pharmacy-action-message");
const sidebarToggle = document.getElementById("btn-sidebar-toggle");
const csrfToken = document.querySelector('meta[name="csrf-token"]').content;
const pharmacyId = new URLSearchParams(window.location.search).get("id_pharmacie");
let fieldErrorSequence = 0;

sidebarToggle.addEventListener("click", () => {
    const collapsed = document.body.classList.toggle("sidebar-collapsed");
    const label = collapsed ? "Agrandir le menu" : "Réduire le menu";
    sidebarToggle.setAttribute("aria-expanded", String(!collapsed));
    sidebarToggle.setAttribute("aria-label", label);
    sidebarToggle.title = label;
    sidebarToggle.querySelector(".sidebar-toggle-label").textContent = label;
    sidebarToggle.querySelector(".sidebar-toggle-icon").textContent = collapsed ? "›" : "‹";
});

function displayDate(value) {
    const date = new Date(String(value ?? "").replace(" ", "T"));
    return Number.isNaN(date.getTime())
        ? String(value ?? "")
        : new Intl.DateTimeFormat("fr-FR", { dateStyle: "medium", timeStyle: "short" }).format(date);
}

function setText(id, value) {
    document.getElementById(id).textContent = String(value ?? "");
}

function addCell(row, value, className = "") {
    const cell = document.createElement("td");
    cell.textContent = value;
    if (className) cell.className = className;
    row.appendChild(cell);
    return cell;
}

function createButton(text, className = "pharmacy-button small") {
    const button = document.createElement("button");
    button.type = "submit";
    button.className = className;
    button.textContent = text;
    return button;
}

function createInput(type, name, value, min = null, max = null) {
    const input = document.createElement("input");
    input.type = type;
    input.name = name;
    input.value = String(value ?? "");
    if (min !== null) input.min = String(min);
    if (max !== null) input.max = String(max);
    return input;
}

function setFieldError(field, message) {
    let error = field.nextElementSibling;
    if (!error || !error.classList.contains("field-error")) {
        error = document.createElement("small");
        error.id = `admin-field-error-${++fieldErrorSequence}`;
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

function validateQuantity(field, minimum, maximum) {
    const value = field.value.trim();
    const quantity = Number(value);
    const message = value === "" || !Number.isInteger(quantity)
        ? "Saisissez une quantité entière."
        : quantity < minimum || quantity > maximum
            ? `La quantité doit être comprise entre ${minimum} et ${maximum}.`
            : "";
    setFieldError(field, message);
    return message === "";
}

function validateAdminForm(form) {
    const quantity = form.elements.quantite;
    if (!validateQuantity(quantity, Number(quantity.min), Number(quantity.max))) {
        quantity.focus();
        return false;
    }
    const expiry = form.elements.date_peremption;
    if (expiry && expiry.dataset.mustStaySet === "true" && expiry.value === "") {
        setFieldError(expiry, "La date de péremption est obligatoire.");
        expiry.focus();
        return false;
    }
    if (expiry) setFieldError(expiry, "");
    return true;
}

function watchQuantity(field) {
    const validate = () => validateQuantity(field, Number(field.min), Number(field.max));
    field.addEventListener("blur", validate);
    field.addEventListener("input", () => {
        if (field.hasAttribute("aria-invalid")) validate();
    });
    field.addEventListener("change", validate);
}

function renderStock(stock, currentPharmacyId) {
    const rows = document.getElementById("stock-rows");
    rows.replaceChildren();
    for (const medicine of stock) {
        const row = document.createElement("tr");
        const nameCell = addCell(row, "");
        const name = document.createElement("strong");
        name.textContent = medicine.nom;
        const toggle = document.createElement("button");
        toggle.type = "button";
        toggle.className = "stock-details-toggle";
        toggle.textContent = "Arrivages";
        toggle.setAttribute("aria-expanded", "false");
        const detailsId = `admin-arrivals-${medicine.id_medicament}`;
        toggle.setAttribute("aria-controls", detailsId);
        nameCell.append(name, toggle);
        addCell(row, medicine.dosage || "—");
        addCell(row, medicine.forme || "—");
        addCell(row, medicine.quantite);
        addCell(row, displayDate(medicine.derniere_maj));
        rows.appendChild(row);

        const detailRow = document.createElement("tr");
        detailRow.id = detailsId;
        detailRow.className = "stock-details-row";
        detailRow.hidden = true;
        const detailCell = addCell(detailRow, "");
        detailCell.colSpan = 5;
        const arrivalTable = document.createElement("table");
        arrivalTable.className = "pharmacy-approval-table admin-arrivals-table";
        const thead = document.createElement("thead");
        const heading = document.createElement("tr");
        for (const title of ["Date de péremption", "Jours avant péremption", "Quantité disponible", "Actions"]) {
            const cell = document.createElement("th");
            cell.textContent = title;
            heading.appendChild(cell);
        }
        thead.appendChild(heading);
        const tbody = document.createElement("tbody");
        for (const arrival of medicine.arrivages) {
            const arrivalRow = document.createElement("tr");
            addCell(arrivalRow, arrival.date_peremption || "Date inconnue");
            const days = arrival.jours_avant_peremption;
            const expiryText = days === null
                ? "À reclasser"
                : Number(days) < 0
                    ? `Périmé depuis ${Math.abs(Number(days))} jour(s)`
                    : Number(days) === 0
                        ? "Périme aujourd’hui"
                        : `${days} jour(s)`;
            addCell(arrivalRow, expiryText);
            addCell(arrivalRow, arrival.quantite);
            const actions = addCell(arrivalRow, "");
            const form = document.createElement("form");
            form.className = "admin-arrival-form";
            form.dataset.arrivalId = arrival.id_arrivage;
            form.dataset.pharmacyId = currentPharmacyId;
            const quantityLabel = document.createElement("label");
            quantityLabel.textContent = "Quantité";
            const quantity = createInput("number", "quantite", arrival.quantite, 0, 1000000);
            quantityLabel.appendChild(quantity);
            watchQuantity(quantity);
            const dateLabel = document.createElement("label");
            dateLabel.textContent = "Péremption";
            const expiryDate = createInput("date", "date_peremption", arrival.date_peremption);
            expiryDate.dataset.mustStaySet = String(arrival.date_peremption !== null);
            dateLabel.appendChild(expiryDate);
            form.noValidate = true;
            form.append(quantityLabel, dateLabel, createButton("Enregistrer"));
            const deleteButton = document.createElement("button");
            deleteButton.type = "button";
            deleteButton.className = "pharmacy-button small danger";
            deleteButton.textContent = "Supprimer";
            deleteButton.dataset.deleteArrival = arrival.id_arrivage;
            deleteButton.dataset.pharmacyId = currentPharmacyId;
            form.appendChild(deleteButton);
            actions.appendChild(form);
            tbody.appendChild(arrivalRow);
        }
        if (medicine.arrivages.length === 0) {
            const emptyRow = document.createElement("tr");
            addCell(emptyRow, "Aucun arrivage enregistré.", "admin-arrivals-empty").colSpan = 4;
            tbody.appendChild(emptyRow);
        }
        arrivalTable.append(thead, tbody);
        detailCell.appendChild(arrivalTable);
        rows.appendChild(detailRow);

        toggle.addEventListener("click", () => {
            detailRow.hidden = !detailRow.hidden;
            toggle.setAttribute("aria-expanded", String(!detailRow.hidden));
        });
    }
    document.getElementById("stock-empty").hidden = stock.length > 0;
}

function renderReservations(reservations, currentPharmacyId) {
    const active = reservations.filter(reservation =>
        ["reserved", "accepted"].includes(reservation.statut_retrait)
    );
    const pending = reservations.filter(reservation => reservation.statut_retrait === "expired_pending");
    const processed = reservations.filter(reservation =>
        ["refused", "collected", "not_collected"].includes(reservation.statut_retrait)
    );

    for (const [items, tbodyId, emptyId, mode] of [
        [active, "active-reservation-rows", "active-reservations-empty", "active"],
        [pending, "pending-reservation-rows", "pending-reservations-empty", "pending"],
        [processed, "processed-reservation-rows", "processed-reservations-empty", "processed"]
    ]) {
        const groups = new Map();
        for (const item of items) {
            if (!groups.has(item.id_reservation)) {
                groups.set(item.id_reservation, { ...item, medicines: [] });
            }
            groups.get(item.id_reservation).medicines.push(item);
        }

        const tbody = document.getElementById(tbodyId);
        tbody.replaceChildren();
        for (const reservation of groups.values()) {
            const row = document.createElement("tr");
            addCell(row, `#${reservation.id_reservation}`);
            addCell(row, `${reservation.client_prenom} ${reservation.client_nom} (${reservation.client_email})`);
            const medicinesCell = addCell(row, "");
            const medicinesList = document.createElement("ul");
            medicinesList.className = "pharmacy-reservation-medicines";
            for (const medicine of reservation.medicines) {
                const item = document.createElement("li");
                const description = [medicine.medicament_nom, medicine.dosage, medicine.forme]
                    .filter(value => String(value ?? "").trim() !== "")
                    .join(" · ");
                const label = document.createElement("span");
                label.textContent = `${description} — quantité : `;
                item.appendChild(label);
                if (mode === "active") {
                    const form = document.createElement("form");
                    form.className = "admin-reservation-form";
                    form.dataset.reservationId = reservation.id_reservation;
                    form.dataset.pharmacyId = currentPharmacyId;
                    form.dataset.medicineId = medicine.id_medicament;
                    const quantity = createInput("number", "quantite", medicine.quantite, 1, 99);
                    quantity.setAttribute("aria-label", `Quantité réservée pour ${description}`);
                    form.noValidate = true;
                    watchQuantity(quantity);
                    form.append(quantity, createButton("Modifier"));
                    item.appendChild(form);
                } else {
                    label.textContent += medicine.quantite;
                }
                medicinesList.appendChild(item);
            }
            medicinesCell.appendChild(medicinesList);
            addCell(row, displayDate(reservation.date_creation));
            addCell(row, displayDate(reservation.expire_le));
            if (mode === "active") {
                addCell(row, reservation.statut_retrait === "accepted" ? "Acceptée" : "En attente");
            }
            if (mode === "processed") {
                const statusLabel = {
                    refused: "Refusée",
                    collected: "Récupérée",
                    not_collected: "Non récupérée"
                }[reservation.statut_retrait];
                addCell(row, statusLabel);
            }
            const actions = addCell(row, "");
            const actionGroup = document.createElement("div");
            actionGroup.className = "reservation-disposition-actions";
            if (mode === "pending") {
                for (const [disposition, label] of [
                    ["collected", "Récupérée"],
                    ["not_collected", "Non récupérée"]
                ]) {
                    const button = document.createElement("button");
                    button.type = "button";
                    button.className = "pharmacy-button small";
                    button.textContent = label;
                    button.dataset.reservationDisposition = disposition;
                    button.dataset.reservationId = reservation.id_reservation;
                    button.dataset.pharmacyId = currentPharmacyId;
                    actionGroup.appendChild(button);
                }
            }
            const deleteButton = document.createElement("button");
            deleteButton.type = "button";
            deleteButton.className = "pharmacy-button small danger";
            deleteButton.textContent = mode === "processed" ? "Supprimer l’historique" : "Supprimer";
            deleteButton.dataset.deleteReservation = reservation.id_reservation;
            deleteButton.dataset.reservationMode = mode;
            if (mode === "pending") {
                actionGroup.appendChild(deleteButton);
                actions.appendChild(actionGroup);
            } else {
                actions.appendChild(deleteButton);
            }
            tbody.appendChild(row);
        }
        document.getElementById(emptyId).hidden = groups.size > 0;
    }
}

async function requestAdminAction(action, values) {
    const response = await fetch(`../../control/pharmacyControl.php?action=${action}`, {
        method: "POST",
        credentials: "same-origin",
        headers: { "Content-Type": "application/x-www-form-urlencoded" },
        body: new URLSearchParams({ csrf_token: csrfToken, ...values })
    });
    let data;
    try {
        data = await response.json();
    } catch {
        throw new Error("Le serveur a renvoyé une réponse invalide.");
    }
    if (!response.ok || !data.success) {
        throw new Error(data.message || "La modification n’a pas abouti.");
    }
    return data;
}

async function submitAdminAction(action, values) {
    actionMessage.textContent = "";
    actionMessage.className = "msg";
    try {
        const data = await requestAdminAction(action, values);
        actionMessage.textContent = data.message;
        actionMessage.classList.add("ok");
        try {
            await loadPharmacy();
        } catch (error) {
            actionMessage.textContent += ` L’actualisation a échoué : ${error.message}`;
            actionMessage.classList.remove("ok");
            actionMessage.classList.add("ko");
        }
    } catch (error) {
        actionMessage.textContent = error.message;
        actionMessage.classList.add("ko");
    }
}

async function loadPharmacy() {
    if (!pharmacyId || !/^\d+$/.test(pharmacyId) || Number(pharmacyId) < 1) {
        throw new Error("Identifiant de pharmacie invalide.");
    }

    const response = await fetch(
        `../../control/pharmacyControl.php?action=admin-pharmacy&id_pharmacie=${encodeURIComponent(pharmacyId)}`,
        { credentials: "same-origin" }
    );
    let data;
    try {
        data = await response.json();
    } catch {
        throw new Error("Le serveur a renvoyé une réponse invalide.");
    }
    if (!response.ok || !data.success) {
        throw new Error(data.message || "Impossible de charger cette pharmacie.");
    }

    const pharmacy = data.pharmacie;
    document.title = `${pharmacy.nom} — FADFED`;
    setText("pharmacy-title", pharmacy.nom);
    setText("pharmacy-status", {
        pending: "En attente",
        approved: "Approuvée",
        rejected: "Refusée"
    }[pharmacy.statut] || pharmacy.statut);
    setText("pharmacy-address", pharmacy.adresse);
    setText("pharmacy-phone", pharmacy.telephone);
    setText("pharmacy-owner", `${pharmacy.pharmacien_prenom} ${pharmacy.pharmacien_nom}`);
    setText("pharmacy-email", pharmacy.pharmacien_email);
    setText("pharmacy-created", displayDate(pharmacy.date_creation));
    renderStock(data.stock, pharmacyId);
    renderReservations(data.reservations, pharmacyId);
    detailMessage.textContent = "";
    detailMessage.className = "msg";
    pharmacyDetail.hidden = false;
}

document.getElementById("active-reservation-rows").addEventListener("submit", event => {
    const form = event.target.closest(".admin-reservation-form");
    if (!form) return;
    event.preventDefault();
    if (!validateAdminForm(form)) return;
    submitAdminAction("admin-reservation-update", {
        id_reservation: form.dataset.reservationId,
        id_pharmacie: form.dataset.pharmacyId,
        id_medicament: form.dataset.medicineId,
        quantite: form.elements.quantite.value
    });
});

document.getElementById("stock-rows").addEventListener("submit", event => {
    const form = event.target.closest(".admin-arrival-form");
    if (!form) return;
    event.preventDefault();
    if (!validateAdminForm(form)) return;
    submitAdminAction("admin-stock-arrival-update", {
        id_arrivage: form.dataset.arrivalId,
        id_pharmacie: form.dataset.pharmacyId,
        quantite: form.elements.quantite.value,
        date_peremption: form.elements.date_peremption.value
    });
});

async function handleReservationDelete(event) {
    const button = event.target.closest("[data-delete-reservation]");
    if (!button) return;
    const message = button.dataset.reservationMode === "processed"
        ? "Supprimer définitivement cette réservation de l’historique ?"
        : "Supprimer cette réservation entière, y compris ses lignes dans les autres pharmacies ? Les quantités encore retenues seront restituées.";
    if (!await window.confirmAction(message, {
        title: "Supprimer la réservation",
        confirmLabel: "Supprimer",
        danger: true
    })) {
        return;
    }
    submitAdminAction("admin-reservation-delete", {
        id_reservation: button.dataset.deleteReservation
    });
}

document.getElementById("active-reservation-rows").addEventListener("click", handleReservationDelete);
document.getElementById("pending-reservation-rows").addEventListener("click", async event => {
    const dispositionButton = event.target.closest("[data-reservation-disposition]");
    if (dispositionButton) {
        const disposition = dispositionButton.dataset.reservationDisposition;
        const confirmation = disposition === "collected"
            ? "Confirmer que le client a récupéré les produits ? Le stock ne sera pas modifié."
            : "Confirmer que le client n’a pas récupéré les produits ? Les quantités seront restituées au stock de cette pharmacie.";
        if (!await window.confirmAction(confirmation, {
            title: "Confirmer la récupération",
            confirmLabel: "Confirmer"
        })) return;
        submitAdminAction("admin-reservation-disposition", {
            id_reservation: dispositionButton.dataset.reservationId,
            id_pharmacie: dispositionButton.dataset.pharmacyId,
            disposition
        });
        return;
    }
    handleReservationDelete(event);
});
document.getElementById("processed-reservation-rows").addEventListener("click", handleReservationDelete);

document.getElementById("stock-rows").addEventListener("click", async event => {
    const button = event.target.closest("[data-delete-arrival]");
    if (!button) return;
    if (!await window.confirmAction("Supprimer cet arrivage et retirer sa quantité disponible du stock ?", {
        title: "Supprimer l’arrivage",
        confirmLabel: "Supprimer",
        danger: true
    })) {
        return;
    }
    submitAdminAction("admin-stock-arrival-delete", {
        id_arrivage: button.dataset.deleteArrival,
        id_pharmacie: button.dataset.pharmacyId
    });
});

loadPharmacy().catch(error => {
    detailMessage.textContent = error.message;
    detailMessage.className = "msg ko";
});
