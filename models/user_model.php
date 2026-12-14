<?php
// Get all users (for the list page)
function getAllUsers($pdo) {
    $stmt = $pdo->query('SELECT id, name, email, phone, specialty FROM users');
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// Get one user by id
function getUser($pdo, $id) {
    $stmt = $pdo->prepare('SELECT id, name, email, phone, specialty FROM users WHERE id = ?');
    $stmt->execute([$id]);
    return $stmt->fetch(PDO::FETCH_ASSOC);
}

// Check if another user already uses this email
function emailTaken($pdo, $email, $id) {
    $stmt = $pdo->prepare('SELECT COUNT(*) FROM users WHERE email = ? AND id <> ?');
    $stmt->execute([$email, $id]);
    return $stmt->fetchColumn() > 0;
}

// Update the user (the password is only changed if a new one is given)
function updateUser($pdo, $id, $name, $email, $phone, $specialty, $password) {
    if ($password !== '') {
        $hash = password_hash($password, PASSWORD_DEFAULT);
        $stmt = $pdo->prepare('UPDATE users SET name=?, email=?, phone=?, specialty=?, password=? WHERE id=?');
        $stmt->execute([$name, $email, $phone, $specialty, $hash, $id]);
    } else {
        $stmt = $pdo->prepare('UPDATE users SET name=?, email=?, phone=?, specialty=? WHERE id=?');
        $stmt->execute([$name, $email, $phone, $specialty, $id]);
    }
}