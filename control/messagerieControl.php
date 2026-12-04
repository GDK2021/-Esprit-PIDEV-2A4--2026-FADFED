<?php
declare(strict_types=1);

// Messagerie privée patient <-> médecin, via l'API externe TalkJS.
// Le navigateur appelle CE fichier avec fetch ; seul le PHP connaît la clé secrète.
require_once __DIR__ . '/userControl.php';
require_once __DIR__ . '/talkjs_config.php';

// Appel de l'API REST TalkJS (renvoie la réponse JSON décodée, ou null si erreur)
function talkjs(string $methode, string $chemin, ?array $corps = null): ?array
{
    $ch = curl_init('https://api.talkjs.com/v1/' . TALKJS_APP_ID . $chemin);
    curl_setopt_array($ch, [
        CURLOPT_CUSTOMREQUEST  => $methode,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT        => 10,
        CURLOPT_HTTPHEADER     => ['Authorization: Bearer ' . TALKJS_SECRET, 'Content-Type: application/json'],
    ]);
    if ($corps !== null) {
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($corps));
    }
    $reponse = curl_exec($ch);
    $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    if ($reponse === false || $code >= 400) {
        error_log("TalkJS $methode $chemin : HTTP $code");
        return null;
    }
    return json_decode($reponse, true) ?? [];
}

function sendMessagerieJson(array $data): never
{
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

function getUtilisateur(int $id): ?array
{
    $query = getPDO()->prepare('SELECT id_user, nom, prenom, role, photo_profil FROM user WHERE id_user = :id');
    $query->execute([':id' => $id]);
    return $query->fetch(PDO::FETCH_ASSOC) ?: null;
}

function nomAffiche(array $u): string
{
    return ($u['role'] === 'pro' ? 'Dr ' : '') . $u['prenom'] . ' ' . $u['nom'];
}

// Une conversation s'appelle conv_{idPatient}_{idMedecin}.
// Renvoie l'id de l'autre participant, ou arrête tout si l'utilisateur n'en fait pas partie.
function autreParticipant(string $conv, int $moi): int
{
    if (!preg_match('/^conv_(\d+)_(\d+)$/', $conv, $m) || !in_array($moi, [(int) $m[1], (int) $m[2]], true)) {
        jsonResponse(403, false, 'Conversation introuvable.');
    }
    return (int) $m[1] === $moi ? (int) $m[2] : (int) $m[1];
}

$requestedScript = realpath($_SERVER['SCRIPT_FILENAME'] ?? '');
if ($requestedScript !== false && $requestedScript === __FILE__) {
    $user = current_authenticated_user();
    if ($user === null) {
        jsonResponse(401, false, 'Connectez-vous pour accéder à la messagerie.');
    }
    $moi = $user['id'];
    $action = (string) ($_GET['action'] ?? '');

    // les actions qui modifient quelque chose : POST + jeton CSRF
    if (in_array($action, ['open', 'send'], true)) {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            jsonResponse(405, false, 'Méthode non autorisée.');
        }
        if (!app_csrf_token_is_valid($_POST['csrf_token'] ?? null)) {
            jsonResponse(403, false, 'Votre session a expiré. Rechargez la page.');
        }
    }

    switch ($action) {
        // ouvrir (ou retrouver) la conversation avec un médecin
        case 'open':
            $medecin = getUtilisateur((int) ($_POST['medecin'] ?? 0));
            if ($medecin === null || $medecin['role'] !== 'pro') {
                jsonResponse(404, false, 'Médecin introuvable.');
            }
            if ((int) $medecin['id_user'] === $moi) {
                jsonResponse(422, false, 'Vous ne pouvez pas vous écrire à vous-même.');
            }
            $patient = getUtilisateur($moi);
            $conv = 'conv_' . $moi . '_' . $medecin['id_user'];
            // TalkJS doit connaître les deux utilisateurs avant de créer la conversation
            $ok = talkjs('PUT', '/users/' . $moi, ['name' => nomAffiche($patient), 'role' => 'default']) !== null
                && talkjs('PUT', '/users/' . $medecin['id_user'], ['name' => nomAffiche($medecin), 'role' => 'default']) !== null
                && talkjs('PUT', '/conversations/' . $conv, [
                    'participants' => [(string) $moi, (string) $medecin['id_user']],
                    'subject'      => 'Consultation',
                ]) !== null;
            $ok ? sendMessagerieJson(['success' => true, 'conv' => $conv])
                : jsonResponse(502, false, 'Le service de messagerie ne répond pas.');

        // mes conversations (colonne de gauche)
        case 'conversations':
            $reponse = talkjs('GET', '/users/' . $moi . '/conversations?limit=50');
            if ($reponse === null) {
                jsonResponse(502, false, 'Le service de messagerie ne répond pas.');
            }
            $liste = [];
            foreach ($reponse['data'] ?? [] as $c) {
                if (!preg_match('/^conv_\d+_\d+$/', $c['id'])) {
                    continue;
                }
                $autre = getUtilisateur(autreParticipant($c['id'], $moi));
                if ($autre === null) {
                    continue;
                }
                $liste[] = [
                    'conv'      => $c['id'],
                    'nom'       => nomAffiche($autre),
                    'photo'     => $autre['photo_profil'],
                    'dernier'   => $c['lastMessage']['text'] ?? '',
                    'date'      => $c['lastMessage']['createdAt'] ?? $c['createdAt'],
                    'non_lu'    => (int) ($c['unreadMessageCount'] ?? 0),
                ];
            }
            usort($liste, fn ($a, $b) => $b['date'] <=> $a['date']);
            sendMessagerieJson([
                'success'       => true,
                'conversations' => $liste,
                'total_non_lu'  => array_sum(array_column($liste, 'non_lu')), // pastille rouge du widget
            ]);

        // messages d'une conversation, du plus ancien au plus récent
        case 'messages':
            $conv = (string) ($_GET['conv'] ?? '');
            $autre = getUtilisateur(autreParticipant($conv, $moi));
            $reponse = talkjs('GET', '/conversations/' . $conv . '/messages?limit=100');
            if ($reponse === null) {
                jsonResponse(502, false, 'Le service de messagerie ne répond pas.');
            }
            $messages = array_map(fn ($m) => [
                'id'    => $m['id'],
                'texte' => $m['text'] ?? '',
                'moi'   => $m['senderId'] === (string) $moi,
                'date'  => $m['createdAt'],
            ], $reponse['data'] ?? []);
            usort($messages, fn ($a, $b) => $a['date'] <=> $b['date']);
            // la conversation est affichée : ses messages sont maintenant lus
            talkjs('POST', '/conversations/' . $conv . '/readBy/' . $moi);
            sendMessagerieJson([
                'success'  => true,
                'avec'     => $autre ? nomAffiche($autre) : 'Utilisateur supprimé',
                'messages' => $messages,
            ]);

        case 'send':
            $conv = (string) ($_POST['conv'] ?? '');
            autreParticipant($conv, $moi);
            $texte = trim((string) ($_POST['texte'] ?? ''));
            if (mb_strlen($texte) < 1 || mb_strlen($texte) > 1000) {
                jsonResponse(422, false, 'Le message doit contenir entre 1 et 1000 caractères.');
            }
            talkjs('POST', '/conversations/' . $conv . '/messages', [
                ['text' => $texte, 'sender' => (string) $moi, 'type' => 'UserMessage'],
            ]) !== null
                ? jsonResponse(201, true, 'Message envoyé.')
                : jsonResponse(502, false, "Le message n'a pas pu être envoyé.");

        default:
            jsonResponse(404, false, 'Action introuvable.');
    }
}
