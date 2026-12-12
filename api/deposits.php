<?php
require '../config/database.php';
requireAnyRole();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? 'create';
    $allowedGrades = ['Grade A (Premium)', 'Grade B (Standard)', 'Grade C (Moisture High)'];

    // ADMIN: Approve & Inspect a Farmer's Pending Deposit (Transactional + Row Locked)
    if ($action === 'approve_deposit') {
        requireRole('admin');
        $depositId      = (int)($_POST['deposit_id'] ?? 0);
        $qualityGrade   = in_array($_POST['quality_grade'] ?? '', $allowedGrades, true)
            ? $_POST['quality_grade']
            : 'Grade A (Premium)';
        $verifiedWeight = (float)($_POST['verified_weight_kg'] ?? 0);

        if ($depositId <= 0 || $verifiedWeight <= 0) {
            header("Location: ../admin/deposits.php?error=invalid");
            exit;
        }

        try {
            $pdo->beginTransaction();

            // Lock the deposit row first
            $depStmt = $pdo->prepare("SELECT * FROM deposits WHERE deposit_id = ? FOR UPDATE");
            $depStmt->execute([$depositId]);
            $dep = $depStmt->fetch();

            if (!$dep || $dep['status'] !== 'Pending Deposit') {
                $pdo->rollBack();
                header("Location: ../admin/deposits.php?error=invalid");
                exit;
            }

            // Lock the chamber row to prevent concurrent overbooking
            $chamberLock = $pdo->prepare("SELECT capacity_kg FROM chambers WHERE chamber_id = ? FOR UPDATE");
            $chamberLock->execute([$dep['chamber_id']]);
            $chamberRow = $chamberLock->fetch();

            $usedStmt = $pdo->prepare("
                SELECT COALESCE(SUM(COALESCE(verified_weight_kg, quantity_kg)), 0)
                FROM deposits
                WHERE chamber_id = ? AND status IN ('Stored', 'Pending Withdrawal')
            ");
            $usedStmt->execute([$dep['chamber_id']]);
            $usedKg      = (float)$usedStmt->fetchColumn();
            $availableKg = $chamberRow ? ((float)$chamberRow['capacity_kg'] - $usedKg) : 0;

            if (!$chamberRow || $verifiedWeight > $availableKg) {
                $pdo->rollBack();
                header("Location: ../admin/deposits.php?error=capacity");
                exit;
            }

            $upd = $pdo->prepare("
                UPDATE deposits
                SET status = 'Stored', quality_grade = ?, verified_weight_kg = ?, quantity_kg = ?
                WHERE deposit_id = ?
            ");
            $upd->execute([$qualityGrade, $verifiedWeight, $verifiedWeight, $depositId]);

            $pdo->commit();
            header("Location: ../admin/deposits.php?approved=1");
            exit;
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            header("Location: ../admin/deposits.php?error=invalid");
            exit;
        }
    }

    // ADMIN: Reject a Pending Deposit (Transactional + Row Locked)
    if ($action === 'reject_deposit') {
        requireRole('admin');
        $depositId = (int)($_POST['deposit_id'] ?? 0);

        try {
            $pdo->beginTransaction();

            $depStmt = $pdo->prepare("SELECT status FROM deposits WHERE deposit_id = ? FOR UPDATE");
            $depStmt->execute([$depositId]);
            $dep = $depStmt->fetch();

            if ($dep && $dep['status'] === 'Pending Deposit') {
                $upd = $pdo->prepare("UPDATE deposits SET status = 'Rejected' WHERE deposit_id = ?");
                $upd->execute([$depositId]);
            }

            $pdo->commit();
            header("Location: ../admin/deposits.php?rejected=1");
            exit;
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            header("Location: ../admin/deposits.php?error=invalid");
            exit;
        }
    }

    // CREATE DEPOSIT: Enforce role strictly from $_SESSION
    $isAdminSession  = isset($_SESSION['admin']['user_id']) && (($_POST['source'] ?? '') !== 'farmer');
    $isFarmerSession = isset($_SESSION['farmer']['user_id']);

    if ($isAdminSession) {
        $farmerId       = (int)($_POST['farmer_id'] ?? 0);
        $initialStatus  = 'Stored';
        $verifiedWeight = (float)($_POST['quantity_kg'] ?? 0);
        $redirectBase   = '../admin/deposits.php';
    } elseif ($isFarmerSession) {
        $farmerId       = (int)$_SESSION['farmer']['user_id'];
        $initialStatus  = 'Pending Deposit';
        $verifiedWeight = null;
        $redirectBase   = '../farmer/inventory.php';
    } else {
        http_response_code(403);
        header("Location: ../login.html");
        exit;
    }

    $chamberId    = (int)($_POST['chamber_id'] ?? 0);
    $cropName     = trim($_POST['crop_name'] ?? '');
    $qualityGrade = in_array($_POST['quality_grade'] ?? '', $allowedGrades, true)
        ? $_POST['quality_grade']
        : 'Grade A (Premium)';
    $quantityKg   = (float)($_POST['quantity_kg'] ?? 0);
    $depositDate  = $_POST['deposit_date'] ?? date('Y-m-d');

    if ($farmerId <= 0 || $chamberId <= 0 || empty($cropName) || $quantityKg <= 0) {
        header("Location: {$redirectBase}?error=invalid");
        exit;
    }

    $farmerCheck = $pdo->prepare("SELECT user_id FROM users WHERE user_id = ? AND role = 'farmer'");
    $farmerCheck->execute([$farmerId]);
    if (!$farmerCheck->fetch()) {
        header("Location: {$redirectBase}?error=invalid");
        exit;
    }

    try {
        $pdo->beginTransaction();

        // Lock chamber row to guarantee atomic capacity check + insert
        $chamberLock = $pdo->prepare("SELECT capacity_kg FROM chambers WHERE chamber_id = ? FOR UPDATE");
        $chamberLock->execute([$chamberId]);
        $chamberRow = $chamberLock->fetch();

        $usedStmt = $pdo->prepare("
            SELECT COALESCE(SUM(COALESCE(verified_weight_kg, quantity_kg)), 0)
            FROM deposits
            WHERE chamber_id = ? AND status IN ('Stored', 'Pending Withdrawal')
        ");
        $usedStmt->execute([$chamberId]);
        $usedKg      = (float)$usedStmt->fetchColumn();
        $availableKg = $chamberRow ? ((float)$chamberRow['capacity_kg'] - $usedKg) : 0;

        if (!$chamberRow || $quantityKg > $availableKg) {
            $pdo->rollBack();
            header("Location: {$redirectBase}?error=capacity");
            exit;
        }

        $receiptNo = 'GV-' . date('Y') . '-' . random_int(1000, 9999);

        $stmt = $pdo->prepare("
            INSERT INTO deposits (receipt_no, farmer_id, chamber_id, crop_name, quality_grade, quantity_kg, verified_weight_kg, deposit_date, status)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
        ");
        $stmt->execute([$receiptNo, $farmerId, $chamberId, $cropName, $qualityGrade, $quantityKg, $verifiedWeight, $depositDate, $initialStatus]);

        $pdo->commit();
        header("Location: {$redirectBase}?success=1");
        exit;
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        header("Location: {$redirectBase}?error=invalid");
        exit;
    }
}

header("Location: ../index.html");
exit;
?>