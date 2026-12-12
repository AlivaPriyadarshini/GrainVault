<?php
require '../config/database.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $depositId = (int)($_POST['deposit_id'] ?? 0);

    $stmt = $pdo->prepare("
        SELECT d.deposit_id, d.quantity_kg, d.deposit_date, c.rate_per_kg_month
        FROM deposits d
        JOIN chambers c ON d.chamber_id = c.chamber_id
        WHERE d.deposit_id = ? AND d.status = 'Stored'
    ");
    $stmt->execute([$depositId]);
    $deposit = $stmt->fetch();

    if ($deposit) {
        $daysStored = max(1, (int)((time() - strtotime($deposit['deposit_date'])) / 86400));
        $finalRent  = round($deposit['quantity_kg'] * $deposit['rate_per_kg_month'] * ($daysStored / 30), 2);

        $pdo->beginTransaction();

        $ins = $pdo->prepare("INSERT INTO withdrawals (deposit_id, withdrawal_date, final_rent_paid) VALUES (?, CURDATE(), ?)");
        $ins->execute([$depositId, $finalRent]);

        $upd = $pdo->prepare("UPDATE deposits SET status = 'Withdrawn' WHERE deposit_id = ?");
        $upd->execute([$depositId]);

        $pdo->commit();
    }

    $redirect = ($_SESSION['role'] === 'admin') ? '../admin/deposits.php?withdrawn=1' : '../farmer/inventory.php?withdrawn=1';
    header("Location: $redirect");
    exit;
}

header("Location: ../index.html");
exit;
?>