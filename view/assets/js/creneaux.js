(() => {
    'use strict';
    const page = document.getElementById('patient-rv');
    if (!page) return;
    const pro = document.getElementById('rv-pro');
    const jour = document.getElementById('rv-jour');
    const slot = document.getElementById('rv-date');
    let demande = 0;

    const vider = texte => slot.replaceChildren(new Option(texte, ''));

    async function charger() {
        const numero = ++demande;
        vider('-- Choisissez un professionnel et un jour --');
        if (!pro.value || !jour.value) return;
        try {
            const params = new URLSearchParams({ action: 'creneaux', id_pro: pro.value, jour: jour.value });
            const reponse = await fetch(`${page.dataset.api}?${params}`, { credentials: 'same-origin' });
            const data = await reponse.json();
            if (numero !== demande) return;
            if (!data.success) throw new Error(data.message);
            vider(data.creneaux.length ? '-- Choisissez une heure --' : 'Aucun créneau ce jour');
            data.creneaux.forEach(h => slot.add(new Option(h, `${jour.value}T${h}`)));
        } catch (error) {
            vider('Impossible de charger les créneaux');
        }
    }

    pro.addEventListener('change', charger);
    jour.addEventListener('change', charger);
    document.getElementById('rv-book-form').addEventListener('reset', () => setTimeout(charger));
})();
