<?php
declare(strict_types=1);

require_once __DIR__ . '/userControl.php';
require_once __DIR__ . '/aiService.php';
require_once __DIR__ . '/../model/response.php';
require_once __DIR__ . '/emergency.php';

const AI_MAX_QUESTIONS = 4;

class ResponseController
{
    public function firstQuestionId(): ?int
    {
        $id = getPDO()->query("SELECT MIN(question_id) FROM questionnaire WHERE generated_by = 'manual'")->fetchColumn();
        return $id === null ? null : (int) $id;
    }

    public function question(int $questionId): array
    {
        $st = getPDO()->prepare(
            'SELECT id, question_id, question_text, option_text
             FROM questionnaire WHERE question_id = :q ORDER BY id'
        );
        $st->execute([':q' => $questionId]);
        return $st->fetchAll();
    }

    public function option(int $id): array|false
    {
        $st = getPDO()->prepare('SELECT * FROM questionnaire WHERE id = :id');
        $st->execute([':id' => $id]);
        return $st->fetch();
    }

    // One answer per question: answering again replaces the old answer (UNIQUE user_id + question_id)
    public function save(response $r): void
    {
        $st = getPDO()->prepare(
            'INSERT INTO response (user_id, question_id, answer_text, questionnaire_id)
             VALUES (:uid, :qid, :text, :opt)
             ON DUPLICATE KEY UPDATE answer_text = VALUES(answer_text),
                                     questionnaire_id = VALUES(questionnaire_id)'
        );
        $st->execute([
            ':uid'  => $r->user_id,
            ':qid'  => $r->question_id,
            ':text' => $r->answer_text,
            ':opt'  => $r->questionnaire_id,
        ]);
    }

    public function reset(int $userId): void
    {
        $st = getPDO()->prepare('DELETE FROM response WHERE user_id = :uid');
        $st->execute([':uid' => $userId]);
    }

    // The join: response + questionnaire, summed per specialty
    public function ranking(int $userId): array
    {
        $st = getPDO()->prepare(
            'SELECT q.specialty, SUM(q.weight) AS score
             FROM response r
             JOIN questionnaire q ON q.id = r.questionnaire_id
             WHERE r.user_id = :uid AND q.specialty IS NOT NULL
             GROUP BY q.specialty
             ORDER BY score DESC'
        );
        $st->execute([':uid' => $userId]);
        return $st->fetchAll();
    }

    // Doctors = users with role 'pro' whose specialty is in the ranking
    public function doctors(int $userId): array
    {
        $st = getPDO()->prepare(
            'SELECT u.id_user, u.nom, u.prenom, u.specialty, s.score
             FROM (
                 SELECT q.specialty, SUM(q.weight) AS score
                 FROM response r
                 JOIN questionnaire q ON q.id = r.questionnaire_id
                 WHERE r.user_id = :uid AND q.specialty IS NOT NULL
                 GROUP BY q.specialty
             ) s
             JOIN user u ON u.specialty = s.specialty AND u.role = \'pro\'
             ORDER BY s.score DESC, u.nom'
        );
        $st->execute([':uid' => $userId]);
        return $st->fetchAll();
    
    }
    
    // Specialties the AI is allowed to use = the ones of your manual questions
    public function allowedSpecialties(): array
    {
        return getPDO()->query(
            "SELECT DISTINCT specialty FROM questionnaire
             WHERE specialty IS NOT NULL AND generated_by = 'manual' ORDER BY specialty"
        )->fetchAll(PDO::FETCH_COLUMN);
    }

    // Deletes the AI questions of this user (used before a new AI session)
    public function clearAiQuestions(int $userId): void
    {
        $st = getPDO()->prepare(
            "DELETE FROM questionnaire WHERE generated_by = 'ai' AND owner_user_id = :uid"
        );
        $st->execute([':uid' => $userId]);
    }

    // Next free question number for an AI question (starts at 1000 to never clash with yours)
    public function nextQuestionId(): int
    {
        $max = getPDO()->query('SELECT MAX(question_id) FROM questionnaire')->fetchColumn();
        return max(1000, (int) $max + 1);
    }

