<?php
require '../config/database.php';
header('Content-Type: application/json');

$role   = $_SESSION['role'] ?? '';
$userId = $_SESSION['user_id'] ?? 0;

$sql = "
    SELECT d.deposit_id, d.receipt_no, d.crop_name, d.quantity_kg, d.deposit_date,
           u.full_name AS farmer_name,
           c.chamber_name, c.rate_per_kg_month,
           GREATEST(1, DATEDIFF(CURDATE(), d.deposit_date)) AS days_stored,
           ROUND(d.quantity_kg * c.rate_per_kg_month * (GREATEST(1, DATEDIFF(CURDATE(), d.deposit_date)) / 30), 2) AS accrued_rent
    FROM deposits d
    JOIN users u ON d.farmer_id = u.user_id
    JOIN chambers c ON d.chamber_id = c.chamber_id
    WHERE d.status = 'Stored'
";

if ($role === 'farmer') {
    $stmt = $pdo->prepare($sql . " AND d.farmer_id = ? ORDER BY d.deposit_date DESC");
    $stmt->execute([$userId]);
    echo json_encode($stmt->fetchAll());
} else {
    echo json_encode($pdo->query($sql . " ORDER BY d.deposit_date DESC")->fetchAll());
}
?>