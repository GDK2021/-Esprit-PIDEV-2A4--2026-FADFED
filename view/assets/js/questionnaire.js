const API = '../../control/responseControl.php';
const msg = document.getElementById('msg');
const form = document.getElementById('form');
const startBtn = document.getElementById('startBtn');
let mode = 'manual'; // 'ai' or 'manual': tells the page which action receives the answers

function show(text, ok) {
    msg.textContent = text;
    msg.hidden = text === '';
    msg.style.color = ok ? 'green' : 'red';
}

async function call(action, method = 'GET', body = null) {
    const res = await fetch(API + '?action=' + encodeURIComponent(action), { method, body });
    const text = await res.text();
    try {
        return JSON.parse(text);
    } catch {
        throw new Error('Erreur serveur (HTTP ' + res.status + ').');
    }
}

function showQuestion(options) {
    if (!Array.isArray(options) || options.length === 0) {
        show('Aucune question disponible.', false);
        return;
    }
    document.getElementById('questionText').textContent = options[0].question_text;
    const box = document.getElementById('options');
    box.innerHTML = '';
    options.forEach(o => {
        const label = document.createElement('label');
        const radio = document.createElement('input');
        radio.type = 'radio';
        radio.name = 'questionnaire_id';
        radio.value = o.id;
        label.append(radio, ' ' + o.option_text);
        box.append(label, document.createElement('br'));
    });
    document.getElementById('intro').hidden = true;
    document.getElementById('result').hidden = true;
    form.hidden = false;
}

async function showResult() {
    try {
        const data = await call('result');
        if (!data.success) { show(data.message, false); return; }

        const ranking = document.getElementById('ranking');
        const doctors = document.getElementById('doctors');
        ranking.innerHTML = '';
        doctors.innerHTML = '';

        data.ranking.forEach(r => {
            const li = document.createElement('li');
            li.textContent = r.specialty;
            ranking.appendChild(li);
        });
        if (data.doctors.length === 0) {
            const li = document.createElement('li');
            li.textContent = 'Aucun médecin disponible pour ces spécialités pour le moment.';
            doctors.appendChild(li);
        }
        data.doctors.forEach(d => {
            const li = document.createElement('li');
            li.textContent = 'Dr ' + d.prenom + ' ' + d.nom + ' - ' + d.specialty;
            doctors.appendChild(li);
        });

        form.hidden = true;
        document.getElementById('result').hidden = false;
    } catch (err) {
        show(err.message || 'Erreur lors du chargement du résultat.', false);
    }
}

function showEmergency(text) {
    document.getElementById('emergencyText').textContent = text;
    document.getElementById('intro').hidden = true;
    form.hidden = true;
    document.getElementById('result').hidden = true;
    document.getElementById('emergency').hidden = false;
}

async function start() {
    show('', true);
    const problem = document.getElementById('problem').value.trim();

    startBtn.disabled = true;
    const oldLabel = startBtn.textContent;
    startBtn.textContent = 'Chargement...';

    try {
        let data;
        if (problem === '') {
            // Nothing typed: we use your manual questionnaire, like before
            data = await call('start', 'POST');
        } else {
            // Something typed: we ask the AI (falls back to manual questions if AI fails)
            const body = new FormData();
            body.append('problem', problem);
            data = await call('ai_start', 'POST', body);
        }

        if (!data.success) { show(data.message || 'Erreur.', false); return; }

        if (data.emergency) {
            showEmergency(data.message);
            return;
        }

        mode = data.mode === 'ai' ? 'ai' : 'manual';
        showQuestion(data.options);
    } catch (err) {
        show(err.message || 'Impossible de contacter le serveur.', false);
    } finally {
        startBtn.disabled = false;
        startBtn.textContent = oldLabel;
    }
}

form.onsubmit = async (e) => {
    e.preventDefault();
    // JavaScript validation: an option must be chosen (PHP checks again)
    if (!form.querySelector('input[name="questionnaire_id"]:checked')) {
        show('Veuillez choisir une réponse.', false);
        return;
    }
    show('', true);
    const submitBtn = form.querySelector('button[type="submit"]');
    if (submitBtn) submitBtn.disabled = true;
    try {
        const data = await call(mode === 'ai' ? 'ai_answer' : 'answer', 'POST', new FormData(form));
        if (!data.success) { show(data.message || 'Erreur.', false); return; }
        if (data.mode) { mode = data.mode === 'ai' ? 'ai' : 'manual'; }
        if (data.done) { showResult(); } else { showQuestion(data.options); }
    } catch (err) {
        show(err.message || 'Impossible de contacter le serveur.', false);
    } finally {
        if (submitBtn) submitBtn.disabled = false;
    }
};

startBtn.onclick = start;
document.getElementById('restartBtn').onclick = start;
document.getElementById('emergencyBack').onclick = () => {
    document.getElementById('emergency').hidden = true;
    document.getElementById('problem').value = '';
    document.getElementById('intro').hidden = false;
};