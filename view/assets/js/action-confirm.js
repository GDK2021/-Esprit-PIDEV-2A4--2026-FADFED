(() => {
    const dialog = document.getElementById("action-confirm-dialog");
    const title = document.getElementById("action-confirm-title");
    const message = document.getElementById("action-confirm-message");
    const confirmButton = document.getElementById("action-confirm-submit");
    let resolveConfirmation = null;

    window.confirmAction = (text, options = {}) => {
        if (dialog.open) {
            return Promise.reject(new Error("Une confirmation est déjà ouverte."));
        }

        title.textContent = options.title || "Confirmer l’action";
        message.textContent = text;
        confirmButton.textContent = options.confirmLabel || "Confirmer";
        confirmButton.classList.toggle("danger", options.danger === true);
        dialog.returnValue = "";
        dialog.showModal();

        return new Promise(resolve => {
            resolveConfirmation = resolve;
        });
    };

    dialog.addEventListener("close", () => {
        if (resolveConfirmation) {
            resolveConfirmation(dialog.returnValue === "confirm");
            resolveConfirmation = null;
        }
    });
})();
