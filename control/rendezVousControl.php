<?php
declare(strict_types=1);

// Empêche les avertissements HTML éventuels d'être mélangés à la réponse JSON.
ob_start();
require_once __DIR__ . '/userControl.php';
require_once __DIR__ . '/../model/rendez_vous.php';
require_once __DIR__ . '/../model/planning.php';

function rvReply(int $status, array $data): never
{
    while (ob_get_level() > 0) {
        ob_end_clean();
    }
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
    exit;
}

function rvAuth(string $role): array
{
    $user = current_authenticated_user();
    if ($user === null) rvReply(401, ['success' => false, 'message' => 'Connectez-vous.']);
    if ($user['role'] !== $role) rvReply(403, ['success' => false, 'message' => 'Accès réservé.']);
    return $user;
}

function rvNeedPost(): void
{
    if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
        rvReply(405, ['success' => false, 'message' => 'Méthode non autorisée.']);
    }
    if (!app_csrf_token_is_valid($_POST['csrf_token'] ?? null)) {
        rvReply(403, ['success' => false, 'message' => 'Session expirée. Rechargez la page.']);
    }
}

function rvStr(string $key): string
{
    $value = $_POST[$key] ?? '';
    return is_string($value) ? trim($value) : '';
}

function rvInt(string $key): int
{
    if (!array_key_exists($key, $_POST) || is_array($_POST[$key])) {
        $message = $key === 'id_pro'
            ? 'Veuillez sélectionner un professionnel dans la liste.'
            : 'Identifiant manquant ou invalide.';
        rvReply(422, ['success' => false, 'message' => $message]);
    }

    $value = trim((string) $_POST[$key]);
    $validated = filter_var($value, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    if ($validated === false) {
        $message = $key === 'id_pro'
            ? 'Le professionnel sélectionné est invalide. Choisissez à nouveau un professionnel.'
            : 'Identifiant invalide.';
        rvReply(422, ['success' => false, 'message' => $message]);
    }
    return (int) $validated;
}

$action = isset($_GET['action']) && is_string($_GET['action']) ? $_GET['action'] : '';

try {
    if ($action === 'professionnels') {
        rvAuth('patient');
        rvReply(200, ['success' => true, 'professionnels' => RendezVous::professionnels()]);
    }

    if ($action === 'creneaux') {
        rvAuth('patient');
        $pro = filter_var($_GET['id_pro'] ?? null, FILTER_VALIDATE_INT);
        $jour = $_GET['jour'] ?? '';
        if (!$pro || !is_string($jour)) rvReply(422, ['success' => false, 'message' => 'Paramètres invalides.']);
        rvReply(200, ['success' => true, 'creneaux' => Planning::creneauxLibres($pro, $jour)]);
    }

    if ($action === 'patient-list') {
        $user = rvAuth('patient');
        rvReply(200, ['success' => true, 'rendez_vous' => RendezVous::listePatient($user['id'])]);
    }

    if ($action === 'pro-list') {
        $user = rvAuth('pro');
        rvReply(200, ['success' => true, 'rendez_vous' => RendezVous::listeProfessionnel($user['id'])]);
    }

    if ($action === 'create') {
        $user = rvAuth('patient');
        rvNeedPost();

        $professionalId = rvInt('id_pro');
        $reason = rvStr('motif');
        $dateValue = rvStr('date_rendez_vous');
        $patientMessage = rvStr('message_patient');

        $date = DateTimeImmutable::createFromFormat('!Y-m-d\\TH:i', $dateValue);
        $dateErrors = DateTimeImmutable::getLastErrors();
        $dateIsValid = $date !== false
            && ($dateErrors === false || ($dateErrors['warning_count'] === 0 && $dateErrors['error_count'] === 0))
            && $date->format('Y-m-d\\TH:i') === $dateValue;

        $check = getPDO()->prepare("SELECT id_user FROM user WHERE id_user = :id AND role = 'pro' LIMIT 1");
        $check->execute([':id' => $professionalId]);
        if (!$check->fetchColumn()) {
            rvReply(422, ['success' => false, 'message' => 'Le professionnel sélectionné n’existe pas ou son compte n’est pas professionnel.']);
        }

        if ($reason === '' || mb_strlen($reason) > 180 || !$dateIsValid || $date < new DateTimeImmutable('now') || mb_strlen($patientMessage) > 3000) {
            rvReply(422, ['success' => false, 'message' => 'Vérifiez le motif, la date et le message.']);
        }

        // Verrou par professionnel : deux patients ne peuvent pas prendre le même créneau.
        $lock = getPDO()->prepare('SELECT GET_LOCK(:nom, 5)');
        $lock->execute([':nom' => "rv_pro_$professionalId"]);
        if ((int)$lock->fetchColumn() !== 1) {
            rvReply(409, ['success' => false, 'message' => 'Agenda occupé, réessayez.']);
        }
        // Le verrou est libéré automatiquement à la fin de la requête.
        if (!in_array($date->format('H:i'), Planning::creneauxLibres($professionalId, $date->format('Y-m-d')), true)) {
            rvReply(409, ['success' => false, 'message' => 'Ce créneau n’est plus disponible.']);
        }

        RendezVous::creer(
            $user['id'],
            $professionalId,
            $reason,
            $date->format('Y-m-d H:i:s'),
            $patientMessage
        );
        rvReply(201, ['success' => true, 'message' => 'Votre demande de rendez-vous a été envoyée.']);
    }

    if ($action === 'cancel') {
        $user = rvAuth('patient');
        rvNeedPost();
        $appointmentId = rvInt('id_rendez_vous');
        if (!RendezVous::annulerPatient($user['id'], $appointmentId)) {
            rvReply(409, ['success' => false, 'message' => 'Ce rendez-vous ne peut plus être annulé.']);
        }
        rvReply(200, ['success' => true, 'message' => 'Rendez-vous annulé.']);
    }

    if ($action === 'status') {
        $user = rvAuth('pro');
        rvNeedPost();
        $appointmentId = rvInt('id_rendez_vous');
        $status = rvStr('statut');
        if (!in_array($status, ['confirme', 'termine', 'annule'], true)) {
            rvReply(422, ['success' => false, 'message' => 'Statut invalide.']);
        }
        if (!RendezVous::changerStatutPro($user['id'], $appointmentId, $status)) {
            rvReply(409, ['success' => false, 'message' => 'Changement de statut non autorisé.']);
        }
        rvReply(200, ['success' => true, 'message' => 'Statut mis à jour.']);
    }

    rvReply(404, ['success' => false, 'message' => 'Action inconnue.']);
} catch (Throwable $error) {
    error_log('[FADFED rendez-vous] ' . $error->getMessage());
    rvReply(500, ['success' => false, 'message' => 'Erreur serveur pendant le traitement du rendez-vous. Vérifiez le journal des erreurs PHP.']);
}