    // Saves one AI question: one row per option, like your manual questions
    public function addAiQuestion(int $userId, string $question, array $options): int
    {
        $qid = $this->nextQuestionId();
        $st = getPDO()->prepare(
            "INSERT INTO questionnaire
                (question_id, question_text, option_text, specialty, weight, next_question_id, generated_by, owner_user_id)
             VALUES (:qid, :qtext, :otext, :spec, :weight, NULL, 'ai', :uid)"
        );
        foreach ($options as $o) {
            $st->execute([
                ':qid'    => $qid,
                ':qtext'  => $question,
                ':otext'  => $o['label'],
                ':spec'   => $o['specialty'],
                ':weight' => $o['weight'],
                ':uid'    => $userId,
            ]);
        }
        return $qid;
    }

        // The questions the AI already asked this user, with their answers
    public function aiHistory(int $userId): array
    {
        $st = getPDO()->prepare(
            "SELECT DISTINCT q.question_id, q.question_text AS question, r.answer_text AS answer
             FROM questionnaire q
             JOIN response r ON r.question_id = q.question_id AND r.user_id = q.owner_user_id
             WHERE q.generated_by = 'ai' AND q.owner_user_id = :uid
             ORDER BY q.question_id"
        );
        $st->execute([':uid' => $userId]);
        return $st->fetchAll();
    }

    // A user may only see manual questions or their own AI questions
    public function canSee(int $questionId, int $userId): bool
    {
        $st = getPDO()->prepare(
            "SELECT COUNT(*) FROM questionnaire
             WHERE question_id = :q AND (generated_by = 'manual' OR owner_user_id = :uid)"
        );
        $st->execute([':q' => $questionId, ':uid' => $userId]);
        return (int) $st->fetchColumn() > 0;
    }
}

function respond(array $payload): never
{
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($payload, JSON_UNESCAPED_UNICODE);
    exit;
}

