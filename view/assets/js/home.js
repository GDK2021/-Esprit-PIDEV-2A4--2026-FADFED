// La bulle répond à l'humeur choisie. Rien n'est envoyé ni enregistré.
const moods = {
    bien: {
        say: "Ça fait plaisir à lire. Garde un peu de ça pour toi.",
        link: ["publications.php", "Lire les publications"],
        mouth: "M70 112q30 30 60 0",
    },
    stress: {
        say: "On souffle un coup. Tu n'as pas à tout régler aujourd'hui.",
        link: ["exercices.php", "Faire un exercice guidé (avec un compte)"],
        mouth: "M72 120q14-10 28 0t28 0",
    },
    triste: {
        say: "C'est permis. En parler à quelqu'un peut alléger.",
        link: ["questionnaire.php", "Trouver un spécialiste (avec un compte)"],
        mouth: "M76 128q24-22 48 0",
    },
    flou: {
        say: "Pas besoin de mots précis pour commencer.",
        link: ["publications.php", "Voir ce que d'autres ont écrit"],
        mouth: "M78 120h44",
    },
};

const say = document.getElementById("talk-say");
const next = document.getElementById("talk-next");
const mouth = document.getElementById("talk-mouth");
const buttons = document.querySelectorAll("[data-mood]");

buttons.forEach(button => button.addEventListener("click", () => {
    const mood = moods[button.dataset.mood];
    buttons.forEach(other => other.setAttribute("aria-pressed", String(other === button)));
    say.textContent = mood.say;
    mouth.setAttribute("d", mood.mouth);
    const link = document.createElement("a");
    [link.href, link.textContent] = mood.link;
    next.replaceChildren(link);
}));
