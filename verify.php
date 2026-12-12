<?php
require 'config/database.php';

$receiptNo = trim($_GET['receipt'] ?? '');
$record = null;

if ($receiptNo !== '') {
    $stmt = $pdo->prepare("
        SELECT d.*, u.full_name AS farmer_name, c.chamber_name, c.storage_type
        FROM deposits d
        JOIN users u ON d.farmer_id = u.user_id
        JOIN chambers c ON d.chamber_id = c.chamber_id
        WHERE d.receipt_no = ?
    ");
    $stmt->execute([$receiptNo]);
    $record = $stmt->fetch();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Verify Digital Receipt | GrainVault</title>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;700&family=Outfit:wght@700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body style="display:flex; align-items:center; justify-content:center; min-height:100vh; padding:20px;">
    <div class="panel" style="max-width:460px; width:100%;">
        <?php if ($record && in_array($record['status'], ['Stored', 'Pending Withdrawal', 'Withdrawn'])): ?>
            <div style="text-align:center; margin-bottom:18px;">
                <span class="badge badge-safe" style="font-size:13px; padding:6px 14px;">
                    <i class="fa-solid fa-circle-check"></i> VERIFIED GRAINVAULT RECEIPT
                </span>
                <h2 style="font-family:'Outfit',sans-serif; margin-top:10px;"><?= htmlspecialchars($record['receipt_no']) ?></h2>
            </div>
            <div class="e-receipt-row"><span>Depositor</span><strong><?= htmlspecialchars($record['farmer_name']) ?></strong></div>
            <div class="e-receipt-row"><span>Commodity</span><strong><?= htmlspecialchars($record['crop_name']) ?></strong></div>
            <div class="e-receipt-row"><span>Quality Grade</span><strong><?= htmlspecialchars($record['quality_grade'] ?? 'Grade A (Premium)') ?></strong></div>
            <div class="e-receipt-row"><span>Verified Weight</span><strong><?= number_format($record['verified_weight_kg'] ?? $record['quantity_kg'], 1) ?> kg</strong></div>
            <div class="e-receipt-row"><span>Chamber</span><strong><?= htmlspecialchars($record['chamber_name']) ?> (<?= htmlspecialchars($record['storage_type']) ?>)</strong></div>
            <div class="e-receipt-row"><span>Deposit Date</span><strong><?= htmlspecialchars($record['deposit_date']) ?></strong></div>
            <div class="e-receipt-row"><span>Current Status</span><strong><?= htmlspecialchars($record['status']) ?></strong></div>
        <?php else: ?>
            <div style="text-align:center; padding:20px 0;">
                <span class="badge badge-danger" style="font-size:13px; padding:6px 14px;">
                    <i class="fa-solid fa-triangle-exclamation"></i> INVALID OR UNAPPROVED RECEIPT
                </span>
                <p style="color:var(--muted); margin-top:12px; font-size:14px;">No verified warehouse batch matched this receipt ID.</p>
            </div>
        <?php endif; ?>
        <div style="margin-top:20px; text-align:center;">
            <a href="index.html" class="btn btn-outline btn-sm">Back to GrainVault</a>
        </div>
    </div>
</body>
</html>