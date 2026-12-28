<?php
declare(strict_types=1);

require_once __DIR__ . '/userControl.php';
require_once __DIR__ . '/../model/questionnaire.php';

class QuestionnaireController
{
    public function all(): array
    {
        return getPDO()->query("SELECT * FROM questionnaire WHERE generated_by = 'manual' ORDER BY question_id, id")->fetchAll();
    }
    
    public function specialties(): array
    {
       return getPDO()->query(
    "SELECT DISTINCT specialty FROM questionnaire WHERE specialty IS NOT NULL AND generated_by = 'manual' ORDER BY specialty"
    )->fetchAll(PDO::FETCH_COLUMN);
    }
    
    public function add(questionnaire $q): int
    {
        $st = getPDO()->prepare(
            'INSERT INTO questionnaire (question_id, question_text, option_text, specialty, weight, next_question_id)
             VALUES (:qid, :qtext, :otext, :spec, :weight, :next)'
        );
        $st->execute([
            ':qid'    => $q->question_id,
            ':qtext'  => $q->question_text,
            ':otext'  => $q->option_text,
            ':spec'   => $q->specialty,
            ':weight' => $q->weight,
            ':next'   => $q->next_question_id,
        ]);
        return (int) getPDO()->lastInsertId();
    }

    public function update(questionnaire $q): void
    {
        $st = getPDO()->prepare(
            'UPDATE questionnaire
             SET question_id = :qid, question_text = :qtext, option_text = :otext,
                 specialty = :spec, weight = :weight, next_question_id = :next
             WHERE id = :id'
        );
        $st->execute([
            ':qid'    => $q->question_id,
            ':qtext'  => $q->question_text,
            ':otext'  => $q->option_text,
            ':spec'   => $q->specialty,
            ':weight' => $q->weight,
            ':next'   => $q->next_question_id,
            ':id'     => $q->id,
        ]);
    }

    public function delete(int $id): int
    {
        $st = getPDO()->prepare('DELETE FROM questionnaire WHERE id = :id');
        $st->execute([':id' => $id]);
        return $st->rowCount();
    }

    public function questionExists(int $questionId): bool
    {
        $st = getPDO()->prepare('SELECT COUNT(*) FROM questionnaire WHERE question_id = :q');
        $st->execute([':q' => $questionId]);
        return (int) $st->fetchColumn() > 0;
    }

    public function countResponses(int $id): int
    {
        $st = getPDO()->prepare('SELECT COUNT(*) FROM response WHERE questionnaire_id = :id');
        $st->execute([':id' => $id]);
        return (int) $st->fetchColumn();
    }
}

// Reads the form, validates it, and returns a questionnaire object
function readOptionForm(?int $id): questionnaire
{
    $get = static function (string $name): string {
        $value = $_POST[$name] ?? '';
        return is_string($value) ? trim($value) : '';
    };

    $questionId = $get('question_id');
    $questionText = $get('question_text');
    $optionText = $get('option_text');
    $specialty = $get('specialty');
    $weight = $get('weight');
    $next = $get('next_question_id');

    $errors = [];
    if (!ctype_digit($questionId) || (int) $questionId < 1) $errors[] = 'Numéro de question invalide.';
    if (mb_strlen($questionText) < 3 || mb_strlen($questionText) > 255) $errors[] = 'La question doit avoir entre 3 et 255 caractères.';
    if ($optionText === '' || mb_strlen($optionText) > 255) $errors[] = "L'option est obligatoire (255 caractères maximum).";
    if (mb_strlen($specialty) > 100) $errors[] = 'Spécialité trop longue (100 caractères maximum).';
    if (!ctype_digit($weight) || (int) $weight > 5) $errors[] = 'Le poids doit être entre 0 et 5.';

    if ($next !== '') {
        if (!ctype_digit($next) || (int) $next < 1) {
            $errors[] = 'Question suivante invalide.';
        } elseif ($next === $questionId) {
            $errors[] = 'La question suivante ne peut pas être la même question.';
        } elseif (!(new QuestionnaireController())->questionExists((int) $next)) {
            $errors[] = "La question suivante n'existe pas.";
        }
    }

    if ($errors !== []) {
        jsonResponse(422, false, implode(' ', $errors));
    }

    return new questionnaire(
        $id,
        (int) $questionId,
        $questionText,
        $optionText,
        $specialty === '' ? null : $specialty,
        (int) $weight,
        $next === '' ? null : (int) $next
    );
}

function dispatchQuestionnaireControl(): void
{
        $action = $_GET['action'] ?? '';
    if (!is_string($action)) {
        jsonResponse(400, false, 'Action invalide.');
    }

    $controller = new QuestionnaireController();

    // Public: the register form needs the list of specialties
    if ($action === 'specialties') {
        try {
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode(['success' => true, 'specialties' => $controller->specialties()], JSON_UNESCAPED_UNICODE);
            exit;
        } catch (PDOException $e) {
            serverError($e, 'Erreur serveur.');
        }
    }

    requireAdmin();

    try {
        switch ($action) {
            case 'list':
                header('Content-Type: application/json; charset=utf-8');
                echo json_encode(['success' => true, 'options' => $controller->all()], JSON_UNESCAPED_UNICODE);
                exit;

            case 'add':
                if ($_SERVER['REQUEST_METHOD'] !== 'POST') jsonResponse(405, false, 'Méthode non autorisée.');
                $id = $controller->add(readOptionForm(null));
                jsonResponse(201, true, "Option ajoutée (ID : $id).");

            case 'update':
                if ($_SERVER['REQUEST_METHOD'] !== 'POST') jsonResponse(405, false, 'Méthode non autorisée.');
                $id = trim((string) ($_POST['id'] ?? ''));
                if (!ctype_digit($id) || (int) $id < 1) jsonResponse(422, false, 'ID invalide.');
                $controller->update(readOptionForm((int) $id));
                jsonResponse(200, true, 'Option modifiée.');

            case 'delete':
                if ($_SERVER['REQUEST_METHOD'] !== 'POST') jsonResponse(405, false, 'Méthode non autorisée.');
                $id = trim((string) ($_POST['id'] ?? ''));
                if (!ctype_digit($id) || (int) $id < 1) jsonResponse(422, false, 'ID invalide.');
                if ($controller->countResponses((int) $id) > 0) {
                    jsonResponse(409, false, 'Suppression impossible : des utilisateurs ont déjà choisi cette option.');
                }
                if ($controller->delete((int) $id) === 0) jsonResponse(404, false, 'Option introuvable.');
                jsonResponse(200, true, 'Option supprimée.');

            default:
                jsonResponse(404, false, 'Action introuvable.');
        }
    } catch (PDOException $e) {
        serverError($e, 'Erreur serveur.');
    }
}

$requestedScript = realpath($_SERVER['SCRIPT_FILENAME'] ?? '');
if ($requestedScript !== false && $requestedScript === __FILE__) {
    dispatchQuestionnaireControl();
}