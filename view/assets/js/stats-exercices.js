'use strict';

const statsMessage = document.getElementById('stats-message');
const statsCharts = [];

function afficherStat(id, valeur) {
    document.getElementById(id).textContent = valeur;
}

const COULEURS = ['#477f9d', '#e0956b', '#6aa57a', '#b58bc7', '#d9b94a', '#c9656b', '#5f6f8f', '#8cb8c9'];
const dessins = [];

function couper(texte, max) {
    texte = String(texte);
    return texte.length > max ? texte.slice(0, max - 1) + '…' : texte;
}

function dessiner(canvas, type, labels, donnees) {
    const largeur = canvas.parentElement.clientWidth || 400;
    const hauteur = canvas.parentElement.clientHeight || 280;
    const ratio = window.devicePixelRatio || 1;
    canvas.width = largeur * ratio;
    canvas.height = hauteur * ratio;
    canvas.style.width = largeur + 'px';
    canvas.style.height = hauteur + 'px';
    const ctx = canvas.getContext('2d');
    ctx.setTransform(ratio, 0, 0, ratio, 0, 0);
    ctx.clearRect(0, 0, largeur, hauteur);
    ctx.font = '12px sans-serif';
    ctx.textBaseline = 'middle';

    if (!donnees.length || donnees.every(v => v === 0)) {
        ctx.fillStyle = '#68758a';
        ctx.textAlign = 'center';
        ctx.fillText('Pas encore de données', largeur / 2, hauteur / 2);
        return;
    }

    if (type === 'doughnut') {
        const total = donnees.reduce((a, b) => a + b, 0);
        const rayon = Math.min(hauteur - 20, largeur * 0.5) / 2;
        const cx = rayon + 10, cy = hauteur / 2;
        let angle = -Math.PI / 2;
        donnees.forEach((v, i) => {
            const part = (v / total) * Math.PI * 2;
            ctx.beginPath();
            ctx.arc(cx, cy, rayon, angle, angle + part);
            ctx.arc(cx, cy, rayon * 0.55, angle + part, angle, true);
            ctx.closePath();
            ctx.fillStyle = COULEURS[i % COULEURS.length];
            ctx.fill();
            angle += part;
        });
        ctx.textAlign = 'left';
        labels.forEach((l, i) => {
            const y = 20 + i * 22;
            ctx.fillStyle = COULEURS[i % COULEURS.length];
            ctx.fillRect(cx + rayon + 24, y - 6, 12, 12);
            ctx.fillStyle = '#23344d';
            ctx.fillText(`${couper(l, 22)} (${donnees[i]})`, cx + rayon + 42, y);
        });
        return;
    }

    donnees = donnees.map(v => Math.max(0, v));
    const marge = { g: 36, d: 12, h: 14, b: 46 };
    const zoneL = largeur - marge.g - marge.d;
    const zoneH = hauteur - marge.h - marge.b;
    const max = Math.max(...donnees, 1);
    const haut = Math.ceil(max);
    ctx.strokeStyle = '#e5e9ef';
    ctx.fillStyle = '#68758a';
    ctx.textAlign = 'right';
    const graduations = Math.min(haut, 5);
    for (let i = 0; i <= graduations; i++) {
        const valeur = (haut / graduations) * i;
        const y = marge.h + zoneH - (valeur / haut) * zoneH;
        ctx.beginPath(); ctx.moveTo(marge.g, y); ctx.lineTo(largeur - marge.d, y); ctx.stroke();
        ctx.fillText(Number.isInteger(valeur) ? valeur : valeur.toFixed(1), marge.g - 6, y);
    }
    const pas = zoneL / donnees.length;
    ctx.textAlign = 'center';
    donnees.forEach((v, i) => {
        const x = marge.g + pas * i + pas / 2;
        const y = marge.h + zoneH - (v / haut) * zoneH;
        if (type === 'bar') {
            const w = Math.min(pas * 0.6, 48);
            ctx.fillStyle = COULEURS[0];
            ctx.fillRect(x - w / 2, y, w, marge.h + zoneH - y);
        }
        ctx.fillStyle = '#68758a';
        ctx.fillText(couper(labels[i], Math.max(6, Math.floor(pas / 7))), x, hauteur - marge.b + 18);
    });
    if (type === 'line') {
        ctx.strokeStyle = COULEURS[0];
        ctx.lineWidth = 2;
        ctx.beginPath();
        donnees.forEach((v, i) => {
            const x = marge.g + pas * i + pas / 2;
            const y = marge.h + zoneH - (v / haut) * zoneH;
            i === 0 ? ctx.moveTo(x, y) : ctx.lineTo(x, y);
        });
        ctx.stroke();
        donnees.forEach((v, i) => {
            const x = marge.g + pas * i + pas / 2;
            const y = marge.h + zoneH - (v / haut) * zoneH;
            ctx.fillStyle = COULEURS[0];
            ctx.beginPath(); ctx.arc(x, y, 3.5, 0, Math.PI * 2); ctx.fill();
        });
    }
}

function creerGraphique(id, type, labels, donnees) {
    const canvas = document.getElementById(id);
    if (!canvas) return;
    dessins.push(() => dessiner(canvas, type, labels, donnees));
    dessiner(canvas, type, labels, donnees);
}

window.addEventListener('resize', () => dessins.forEach(f => f()));

async function chargerStatistiques() {
    try {
        const response = await fetch('../../control/statsExercicesControl.php', {
            headers: { 'Accept': 'application/json' },
            cache: 'no-store'
        });
        const data = await response.json();
        if (!response.ok || !data.success) throw new Error(data.message || 'Erreur de chargement.');

        afficherStat('stat-seances', data.resume.nb_seances);
        afficherStat('stat-patients', data.resume.nb_patients);
        afficherStat('stat-exercices', data.resume.nb_exercices_actifs);
        afficherStat('stat-baisse', data.resume.baisse_moyenne === null ? '—' : `${data.resume.baisse_moyenne} / 10`);

        creerGraphique('chart-categories', 'doughnut', data.categories.map(x => x.nom_categorie), data.categories.map(x => Number(x.total)));
        creerGraphique('chart-semaines', 'line', data.hebdomadaire.map(x => x.semaine), data.hebdomadaire.map(x => Number(x.total)));
        creerGraphique('chart-pratiques', 'bar', data.plus_pratiques.map(x => x.titre_exercice), data.plus_pratiques.map(x => Number(x.total)));
        creerGraphique('chart-baisse', 'bar', data.baisse_par_exercice.map(x => x.titre_exercice), data.baisse_par_exercice.map(x => Number(x.baisse_moyenne)));

        statsMessage.hidden = true;
    } catch (error) {
        statsMessage.textContent = error.message || 'Une erreur est survenue.';
        statsMessage.classList.add('stats-error');
    }
}

document.addEventListener('DOMContentLoaded', chargerStatistiques);
