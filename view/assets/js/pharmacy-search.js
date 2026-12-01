const searchForm = document.getElementById("medicine-search-form");
const medicineList = document.getElementById("medicine-list");
const catalogMessage = document.getElementById("catalog-message");
const resultsSection = document.getElementById("search-results");
const searchMessage = document.getElementById("search-message");
const pharmacyResults = document.getElementById("pharmacy-results");
const reserveButton = document.getElementById("reserve-button");
const reservationMessage = document.getElementById("reservation-message");
const mapsLink = document.getElementById("maps-link");
const locationStatus = document.getElementById("location-status");
const medicinesById = new Map();
let origin = null;
let currentItems = [];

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

function renderCatalog(medicines) {
    medicineList.replaceChildren();
    for (const medicine of medicines) {
        medicinesById.set(Number(medicine.id_medicament), medicine);
        const label = document.createElement("label");
        label.className = "medicine-option";
        const checkbox = document.createElement("input");
        checkbox.type = "checkbox";
        checkbox.value = medicine.id_medicament;
        checkbox.className = "medicine-checkbox";
        const description = document.createElement("span");
        description.className = "medicine-description";
        description.textContent = `${medicine.nom}${medicine.dosage ? ` — ${medicine.dosage}` : ""}${medicine.forme ? ` (${medicine.forme})` : ""}`;
        const availability = document.createElement("span");
        availability.className = "medicine-availability";
        availability.textContent = `${medicine.quantite_totale} disponible(s) dans les stocks déclarés`;
        const quantity = document.createElement("input");
        quantity.type = "number";
        quantity.min = "1";
        quantity.max = "99";
        quantity.value = "1";
        quantity.className = "medicine-quantity";
        quantity.setAttribute("aria-label", `Quantité demandée pour ${medicine.nom}`);
        checkbox.addEventListener("change", () => {
            label.classList.toggle("selected", checkbox.checked);
            quantity.disabled = !checkbox.checked;
        });
        quantity.disabled = true;
        label.append(checkbox, description, availability, quantity);
        medicineList.appendChild(label);
    }
    if (medicines.length === 0) {
        catalogMessage.textContent = "Aucun médicament n’est actuellement proposé dans les pharmacies approuvées.";
    }
}

function selectedItems() {
    const items = [];
    for (const option of medicineList.querySelectorAll(".medicine-option")) {
        const checkbox = option.querySelector(".medicine-checkbox");
        if (!checkbox.checked) continue;
        const quantity = Number(option.querySelector(".medicine-quantity").value);
        if (!Number.isInteger(quantity) || quantity < 1 || quantity > 99) {
            throw new Error("Choisissez une quantité entre 1 et 99 pour chaque médicament sélectionné.");
        }
        items.push({ id: Number(checkbox.value), quantity });
    }
    if (items.length === 0) {
        throw new Error("Sélectionnez au moins un médicament.");
    }
    return items;
}

function requestBody(items) {
    const body = new FormData(searchForm);
    body.set("items", JSON.stringify(items));
    if (origin !== null) {
        body.set("latitude", String(origin.latitude));
        body.set("longitude", String(origin.longitude));
    }
    return body;
}

function renderPlan(plan) {
    pharmacyResults.replaceChildren();
    for (const pharmacy of plan.pharmacies) {
        const card = document.createElement("article");
        card.className = "pharmacy-result-card";
        const heading = document.createElement("h3");
        heading.textContent = pharmacy.nom;
        const address = document.createElement("p");
        address.textContent = `${pharmacy.adresse} — ${pharmacy.telephone}`;
        const medicines = document.createElement("ul");
        for (const [medicineId, quantity] of Object.entries(pharmacy.medicaments)) {
            const item = document.createElement("li");
            const medicine = medicinesById.get(Number(medicineId));
            item.textContent = `${medicine ? medicine.nom : "Médicament"}${medicine && medicine.dosage ? ` (${medicine.dosage})` : ""} : ${quantity}`;
            medicines.appendChild(item);
        }
        card.append(heading, address, medicines);
        pharmacyResults.appendChild(card);
    }
}

searchForm.addEventListener("submit", async event => {
    event.preventDefault();
    resultsSection.hidden = true;
    reserveButton.hidden = true;
    reserveButton.disabled = false;
    mapsLink.hidden = true;
    reservationMessage.textContent = "";
    try {
        currentItems = selectedItems();
        const data = await requestJson("search", { method: "POST", body: requestBody(currentItems) });
        resultsSection.hidden = false;
        searchMessage.textContent = data.message;
        if (data.plan !== null) {
            renderPlan(data.plan);
            reserveButton.hidden = false;
        } else {
            pharmacyResults.replaceChildren();
        }
    } catch (error) {
        resultsSection.hidden = false;
        searchMessage.textContent = error.message;
        pharmacyResults.replaceChildren();
    }
});

reserveButton.addEventListener("click", async () => {
    let latestItems;
    try {
        latestItems = selectedItems();
    } catch (error) {
        reservationMessage.textContent = error.message;
        return;
    }
    if (JSON.stringify(latestItems) !== JSON.stringify(currentItems)) {
        reservationMessage.textContent = "Votre sélection a changé. Relancez la recherche avant de réserver.";
        return;
    }
    reserveButton.disabled = true;
    mapsLink.hidden = true;
    reservationMessage.textContent = "";
    try {
        const data = await requestJson("reserve", {
            method: "POST",
            body: requestBody(currentItems)
        });
        renderPlan({ pharmacies: data.pharmacies });
        reservationMessage.textContent = `${data.message} Référence : ${data.reservation}.`;
        mapsLink.href = data.maps_url;
        mapsLink.hidden = false;
        reserveButton.hidden = true;
    } catch (error) {
        reservationMessage.textContent = error.message;
        reserveButton.disabled = false;
    }
});

document.getElementById("locate-me").addEventListener("click", () => {
    if (!navigator.geolocation) {
        locationStatus.textContent = "La géolocalisation n’est pas prise en charge par ce navigateur.";
        return;
    }
    locationStatus.textContent = "Recherche de votre position…";
    navigator.geolocation.getCurrentPosition(
        position => {
            origin = {
                latitude: position.coords.latitude,
                longitude: position.coords.longitude
            };
            locationStatus.textContent = "Position enregistrée pour cette recherche.";
        },
        error => {
            locationStatus.textContent = error.code === error.PERMISSION_DENIED
                ? "Autorisez la géolocalisation dans le navigateur ou continuez sans position."
                : "Position indisponible. Vous pouvez continuer sans position.";
        },
        { enableHighAccuracy: false, timeout: 10000, maximumAge: 60000 }
    );
});

requestJson("catalog")
    .then(data => renderCatalog(data.medicaments))
    .catch(error => {
        catalogMessage.textContent = error.message;
        catalogMessage.classList.add("error");
    });
