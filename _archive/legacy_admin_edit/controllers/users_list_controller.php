<?php
session_start();
require __DIR__ . '../config/config.php';   
require __DIR__ . '/../models/user_model.php';



// Only admins can enter
if (($_SESSION['role'] ?? '') !== 'admin') {
    die('Access denied');
}

$users = getAllUsers($pdo);

require __DIR__ . '/../views/users_list_view.php';