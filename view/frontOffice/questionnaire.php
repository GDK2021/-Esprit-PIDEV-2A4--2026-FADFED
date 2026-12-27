<?php
require_once __DIR__ . '/../../control/userControl.php';

if (current_authenticated_user() === null) {
    header('Location: login.php');
    exit;
}

ob_start();
?>
<section class="profile-page">
    <header class="profile-heading">
        <p class="profile-eyebrow">Orientation</p>
        <h1>Trouvez le bon spécialiste</h1>
        <p>Répondez à quelques questions pour savoir quel type de spécialiste peut vous aider.
           Ce questionnaire n'est pas un diagnostic.</p>
    </header>

    <p id="msg" class="profile-message" role="status" aria-live="polite" hidden></p>

            <div id="intro" style="text-align:center;">
        <label for="problem">Décrivez en quelques mots ce qui vous préoccupe en ce moment :</label><br>
        <textarea id="problem" rows="3" maxlength="500" style="width:100%; max-width:600px; margin:10px 0;"></textarea><br>
        <button type="button" class="profile-save-button" id="startBtn">Commencer</button>
    </div>

    <div id="emergency" class="profile-card" hidden>
        <h2>Besoin d'aide tout de suite</h2>
        <p id="emergencyText"></p>
        <div class="profile-actions">
            <button type="button" class="profile-save-button" id="emergencyBack">Retour</button>
        </div>
    </div>

    <form id="form" class="profile-card" hidden>
        <h2 id="questionText"></h2>
        <div id="options"></div>
        <div class="profile-actions">
            <button type="submit" class="profile-save-button">Suivant</button>
        </div>
    </form>

    <div id="result" class="profile-card" hidden>
        <h2>Spécialités recommandées</h2>
        <ol id="ranking"></ol>
        <h2>Médecins correspondants</h2>
        <ul id="doctors"></ul>
                <p><em>Ces recommandations sont une suggestion basée sur vos réponses. Elles ne constituent pas un diagnostic médical. En cas de doute ou d'urgence, contactez un professionnel de santé.</em></p>
        <div class="profile-actions">
            <button type="button" class="profile-save-button" id="restartBtn">Recommencer</button>
        </div>
    </div>
</section>

<script>
const API = '../../control/responseControl.php';
const msg = document.getElementById('msg');
const form = document.getElementById('form');
let mode = 'manual'; // 'ai' or 'manual': tells the page which action receives the answers

function show(text, ok) {
    msg.textContent = text;
    msg.hidden = text === '';
    msg.style.color = ok ? 'green' : 'red';
}

async function call(action, method = 'GET', body = null) {
    const res = await fetch(API + '?action=' + action, { method, body });
    return res.json();
}

function showQuestion(options) {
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

    let data;
    if (problem === '') {
        // Nothing typed: we use your manual questionnaire, like before
        data = await call('start', 'POST');
    } else {
        // Something typed: we ask the AI
        const body = new FormData();
        body.append('problem', problem);
        data = await call('ai_start', 'POST', body);
    }

    if (!data.success) { show(data.message, false); return; }

    if (data.emergency) {
        showEmergency(data.message);
        return;
    }

    mode = data.mode === 'ai' ? 'ai' : 'manual';
    showQuestion(data.options);
}

form.onsubmit = async (e) => {
    e.preventDefault();
    // JavaScript validation: an option must be chosen (PHP checks again)
    if (!form.querySelector('input[name="questionnaire_id"]:checked')) {
        show('Veuillez choisir une réponse.', false);
        return;
    }
    show('', true);
    const data = await call(mode === 'ai' ? 'ai_answer' : 'answer', 'POST', new FormData(form));
    if (!data.success) { show(data.message, false); return; }
    if (data.done) { showResult(); } else { showQuestion(data.options); }
};

document.getElementById('startBtn').onclick = start;
document.getElementById('restartBtn').onclick = start;
document.getElementById('emergencyBack').onclick = () => {
    document.getElementById('emergency').hidden = true;
    document.getElementById('problem').value = '';
    document.getElementById('intro').hidden = false;
};
</script>
<?php
$pageContent = ob_get_clean();
require __DIR__ . '/../layout.php';