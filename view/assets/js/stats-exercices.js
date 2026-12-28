'use strict';

const statsMessage = document.getElementById('stats-message');
const statsCharts = [];

function afficherStat(id, valeur) {
    document.getElementById(id).textContent = valeur;
}

function creerGraphique(id, type, labels, donnees, label) {
    const canvas = document.getElementById(id);
    if (!canvas || typeof Chart === 'undefined') return;
    const chart = new Chart(canvas, {
        type,
        data: { labels, datasets: [{ label, data: donnees, borderWidth: 2, tension: 0.25 }] },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: { legend: { display: type !== 'bar' || labels.length <= 6 } },
            scales: type === 'doughnut' ? {} : { y: { beginAtZero: true } }
        }
    });
    statsCharts.push(chart);
}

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

        creerGraphique('chart-categories', 'doughnut', data.categories.map(x => x.nom_categorie), data.categories.map(x => Number(x.total)), 'Séances');
        creerGraphique('chart-semaines', 'line', data.hebdomadaire.map(x => x.semaine), data.hebdomadaire.map(x => Number(x.total)), 'Séances');
        creerGraphique('chart-pratiques', 'bar', data.plus_pratiques.map(x => x.titre_exercice), data.plus_pratiques.map(x => Number(x.total)), 'Séances');
        creerGraphique('chart-baisse', 'bar', data.baisse_par_exercice.map(x => x.titre_exercice), data.baisse_par_exercice.map(x => Number(x.baisse_moyenne)), 'Baisse moyenne');

        statsMessage.hidden = true;
    } catch (error) {
        statsMessage.textContent = error.message || 'Une erreur est survenue.';
        statsMessage.classList.add('stats-error');
    }
}

document.addEventListener('DOMContentLoaded', chargerStatistiques);
