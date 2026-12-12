<?php
require '../config/database.php';
header('Content-Type: application/json');

$isAdmin  = isset($_SESSION['admin']['user_id']);
$isFarmer = isset($_SESSION['farmer']['user_id']);

if (!$isAdmin && !$isFarmer) {
    http_response_code(401);
    echo json_encode(['error' => 'Unauthorized']);
    exit;
}

// Allow explicit ?role=farmer when testing both roles simultaneously in separate tabs
$requestedRole = $_GET['role'] ?? ($isAdmin ? 'admin' : 'farmer');

$baseQuery = "
    SELECT d.deposit_id, d.receipt_no, d.crop_name, d.quality_grade,
           COALESCE(d.verified_weight_kg, d.quantity_kg) AS billable_kg,
           d.deposit_date, d.status,
           u.full_name AS farmer_name,
           c.chamber_name, c.rate_per_kg_month,
           GREATEST(1, DATEDIFF(CURDATE(), d.deposit_date)) AS days_stored,
           ROUND(
               COALESCE(d.verified_weight_kg, d.quantity_kg) * c.rate_per_kg_month * (GREATEST(1, DATEDIFF(CURDATE(), d.deposit_date)) / 30),
               2
           ) AS accrued_rent
    FROM deposits d
    JOIN users u ON d.farmer_id = u.user_id
    JOIN chambers c ON d.chamber_id = c.chamber_id
    WHERE d.status IN ('Stored', 'Pending Withdrawal')
";

if ($requestedRole === 'farmer' && $isFarmer) {
    $farmerId = (int)$_SESSION['farmer']['user_id'];
    $stmt = $pdo->prepare($baseQuery . " AND d.farmer_id = ? ORDER BY d.deposit_id DESC");
    $stmt->execute([$farmerId]);
} elseif ($isAdmin) {
    $stmt = $pdo->query($baseQuery . " ORDER BY d.deposit_id DESC");
} else {
    http_response_code(403);
    echo json_encode(['error' => 'Forbidden']);
    exit;
}

echo json_encode($stmt->fetchAll());
?>