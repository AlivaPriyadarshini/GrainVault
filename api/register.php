<?php
require '../config/database.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $fullName = trim($_POST['full_name'] ?? '');
    $email    = trim($_POST['email'] ?? '');
    $phone    = trim($_POST['phone'] ?? '');
    $password = $_POST['password'] ?? '';
    $role     = 'farmer'; // Locked strictly to farmer

    if (empty($fullName) || empty($email) || empty($password)) {
        header("Location: ../register.html?error=empty");
        exit;
    }

    $check = $pdo->prepare("SELECT user_id FROM users WHERE email = ?");
    $check->execute([$email]);
    if ($check->fetch()) {
        header("Location: ../register.html?error=exists");
        exit;
    }

    $hash = password_hash($password, PASSWORD_DEFAULT);
    $stmt = $pdo->prepare("INSERT INTO users (full_name, email, phone, password_hash, role) VALUES (?, ?, ?, ?, ?)");
    $stmt->execute([$fullName, $email, $phone, $hash, $role]);

    header("Location: ../login.html?registered=1");
    exit;
}

header("Location: ../register.html");
exit;
?>