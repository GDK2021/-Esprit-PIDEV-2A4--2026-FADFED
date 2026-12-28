<?php
declare(strict_types=1);

/* Rappel du suivi. Ligne de commande uniquement. Option --dry-run : affiche les destinataires sans envoyer. */
if (PHP_SAPI !== 'cli') {
    exit(1);
}
require_once __DIR__ . '/../gardenControl.php';
foreach (['Exception', 'PHPMailer', 'SMTP'] as $class) {
    require_once __DIR__ . "/../../lib/phpmailer/{$class}.php";
}

$dry = in_array('--dry-run', $argv, true);
$configFile = __DIR__ . '/../mail_config.php';
if (!$dry && !is_file($configFile)) {
    fwrite(STDERR, "Créez control/mail_config.php (voir mail_config.example.php).\n");
    exit(1);
}
$config = $dry ? [] : require $configFile;
$today = GardenController::today();
$db = getPDO();
$st = $db->prepare(
    'SELECT u.id_user, u.email, u.prenom FROM user u
     LEFT JOIN suivi_perso s ON s.id_user = u.id_user AND s.date_suivi = :d
     WHERE u.rappel_email = 1 AND u.role <> \'admin\' AND s.id_suivi IS NULL
       AND (u.dernier_rappel IS NULL OR u.dernier_rappel < :d2)'
);
$st->execute([':d' => $today, ':d2' => $today]);

foreach ($st->fetchAll() as $u) {
    if ($dry) {
        echo $u['email'], PHP_EOL;
        continue;
    }
    try {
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
        $mail->addAddress($u['email']);
        $mail->Subject = 'Un petit moment pour vous ?';
        $mail->Body = "Bonjour {$u['prenom']},\n\nVous n'avez pas encore rempli votre suivi aujourd'hui : {$config['url']}\n\n"
            . "Pour ne plus recevoir ce rappel, décochez l'option dans la page « Mon bien-être ».";
        $mail->send();
        $db->prepare('UPDATE user SET dernier_rappel = :d WHERE id_user = :id')->execute([':d' => $today, ':id' => $u['id_user']]);
        echo "Envoyé : {$u['email']}\n";
    } catch (Exception $e) {
        fwrite(STDERR, "Échec {$u['email']} : {$e->getMessage()}\n");
    }
}
