const dashboardMessage = document.getElementById("dashboard-message");
const dashboardWorkspace = document.getElementById("dashboard-workspace");
const dailySvg = document.getElementById("dashboard-daily-svg");
const statusChart = document.getElementById("dashboard-status-chart");
const svgNamespace = "http://www.w3.org/2000/svg";
const statusItems = [
    { key: "active", label: "En cours", color: "#7fb3d5" },
    { key: "pending_pickup", label: "Récupération à confirmer", color: "#e6c971" },
    { key: "collected", label: "Récupérées", color: "#9cc5a1" },
    { key: "refused", label: "Refusées", color: "#e4a08a" },
    { key: "not_collected", label: "Non récupérées", color: "#b39ddb" }
];

function addSvgElement(name, attributes, text = "") {
    const element = document.createElementNS(svgNamespace, name);
    for (const [attribute, value] of Object.entries(attributes)) {
        element.setAttribute(attribute, value);
    }
    if (text) {
        element.textContent = text;
    }
    dailySvg.appendChild(element);
    return element;
}

function renderDailyChart(days) {
    dailySvg.replaceChildren();
    const dailyChart = document.getElementById("dashboard-daily-chart");
    dailyChart.setAttribute("aria-label", `Réservations des 7 derniers jours : ${
        days.map(day => {
            const date = new Date(`${day.date}T12:00:00`);
            const label = new Intl.DateTimeFormat("fr-FR", {
                weekday: "long", day: "numeric", month: "long"
            }).format(date);
            return `${label}, ${day.total}`;
        }).join("; ")
    }.`);
    const chart = { left: 48, right: 680, top: 22, bottom: 208 };
    const maxValue = Math.max(1, ...days.map(day => Number(day.total)));
    const step = (chart.bottom - chart.top) / 4;

    for (let index = 0; index <= 4; index += 1) {
        const y = chart.bottom - index * step;
        const value = Math.round(maxValue * index / 4);
        addSvgElement("line", {
            x1: chart.left, y1: y, x2: chart.right, y2: y, class: "dashboard-grid-line"
        });
        addSvgElement("text", {
            x: chart.left - 10, y: y + 4, "text-anchor": "end", class: "dashboard-axis-label"
        }, String(value));
    }

    const slotWidth = (chart.right - chart.left) / days.length;
    const barWidth = Math.min(48, slotWidth * 0.56);
    days.forEach((day, index) => {
        const value = Number(day.total);
        const height = value === 0 ? 0 : Math.max(3, (value / maxValue) * (chart.bottom - chart.top));
        const x = chart.left + slotWidth * index + (slotWidth - barWidth) / 2;
        const date = new Date(`${day.date}T12:00:00`);
        const label = new Intl.DateTimeFormat("fr-FR", { weekday: "short" }).format(date);
        if (value > 0) {
            addSvgElement("rect", {
                x, y: chart.bottom - height, width: barWidth, height, rx: 8,
                class: "dashboard-chart-bar"
            });
            addSvgElement("text", {
                x: x + barWidth / 2, y: chart.bottom - height - 9,
                "text-anchor": "middle", class: "dashboard-bar-value"
            }, String(value));
        }
        addSvgElement("text", {
            x: x + barWidth / 2, y: chart.bottom + 25,
            "text-anchor": "middle", class: "dashboard-axis-label"
        }, label);
    });
}

function renderStatusChart(stats) {
    statusChart.replaceChildren();
    const total = Number(stats.total);
    statusChart.setAttribute("aria-label", `Répartition des ${total} réservations : ${
        statusItems.map(item => `${item.label}, ${stats[item.key]}`).join("; ")
    }.`);
    for (const item of statusItems) {
        const value = Number(stats[item.key]);
        const row = document.createElement("div");
        row.className = "dashboard-status-item";

        const heading = document.createElement("div");
        heading.className = "dashboard-status-heading";
        const label = document.createElement("span");
        label.textContent = item.label;
        const count = document.createElement("strong");
        count.textContent = new Intl.NumberFormat("fr-FR").format(value);
        heading.append(label, count);

        const track = document.createElement("div");
        track.className = "dashboard-status-track";
        track.setAttribute("aria-hidden", "true");
        const bar = document.createElement("span");
        bar.className = "dashboard-status-bar";
        bar.style.width = total === 0 ? "0%" : `${Math.min(100, (value / total) * 100)}%`;
        bar.style.backgroundColor = item.color;
        track.appendChild(bar);
        row.append(heading, track);
        statusChart.appendChild(row);
    }
}

function displayError(message) {
    dashboardMessage.textContent = message;
    dashboardMessage.classList.add("error");
}

async function loadDashboard() {
    try {
        const response = await fetch("../../control/pharmacyControl.php?action=pharmacist-dashboard", {
            credentials: "same-origin",
            headers: { Accept: "application/json" }
        });
        let data;
        try {
            data = await response.json();
        } catch {
            throw new Error("Le serveur a renvoyé une réponse invalide.");
        }
        if (!response.ok || !data.success) {
            throw new Error(data.message || "Le tableau de bord n’a pas pu être chargé.");
        }

        const numberFormat = new Intl.NumberFormat("fr-FR");
        document.getElementById("dashboard-total").textContent = numberFormat.format(data.stats.total);
        document.getElementById("dashboard-active").textContent = numberFormat.format(data.stats.active);
        document.getElementById("dashboard-pending").textContent = numberFormat.format(data.stats.pending_pickup);
        document.getElementById("dashboard-collected").textContent = numberFormat.format(data.stats.collected);
        renderDailyChart(data.daily_reservations);
        renderStatusChart(data.stats);
        dashboardMessage.hidden = true;
        dashboardWorkspace.hidden = false;
    } catch (error) {
        displayError(error.message);
    }
}

loadDashboard();
