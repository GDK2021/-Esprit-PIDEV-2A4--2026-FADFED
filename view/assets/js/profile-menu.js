document.addEventListener("click", event => {
    const target = event.target;
    if (!(target instanceof Node)) return;

    document.querySelectorAll(".profile-menu[open]").forEach(menu => {
        if (!menu.contains(target)) {
            menu.open = false;
        }
    });
});
