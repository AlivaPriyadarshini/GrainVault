<?php
require '../config/database.php';
requireRole('farmer');

$farmerId = $_SESSION['user_id'];

// Active Rent Breakdown
$activeStmt = $pdo->prepare("
    SELECT d.receipt_no, d.crop_name, d.quantity_kg, d.deposit_date,
           c.chamber_name, c.rate_per_kg_month,
           GREATEST(1, DATEDIFF(CURDATE(), d.deposit_date)) AS days_stored,
           ROUND(d.quantity_kg * c.rate_per_kg_month * (GREATEST(1, DATEDIFF(CURDATE(), d.deposit_date)) / 30), 2) AS accrued_rent
    FROM deposits d
    JOIN chambers c ON d.chamber_id = c.chamber_id
    WHERE d.farmer_id = ? AND d.status = 'Stored'
    ORDER BY d.deposit_date ASC
");
$activeStmt->execute([$farmerId]);
$activeRents = $activeStmt->fetchAll();

$totalDue = array_sum(array_column($activeRents, 'accrued_rent'));

// Past Settled Withdrawals
$historyStmt = $pdo->prepare("
    SELECT w.withdrawal_date, w.final_rent_paid, d.receipt_no, d.crop_name, d.quantity_kg, d.deposit_date
    FROM withdrawals w
    JOIN deposits d ON w.deposit_id = d.deposit_id
    WHERE d.farmer_id = ?
    ORDER BY w.withdrawal_id DESC
");
$historyStmt->execute([$farmerId]);
$settledHistory = $historyStmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Rent & Billing | GrainVault</title>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Outfit:wght@600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>

    <aside class="sidebar">
        <a href="../index.html" class="sidebar-logo">
            <div class="logo-icon"><i class="fa-solid fa-wheat-awn"></i></div>
            <span>Grain<span>Vault</span></span>
        </a>
        <nav class="nav-menu">
            <a href="dashboard.php" class="nav-item"><i class="fa-solid fa-chart-line"></i><span>Dashboard</span></a>
            <a href="inventory.php" class="nav-item"><i class="fa-solid fa-boxes-stacked"></i><span>My Inventory</span></a>
            <a href="receipts.php" class="nav-item"><i class="fa-solid fa-qrcode"></i><span>Digital Receipts</span></a>
            <a href="rent.php" class="nav-item active"><i class="fa-solid fa-file-invoice-dollar"></i><span>Rent & Billing</span></a>
        </nav>
        <div class="sidebar-footer">
            <a href="../api/login.php?action=logout" class="nav-item logout-btn"><i class="fa-solid fa-right-from-bracket"></i><span>Logout</span></a>
        </div>
    </aside>

    <main class="main-content">
        <div class="topbar">
            <div>
                <h1>Transparent Rent & Billing</h1>
                <p>Daily pro-rata storage calculation: Quantity (kg) × Monthly Rate × (Days / 30)</p>
            </div>
            <div class="user-pill" style="background:#FFF1D9; border-color:#F2D59B; color:#9E6819;">
                <i class="fa-solid fa-indian-rupee-sign" style="color:#9E6819;"></i>
                <span>Total Accrued Due: ₹<?= number_format($totalDue, 2) ?></span>
            </div>
        </div>

        <!-- ACTIVE ACCRUED RENT -->
        <div class="panel">
            <div class="panel-header">
                <h3>Active Storage Rent Breakdown</h3>
            </div>
            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th>Receipt ID</th>
                            <th>Crop</th>
                            <th>Weight</th>
                            <th>Chamber & Rate</th>
                            <th>Deposit Date</th>
                            <th>Days Stored</th>
                            <th>Accrued Rent</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($activeRents)): ?>
                            <tr><td colspan="7" style="text-align:center; color:var(--muted);">No active storage dues.</td></tr>
                        <?php else: ?>
                            <?php foreach ($activeRents as $r): ?>
                            <tr>
                                <td><strong><?= htmlspecialchars($r['receipt_no']) ?></strong></td>
                                <td><?= htmlspecialchars($r['crop_name']) ?></td>
                                <td><?= number_format($r['quantity_kg'], 1) ?> kg</td>
                                <td><?= htmlspecialchars($r['chamber_name']) ?> (₹<?= $r['rate_per_kg_month'] ?>/kg/mo)</td>
                                <td><?= htmlspecialchars($r['deposit_date']) ?></td>
                                <td><?= $r['days_stored'] ?> days</td>
                                <td><strong style="color:var(--primary);">₹<?= number_format($r['accrued_rent'], 2) ?></strong></td>
                            </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- SETTLED WITHDRAWALS HISTORY -->
        <div class="panel">
            <div class="panel-header">
                <h3>Settled Rent History (Withdrawn Batches)</h3>
            </div>
            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th>Receipt ID</th>
                            <th>Crop & Qty</th>
                            <th>Stored From</th>
                            <th>Withdrawn On</th>
                            <th>Final Rent Paid</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($settledHistory)): ?>
                            <tr><td colspan="5" style="text-align:center; color:var(--muted);">No past withdrawals recorded yet.</td></tr>
                        <?php else: ?>
                            <?php foreach ($settledHistory as $h): ?>
                            <tr>
                                <td><strong><?= htmlspecialchars($h['receipt_no']) ?></strong></td>
                                <td><?= htmlspecialchars($h['crop_name']) ?> (<?= number_format($h['quantity_kg'], 1) ?> kg)</td>
                                <td><?= htmlspecialchars($h['deposit_date']) ?></td>
                                <td><?= htmlspecialchars($h['withdrawal_date']) ?></td>
                                <td><strong>₹<?= number_format($h['final_rent_paid'], 2) ?></strong></td>
                            </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </main>

</body>
</html>