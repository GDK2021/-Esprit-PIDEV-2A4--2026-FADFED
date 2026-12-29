const themeStorageKey = "fadfed-theme";

const applyTheme = theme => {
    const isDark = theme === "dark";
    document.documentElement.dataset.theme = isDark ? "dark" : "light";

    document.querySelectorAll("[data-theme-toggle]").forEach(button => {
        button.setAttribute("aria-checked", String(isDark));
    });
};

applyTheme(localStorage.getItem(themeStorageKey) === "dark" ? "dark" : "light");

document.addEventListener("click", event => {
    const target = event.target;
    if (!(target instanceof Node)) return;

    if (target instanceof Element) {
        const themeToggle = target.closest("[data-theme-toggle]");
        if (themeToggle instanceof HTMLButtonElement) {
            const nextTheme = document.documentElement.dataset.theme === "dark" ? "light" : "dark";
            localStorage.setItem(themeStorageKey, nextTheme);
            applyTheme(nextTheme);
        }
    }

    document.querySelectorAll(".profile-menu[open], .nav-more[open]").forEach(menu => {
        if (!menu.contains(target)) {
            menu.open = false;
        }
    });
});
