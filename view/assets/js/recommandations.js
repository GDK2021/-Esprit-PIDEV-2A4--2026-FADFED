'use strict';

const recoPage = document.getElementById('recommandations-page');
const recoForm = document.getElementById('recommandations-form');
const recoStress = document.getElementById('reco-stress');
const recoStressValue = document.getElementById('reco-stress-value');
const recoMessage = document.getElementById('reco-message');
const recoList = document.getElementById('reco-list');
const recoSummary = document.getElementById('reco-summary');

recoStress.addEventListener('input', () => { recoStressValue.textContent = recoStress.value; });

function elementTexte(tag, classe, contenu) {
    const element = document.createElement(tag);
    if (classe) element.className = classe;
    element.textContent = contenu;
    return element;
}

function afficherRecommandations(data) {
    recoList.replaceChildren();
    recoSummary.hidden = false;
    recoSummary.textContent = data.a_historique
        ? `Votre historique : ${data.nb_seances_personnelles} séance(s). Baisse moyenne déclarée : ${data.baisse_moyenne_personnelle ?? 'non disponible'} / 10.`
        : 'Aucun historique personnel pour le moment. Les suggestions sont basées sur les exercices actifs disponibles.';

    data.exercices.forEach(exercice => {
        const card = document.createElement('article');
        card.className = 'garden-card reco-card';
        card.append(elementTexte('p', 'reco-category', exercice.nom_categorie));
        card.append(elementTexte('h2', '', exercice.titre_exercice));
        card.append(elementTexte('p', 'reco-description', exercice.description));
        card.append(elementTexte('p', 'reco-details', `${exercice.niveau} · ${exercice.duree_minutes} min`));
        if (exercice.nb_seances_personnelles > 0) {
            card.append(elementTexte('p', 'reco-history', `Déjà réalisé ${exercice.nb_seances_personnelles} fois · baisse moyenne déclarée : ${exercice.baisse_personnelle ?? '—'} / 10`));
        }
        const link = document.createElement('a');
        link.className = 'garden-button';
        link.href = `exercices.php`;
        link.textContent = 'Consulter les exercices';
        card.append(link);
        recoList.append(card);
    });
}

async function chargerRecommandations(event) {
    if (event) event.preventDefault();
    recoMessage.textContent = 'Chargement des recommandations…';
    recoList.replaceChildren();
    recoSummary.hidden = true;

    try {
        const url = `../../control/recommandationControl.php?stress=${encodeURIComponent(recoStress.value)}`;
        const response = await fetch(url, { headers: { 'Accept': 'application/json' }, cache: 'no-store' });
        const data = await response.json();
        if (!response.ok || !data.success) throw new Error(data.message || 'Erreur de chargement.');
        recoMessage.textContent = data.message;
        afficherRecommandations(data);
    } catch (error) {
        recoMessage.textContent = error.message || 'Une erreur est survenue.';
    }
}

recoForm.addEventListener('submit', chargerRecommandations);
document.addEventListener('DOMContentLoaded', () => chargerRecommandations());
