<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$host    = 'localhost';
$db      = 'grainvault';
$user    = 'root';
$pass    = 'root'; // Keep your MySQL password here if set
$charset = 'utf8mb4';

$dsn = "mysql:host=$host;dbname=$db;charset=$charset";
$options = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES   => false,
];

try {
    $pdo = new PDO($dsn, $user, $pass, $options);
} catch (\PDOException $e) {
    die("Database connection failed: " . $e->getMessage());
}

function requireRole(string $role): void {
    if (!isset($_SESSION[$role]['user_id'])) {
        header("Location: ../login.html");
        exit;
    }
}

function requireAnyRole(): void {
    if (!isset($_SESSION['admin']['user_id']) && !isset($_SESSION['farmer']['user_id'])) {
        http_response_code(401);
        header("Location: ../login.html");
        exit;
    }
}
?>