// Bouton « Afficher » sous chaque champ de mot de passe.
document.querySelectorAll('input[type="password"]').forEach(input => {
    const toggle = document.createElement("button");
    toggle.type = "button";
    toggle.className = "password-toggle";
    toggle.textContent = "Afficher le mot de passe";
    toggle.addEventListener("click", () => {
        const show = input.type === "password";
        input.type = show ? "text" : "password";
        toggle.textContent = show ? "Masquer le mot de passe" : "Afficher le mot de passe";
    });
    input.insertAdjacentElement("afterend", toggle);
});
