(function () {
    "use strict";
    const info = document.getElementById("streak-info").dataset;
    const today = info.tree ? `un arbre offert (${info.tree})` : `+${info.coins} pièces`;
    const tomorrow = info.next === "0" ? "un arbre offert" : `+${info.next} pièces`;
    Ui.toast(`Jour ${info.days} : ${today}. Demain : ${tomorrow}.`, { type: "success", duration: 6000 });
})();
