(() => {
    'use strict';

    const page = document.getElementById('patient-rv');
    if (!page) return;

    const api = page.dataset.api;
    if (!api) {
        console.error('URL du contrôleur rendez-vous absente (data-api).');
        return;
    }
    const form = document.getElementById('rv-book-form');
    const select = document.getElementById('rv-pro');
    const list = document.getElementById('rv-list');
    const empty = document.getElementById('rv-empty');
    const msg = document.getElementById('rv-message');
    const submitButton = document.getElementById('rv-submit');

    function message(text, success = false) {
        msg.textContent = text;
        msg.classList.toggle('success', success);
        msg.hidden = false;
    }

    async function call(action, data = null) {
        const options = {
            method: data ? 'POST' : 'GET',
            credentials: 'same-origin',
            headers: { 'Accept': 'application/json' }
        };
        if (data) options.body = data;

        const response = await fetch(
            `${api}?action=${encodeURIComponent(action)}`,
            options
        );
        const responseText = await response.text();

        let result;
        try {
            result = JSON.parse(responseText);
        } catch (error) {
            console.error('Réponse PHP non JSON :', responseText);
            throw new Error(
                'Réponse PHP incorrecte. Consultez la console du navigateur et le journal PHP.'
            );
        }

        if (!response.ok || !result.success) {
            throw new Error(result.message || `Erreur serveur (${response.status}).`);
        }
        return result;
    }

    const labels = {
        en_attente: 'En attente',
        confirme: 'Confirmé',
        termine: 'Terminé',
        annule: 'Annulé'
    };

    async function loadList() {
        const result = await call('patient-list');
        const appointments = Array.isArray(result.rendez_vous) ? result.rendez_vous : [];
        list.replaceChildren();
        empty.hidden = appointments.length !== 0;

        for (const appointment of appointments) {
            const card = document.createElement('article');
            card.className = 'rv-item';

            const title = document.createElement('h3');
            title.textContent = appointment.motif || 'Rendez-vous';

            const details = document.createElement('p');
            const date = new Date(String(appointment.date_rendez_vous).replace(' ', 'T'));
            details.textContent =
                `Dr ${appointment.pro_prenom} ${appointment.pro_nom} · ${date.toLocaleString('fr-FR')}`;

            const status = document.createElement('span');
            status.className = 'rv-status';
            status.textContent = labels[appointment.statut] || appointment.statut;
            card.append(title, details, status);

            if (appointment.message_patient) {
                const note = document.createElement('p');
                note.textContent = `Votre message : ${appointment.message_patient}`;
                card.append(note);
            }

            if (appointment.id_fiche) {
                const link = document.createElement('a');
                link.className = 'rv-link';
                link.href = `fiche.php?id=${encodeURIComponent(appointment.id_rendez_vous)}`;
                link.textContent = 'Consulter ma fiche de consultation';
                card.append(link);
            }

            if (appointment.statut === 'en_attente') {
                const cancel = document.createElement('button');
                cancel.type = 'button';
                cancel.className = 'rv-button rv-button-light';
                cancel.textContent = 'Annuler la demande';
                cancel.addEventListener('click', async () => {
                    if (!(await Ui.confirm('Annuler cette demande de rendez-vous ?', { danger: true }))) return;
                    const data = new FormData();
                    data.append('csrf_token', page.dataset.csrf || '');
                    data.append('id_rendez_vous', appointment.id_rendez_vous);
                    try {
                        const result = await call('cancel', data);
                        message(result.message, true);
                        await loadList();
                    } catch (error) {
                        message(error.message);
                    }
                });
                card.append(cancel);
            }
            list.append(card);
        }
    }

    form.addEventListener('submit', async event => {
        event.preventDefault();
        msg.hidden = true;

        const selectedOption = select.options[select.selectedIndex];
        const professionalId = String(
            selectedOption?.dataset.proId || selectedOption?.value || ''
        ).trim();

        if (!/^[1-9][0-9]*$/.test(professionalId)) {
            console.error('Option professionnel sélectionnée :', selectedOption?.outerHTML);
            message(
                'La sélection ne contient pas d’identifiant professionnel valide. ' +
                'Le patient ne doit rien saisir : vérifiez la liste des professionnels en base.'
            );
            select.focus();
            return;
        }

        if (!form.reportValidity()) return;

        const data = new FormData(form);
        data.set('id_pro', professionalId);
        data.set('csrf_token', page.dataset.csrf || '');

        submitButton.disabled = true;
        try {
            const result = await call('create', data);
            message(result.message, true);
            form.reset();
            await loadList();
        } catch (error) {
            message(error.message);
        } finally {
            submitButton.disabled = false;
        }
    });

    loadList().catch(error => message(error.message));
})();
