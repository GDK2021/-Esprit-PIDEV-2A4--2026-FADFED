const form = document.getElementById("login-form");
const errorBox = document.getElementById("error");
<<<<<<< HEAD
const loginArea = form.dataset.loginArea || "frontoffice";
=======
>>>>>>> 33a1e1b5bc757bd801dd7bf66f228b891ec66967

function showError(message) {
    errorBox.textContent = message;
    errorBox.hidden = false;
}

form.addEventListener("submit", function (event) {
    event.preventDefault();
    errorBox.hidden = true;

    const login = document.getElementById("login").value.trim();
    const mdp = document.getElementById("mdp").value;

    if (login === "" || mdp === "") {
        showError("Veuillez saisir votre identifiant et votre mot de passe.");
        return;
    }

    fetch("../../control/userControl.php?action=login", {
        method: "POST",
        headers: { "Content-Type": "application/x-www-form-urlencoded" },
<<<<<<< HEAD
        body: new URLSearchParams({ login, mdp, area: loginArea })
=======
        body: new URLSearchParams({ login, mdp })
>>>>>>> 33a1e1b5bc757bd801dd7bf66f228b891ec66967
    })
        .then(res => res.json())
        .then(data => {
            if (data.success) {
                window.location.href = data.redirect;
            } else {
                showError(data.message || "Identifiant ou mot de passe incorrect.");
            }
        })
        .catch(() => showError("Une erreur est survenue. Veuillez réessayer."));
});