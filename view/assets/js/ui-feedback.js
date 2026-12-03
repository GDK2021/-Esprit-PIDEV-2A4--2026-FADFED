/**
 * Notifications et confirmations intégrées au thème (aucun alert() / confirm() natif).
 *
 *   Ui.toast("Message", { type: "success|error|info", anchor, duration, action })
 *       - sans anchor : toast en haut de l'écran
 *       - avec anchor (élément, événement souris ou {x, y}) : petite bulle juste en dessous
 *   Ui.confirm("Question ?", { anchor, confirmLabel, cancelLabel, danger, title }) -> Promise<boolean>
 *   Ui.popover({ title, message, actions: [{ label, href, primary, onClick }], anchor }) -> Promise<index|-1>
 */
(function () {
    "use strict";

    const ICONS = {
        success: '<path d="M8.5 12.5l2.5 2.5 4.5-5"/><circle cx="12" cy="12" r="9"/>',
        error: '<circle cx="12" cy="12" r="9"/><path d="M12 8v5M12 16h.01"/>',
        info: '<circle cx="12" cy="12" r="9"/><path d="M12 11v5M12 8h.01"/>',
        lock: '<rect x="5" y="11" width="14" height="9" rx="2"/><path d="M8 11V8a4 4 0 0 1 8 0v3"/>'
    };

    function icon(name) {
        const svg = document.createElementNS("http://www.w3.org/2000/svg", "svg");
        svg.setAttribute("viewBox", "0 0 24 24");
        svg.setAttribute("width", "18");
        svg.setAttribute("height", "18");
        svg.setAttribute("fill", "none");
        svg.setAttribute("stroke", "currentColor");
        svg.setAttribute("stroke-width", "2.2");
        svg.setAttribute("stroke-linecap", "round");
        svg.setAttribute("stroke-linejoin", "round");
        svg.setAttribute("aria-hidden", "true");
        svg.innerHTML = ICONS[name] || ICONS.info;
        return svg;
    }

    function el(tag, className, text) {
        const node = document.createElement(tag);
        if (className) node.className = className;
        if (text !== undefined) node.textContent = text;
        return node;
    }

    /** Point d'ancrage en coordonnées viewport : bas-centre de l'élément ou position du curseur. */
    function anchorRect(anchor) {
        if (!anchor) return null;
        if (anchor instanceof Element) {
            if (!anchor.isConnected) return null; // élément retiré du DOM : on retombe sur l'affichage en haut d'écran
            const r = anchor.getBoundingClientRect();
            return { x: r.left + r.width / 2, top: r.top, bottom: r.bottom };
        }
        if (typeof anchor.clientX === "number") {
            return { x: anchor.clientX, top: anchor.clientY - 6, bottom: anchor.clientY + 14 };
        }
        if (typeof anchor.x === "number") {
            return { x: anchor.x, top: anchor.y - 6, bottom: anchor.y + 14 };
        }
        return null;
    }

    function place(node, anchor) {
        const a = anchorRect(anchor);
        if (!a) return;
        const margin = 12;
        const w = node.offsetWidth;
        const h = node.offsetHeight;
        let left = Math.min(Math.max(a.x - w / 2, margin), window.innerWidth - w - margin);
        let top = a.bottom + 10;
        let below = true;
        if (top + h > window.innerHeight - margin && a.top - h - 10 > margin) {
            top = a.top - h - 10;
            below = false;
        }
        node.style.left = left + "px";
        node.style.top = Math.max(top, margin) + "px";
        node.style.setProperty("--arrow-x", Math.min(Math.max(a.x - left, 18), w - 18) + "px");
        node.classList.toggle("is-above", !below);
    }

    /* ------------------------------ toasts ------------------------------ */

    let region = null;
    function toastRegion() {
        if (!region) {
            region = el("div", "ui-toast-region");
            region.setAttribute("role", "status");
            region.setAttribute("aria-live", "polite");
            document.body.appendChild(region);
        }
        return region;
    }

    function dismiss(node, delay) {
        node.classList.remove("show");
        setTimeout(() => node.remove(), delay || 260);
    }

    function toast(message, options) {
        const opts = Object.assign({ type: "info", anchor: null, duration: 3600, action: null }, options || {});
        const node = el("div", "ui-toast ui-" + opts.type);
        node.append(icon(opts.type === "success" ? "success" : opts.type === "error" ? "error" : "info"));
        node.append(el("span", "ui-toast-text", message));
        if (opts.action) {
            const link = el("a", "ui-toast-action", opts.action.label);
            link.href = opts.action.href;
            node.append(link);
        }

        const bubble = !!anchorRect(opts.anchor);
        if (bubble) {
            node.classList.add("ui-bubble");
            node.setAttribute("role", opts.type === "error" ? "alert" : "status");
            document.body.appendChild(node);
            place(node, opts.anchor);
        } else {
            toastRegion().appendChild(node);
        }
        requestAnimationFrame(() => node.classList.add("show"));
        const timer = setTimeout(() => dismiss(node), opts.duration);
        node.addEventListener("pointerenter", () => clearTimeout(timer), { once: true });
        node.addEventListener("click", event => {
            if (!event.target.closest("a")) dismiss(node);
        });
        return node;
    }

    /* ------------------------------ popover / confirm ------------------------------ */

    let current = null; // { node, close }

    function popover(config) {
        if (current) current.close(-1);
        return new Promise(resolve => {
            const previousFocus = document.activeElement;
            const node = el("div", "ui-pop");
            const uid = "ui-pop-" + Math.random().toString(36).slice(2, 8);
            node.setAttribute("role", "alertdialog");
            node.setAttribute("aria-describedby", uid + "-msg");
            if (config.title) {
                node.setAttribute("aria-labelledby", uid + "-title");
                const title = el("p", "ui-pop-title", config.title);
                title.id = uid + "-title";
                node.append(title);
            }
            const message = el("p", "ui-pop-message", config.message || "");
            message.id = uid + "-msg";
            node.append(message);

            const row = el("div", "ui-pop-actions");
            const buttons = [];
            (config.actions || []).forEach((action, index) => {
                const control = action.href ? el("a", "ui-pop-btn", action.label) : el("button", "ui-pop-btn", action.label);
                if (action.href) control.href = action.href;
                else control.type = "button";
                if (action.primary) control.classList.add("primary");
                if (action.danger) control.classList.add("danger");
                control.addEventListener("click", () => {
                    if (action.onClick) action.onClick();
                    close(index);
                });
                buttons.push(control);
                row.append(control);
            });
            node.append(row);
            document.body.appendChild(node);

            const anchored = !!anchorRect(config.anchor);
            node.classList.add(anchored ? "is-anchored" : "is-top");
            if (anchored) place(node, config.anchor);

            let closed = false;
            function close(result) {
                if (closed) return;
                closed = true;
                document.removeEventListener("pointerdown", onOutside, true);
                document.removeEventListener("keydown", onKey, true);
                window.removeEventListener("resize", reposition);
                window.removeEventListener("scroll", reposition, true);
                dismiss(node, 160);
                current = null;
                if (previousFocus && previousFocus.isConnected && result === -1) previousFocus.focus({ preventScroll: true });
                resolve(result);
            }
            function onOutside(event) {
                if (!node.contains(event.target)) close(-1);
            }
            function onKey(event) {
                if (event.key === "Escape") {
                    event.preventDefault();
                    close(-1);
                } else if (event.key === "Tab" && buttons.length) {
                    const first = buttons[0];
                    const last = buttons[buttons.length - 1];
                    if (event.shiftKey && document.activeElement === first) { event.preventDefault(); last.focus(); }
                    else if (!event.shiftKey && document.activeElement === last) { event.preventDefault(); first.focus(); }
                }
            }
            function reposition() {
                if (anchored) place(node, config.anchor instanceof Element ? config.anchor : config.anchor);
            }
            current = { node, close };
            // l'événement qui a ouvert la bulle ne doit pas la refermer immédiatement
            setTimeout(() => document.addEventListener("pointerdown", onOutside, true), 0);
            document.addEventListener("keydown", onKey, true);
            window.addEventListener("resize", reposition);
            window.addEventListener("scroll", reposition, true);
            requestAnimationFrame(() => {
                node.classList.add("show");
                const preferred = buttons.find(b => b.classList.contains("primary")) || buttons[0];
                if (preferred) preferred.focus({ preventScroll: true });
            });
        });
    }

    function confirm(message, options) {
        const opts = Object.assign({ confirmLabel: "Confirmer", cancelLabel: "Annuler", danger: false, title: "", anchor: null }, options || {});
        return popover({
            title: opts.title,
            message,
            anchor: opts.anchor,
            actions: [
                { label: opts.cancelLabel },
                { label: opts.confirmLabel, primary: true, danger: opts.danger }
            ]
        }).then(index => index === 1);
    }

    window.Ui = { toast, confirm, popover };
})();
