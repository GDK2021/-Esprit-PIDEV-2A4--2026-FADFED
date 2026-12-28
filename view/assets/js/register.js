const form = document.getElementById("registration-form");
const messageBox = document.getElementById("registration-message");
const roleSelect = document.getElementById("role");
const pharmacistFields = document.getElementById("pharmacien-fields");

function updatePharmacistFields() {
    const isPharmacist = roleSelect.value === "pharmacien";
    pharmacistFields.hidden = !isPharmacist;
    for (const field of pharmacistFields.querySelectorAll("input")) {
        if (!isPharmacist) clearFieldError(field);
    }
}

roleSelect.addEventListener("change", updatePharmacistFields);
updatePharmacistFields();

function setFieldError(field, message) {
    let error = document.getElementById(`${field.id}-error`);
    if (!error) {
        error = document.createElement("small");
        error.id = `${field.id}-error`;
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

function clearFieldError(field) {
    setFieldError(field, "");
}

function fieldError(field) {
    const value = field.value.trim();
    switch (field.name) {
        case "nom":
        case "prenom":
            return /^[\p{L}' -]{2,50}$/u.test(value)
                ? ""
                : "Saisissez entre 2 et 50 lettres.";
        case "age":
            return /^\d+$/.test(value) && Number(value) <= 120
                ? ""
                : "Saisissez un âge entier entre 0 et 120.";
        case "genre":
            return ["Homme", "Femme"].includes(value) ? "" : "Choisissez un genre.";
        case "bloodtype":
            return ["A+", "A-", "B+", "B-", "AB+", "AB-", "O+", "O-"].includes(value)
                ? ""
                : "Choisissez un groupe sanguin.";
        case "role":
            return ["patient", "pro", "pharmacien"].includes(value) ? "" : "Choisissez un type de compte.";
        case "email":
            return value.length <= 100 && /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(value)
                ? ""
                : "Saisissez une adresse e-mail valide.";
        case "num_telephone":
            return /^\d{8}$/.test(value) ? "" : "Le téléphone doit contenir exactement 8 chiffres.";
        case "pseudo":
        case "login":
            return /^[\w.-]{3,30}$/.test(value)
                ? ""
                : "Utilisez 3 à 30 caractères : lettres, chiffres, point ou tiret.";
        case "mdp":
            return field.value.length >= 8 ? "" : "Le mot de passe doit contenir au moins 8 caractères.";
        case "mdp_confirmation":
            return field.value !== "" && field.value === form.elements.mdp.value
                ? ""
                : "Les mots de passe ne correspondent pas.";
        case "pharmacie_nom":
            return value !== "" && value.length <= 120 ? "" : "Saisissez le nom de la pharmacie.";
        case "pharmacie_adresse":
            return value !== "" && value.length <= 255 ? "" : "Saisissez l’adresse de la pharmacie.";
        case "pharmacie_telephone":
            return /^[0-9+(). -]{6,20}$/.test(value)
                ? ""
                : "Saisissez un téléphone valide (6 à 20 caractères).";
        case "pharmacie_latitude":
        case "pharmacie_longitude": {
            const latitude = form.elements.pharmacie_latitude.value.trim();
            const longitude = form.elements.pharmacie_longitude.value.trim();
            if (latitude === "" && longitude === "") return "";
            if (field.name === "pharmacie_latitude") {
                return latitude !== "" && Number.isFinite(Number(latitude)) && Number(latitude) >= -90 && Number(latitude) <= 90
                    ? ""
                    : "Saisissez une latitude entre -90 et 90.";
            }
            return longitude !== "" && Number.isFinite(Number(longitude)) && Number(longitude) >= -180 && Number(longitude) <= 180
                ? ""
                : "Saisissez une longitude entre -180 et 180.";
        }
        default:
            return "";
    }
}

function validateField(field) {
    if (field.closest("[hidden]")) {
        clearFieldError(field);
        return true;
    }
    const error = fieldError(field);
    setFieldError(field, error);
    return error === "";
}

form.querySelectorAll("input:not([type='hidden']), select").forEach(field => {
    field.addEventListener("blur", () => validateField(field));
    field.addEventListener("input", () => {
        if (field.hasAttribute("aria-invalid")) validateField(field);
        if (field.name === "mdp" && form.elements.mdp_confirmation.value !== "") {
            validateField(form.elements.mdp_confirmation);
        }
    });
    field.addEventListener("change", () => validateField(field));
});

function showMessage(message, success) {
    messageBox.textContent = message;
    messageBox.classList.toggle("success", success);
    messageBox.hidden = false;
}

form.addEventListener("submit", async event => {
    event.preventDefault();
    messageBox.hidden = true;

    let firstInvalidField = null;
    for (const field of form.querySelectorAll("input:not([type='hidden']), select")) {
        if (!validateField(field) && firstInvalidField === null) firstInvalidField = field;
    }
    if (firstInvalidField) {
        firstInvalidField.focus();
        return;
    }

    const formData = new FormData(form);

    const submitButton = form.querySelector('button[type="submit"]');
    submitButton.disabled = true;

    try {
        const response = await fetch("../../control/userControl.php?action=register", {
            method: "POST",
            body: formData,
            credentials: "same-origin"
        });
        let data;
        try {
            data = await response.json();
        } catch {
            showMessage("Le serveur a renvoyé une réponse invalide.", false);
            return;
        }

        if (!response.ok || !data.success) {
            showMessage(data.message || "L’inscription n’a pas pu aboutir.", false);
            return;
        }

        form.hidden = true;
        messageBox.replaceChildren(
            document.createTextNode(data.message + " "),
            Object.assign(document.createElement("a"), {
                href: "login.php",
                textContent: "Se connecter"
            })
        );
        messageBox.classList.add("success");
        messageBox.hidden = false;
    } catch (error) {
        console.error("Erreur lors de l’inscription :", error);
        showMessage("Impossible de contacter le serveur. Vérifiez qu’Apache et MySQL sont démarrés.", false);
    } finally {
        submitButton.disabled = false;
    }
});

// Specialty dropdown: shown only for professional accounts
const roleSelect = document.getElementById("role");
const specialtyField = document.getElementById("specialty-field");
const specialtySelect = document.getElementById("specialty");

async function loadSpecialties() {
    try {
        const response = await fetch("../../control/questionnaireControl.php?action=specialties");
        const data = await response.json();
        if (!data.success) return;
        data.specialties.forEach(name => {
            const option = document.createElement("option");
            option.value = name;
            option.textContent = name;
            specialtySelect.appendChild(option);
        });
    } catch (error) {
        console.error("Impossible de charger les spécialités :", error);
    }
}

function updateSpecialtyField() {
    const isPro = roleSelect.value === "pro";
    specialtyField.hidden = !isPro;
    specialtySelect.disabled = !isPro;
    specialtySelect.required = isPro;
    if (!isPro) specialtySelect.value = "";
}

roleSelect.addEventListener("change", updateSpecialtyField);
loadSpecialties();
updateSpecialtyField();