function dispatchResponseControl(): void
{
    $user = current_authenticated_user();
    if ($user === null) {
        jsonResponse(401, false, 'Connectez-vous pour répondre au questionnaire.');
    }

    $action = $_GET['action'] ?? '';
    if (!is_string($action)) {
        jsonResponse(400, false, 'Action invalide.');
    }

    $controller = new ResponseController();

    try {
        switch ($action) {
            case 'start':
                if ($_SERVER['REQUEST_METHOD'] !== 'POST') jsonResponse(405, false, 'Méthode non autorisée.');
                $first = $controller->firstQuestionId();
                if ($first === null) jsonResponse(404, false, "Le questionnaire est vide.");
                $controller->reset($user['id']);
                respond(['success' => true, 'done' => false, 'options' => $controller->question($first)]);

            case 'question':
                $qid = (string) ($_GET['question_id'] ?? '');
                if (!ctype_digit($qid) || (int) $qid < 1) jsonResponse(422, false, 'Question invalide.');
                if (!$controller->canSee((int) $qid, $user['id'])) jsonResponse(404, false, 'Question introuvable.');
                $options = $controller->question((int) $qid);
                if ($options === []) jsonResponse(404, false, 'Question introuvable.');
                respond(['success' => true, 'done' => false, 'options' => $options]);

            case 'answer':
                if ($_SERVER['REQUEST_METHOD'] !== 'POST') jsonResponse(405, false, 'Méthode non autorisée.');
                $optId = (string) ($_POST['questionnaire_id'] ?? '');
                if (!ctype_digit($optId) || (int) $optId < 1) jsonResponse(422, false, 'Réponse invalide.');
                $opt = $controller->option((int) $optId);
                if ($opt === false || $opt['generated_by'] !== 'manual') jsonResponse(404, false, 'Cette option est introuvable.');

                $controller->save(new response(
                    null,
                    $user['id'],
                    (int) $opt['question_id'],
                    (string) $opt['option_text'],
                    (int) $opt['id']
                ));

                if ($opt['next_question_id'] === null) {
                    respond(['success' => true, 'done' => true]);
                }
                respond([
                    'success' => true,
                    'done'    => false,
                    'options' => $controller->question((int) $opt['next_question_id']),
                ]);

                        case 'result':
                // Scores are used only for sorting, they are never sent to the visitor
                respond([
                    'success' => true,
                    'ranking' => array_map(
                        fn($r) => ['specialty' => $r['specialty']],
                        $controller->ranking($user['id'])
                    ),
                    'doctors' => array_map(
                        fn($d) => [
                            'id_user'   => $d['id_user'],
                            'nom'       => $d['nom'],
                            'prenom'    => $d['prenom'],
                            'specialty' => $d['specialty'],
                        ],
                        $controller->doctors($user['id'])
                    ),
                ]);

                            case 'ai_start':
                if ($_SERVER['REQUEST_METHOD'] !== 'POST') jsonResponse(405, false, 'Méthode non autorisée.');

                $problem = trim((string) ($_POST['problem'] ?? ''));
                if (mb_strlen($problem) < 5 || mb_strlen($problem) > 500) {
                    jsonResponse(422, false, 'Décrivez votre problème en quelques mots (5 à 500 caractères).');
                }

                // Safety first: dangerous words stop everything, the AI is never called
                if (isEmergency($problem)) {
                    respond(['success' => true, 'emergency' => true, 'message' => emergencyMessage()]);
                }

                // New session: erase the old answers and the old AI questions of this user
                $controller->reset($user['id']);
                $controller->clearAiQuestions($user['id']);

                try {
                    $specialties = $controller->allowedSpecialties();
                    if ($specialties === []) throw new RuntimeException('No specialties');

                    $reply = askAI($problem, [], $specialties, AI_MAX_QUESTIONS);
                    if ($reply['status'] !== 'continue') throw new RuntimeException('No first question');

                    // Remember the problem for the next questions
                    if (session_status() !== PHP_SESSION_ACTIVE) session_start();
                    $_SESSION['ai_problem'] = $problem;

                    $qid = $controller->addAiQuestion($user['id'], $reply['question'], $reply['options']);
                    respond([
                        'success' => true,
                        'done'    => false,
                        'mode'    => 'ai',
                        'options' => $controller->question($qid),
                    ]);
                } catch (RuntimeException $e) {
                    // The AI failed: we fall back to your manual questions
                     error_log('AI start failed: ' . $e->getMessage());
                    $first = $controller->firstQuestionId();
                    if ($first === null) jsonResponse(404, false, 'Le questionnaire est vide.');
                    respond([
                        'success' => true,
                        'done'    => false,
                        'mode'    => 'manual',
                        'options' => $controller->question($first),
                    ]);
                }
                        case 'ai_answer':
                if ($_SERVER['REQUEST_METHOD'] !== 'POST') jsonResponse(405, false, 'Méthode non autorisée.');

                $optId = (string) ($_POST['questionnaire_id'] ?? '');
                if (!ctype_digit($optId) || (int) $optId < 1) jsonResponse(422, false, 'Réponse invalide.');

                // The chosen option must be an AI option that belongs to THIS user
                $opt = $controller->option((int) $optId);
                if ($opt === false
                    || $opt['generated_by'] !== 'ai'
                    || (int) $opt['owner_user_id'] !== (int) $user['id']) {
                    jsonResponse(404, false, 'Cette option est introuvable.');
                }

                // Save the answer (same method as your manual questionnaire)
                $controller->save(new response(
                    null,
                    $user['id'],
                    (int) $opt['question_id'],
                    (string) $opt['option_text'],
                    (int) $opt['id']
                ));

                // All the questions answered so far
                $history = $controller->aiHistory($user['id']);

                // Maximum reached: we stop and show the result
                if (count($history) >= AI_MAX_QUESTIONS) {
                    respond(['success' => true, 'done' => true]);
                }

                // Get back the problem the user described at the start
                if (session_status() !== PHP_SESSION_ACTIVE) session_start();
                $problem = (string) ($_SESSION['ai_problem'] ?? '');
                if ($problem === '') jsonResponse(409, false, 'Session expirée, veuillez recommencer.');

                // Ask the AI for the next question
                try {
                    $reply = askAI($problem, $history, $controller->allowedSpecialties(), AI_MAX_QUESTIONS);
                } catch (RuntimeException $e) {
                    // The AI failed: we show the result with the answers we already have
                    respond(['success' => true, 'done' => true]);
                }

                if ($reply['status'] === 'done') {
                    respond(['success' => true, 'done' => true]);
                }

                $qid = $controller->addAiQuestion($user['id'], $reply['question'], $reply['options']);
                respond([
                    'success' => true,
                    'done'    => false,
                    'options' => $controller->question($qid),
                ]);
            default:
                jsonResponse(404, false, 'Action introuvable.');
        }
    } catch (PDOException $e) {
        serverError($e, 'Erreur serveur.');
    }
}

$requestedScript = realpath($_SERVER['SCRIPT_FILENAME'] ?? '');
if ($requestedScript !== false && $requestedScript === __FILE__) {
    dispatchResponseControl();
}