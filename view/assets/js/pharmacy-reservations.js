const statusMessage = document.getElementById("pharmacy-status");
const workspace = document.getElementById("reservation-workspace");
const csrfToken = document.getElementById("reservation-csrf-token").value;
const activeReservationRows = document.getElementById("active-reservation-rows");
const activeReservationEmpty = document.getElementById("active-reservation-empty");
const activeReservationMessage = document.getElementById("active-reservation-message");
const pickupRows = document.getElementById("pickup-reservation-rows");
const pickupEmpty = document.getElementById("pickup-empty");
const pickupMessage = document.getElementById("pickup-message");
const historyRows = document.getElementById("history-reservation-rows");
const historyEmpty = document.getElementById("history-reservation-empty");
const pendingReservationsToggle = document.getElementById("pending-reservations-toggle");
const pendingReservationsPanel = document.getElementById("pending-reservations-panel");
const pendingReservationCount = document.getElementById("pending-reservation-count");

function addCell(row, value) {
    const cell = document.createElement("td");
    cell.textContent = value;
    row.appendChild(cell);
    return cell;
}

function formatReservationDate(value) {
    const date = new Date(String(value ?? "").replace(" ", "T"));
    return Number.isNaN(date.getTime())
        ? String(value ?? "")
        : new Intl.DateTimeFormat("fr-FR", { dateStyle: "medium", timeStyle: "short" }).format(date);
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

function groupReservations(reservations) {
    const groups = new Map();
    for (const reservation of reservations) {
        if (!groups.has(reservation.id_reservation)) {
            groups.set(reservation.id_reservation, { ...reservation, medicines: [] });
        }
        groups.get(reservation.id_reservation).medicines.push(reservation);
    }
    return groups;
}

function renderMedicinesCell(row, reservation) {
    const cell = addCell(row, "");
    const medicineList = document.createElement("ul");
    medicineList.className = "pharmacy-reservation-medicines";
    for (const medicine of reservation.medicines) {
        const item = document.createElement("li");
        const description = [medicine.medicament_nom, medicine.dosage, medicine.forme]
            .filter(value => String(value ?? "").trim() !== "")
            .join(" · ");
        item.textContent = `${description} — quantité : ${medicine.quantite}`;
        medicineList.appendChild(item);
    }
    cell.appendChild(medicineList);
}

function renderActiveReservations(reservations) {
    const groups = groupReservations(reservations);
    activeReservationRows.replaceChildren();
    for (const reservation of groups.values()) {
        const row = document.createElement("tr");
        addCell(row, `#${reservation.id_reservation}`);
        addCell(row, `${reservation.client_prenom} ${reservation.client_nom}`);
        renderMedicinesCell(row, reservation);
        addCell(row, formatReservationDate(reservation.date_creation));
        addCell(row, formatReservationDate(reservation.expire_le));
        addCell(row, reservation.statut_pharmacie === "accepted" ? "Acceptée" : "En attente");
        const actions = addCell(row, "");
        const actionGroup = document.createElement("div");
        actionGroup.className = "pickup-disposition-actions";
        if (reservation.statut_pharmacie === "reserved") {
            for (const [status, label] of [["accepted", "Accepter"], ["refused", "Refuser"]]) {
                const button = document.createElement("button");
                button.type = "button";
                button.className = status === "refused"
                    ? "pharmacy-button small reject"
                    : "pharmacy-button small";
                button.textContent = label;
                button.dataset.activeReservationStatus = status;
                button.dataset.reservationId = reservation.id_reservation;
                actionGroup.appendChild(button);
            }
        } else {
            actionGroup.textContent = "—";
        }
        actions.appendChild(actionGroup);
        activeReservationRows.appendChild(row);
    }
    activeReservationEmpty.hidden = groups.size > 0;
}

function renderPickupReservations(reservations, pharmacyId) {
    const groups = groupReservations(reservations);
    pickupRows.replaceChildren();
    for (const reservation of groups.values()) {
        const row = document.createElement("tr");
        addCell(row, `#${reservation.id_reservation}`);
        addCell(row, `${reservation.client_prenom} ${reservation.client_nom}`);
        renderMedicinesCell(row, reservation);
        addCell(row, formatReservationDate(reservation.expire_le));
        const actions = addCell(row, "");
        const actionGroup = document.createElement("div");
        actionGroup.className = "pickup-disposition-actions";
        for (const [disposition, label] of [
            ["collected", "Récupérée"],
            ["not_collected", "Non récupérée"]
        ]) {
            const button = document.createElement("button");
            button.type = "button";
            button.className = "pharmacy-button small";
            button.textContent = label;
            button.dataset.pickupDisposition = disposition;
            button.dataset.reservationId = reservation.id_reservation;
            button.dataset.pharmacyId = pharmacyId;
            actionGroup.appendChild(button);
        }
        actions.appendChild(actionGroup);
        pickupRows.appendChild(row);
    }
    pickupEmpty.hidden = groups.size > 0;
}

function renderReservationHistory(reservations) {
    const groups = groupReservations(reservations);
    const statusLabels = {
        refused: "Refusée",
        collected: "Récupérée",
        not_collected: "Non récupérée"
    };
    historyRows.replaceChildren();
    for (const reservation of groups.values()) {
        const row = document.createElement("tr");
        addCell(row, `#${reservation.id_reservation}`);
        addCell(row, `${reservation.client_prenom} ${reservation.client_nom}`);
        renderMedicinesCell(row, reservation);
        addCell(row, formatReservationDate(reservation.date_creation));
        addCell(row, formatReservationDate(reservation.expire_le));
        addCell(row, statusLabels[reservation.statut_pharmacie] || reservation.statut_pharmacie);
        historyRows.appendChild(row);
    }
    historyEmpty.hidden = groups.size > 0;
}

async function loadReservations(clearMessage = true) {
    try {
        const data = await requestJson("../../control/pharmacyControl.php?action=pharmacist-reservations");
        renderActiveReservations(data.active_reservations);
        renderPickupReservations(data.reservations, data.id_pharmacie);
        renderReservationHistory(data.history);
        pendingReservationCount.textContent = String(groupReservations(data.reservations).size);
        if (clearMessage) {
            activeReservationMessage.textContent = "";
            activeReservationMessage.classList.remove("success", "error");
            pickupMessage.textContent = "";
            pickupMessage.classList.remove("success", "error");
        }
    } catch (error) {
        const activePriorMessage = clearMessage ? "" : activeReservationMessage.textContent;
        const pickupPriorMessage = clearMessage ? "" : pickupMessage.textContent;
        activeReservationMessage.textContent = [activePriorMessage, error.message].filter(Boolean).join(" ");
        pickupMessage.textContent = [pickupPriorMessage, error.message].filter(Boolean).join(" ");
        activeReservationMessage.classList.remove("success");
        activeReservationMessage.classList.add("error");
        pickupMessage.classList.remove("success");
        pickupMessage.classList.add("error");
    }
}

pendingReservationsToggle.addEventListener("click", () => {
    const expanded = pendingReservationsPanel.hidden;
    pendingReservationsPanel.hidden = !expanded;
    pendingReservationsToggle.setAttribute("aria-expanded", String(expanded));
    pendingReservationsToggle.setAttribute(
        "aria-label",
        `${expanded ? "Masquer" : "Afficher"} les réservations expirées à traiter`
    );
    if (expanded) {
        pendingReservationsPanel.scrollIntoView({ behavior: "smooth", block: "start" });
    }
});

activeReservationRows.addEventListener("click", async event => {
    const button = event.target.closest("[data-active-reservation-status]");
    if (!button) return;

    const status = button.dataset.activeReservationStatus;
    const confirmation = status === "accepted"
        ? "Accepter cette réservation ? Les produits resteront retenus jusqu’à son expiration."
        : "Refuser cette réservation ? Les quantités seront immédiatement remises dans votre stock.";
    if (!await window.confirmAction(confirmation, {
        title: status === "accepted" ? "Accepter la réservation" : "Refuser la réservation",
        confirmLabel: status === "accepted" ? "Accepter" : "Refuser",
        danger: status === "refused"
    })) return;

    button.disabled = true;
    activeReservationMessage.textContent = "";
    activeReservationMessage.classList.remove("success", "error");
    try {
        const data = await requestJson("../../control/pharmacyControl.php?action=pharmacist-reservation-status", {
            method: "POST",
            body: new URLSearchParams({
                csrf_token: csrfToken,
                id_reservation: button.dataset.reservationId,
                status
            })
        });
        activeReservationMessage.textContent = data.message;
        activeReservationMessage.classList.add("success");
        await loadReservations(false);
    } catch (error) {
        activeReservationMessage.textContent = error.message;
        activeReservationMessage.classList.remove("success");
        activeReservationMessage.classList.add("error");
    } finally {
        button.disabled = false;
    }
});

pickupRows.addEventListener("click", async event => {
    const button = event.target.closest("[data-pickup-disposition]");
    if (!button) return;

    const disposition = button.dataset.pickupDisposition;
    const confirmation = disposition === "collected"
        ? "Confirmer que le client a récupéré les produits ? Le stock ne sera pas modifié."
        : "Confirmer que le client n’a pas récupéré les produits ? Les quantités seront remises dans votre stock.";
    if (!await window.confirmAction(confirmation, {
        title: "Confirmer la récupération",
        confirmLabel: "Confirmer"
    })) return;

    button.disabled = true;
    pickupMessage.textContent = "";
    try {
        const data = await requestJson("../../control/pharmacyControl.php?action=pharmacist-reservation-disposition", {
            method: "POST",
            body: new URLSearchParams({
                csrf_token: csrfToken,
                id_reservation: button.dataset.reservationId,
                id_pharmacie: button.dataset.pharmacyId,
                disposition
            })
        });
        pickupMessage.textContent = data.message;
        pickupMessage.classList.remove("error");
        pickupMessage.classList.add("success");
        await loadReservations(false);
    } catch (error) {
        pickupMessage.textContent = error.message;
        pickupMessage.classList.remove("success");
        pickupMessage.classList.add("error");
    } finally {
        button.disabled = false;
    }
});

requestJson("../../control/pharmacyControl.php?action=pharmacy")
    .then(({ pharmacie }) => {
        statusMessage.textContent = `Pharmacie : ${pharmacie.nom} — statut : ${pharmacie.statut}.`;
        if (pharmacie.statut === "approved") {
            workspace.hidden = false;
            return loadReservations();
        }
        statusMessage.classList.add("approval-pending");
        statusMessage.textContent += pharmacie.statut === "pending"
            ? " Un administrateur doit approuver votre demande avant que vous puissiez gérer les réservations."
            : " La demande doit être validée par un administrateur.";
    })
    .catch(error => {
        statusMessage.textContent = error.message;
        statusMessage.classList.add("error");
    });
