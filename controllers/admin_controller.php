<?php
session_start();
require __DIR__ . '../config.php';  
require __DIR__ . '/../models/user_model.php';


// 1. Only admins can enter
if (($_SESSION['role'] ?? '') !== 'admin') {
    die('Access denied');
}

// 2. Get the user to edit
$id = (int) ($_GET['id'] ?? 0);
$user = getUser($pdo, $id);
if (!$user) {
    die('User not found');
}

$errors = [];
$success = '';

// 3. If the form was submitted
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name      = trim($_POST['name'] ?? '');
    $email     = strtolower(trim($_POST['email'] ?? ''));
    $phone     = trim($_POST['phone'] ?? '');
    $specialty = trim($_POST['specialty'] ?? '');
    $password  = $_POST['password'] ?? '';
    $confirm   = $_POST['confirm'] ?? '';

    // Validation
    if ($name === '') {
        $errors['name'] = 'Name is required.';
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors['email'] = 'Invalid email.';
    } elseif (emailTaken($pdo, $email, $id)) {
        $errors['email'] = 'This email is already used.';
    }
    if (!preg_match('/^\+?[0-9 ]{8,15}$/', $phone)) {
        $errors['phone'] = 'Invalid phone number.';
    }
    if ($specialty === '') {
        $errors['specialty'] = 'Specialty is required.';
    }
    if ($password !== '') {
        if (strlen($password) < 8) {
            $errors['password'] = 'Password must be at least 8 characters.';
        } elseif ($password !== $confirm) {
            $errors['password'] = 'Passwords do not match.';
        }
    }

    if (!$errors) {
        updateUser($pdo, $id, $name, $email, $phone, $specialty, $password);
        $success = 'User updated successfully.';
    }

    // Keep what the admin typed in the form
    $user['name']      = $name;
    $user['email']     = $email;
    $user['phone']     = $phone;
    $user['specialty'] = $specialty;
}

// 4. Show the page
require __DIR__ . '/../views/edit_view.php';