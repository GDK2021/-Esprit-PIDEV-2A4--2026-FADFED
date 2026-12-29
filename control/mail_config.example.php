<?php
// Copiez ce fichier en mail_config.php et remplissez-le (Gmail : utilisez un « mot de passe d'application »).
return [
    'host' => 'smtp.gmail.com',
    'port' => 587,
    'user' => 'votre.adresse@gmail.com',
    'pass' => getenv('FADFED_SMTP_PASS'),
    'from' => 'votre.adresse@gmail.com',
    'url'  => 'http://localhost/FADFED/view/frontOffice/suivi.php',
];
