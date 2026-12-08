const pharmacyRows = document.getElementById("pharmacy-rows");
const pharmacyListWrap = document.getElementById("pharmacy-list-wrap");
const pharmacyListEmpty = document.getElementById("pharmacy-list-empty");
const pharmacyListMessage = document.getElementById("pharmacy-list-message");
const pharmacyCount = document.getElementById("compteur");
const pendingCount = document.getElementById("pending-count");
const filterControls = [...document.querySelectorAll("[data-pharmacy-filter]")];
const advancedFilters = document.getElementById("filtres-avances");
const filterToggle = document.getElementById("btn-toggle-filtres");
const sidebarToggle = document.getElementById("btn-sidebar-toggle");

let pharmacies = [];

sidebarToggle.addEventListener("click", () => {
    const collapsed = document.body.classList.toggle("sidebar-collapsed");
    const label = collapsed ? "Agrandir le menu" : "Réduire le menu";
    sidebarToggle.setAttribute("aria-expanded", String(!collapsed));
    sidebarToggle.setAttribute("aria-label", label);
    sidebarToggle.title = label;
    sidebarToggle.querySelector(".sidebar-toggle-label").textContent = label;
    sidebarToggle.querySelector(".sidebar-toggle-icon").textContent = collapsed ? "›" : "‹";
});

function normalize(value) {
    return String(value ?? "")
        .normalize("NFD")
        .replace(/[\u0300-\u036f]/g, "")
        .toLocaleLowerCase("fr")
        .trim();
}

function displayDate(value) {
    const date = new Date(String(value ?? "").replace(" ", "T"));
    return Number.isNaN(date.getTime())
        ? String(value ?? "")
        : new Intl.DateTimeFormat("fr-FR", { dateStyle: "medium", timeStyle: "short" }).format(date);
}

function statusLabel(status) {
    return {
        pending: "En attente",
        approved: "Approuvée",
        rejected: "Refusée"
    }[status] || status;
}

function matchesFilter(pharmacy, control) {
    const filterValue = normalize(control.value);
    if (filterValue === "") return true;

    const key = control.dataset.pharmacyFilter;
    let value = pharmacy[key] ?? "";
    if (key === "pharmacien") {
        value = `${pharmacy.pharmacien_prenom} ${pharmacy.pharmacien_nom}`;
    } else if (key === "date_creation") {
        value = String(value).slice(0, 10);
    }

    const normalizedValue = normalize(value);
    return control.dataset.filterMatch === "exact"
        ? normalizedValue === filterValue
        : normalizedValue.startsWith(filterValue);
}

function addCell(row, value, className = "") {
    const cell = document.createElement("td");
    cell.textContent = value;
    if (className) cell.className = className;
    row.appendChild(cell);
    return cell;
}

function render() {
    const activeFilters = filterControls.filter(control => control.value.trim() !== "");
    const visiblePharmacies = pharmacies.filter(pharmacy =>
        activeFilters.every(control => matchesFilter(pharmacy, control))
    );

    pharmacyRows.replaceChildren();
    for (const pharmacy of visiblePharmacies) {
        const row = document.createElement("tr");
        const pharmacyCell = addCell(row, "");
        const pharmacyLink = document.createElement("a");
        pharmacyLink.className = "pharmacy-admin-name pharmacy-admin-detail-link";
        pharmacyLink.href = `pharmacie.php?id_pharmacie=${encodeURIComponent(String(pharmacy.id_pharmacie))}`;
        pharmacyLink.textContent = pharmacy.nom;
        const address = document.createElement("span");
        address.className = "pharmacy-admin-address";
        address.textContent = pharmacy.adresse;
        pharmacyCell.append(pharmacyLink, address);

        addCell(row, `${pharmacy.pharmacien_prenom} ${pharmacy.pharmacien_nom}`);
        const contactCell = addCell(row, "");
        const phone = document.createElement("span");
        phone.className = "pharmacy-admin-contact-line";
        phone.textContent = pharmacy.telephone;
        const email = document.createElement("span");
        email.className = "pharmacy-admin-contact-line";
        email.textContent = pharmacy.pharmacien_email;
        contactCell.append(phone, email);

        const statusCell = addCell(row, "");
        const status = document.createElement("span");
        status.className = `pharmacy-status-badge ${pharmacy.statut}`;
        status.textContent = statusLabel(pharmacy.statut);
        statusCell.appendChild(status);
        addCell(row, displayDate(pharmacy.date_creation), "pharmacy-admin-date");
        pharmacyRows.appendChild(row);
    }

    pharmacyListWrap.hidden = visiblePharmacies.length === 0;
    pharmacyListEmpty.hidden = visiblePharmacies.length > 0;
    pharmacyListEmpty.textContent = pharmacies.length === 0
        ? "Aucune pharmacie enregistrée."
        : "Aucune pharmacie ne correspond aux filtres.";
    pharmacyCount.textContent = `${visiblePharmacies.length} / ${pharmacies.length} pharmacie(s)`;
}

async function loadPharmacies() {
    const response = await fetch("../../control/pharmacyControl.php?action=admin-pharmacies", {
        credentials: "same-origin"
    });
    let data;
    try {
        data = await response.json();
    } catch {
        throw new Error("Le serveur a renvoyé une réponse invalide.");
    }
    if (!response.ok || !data.success) {
        throw new Error(data.message || "Impossible de charger les pharmacies.");
    }

    pharmacies = data.pharmacies;
    pendingCount.textContent = String(pharmacies.filter(pharmacy => pharmacy.statut === "pending").length);
    pharmacyListMessage.textContent = "";
    pharmacyListMessage.className = "msg";
    render();
}

document.getElementById("form-recherche").addEventListener("submit", event => {
    event.preventDefault();
});

filterToggle.addEventListener("click", () => {
    const expanded = filterToggle.getAttribute("aria-expanded") !== "true";
    advancedFilters.hidden = !expanded;
    filterToggle.setAttribute("aria-expanded", String(expanded));
    filterToggle.textContent = expanded ? "Masquer les paramètres" : "Autres paramètres";
});

filterControls.forEach(control => {
    const eventName = control.tagName === "SELECT" ? "change" : "input";
    control.addEventListener(eventName, render);
});

document.getElementById("btn-reset").addEventListener("click", () => {
    filterControls.forEach(control => {
        control.value = "";
    });
    render();
});

loadPharmacies().catch(error => {
    pharmacyListMessage.textContent = error.message;
    pharmacyListMessage.className = "msg ko";
    pharmacyListWrap.hidden = true;
    pharmacyListEmpty.hidden = true;
});
