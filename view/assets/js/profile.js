const profileForm = document.getElementById("profile-form");
const profileMessage = document.getElementById("profile-message");
const photoInput = document.getElementById("photo");
const photoPreview = document.getElementById("profile-photo-preview");
const profilePhotoButton = document.querySelector(".profile-nav-link");
let selectedPhotoPreviewUrl = null;

function showProfileMessage(message, success) {
    profileMessage.textContent = message;
    profileMessage.classList.toggle("success", success);
    profileMessage.hidden = false;
}

<<<<<<< HEAD
=======
function setProfileFieldError(field, message) {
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

function validateProfileField(field) {
    const value = field.value.trim();
    let message = "";
    switch (field.name) {
        case "nom":
        case "prenom":
            if (!/^[\p{L}' -]{2,50}$/u.test(value)) message = "Saisissez entre 2 et 50 lettres.";
            break;
        case "age":
            if (!/^\d+$/.test(value) || Number(value) > 120) {
                message = "Saisissez un âge entier entre 0 et 120.";
            }
            break;
        case "genre":
            if (!["Homme", "Femme"].includes(value)) message = "Choisissez un genre.";
            break;
        case "bloodtype":
            if (!["A+", "A-", "B+", "B-", "AB+", "AB-", "O+", "O-"].includes(value)) {
                message = "Choisissez un groupe sanguin.";
            }
            break;
        case "email":
            if (value.length > 100 || !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(value)) {
                message = "Saisissez une adresse e-mail valide.";
            }
            break;
        case "num_telephone":
            if (!/^\d{8}$/.test(value)) message = "Le téléphone doit contenir exactement 8 chiffres.";
            break;
        case "pseudo":
        case "login":
            if (!/^[\w.-]{3,30}$/.test(value)) {
                message = "Utilisez 3 à 30 caractères : lettres, chiffres, point ou tiret.";
            }
            break;
    }

    setProfileFieldError(field, message);
    return message === "";
}

>>>>>>> 33a1e1b5bc757bd801dd7bf66f228b891ec66967
function renderPhoto(photoPath, pseudo) {
    const initial = pseudo.trim().charAt(0).toUpperCase() || "?";
    const imageUrl = selectedPhotoPreviewUrl || (photoPath ? `../${photoPath}` : null);
    photoPreview.replaceChildren();
    if (imageUrl) {
        const image = document.createElement("img");
        image.src = imageUrl;
        image.alt = `Photo de profil de ${pseudo}`;
        photoPreview.append(image);
    } else {
        photoPreview.textContent = initial;
    }

    if (profilePhotoButton) {
        const navImage = profilePhotoButton.querySelector("img");
        const navInitial = profilePhotoButton.querySelector(".profile-nav-avatar");
        if (imageUrl) {
            if (navImage) {
                navImage.src = imageUrl;
                navImage.alt = "";
            } else if (navInitial) {
                const image = document.createElement("img");
                image.className = "profile-nav-image";
                image.src = imageUrl;
                image.alt = "";
                navInitial.replaceWith(image);
            }
        } else if (navImage) {
            const initialElement = document.createElement("span");
            initialElement.className = "profile-nav-avatar";
            initialElement.textContent = initial;
            navImage.replaceWith(initialElement);
        } else if (navInitial) {
            navInitial.textContent = initial;
        }
        profilePhotoButton.querySelector(".profile-nav-name").textContent = pseudo;
        profilePhotoButton.setAttribute("aria-label", `Profil de ${pseudo}`);
    }
}

function fillProfile(user) {
    for (const field of ["nom", "prenom", "age", "genre", "bloodtype", "email", "num_telephone", "pseudo", "login"]) {
        profileForm.elements[field].value = user[field] ?? "";
    }
    document.getElementById("profile-role").textContent = user.role ?? "—";
    document.getElementById("profile-registration-date").textContent = user.date_inscription ?? "—";
    renderPhoto(user.photo_profil, user.pseudo ?? "");
}

async function loadProfile() {
    try {
        const response = await fetch("../../control/userControl.php?action=profile", { credentials: "same-origin" });
        const data = await response.json();
        if (!response.ok || !data.success) {
            showProfileMessage(data.message || "Impossible de charger votre profil.", false);
            return;
        }
        fillProfile(data.user);
    } catch (error) {
        console.error("Erreur lors du chargement du profil :", error);
        showProfileMessage("Impossible de contacter le serveur.", false);
    }
}

photoInput.addEventListener("change", () => {
    const selectedFile = photoInput.files[0];
    if (!selectedFile) return;

    if (selectedPhotoPreviewUrl !== null) {
        URL.revokeObjectURL(selectedPhotoPreviewUrl);
    }
    selectedPhotoPreviewUrl = URL.createObjectURL(selectedFile);
    renderPhoto(null, profileForm.elements.pseudo.value);
});

<<<<<<< HEAD
profileForm.addEventListener("submit", async event => {
    event.preventDefault();
    profileMessage.hidden = true;
    if (!profileForm.reportValidity()) return;
=======
profileForm.querySelectorAll(".profile-fields input, .profile-fields select").forEach(field => {
    field.addEventListener("blur", () => validateProfileField(field));
    field.addEventListener("input", () => {
        if (field.hasAttribute("aria-invalid")) validateProfileField(field);
    });
    field.addEventListener("change", () => validateProfileField(field));
});

profileForm.addEventListener("submit", async event => {
    event.preventDefault();
    profileMessage.hidden = true;
    let firstInvalidField = null;
    for (const field of profileForm.querySelectorAll(".profile-fields input, .profile-fields select")) {
        if (!validateProfileField(field) && firstInvalidField === null) firstInvalidField = field;
    }
    if (firstInvalidField) {
        firstInvalidField.focus();
        return;
    }
>>>>>>> 33a1e1b5bc757bd801dd7bf66f228b891ec66967

    const saveButton = document.getElementById("profile-save");
    saveButton.disabled = true;
    try {
        const response = await fetch("../../control/userControl.php?action=profile", {
            method: "POST",
            body: new FormData(profileForm),
            credentials: "same-origin"
        });
        const data = await response.json();
        if (!response.ok || !data.success) {
            showProfileMessage(data.message || "Les modifications n’ont pas pu être enregistrées.", false);
            return;
        }

        if (selectedPhotoPreviewUrl !== null) {
            URL.revokeObjectURL(selectedPhotoPreviewUrl);
            selectedPhotoPreviewUrl = null;
        }
        fillProfile(data.user);
        photoInput.value = "";
        showProfileMessage(data.message, true);
    } catch (error) {
        console.error("Erreur lors de la mise à jour du profil :", error);
        showProfileMessage("Impossible de contacter le serveur.", false);
    } finally {
        saveButton.disabled = false;
    }
});

loadProfile();
