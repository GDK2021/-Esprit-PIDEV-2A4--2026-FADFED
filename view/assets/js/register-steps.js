// Inscription en trois étapes. Sans ce script, le formulaire reste entier.
(() => {
    const form = document.getElementById("registration-form");
    const submit = form.querySelector(".registration-submit");
    const pharmacy = document.getElementById("pharmacien-fields");
    const steps = [
        ["role", "nom", "prenom", "specialty"],
        ["age", "genre", "bloodtype", "email", "num_telephone"],
        ["pseudo", "login", "mdp", "mdp_confirmation"],
    ];
    const titles = ["Qui es-tu ?", "Comment te joindre ?", "Tes identifiants"];
    const wrappers = steps.map(ids => ids.map(id => document.getElementById(id).closest(".registration-field")));
    let current = 0;

    const status = document.createElement("p");
    status.className = "step-status";
    status.setAttribute("aria-live", "polite");
    form.prepend(status);

    const actions = document.createElement("div");
    actions.className = "step-actions";
    const back = Object.assign(document.createElement("button"), { type: "button", className: "step-back", textContent: "Retour" });
    const next = Object.assign(document.createElement("button"), { type: "button", className: "step-next", textContent: "Continuer" });
    actions.append(back, next, submit);
    form.append(actions);

    // Le type de compte vient en premier : il décide des champs suivants.
    const roleWrapper = document.getElementById("role").closest(".registration-field");
    roleWrapper.parentElement.prepend(roleWrapper);
    // Les champs de la pharmacie accompagnent la dernière étape.
    const pharmacyHome = document.createElement("div");
    pharmacy.before(pharmacyHome);
    pharmacyHome.append(pharmacy);

    function show(index) {
        current = index;
        wrappers.forEach((group, i) => group.forEach(wrapper => {
            // « Spécialité » garde son propre état caché quand elle ne concerne pas le compte
            wrapper.classList.toggle("step-off", i !== index);
        }));
        pharmacyHome.hidden = index !== steps.length - 1;
        back.hidden = index === 0;
        next.hidden = index === steps.length - 1;
        submit.hidden = index !== steps.length - 1;
        status.textContent = `Étape ${index + 1} sur ${steps.length} : ${titles[index]}`;
    }

    function stepIsValid() {
        const fields = steps[current].map(id => document.getElementById(id))
            .filter(field => !field.closest("[hidden]") && !field.disabled);
        const invalid = fields.filter(field => !validateField(field));
        invalid[0]?.focus();
        return invalid.length === 0;
    }

    next.addEventListener("click", () => {
        if (stepIsValid()) {
            show(current + 1);
            wrappers[current][0].querySelector("input, select").focus();
        }
    });
    back.addEventListener("click", () => show(current - 1));
    // Entrée sur une étape intermédiaire : avancer au lieu d'envoyer
    form.addEventListener("submit", event => {
        if (current < steps.length - 1) {
            event.preventDefault();
            event.stopImmediatePropagation();
            next.click();
        }
    }, true);

    show(0);
})();
