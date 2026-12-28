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
        return $id === false || $id === null ? null : (int) $id;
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
    while (ob_get_level() > 0) {
        ob_end_clean();
    }
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
    exit;
}

function rcFail(int $status, string $message): never
{
    while (ob_get_level() > 0) {
        ob_end_clean();
    }
    jsonResponse($status, false, $message);
}

function dispatchResponseControl(): void
{
    ob_start();

    $user = current_authenticated_user();
    if ($user === null) {
        rcFail(401, 'Connectez-vous pour répondre au questionnaire.');
    }

    $action = $_GET['action'] ?? '';
    if (!is_string($action)) {
        rcFail(400, 'Action invalide.');
    }

    $controller = new ResponseController();

    try {
        switch ($action) {
            case 'start':
                if ($_SERVER['REQUEST_METHOD'] !== 'POST') rcFail(405, 'Méthode non autorisée.');
                $first = $controller->firstQuestionId();
                if ($first === null) rcFail(404, 'Le questionnaire est vide.');
                $controller->reset($user['id']);
                respond(['success' => true, 'done' => false, 'mode' => 'manual', 'options' => $controller->question($first)]);

            case 'question':
                $qid = (string) ($_GET['question_id'] ?? '');
                if (!ctype_digit($qid) || (int) $qid < 1) rcFail(422, 'Question invalide.');
                if (!$controller->canSee((int) $qid, $user['id'])) rcFail(404, 'Question introuvable.');
                $options = $controller->question((int) $qid);
                if ($options === []) rcFail(404, 'Question introuvable.');
                respond(['success' => true, 'done' => false, 'options' => $options]);

            case 'answer':
                if ($_SERVER['REQUEST_METHOD'] !== 'POST') rcFail(405, 'Méthode non autorisée.');
                $optId = (string) ($_POST['questionnaire_id'] ?? '');
                if (!ctype_digit($optId) || (int) $optId < 1) rcFail(422, 'Réponse invalide.');
                $opt = $controller->option((int) $optId);
                if ($opt === false || $opt['generated_by'] !== 'manual') rcFail(404, 'Cette option est introuvable.');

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
                if ($_SERVER['REQUEST_METHOD'] !== 'POST') rcFail(405, 'Méthode non autorisée.');

                $problem = trim((string) ($_POST['problem'] ?? ''));
                if (mb_strlen($problem) < 5 || mb_strlen($problem) > 500) {
                    rcFail(422, 'Décrivez votre problème en quelques mots (5 à 500 caractères).');
                }

                // Safety first: dangerous words stop everything, the AI is never called
                if (isEmergency($problem)) {
                    respond(['success' => true, 'emergency' => true, 'message' => emergencyMessage()]);
                }

                // New session: erase old answers
                $controller->reset($user['id']);

                try {
                    $controller->clearAiQuestions($user['id']);
                    $specialties = $controller->allowedSpecialties();
                    if ($specialties === []) throw new RuntimeException('No specialties');

                    $reply = askAI($problem, [], $specialties, AI_MAX_QUESTIONS);
                    if ($reply['status'] !== 'continue') throw new RuntimeException('No first question');

                    if (session_status() !== PHP_SESSION_ACTIVE) session_start();
                    $_SESSION['ai_problem'] = $problem;

                    $qid = $controller->addAiQuestion($user['id'], $reply['question'], $reply['options']);
                    respond([
                        'success' => true,
                        'done'    => false,
                        'mode'    => 'ai',
                        'options' => $controller->question($qid),
                    ]);
                } catch (Throwable $e) {
                    // The AI failed: fall back to the manual questions from the database
                    error_log('AI start failed: ' . $e->getMessage());
                    $first = $controller->firstQuestionId();
                    if ($first === null) rcFail(404, 'Le questionnaire est vide.');
                    respond([
                        'success' => true,
                        'done'    => false,
                        'mode'    => 'manual',
                        'options' => $controller->question($first),
                    ]);
                }

            case 'ai_answer':
                if ($_SERVER['REQUEST_METHOD'] !== 'POST') rcFail(405, 'Méthode non autorisée.');

                $optId = (string) ($_POST['questionnaire_id'] ?? '');
                if (!ctype_digit($optId) || (int) $optId < 1) rcFail(422, 'Réponse invalide.');

                // The chosen option must be an AI option that belongs to THIS user
                $opt = $controller->option((int) $optId);
                if ($opt === false
                    || $opt['generated_by'] !== 'ai'
                    || (int) $opt['owner_user_id'] !== (int) $user['id']) {
                    rcFail(404, 'Cette option est introuvable.');
                }

                $controller->save(new response(
                    null,
                    $user['id'],
                    (int) $opt['question_id'],
                    (string) $opt['option_text'],
                    (int) $opt['id']
                ));

                $history = $controller->aiHistory($user['id']);
                if (count($history) >= AI_MAX_QUESTIONS) {
                    respond(['success' => true, 'done' => true]);
                }

                if (session_status() !== PHP_SESSION_ACTIVE) session_start();
                $problem = (string) ($_SESSION['ai_problem'] ?? '');
                if ($problem === '') rcFail(409, 'Session expirée, veuillez recommencer.');

                try {
                    $reply = askAI($problem, $history, $controller->allowedSpecialties(), AI_MAX_QUESTIONS);
                    if ($reply['status'] === 'done') {
                        respond(['success' => true, 'done' => true]);
                    }
                    $qid = $controller->addAiQuestion($user['id'], $reply['question'], $reply['options']);
                    respond([
                        'success' => true,
                        'done'    => false,
                        'mode'    => 'ai',
                        'options' => $controller->question($qid),
                    ]);
                } catch (Throwable $e) {
                    error_log('AI answer failed: ' . $e->getMessage());
                    if ($controller->ranking($user['id']) !== []) {
                        respond(['success' => true, 'done' => true]);
                    }
                    $first = $controller->firstQuestionId();
                    if ($first === null) {
                        respond(['success' => true, 'done' => true]);
                    }
                    respond([
                        'success' => true,
                        'done'    => false,
                        'mode'    => 'manual',
                        'options' => $controller->question($first),
                    ]);
                }

            default:
                rcFail(404, 'Action introuvable.');
        }
    } catch (PDOException $e) {
        while (ob_get_level() > 0) {
            ob_end_clean();
        }
        serverError($e, 'Erreur serveur.');
    } catch (Throwable $e) {
        error_log($e->getMessage());
        rcFail(500, 'Erreur serveur.');
    }
}

$requestedScript = realpath($_SERVER['SCRIPT_FILENAME'] ?? '');
if ($requestedScript !== false && $requestedScript === __FILE__) {
    dispatchResponseControl();
}