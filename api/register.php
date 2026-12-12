<?php
require '../config/database.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $fullName = trim($_POST['full_name'] ?? '');
    $email    = trim($_POST['email'] ?? '');
    $phone    = trim($_POST['phone'] ?? '');
    $role     = ($_POST['role'] ?? '') === 'admin' ? 'admin' : 'farmer';
    $password = $_POST['password'] ?? '';

    // 1. Validate inputs
    if (empty($fullName) || empty($email) || empty($phone) || strlen($password) < 6) {
        header("Location: ../register.html?error=1");
        exit;
    }

    // 2. Check if email already exists
    $check = $pdo->prepare("SELECT user_id FROM users WHERE email = ?");
    $check->execute([$email]);
    if ($check->fetch()) {
        header("Location: ../register.html?exists=1");
        exit;
    }

    // 3. Hash password and insert new user
    $passwordHash = password_hash($password, PASSWORD_DEFAULT);

    $stmt = $pdo->prepare("INSERT INTO users (full_name, email, phone, password_hash, role) VALUES (?, ?, ?, ?, ?)");
    $stmt->execute([$fullName, $email, $phone, $passwordHash, $role]);

    header("Location: ../login.html?registered=1");
    exit;
}

header("Location: ../register.html");
exit;
?>