<?php
require '../config/database.php';

if (isset($_GET['action']) && $_GET['action'] === 'logout') {
    $role = $_GET['role'] ?? '';
    if ($role && isset($_SESSION[$role])) {
        unset($_SESSION[$role]);
    } else {
        session_unset();
        session_destroy();
    }
    header("Location: ../login.html");
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email    = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ?");
    $stmt->execute([$email]);
    $user = $stmt->fetch();

    if ($user && password_verify($password, $user['password_hash'])) {
        $role = $user['role'];
        $_SESSION[$role] = [
            'user_id'   => $user['user_id'],
            'full_name' => $user['full_name'],
            'email'     => $user['email'],
            'role'      => $role,
        ];

        header("Location: ../{$role}/dashboard.php");
        exit;
    }

    header("Location: ../login.html?error=1");
    exit;
}

header("Location: ../login.html");
exit;
?>