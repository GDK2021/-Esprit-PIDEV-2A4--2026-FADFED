<?php
declare(strict_types=1);
/** Mot de passe oublié. Actions (POST) : request (email), reset (token, mdp, mdp_confirmation). */
require_once __DIR__ . '/userControl.php';

const RESET_SENT = 'Si un compte existe avec cette adresse, un e-mail vient de partir. Le lien est valable 30 minutes.';

/** Adresse de la page de réinitialisation. L'en-tête Host n'est utilisé qu'en local. */
function reset_page_url(array $config): string
{
    $host = (string) ($_SERVER['HTTP_HOST'] ?? '');
    if (preg_match('/^(localhost|127\.0\.0\.1)(:\d+)?$/', $host)) {
        $root = dirname(dirname((string) $_SERVER['SCRIPT_NAME']));
        $path = implode('/', array_map('rawurlencode', explode('/', trim(str_replace('\\', '/', $root), '/'))));
        return 'http://' . $host . ($path === '' ? '' : '/' . $path) . '/view/frontOffice/reset.php';
    }
    return dirname((string) $config['url']) . '/reset.php';
}

function send_reset_mail(array $config, string $email, string $prenom, string $link): void
{
    foreach (['Exception', 'PHPMailer', 'SMTP'] as $class) {
        require_once __DIR__ . "/../lib/phpmailer/{$class}.php";
    }
    $mail = new PHPMailer\PHPMailer\PHPMailer(true);
    $mail->isSMTP();
    $mail->Host = $config['host'];
    $mail->Port = $config['port'];
    $mail->SMTPAuth = true;
    $mail->SMTPSecure = 'tls';
    $mail->Username = $config['user'];
    $mail->Password = $config['pass'];
    $mail->CharSet = 'UTF-8';
    $mail->setFrom($config['from'], 'FADFED');
    $mail->addAddress($email);
    $mail->Subject = 'Ton nouveau mot de passe FADFED';
    $mail->Body = "Bonjour {$prenom},\n\nPour choisir un nouveau mot de passe, ouvre ce lien (valable 30 minutes) :\n{$link}\n\n"
        . "Si tu n'as rien demandé, ignore ce message : ton mot de passe ne change pas.";
    $mail->send();
}

function request_reset(): never
{
    $email = is_string($_POST['email'] ?? null) ? trim($_POST['email']) : '';
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        jsonResponse(422, false, 'Saisis une adresse e-mail valide.');
    }
    $configFile = __DIR__ . '/mail_config.php';
    if (!is_file($configFile)) {
        jsonResponse(503, false, 'L’envoi d’e-mails n’est pas configuré sur ce site.');
    }
    $config = require $configFile;
    $db = getPDO();
    $st = $db->prepare('SELECT u.id_user, u.prenom, r.created_at > NOW() - INTERVAL 2 MINUTE AS recent
        FROM user u LEFT JOIN password_reset r ON r.id_user = u.id_user WHERE u.email = ? LIMIT 1');
    $st->execute([$email]);
    $user = $st->fetch();
    if ($user && !$user['recent']) {
        $token = bin2hex(random_bytes(32));
        $db->prepare('REPLACE INTO password_reset (id_user, token_hash, created_at, expires_at)
            VALUES (?, ?, NOW(), NOW() + INTERVAL 30 MINUTE)')->execute([$user['id_user'], hash('sha256', $token)]);
        try {
            send_reset_mail($config, $email, (string) $user['prenom'], reset_page_url($config) . '?token=' . $token);
        } catch (Exception $e) {
            error_log('password reset mail: ' . $e->getMessage());
            $db->prepare('DELETE FROM password_reset WHERE id_user = ?')->execute([$user['id_user']]);
        }
    }
    jsonResponse(200, true, RESET_SENT);
}

function apply_reset(): never
{
    $token = $_POST['token'] ?? '';
    $password = $_POST['mdp'] ?? '';
    $confirmation = $_POST['mdp_confirmation'] ?? '';
    if (!is_string($token) || !is_string($password) || !is_string($confirmation)) {
        jsonResponse(422, false, 'Données invalides.');
    }
    if (strlen($password) < 8) {
        jsonResponse(422, false, 'Le mot de passe doit contenir au moins 8 caractères.');
    }
    if (!hash_equals($password, $confirmation)) {
        jsonResponse(422, false, 'Les mots de passe ne correspondent pas.');
    }
    $db = getPDO();
    $db->beginTransaction();
    $st = $db->prepare('SELECT id_user FROM password_reset WHERE token_hash = ? AND expires_at > NOW() FOR UPDATE');
    $st->execute([hash('sha256', $token)]);
    $userId = $st->fetchColumn();
    if ($userId === false) {
        $db->rollBack();
        jsonResponse(410, false, 'Ce lien n’est plus valable. Demande un nouveau lien.');
    }
    $db->prepare('UPDATE user SET mdp = ? WHERE id_user = ?')->execute([password_hash($password, PASSWORD_DEFAULT), $userId]);
    $db->prepare('DELETE FROM password_reset WHERE id_user = ?')->execute([$userId]);
    $db->commit();
    jsonResponse(200, true, 'Ton mot de passe est changé. Tu peux te connecter.');
}

start_app_session();
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(405, false, 'Méthode non autorisée.');
}
if (!app_csrf_token_is_valid($_POST['csrf_token'] ?? null)) {
    jsonResponse(403, false, 'Ta session a expiré. Recharge la page.');
}
try {
    match ($_GET['action'] ?? '') {
        'request' => request_reset(),
        'reset' => apply_reset(),
        default => jsonResponse(404, false, 'Action introuvable.'),
    };
} catch (PDOException $e) {
    serverError($e, 'Erreur du serveur.');
}
