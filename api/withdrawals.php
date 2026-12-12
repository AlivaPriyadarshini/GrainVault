<?php
require '../config/database.php';
requireAnyRole();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $depositId = (int)($_POST['deposit_id'] ?? 0);
    $action    = $_POST['action'] ?? 'approve';

    if ($action === 'request') {
        requireRole('farmer');
        $farmerId = (int)$_SESSION['farmer']['user_id'];

        try {
            $pdo->beginTransaction();

            $lockStmt = $pdo->prepare("SELECT status FROM deposits WHERE deposit_id = ? AND farmer_id = ? FOR UPDATE");
            $lockStmt->execute([$depositId, $farmerId]);
            $deposit = $lockStmt->fetch();

            if ($deposit && $deposit['status'] === 'Stored') {
                $upd = $pdo->prepare("UPDATE deposits SET status = 'Pending Withdrawal' WHERE deposit_id = ? AND farmer_id = ?");
                $upd->execute([$depositId, $farmerId]);
            }

            $pdo->commit();
            header("Location: ../farmer/inventory.php?requested=1");
            exit;
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            header("Location: ../farmer/inventory.php?error=invalid");
            exit;
        }
    }

    if ($action === 'approve') {
        requireRole('admin');

        try {
            $pdo->beginTransaction();

            // Lock the deposit row so two admins cannot settle the same batch twice
            $stmt = $pdo->prepare("
                SELECT d.deposit_id, d.status, COALESCE(d.verified_weight_kg, d.quantity_kg) AS billable_kg, d.deposit_date, c.rate_per_kg_month
                FROM deposits d
                JOIN chambers c ON d.chamber_id = c.chamber_id
                WHERE d.deposit_id = ?
                FOR UPDATE
            ");
            $stmt->execute([$depositId]);
            $deposit = $stmt->fetch();

            if ($deposit && in_array($deposit['status'], ['Stored', 'Pending Withdrawal'], true)) {
                $daysStored = max(1, (int)((time() - strtotime($deposit['deposit_date'])) / 86400));
                $finalRent  = round($deposit['billable_kg'] * $deposit['rate_per_kg_month'] * ($daysStored / 30), 2);

                $ins = $pdo->prepare("INSERT INTO withdrawals (deposit_id, withdrawal_date, final_rent_paid) VALUES (?, CURDATE(), ?)");
                $ins->execute([$depositId, $finalRent]);

                $upd = $pdo->prepare("UPDATE deposits SET status = 'Withdrawn' WHERE deposit_id = ?");
                $upd->execute([$depositId]);
            }

            $pdo->commit();
            header("Location: ../admin/deposits.php?withdrawn=1");
            exit;
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            header("Location: ../admin/deposits.php?error=invalid");
            exit;
        }
    }
}

header("Location: ../index.html");
exit;
?>