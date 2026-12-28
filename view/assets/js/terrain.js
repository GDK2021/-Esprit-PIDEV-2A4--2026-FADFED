/**
 * Terrain organique (remplace le damier) : parcelles en quinconce, formes et décalages irréguliers
 * mais déterministes, chemin sinueux, reliefs doux, aperçu fantôme et animation de plantation.
 *
 *   const t = Terrain.create(container, { onCellClick(cell, element, event) {} });
 *   t.setMap({ id_map, lignes, colonnes, bloquees: [[l,c]], theme });
 *   t.setTrees([{ ligne, colonne, nom, icone, image, ... }]);
 *   t.setGhost(typeOrNull); t.setLocked(bool); t.select({ligne,colonne}|null); t.pop(l, c);
 *   mode "editor" : toutes les cases sont cliquables (administration des emplacements bloqués).
 */
(function () {
    "use strict";

    function hash(l, c, salt) {
        let h = (l * 73856093) ^ (c * 19349663) ^ ((salt || 0) * 83492791);
        h = (h ^ (h >>> 13)) * 1274126177;
        return ((h ^ (h >>> 16)) >>> 0) / 4294967295;
    }

    const SHAPES = [
        "58% 42% 55% 45% / 48% 56% 44% 52%",
        "46% 54% 42% 58% / 55% 45% 55% 45%",
        "54% 46% 60% 40% / 44% 58% 42% 56%",
        "42% 58% 48% 52% / 58% 44% 56% 42%"
    ];

    function treeVisual(type, className) {
        if (type && type.image) {
            const img = document.createElement("img");
            img.className = className + " is-img";
            img.src = "../" + type.image;
            img.alt = "";
            img.draggable = false;
            return img;
        }
        const span = document.createElement("span");
        span.className = className;
        span.textContent = (type && type.icone) || "🌳";
        span.setAttribute("aria-hidden", "true");
        return span;
    }

    function cellName(l, c) {
        return String.fromCharCode(64 + (c > 26 ? 26 : c)) + l;
    }

    function create(container, options) {
        const opts = Object.assign({ mode: "garden", onCellClick: null }, options || {});
        const state = { map: null, trees: [], ghost: null, locked: false, selected: null };
        container.classList.add("terrain");
        container.dataset.mode = opts.mode;

        function layout() {
            const { lignes, colonnes } = state.map;
            const unitsX = colonnes + 0.5;
            container.style.setProperty("--ratio", String(unitsX / (lignes * 0.9)));
            return { unitsX, pitch: 100 / lignes };
        }

        function backdrop(map) {
            const wrap = document.createElement("div");
            wrap.className = "t-backdrop";
            wrap.setAttribute("aria-hidden", "true");
            for (let i = 0; i < 3; i++) {
                const hill = document.createElement("span");
                hill.className = "t-hill";
                hill.style.left = Math.round(hash(map.id_map, i, 1) * 70 + 5) + "%";
                hill.style.top = Math.round(hash(map.id_map, i, 2) * 60 + 8) + "%";
                hill.style.width = Math.round(hash(map.id_map, i, 3) * 25 + 30) + "%";
                hill.style.height = Math.round(hash(map.id_map, i, 4) * 25 + 28) + "%";
                wrap.append(hill);
            }
            const ns = "http://www.w3.org/2000/svg";
            const svg = document.createElementNS(ns, "svg");
            svg.setAttribute("viewBox", "0 0 100 100");
            svg.setAttribute("preserveAspectRatio", "none");
            const y1 = 62 + hash(map.id_map, 1, 5) * 26;
            const y2 = 10 + hash(map.id_map, 2, 5) * 26;
            const d = `M -4 ${y1} C 24 ${y1 - 34}, 40 ${y1 + 22}, 58 ${(y1 + y2) / 2} S 90 ${y2 - 18}, 104 ${y2}`;
            ["t-path-edge", "t-path"].forEach(cls => {
                const p = document.createElementNS(ns, "path");
                p.setAttribute("d", d);
                p.setAttribute("class", cls);
                p.setAttribute("vector-effect", "non-scaling-stroke");
                svg.append(p);
            });
            wrap.append(svg);
            return wrap;
        }

        function render() {
            container.replaceChildren();
            if (!state.map) return;
            const map = state.map;
            container.className = "terrain theme-" + map.theme;
            container.dataset.mode = opts.mode;
            container.classList.toggle("is-locked", state.locked);
            container.classList.toggle("can-ghost", !!state.ghost && !state.locked);
            const { unitsX, pitch } = layout();
            container.append(backdrop(map));

            const treeAt = new Map(state.trees.map(t => [t.ligne + "-" + t.colonne, t]));
            const blocked = new Set((map.bloquees || []).map(b => b[0] + "-" + b[1]));
            const size = (0.74 / unitsX) * 100;

            for (let l = 1; l <= map.lignes; l++) {
                for (let c = 1; c <= map.colonnes; c++) {
                    const key = l + "-" + c;
                    const tree = treeAt.get(key);
                    const isBlocked = blocked.has(key);
                    const stagger = l % 2 === 0 ? 0.5 : 0;
                    const jx = (hash(l, c, 1) - 0.5) * 0.22;
                    const jy = (hash(l, c, 2) - 0.5) * 0.16;
                    const x = ((c - 0.5 + stagger + jx) / unitsX) * 100;
                    const y = (l - 0.5 + jy) * pitch;

                    const interactive = opts.mode === "editor" || !isBlocked;
                    const cell = document.createElement(interactive ? "button" : "div");
                    if (interactive) cell.type = "button";
                    cell.className = "t-cell";
                    cell.dataset.l = String(l);
                    cell.dataset.c = String(c);
                    cell.style.left = x + "%";
                    cell.style.top = y + "%";
                    cell.style.width = size + "%";
                    cell.style.borderRadius = SHAPES[Math.floor(hash(l, c, 3) * SHAPES.length)];
                    cell.style.setProperty("--tilt", ((hash(l, c, 4) - 0.5) * 14).toFixed(1) + "deg");
                    cell.style.setProperty("--delay", (hash(l, c, 5) * 2.4).toFixed(2) + "s");

                    if (isBlocked) {
                        cell.classList.add("blocked", hash(l, c, 6) > 0.5 ? "rock" : "pond");
                        const deco = document.createElement("span");
                        deco.className = "t-deco";
                        deco.textContent = cell.classList.contains("rock") ? "🪨" : "💧";
                        deco.setAttribute("aria-hidden", "true");
                        cell.append(deco);
                        if (interactive) cell.setAttribute("aria-label", `Emplacement ${cellName(l, c)} bloqué`);
                    } else if (tree) {
                        cell.classList.add("planted");
                        cell.append(treeVisual(tree, "t-tree"));
                        cell.setAttribute("aria-label", `Case ${cellName(l, c)}, ${tree.nom}`);
                    } else {
                        cell.classList.add("free");
                        if (state.ghost) cell.append(treeVisual(state.ghost, "t-ghost"));
                        cell.setAttribute("aria-label", `Case ${cellName(l, c)}, libre`);
                    }
                    if (state.selected && state.selected.ligne === l && state.selected.colonne === c) {
                        cell.classList.add("selected");
                    }
                    if (interactive) {
                        cell.addEventListener("click", event => {
                            if (opts.onCellClick) {
                                opts.onCellClick({ ligne: l, colonne: c, tree: tree || null, blocked: isBlocked }, cell, event);
                            }
                        });
                    }
                    container.append(cell);
                }
            }
        }

        return {
            setMap(map) { state.map = map; render(); },
            setTrees(trees) { state.trees = trees || []; render(); },
            setGhost(type) { state.ghost = type || null; render(); },
            setLocked(value) { state.locked = !!value; render(); },
            select(sel) {
                // simple bascule de classe : les éléments restent valides (ancrage des bulles)
                state.selected = sel;
                container.querySelectorAll(".t-cell.selected").forEach(n => n.classList.remove("selected"));
                if (sel) {
                    const n = container.querySelector(`.t-cell[data-l="${sel.ligne}"][data-c="${sel.colonne}"]`);
                    if (n) n.classList.add("selected");
                }
            },
            /** met à jour plusieurs aspects d'un coup (un seul rendu) */
            update(next) {
                if ("map" in next) state.map = next.map;
                if ("trees" in next) state.trees = next.trees || [];
                if ("locked" in next) state.locked = !!next.locked;
                if ("ghost" in next) state.ghost = next.ghost || null;
                if ("selected" in next) state.selected = next.selected;
                render();
            },
            refresh: render,
            /** animation de plantation : anneau + pétales + pousse de l'arbre */
            pop(l, c) {
                const cell = container.querySelector(`.t-cell[data-l="${l}"][data-c="${c}"]`);
                if (!cell) return;
                cell.classList.add("just-planted");
                for (let i = 0; i < 6; i++) {
                    const p = document.createElement("span");
                    p.className = "t-petal";
                    p.style.setProperty("--a", i * 60 + "deg");
                    cell.append(p);
                }
                setTimeout(() => cell.querySelectorAll(".t-petal").forEach(p => p.remove()), 1000);
                setTimeout(() => cell.classList.remove("just-planted"), 1200);
            }
        };
    }

    window.Terrain = { create, treeVisual, cellName };
})();
