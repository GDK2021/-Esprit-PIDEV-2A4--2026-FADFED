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

profileForm.addEventListener("submit", async event => {
    event.preventDefault();
    profileMessage.hidden = true;
    if (!profileForm.reportValidity()) return;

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
