const assistantWidget = document.getElementById("pharmacist-ai");
const assistantToggle = document.getElementById("pharmacist-ai-toggle");
const assistantPanel = document.getElementById("pharmacist-ai-panel");
const assistantClose = document.getElementById("pharmacist-ai-close");
const assistantMessages = document.getElementById("pharmacist-ai-messages");
const assistantForm = document.getElementById("pharmacist-ai-form");
const assistantInput = document.getElementById("pharmacist-ai-input");
const assistantSend = document.getElementById("pharmacist-ai-send");
const assistantHistory = [];

function appendAssistantMessage(role, text, isError = false) {
    const message = document.createElement("article");
    message.className = `pharmacist-ai-message ${role}${isError ? " error" : ""}`;
    const label = document.createElement("span");
    label.textContent = role === "user" ? "Vous" : "Conseiller IA";
    const content = document.createElement("p");
    content.textContent = text;
    message.append(label, content);
    assistantMessages.appendChild(message);
    assistantMessages.scrollTop = assistantMessages.scrollHeight;
    return message;
}

function setAssistantOpen(open) {
    assistantPanel.hidden = !open;
    assistantToggle.setAttribute("aria-expanded", String(open));
    if (open) {
        assistantInput.focus();
    } else {
        assistantToggle.focus();
    }
}

async function askAssistant(message) {
    if (!message || assistantSend.disabled) {
        return;
    }

    assistantInput.value = "";
    appendAssistantMessage("user", message);
    assistantSend.disabled = true;
    assistantInput.disabled = true;
    for (const prompt of document.querySelectorAll("[data-ai-prompt]")) {
        prompt.disabled = true;
    }
    const pendingMessage = appendAssistantMessage("assistant", "J’analyse votre stock et vos réservations…");

    try {
        const body = new URLSearchParams({
            csrf_token: assistantWidget.dataset.csrf,
            message,
            history: JSON.stringify(assistantHistory.slice(-8))
        });
        const response = await fetch("../../control/pharmacyControl.php?action=pharmacist-ai", {
            method: "POST",
            credentials: "same-origin",
            headers: {
                Accept: "application/json",
                "Content-Type": "application/x-www-form-urlencoded;charset=UTF-8"
            },
            body
        });
        let data;
        try {
            data = await response.json();
        } catch {
            throw new Error("Le serveur a renvoyé une réponse invalide.");
        }
        if (!response.ok || !data.success || typeof data.answer !== "string") {
            throw new Error(data.message || "Le conseiller IA n’a pas pu répondre.");
        }

        pendingMessage.remove();
        appendAssistantMessage("assistant", data.answer);
        assistantHistory.push(
            { role: "user", content: message },
            { role: "assistant", content: data.answer }
        );
        if (assistantHistory.length > 8) {
            assistantHistory.splice(0, assistantHistory.length - 8);
        }
    } catch (error) {
        pendingMessage.remove();
        appendAssistantMessage("assistant", error.message, true);
    } finally {
        assistantSend.disabled = false;
        assistantInput.disabled = false;
        for (const prompt of document.querySelectorAll("[data-ai-prompt]")) {
            prompt.disabled = false;
        }
        assistantInput.focus();
    }
}

assistantToggle.addEventListener("click", () => {
    setAssistantOpen(assistantPanel.hidden);
});
assistantClose.addEventListener("click", () => setAssistantOpen(false));
assistantForm.addEventListener("submit", event => {
    event.preventDefault();
    askAssistant(assistantInput.value.trim());
});
for (const prompt of document.querySelectorAll("[data-ai-prompt]")) {
    prompt.addEventListener("click", () => askAssistant(prompt.dataset.aiPrompt));
}

document.addEventListener("keydown", event => {
    if (event.key === "Escape" && !assistantPanel.hidden) {
        setAssistantOpen(false);
    }
});
