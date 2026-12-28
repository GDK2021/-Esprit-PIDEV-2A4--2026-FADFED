<?php
declare(strict_types=1);

// Contrôleur HTTP du module Fiche de consultation.
// Les requêtes SQL restent dans les modèles (RendezVous et Fiche).
ob_start();
require_once __DIR__ . '/userControl.php';
require_once __DIR__ . '/../model/rendez_vous.php';
require_once __DIR__ . '/../model/fiche.php';

function ficheReply(int $status, array $data): never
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

function ficheAuthenticatedUser(): array
{
    $user = current_authenticated_user();
    if ($user === null) {
        ficheReply(401, ['success' => false, 'message' => 'Connectez-vous pour accéder à la fiche.']);
    }
    if (!in_array($user['role'], ['patient', 'pro'], true)) {
        ficheReply(403, ['success' => false, 'message' => 'Accès réservé aux patients et professionnels.']);
    }
    return $user;
}

function ficheRequirePost(): void
{
    if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
        ficheReply(405, ['success' => false, 'message' => 'Méthode non autorisée.']);
    }
    if (!app_csrf_token_is_valid($_POST['csrf_token'] ?? null)) {
        ficheReply(403, ['success' => false, 'message' => 'Session expirée. Rechargez la page.']);
    }
}

function ficheAppointmentId(): int
{
    $value = $_POST['id_rendez_vous'] ?? $_GET['id'] ?? '';
    if (!is_string($value) || !ctype_digit($value) || (int)$value < 1) {
        ficheReply(422, ['success' => false, 'message' => 'Identifiant du rendez-vous invalide.']);
    }
    return (int)$value;
}

try {
    $user = ficheAuthenticatedUser();
    $action = isset($_GET['action']) && is_string($_GET['action']) ? $_GET['action'] : '';
    $appointmentId = ficheAppointmentId();

    // Le modèle retourne le rendez-vous ; le contrôleur vérifie les droits d'accès.
    $appointment = RendezVous::trouver($appointmentId);
    $ownsAppointment = $appointment !== null
        && (($user['role'] === 'pro' && (int)$appointment['id_pro'] === $user['id'])
            || ($user['role'] === 'patient' && (int)$appointment['id_patient'] === $user['id']));

    if (!$ownsAppointment) {
        ficheReply(404, ['success' => false, 'message' => 'Rendez-vous introuvable.']);
    }

    if ($action === 'get') {
        if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'GET') {
            ficheReply(405, ['success' => false, 'message' => 'Méthode non autorisée.']);
        }
        $record = Fiche::obtenirPourRendezVous($appointmentId);
        ficheReply(200, ['success' => true, 'rendez_vous' => $appointment, 'fiche' => $record,
            'historique' => Fiche::historique((int)$appointment['id_patient'], $appointmentId,
                $user['role'] === 'pro' ? $user['id'] : null)]);
    }

    if ($action === 'save') {
        if ($user['role'] !== 'pro') {
            ficheReply(403, ['success' => false, 'message' => 'Seul le professionnel peut remplir la fiche.']);
        }
        ficheRequirePost();
        if (!in_array($appointment['statut'], ['confirme', 'termine'], true)) {
            ficheReply(409, ['success' => false, 'message' => 'Confirmez le rendez-vous avant de remplir la fiche.']);
        }

        $medicaments = $_POST['medicaments'] ?? '';
        $conseils = $_POST['conseils'] ?? '';
        $compteRendu = $_POST['compte_rendu'] ?? '';
        if (!is_string($medicaments) || !is_string($conseils) || !is_string($compteRendu)
            || mb_strlen($medicaments) > 10000 || mb_strlen($conseils) > 10000
            || mb_strlen($compteRendu) > 15000 || trim($compteRendu) === '') {
            ficheReply(422, ['success' => false, 'message' => 'Le compte rendu est obligatoire et les champs doivent respecter les limites autorisées.']);
        }

        Fiche::enregistrer(
            $appointmentId,
            $user['id'],
            trim($medicaments),
            trim($conseils),
            trim($compteRendu)
        );

        if ($appointment['statut'] === 'confirme') {
            RendezVous::changerStatutPro($user['id'], $appointmentId, 'termine');
        }

        ficheReply(200, ['success' => true, 'message' => 'Fiche de consultation enregistrée.']);
    }

    ficheReply(404, ['success' => false, 'message' => 'Action inconnue.']);
} catch (Throwable $error) {
    error_log('[FADFED fiche consultation] ' . $error->getMessage());
    ficheReply(500, ['success' => false, 'message' => 'Erreur pendant le traitement de la fiche. Vérifiez le journal PHP.']);
}
