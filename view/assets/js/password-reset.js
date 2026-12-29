const resetForm = document.getElementById("reset-form");
const resetMessage = document.getElementById("reset-message");

function showReset(text, success) {
    resetMessage.textContent = text;
    resetMessage.classList.toggle("success", success);
    resetMessage.hidden = false;
}

resetForm?.addEventListener("submit", async event => {
    event.preventDefault();
    const button = resetForm.querySelector('button[type="submit"]');
    button.disabled = true;
    try {
        const response = await fetch(`../../control/passwordResetControl.php?action=${resetForm.dataset.action}`, {
            method: "POST",
            body: new FormData(resetForm),
            credentials: "same-origin"
        });
        const data = await response.json();
        showReset(data.message, data.success);
        if (data.success) resetForm.hidden = true;
    } catch {
        showReset("Impossible de contacter le serveur. Réessaie.", false);
    } finally {
        button.disabled = false;
    }
});
