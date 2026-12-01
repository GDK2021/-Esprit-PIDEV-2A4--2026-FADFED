const pendingPharmacies = document.getElementById("pending-pharmacies");
const pendingEmpty = document.getElementById("pending-empty");
const approvalMessage = document.getElementById("approval-message");
const pendingCount = document.getElementById("pending-count");
const approvalTableWrap = document.querySelector(".pharmacy-approval-wrap");
const sidebarToggle = document.getElementById("btn-sidebar-toggle");

sidebarToggle.addEventListener("click", () => {
    const collapsed = document.body.classList.toggle("sidebar-collapsed");
    const label = collapsed ? "Agrandir le menu" : "Réduire le menu";
    sidebarToggle.setAttribute("aria-expanded", String(!collapsed));
    sidebarToggle.setAttribute("aria-label", label);
    sidebarToggle.title = label;
    sidebarToggle.querySelector(".sidebar-toggle-label").textContent = label;
    sidebarToggle.querySelector(".sidebar-toggle-icon").textContent = collapsed ? "›" : "‹";
});

async function requestJson(action, options = {}) {
    const response = await fetch(`../../control/pharmacyControl.php?action=${action}`, {
        credentials: "same-origin",
        ...options
    });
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

function addCell(row, value, className = "") {
    const cell = document.createElement("td");
    cell.textContent = value;
    if (className) cell.className = className;
    row.appendChild(cell);
    return cell;
}

async function loadPending() {
    const data = await requestJson("pending-pharmacies");
    pendingPharmacies.replaceChildren();
    pendingCount.textContent = String(data.pharmacies.length);
    approvalTableWrap.hidden = data.pharmacies.length === 0;
    for (const pharmacy of data.pharmacies) {
        const row = document.createElement("tr");
        const pharmacyCell = addCell(row, "");
        const pharmacyName = document.createElement("strong");
        pharmacyName.className = "pharmacy-admin-name";
        pharmacyName.textContent = pharmacy.nom;
        const pharmacyAddress = document.createElement("span");
        pharmacyAddress.className = "pharmacy-admin-address";
        pharmacyAddress.textContent = pharmacy.adresse;
        pharmacyCell.append(pharmacyName, pharmacyAddress);

        const pharmacistCell = addCell(row, "");
        const pharmacistName = document.createElement("strong");
        pharmacistName.textContent = `${pharmacy.pharmacien_prenom} ${pharmacy.pharmacien_nom}`;
        pharmacistCell.appendChild(pharmacistName);

        const contactCell = addCell(row, "");
        const phone = document.createElement("span");
        phone.className = "pharmacy-admin-contact-line";
        phone.textContent = pharmacy.telephone;
        const email = document.createElement("span");
        email.className = "pharmacy-admin-contact-line";
        email.textContent = pharmacy.email;
        contactCell.append(phone, email);

        const received = new Date(String(pharmacy.date_creation).replace(" ", "T"));
        addCell(
            row,
            Number.isNaN(received.getTime())
                ? pharmacy.date_creation
                : new Intl.DateTimeFormat("fr-FR", { dateStyle: "medium", timeStyle: "short" }).format(received),
            "pharmacy-admin-date"
        );
        const actions = document.createElement("td");
        actions.className = "pharmacy-approval-actions";
        for (const [action, label] of [
            ["approve-pharmacy", "Approuver"],
            ["reject-pharmacy", "Refuser"]
        ]) {
            const button = document.createElement("button");
            button.type = "button";
            button.className = action === "approve-pharmacy"
                ? "pharmacy-approval-button approve"
                : "pharmacy-approval-button reject";
            button.textContent = label;
            button.setAttribute("aria-label", `${label} ${pharmacy.nom}`);
            button.addEventListener("click", () => decide(pharmacy.id_pharmacie, action, button));
            actions.appendChild(button);
        }
        row.appendChild(actions);
        pendingPharmacies.appendChild(row);
    }
    pendingEmpty.hidden = data.pharmacies.length > 0;
}

async function decide(id, action, button) {
    button.disabled = true;
    const body = new FormData();
    body.set("id_pharmacie", String(id));
    body.set("csrf_token", window.pharmacyApprovalCsrf);
    try {
        const data = await requestJson(action, { method: "POST", body });
        approvalMessage.textContent = data.message;
        approvalMessage.className = "msg ok";
        await loadPending();
    } catch (error) {
        approvalMessage.textContent = error.message;
        approvalMessage.className = "msg ko";
        button.disabled = false;
    }
}

loadPending().catch(error => {
    approvalMessage.textContent = error.message;
    approvalMessage.className = "msg ko";
});
