<?php
require_once __DIR__ . '/../../control/userControl.php';
$authenticatedUser = current_authenticated_user();

header('Location: ' . ($authenticatedUser !== null && $authenticatedUser['role'] === 'admin'
    ? 'liste.php'
    : '../frontOffice/login.php'));
exit;
?>
