const adminSidebar = document.getElementById("admin-sidebar");
const adminSidebarTooltip = document.getElementById("admin-sidebar-tooltip");

if (adminSidebar && adminSidebarTooltip) {
    const sidebarLinks = adminSidebar.querySelector(".admin-sidebar-links");
    let activeLink = null;

    function showSidebarTooltip(link) {
        if (!document.body.classList.contains("sidebar-collapsed")) return;

        const bounds = link.getBoundingClientRect();
        adminSidebarTooltip.textContent = link.getAttribute("aria-label") || link.textContent.trim();
        adminSidebarTooltip.style.left = `${Math.round(bounds.right + 10)}px`;
        adminSidebarTooltip.style.top = `${Math.round(bounds.top + bounds.height / 2)}px`;
        adminSidebarTooltip.style.transform = "translateY(-50%)";
        adminSidebarTooltip.hidden = false;
        link.setAttribute("aria-describedby", adminSidebarTooltip.id);
        activeLink = link;
    }

    function hideSidebarTooltip(link) {
        link.removeAttribute("aria-describedby");
        if (activeLink === link) {
            adminSidebarTooltip.hidden = true;
            activeLink = null;
        }
    }

    function linkFromEvent(event) {
        return event.target instanceof Element ? event.target.closest(".admin-sidebar-links a") : null;
    }

    sidebarLinks.addEventListener("pointerover", event => {
        const link = linkFromEvent(event);
        if (link && !link.contains(event.relatedTarget)) showSidebarTooltip(link);
    });

    sidebarLinks.addEventListener("pointerout", event => {
        const link = linkFromEvent(event);
        if (link && !link.contains(event.relatedTarget)) hideSidebarTooltip(link);
    });

    sidebarLinks.addEventListener("focusin", event => {
        const link = linkFromEvent(event);
        if (link) showSidebarTooltip(link);
    });

    sidebarLinks.addEventListener("focusout", event => {
        const link = linkFromEvent(event);
        if (link && !link.contains(event.relatedTarget)) hideSidebarTooltip(link);
    });
}
