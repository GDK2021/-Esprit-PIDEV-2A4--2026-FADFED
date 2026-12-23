// Contrôle de saisie des formulaires « exercice » et « catégorie ».
// JavaScript simple (aucune bibliothèque). Utilisé par le front-office (exercices.js)
// et par le back-office (admin-exercices.js). Le serveur (PHP) revalide toujours les mêmes règles.

/* ---------- règles : chaque règle renvoie "" si la valeur est bonne, sinon le message d'erreur ---------- */

function longueurOk(valeur, min, max) {
    return valeur.length >= min && valeur.length <= max;
}

function urlValide(valeur) {
    try {
        const adresse = new URL(valeur);
        return adresse.protocol === "http:" || adresse.protocol === "https:";
    } catch (erreur) {
        return false;
    }
}

const reglesExercice = {
    titre_exercice(v) {
        return longueurOk(v, 3, 100) ? "" : "Le titre doit contenir entre 3 et 100 caractères.";
    },
    id_categorie(v) {
        return v !== "" ? "" : "Choisissez une catégorie.";
    },
    niveau(v) {
        return ["debutant", "intermediaire", "avance"].includes(v) ? "" : "Choisissez un niveau.";
    },
    duree_minutes(v) {
        if (!/^\d+$/.test(v)) return "La durée doit être un nombre entier de minutes.";
        return Number(v) >= 1 && Number(v) <= 60 ? "" : "La durée doit être comprise entre 1 et 60 minutes.";
    },
    url_audio(v) {
        if (v === "") return ""; // facultatif
        return v.length <= 255 && urlValide(v) ? "" : "Le lien audio doit être une adresse http(s) valide.";
    },
    description(v) {
        return longueurOk(v, 10, 1000) ? "" : "La description doit contenir entre 10 et 1000 caractères.";
    },
    etapes(v) {
        return v.length <= 2000 ? "" : "Les étapes ne doivent pas dépasser 2000 caractères.";
    }
};

const reglesCategorie = {
    nom_categorie(v) {
        if (!longueurOk(v, 3, 50)) return "Le nom doit contenir entre 3 et 50 caractères.";
        return /^\p{L}[\p{L} '’-]*$/u.test(v) ? "" : "Le nom ne peut contenir que des lettres, espaces, apostrophes et tirets.";
    },
    description(v) {
        return longueurOk(v, 10, 255) ? "" : "La description doit contenir entre 10 et 255 caractères.";
    }
};

/* ---------- affichage des erreurs ---------- */

function afficherErreur(formulaire, nom, message) {
    const champ = formulaire.elements[nom];
    const zone = formulaire.querySelector('[data-error-for="' + nom + '"]');
    if (zone) zone.textContent = message;
    champ.classList.toggle("champ-invalide", message !== "");
    champ.setAttribute("aria-invalid", message !== "" ? "true" : "false");
}

function validerChamp(formulaire, regles, nom) {
    const message = regles[nom](formulaire.elements[nom].value.trim());
    afficherErreur(formulaire, nom, message);
    return message === "";
}

/** Vérifie tous les champs. Renvoie true si le formulaire est valide (sinon met le focus sur le 1er champ en erreur). */
function validerFormulaire(formulaire, regles) {
    let valide = true;
    let premierChamp = null;
    for (const nom in regles) {
        if (!validerChamp(formulaire, regles, nom)) {
            valide = false;
            if (premierChamp === null) premierChamp = formulaire.elements[nom];
        }
    }
    if (premierChamp !== null) premierChamp.focus();
    return valide;
}

function effacerErreurs(formulaire, regles) {
    for (const nom in regles) afficherErreur(formulaire, nom, "");
}

/** Contrôle en direct : à la sortie du champ, puis à chaque frappe une fois l'erreur affichée. */
function activerControle(formulaire, regles) {
    for (const nom in regles) {
        const champ = formulaire.elements[nom];
        champ.addEventListener("blur", () => validerChamp(formulaire, regles, nom));
        const reverifier = () => {
            if (champ.classList.contains("champ-invalide")) validerChamp(formulaire, regles, nom);
        };
        champ.addEventListener("input", reverifier);
        champ.addEventListener("change", reverifier);
    }
}
