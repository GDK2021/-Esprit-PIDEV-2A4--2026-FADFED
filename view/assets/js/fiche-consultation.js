(() => {
    'use strict';

    const page = document.getElementById('fiche-page');
    if (!page) return;

    const api = page.dataset.api;
    if (!api) {
        console.error('URL du contrôleur fiche absente (data-api).');
        return;
    }

    const form = document.getElementById('fiche-form');
    const info = document.getElementById('fiche-rv-info');
    const msg = document.getElementById('fiche-message');

    function message(text, success = false) {
        msg.textContent = text;
        msg.classList.toggle('success', success);
        msg.hidden = false;
    }

    async function call(action, data = null) {
        const url = new URL(api, window.location.href);
        url.searchParams.set('action', action);
        url.searchParams.set('id', page.dataset.id);

        const options = {
            method: data ? 'POST' : 'GET',
            credentials: 'same-origin',
            headers: { 'Accept': 'application/json' }
        };
        if (data) options.body = data;

        const response = await fetch(url, options);
        const responseText = await response.text();
        let result;
        try {
            result = JSON.parse(responseText);
        } catch (error) {
            console.error('Réponse PHP non JSON :', responseText);
            throw new Error('Réponse PHP incorrecte. Vérifiez le journal des erreurs PHP.');
        }

        if (!response.ok || !result.success) {
            throw new Error(result.message || `Erreur serveur (${response.status}).`);
        }
        return result;
    }

    async function load() {
        const result = await call('get');
        const appointment = result.rendez_vous;
        info.replaceChildren();

        const title = document.createElement('h2');
        title.textContent = appointment.motif || 'Rendez-vous';
        const date = document.createElement('p');
        date.textContent = `Date : ${new Date(String(appointment.date_rendez_vous).replace(' ', 'T')).toLocaleString('fr-FR')}`;
        info.append(title, date);

        if (result.fiche) {
            form.elements.medicaments.value = result.fiche.medicaments || '';
            form.elements.conseils.value = result.fiche.conseils || '';
            form.elements.compte_rendu.value = result.fiche.compte_rendu || '';
        } else if (page.dataset.role === 'patient') {
            const notice = document.createElement('p');
            notice.textContent = 'Votre professionnel n’a pas encore rempli la fiche.';
            info.append(notice);
        }
        form.hidden = false;

        const bloc = document.getElementById('fiche-historique');
        const liste = bloc.querySelector('ul');
        liste.replaceChildren();
        for (const h of result.historique) {
            const lien = document.createElement('a');
            lien.href = `fiche.php?id=${h.id_rendez_vous}`;
            lien.textContent = `${new Date(h.date_rendez_vous.replace(' ', 'T')).toLocaleDateString('fr-FR')} : ${h.motif}`;
            const item = document.createElement('li');
            item.append(lien);
            liste.append(item);
        }
        bloc.hidden = result.historique.length === 0;
    }

    if (page.dataset.role === 'pro') {
        form.addEventListener('submit', async event => {
            event.preventDefault();
            const data = new FormData(form);
            data.append('csrf_token', page.dataset.csrf || '');
            data.append('id_rendez_vous', page.dataset.id);

            const button = document.getElementById('fiche-save');
            button.disabled = true;
            try {
                const result = await call('save', data);
                message(result.message, true);
            } catch (error) {
                message(error.message);
            } finally {
                button.disabled = false;
            }
        });
    }

    // À l'impression, chaque zone de texte s'agrandit pour montrer tout son contenu.
    window.addEventListener('beforeprint', () => form.querySelectorAll('textarea').forEach(t => {
        t.style.height = 'auto';
        t.style.height = `${t.scrollHeight}px`;
    }));

    load().catch(error => message(error.message));
})();
