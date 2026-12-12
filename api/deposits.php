<?php
require '../config/database.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $farmerId    = (int)($_POST['farmer_id'] ?? 0);
    $chamberId   = (int)($_POST['chamber_id'] ?? 0);
    $cropName    = trim($_POST['crop_name'] ?? '');
    $quantityKg  = (float)($_POST['quantity_kg'] ?? 0);
    $depositDate = $_POST['deposit_date'] ?? date('Y-m-d');

    if ($farmerId <= 0 || $chamberId <= 0 || empty($cropName) || $quantityKg <= 0) {
        header("Location: ../admin/deposits.php?error=invalid");
        exit;
    }

    // Check remaining chamber capacity
    $capStmt = $pdo->prepare("
        SELECT c.capacity_kg - COALESCE(SUM(d.quantity_kg), 0) AS available_kg
        FROM chambers c
        LEFT JOIN deposits d ON c.chamber_id = d.chamber_id AND d.status = 'Stored'
        WHERE c.chamber_id = ?
        GROUP BY c.chamber_id
    ");
    $capStmt->execute([$chamberId]);
    $chamber = $capStmt->fetch();

    if (!$chamber || $quantityKg > $chamber['available_kg']) {
        header("Location: ../admin/deposits.php?error=capacity");
        exit;
    }

    $receiptNo = 'GV-' . date('Y') . '-' . rand(1000, 9999);

    $stmt = $pdo->prepare("
        INSERT INTO deposits (receipt_no, farmer_id, chamber_id, crop_name, quantity_kg, deposit_date, status)
        VALUES (?, ?, ?, ?, ?, ?, 'Stored')
    ");
    $stmt->execute([$receiptNo, $farmerId, $chamberId, $cropName, $quantityKg, $depositDate]);

    header("Location: ../admin/deposits.php?success=1");
    exit;
}

header("Location: ../admin/deposits.php");
exit;
?>