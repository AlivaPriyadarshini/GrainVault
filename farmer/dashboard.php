<?php
require '../config/database.php';
requireRole('farmer');

$farmerId = $_SESSION['user_id'];

// Farmer KPI Metrics
$stmtStock = $pdo->prepare("SELECT COALESCE(SUM(quantity_kg), 0) FROM deposits WHERE farmer_id = ? AND status = 'Stored'");
$stmtStock->execute([$farmerId]);
$myStock = $stmtStock->fetchColumn();

$stmtReceipts = $pdo->prepare("SELECT COUNT(*) FROM deposits WHERE farmer_id = ? AND status = 'Stored'");
$stmtReceipts->execute([$farmerId]);
$myActiveReceipts = $stmtReceipts->fetchColumn();

$stmtRent = $pdo->prepare("
    SELECT COALESCE(SUM(d.quantity_kg * c.rate_per_kg_month * (GREATEST(1, DATEDIFF(CURDATE(), d.deposit_date)) / 30)), 0)
    FROM deposits d
    JOIN chambers c ON d.chamber_id = c.chamber_id
    WHERE d.farmer_id = ? AND d.status = 'Stored'
");
$stmtRent->execute([$farmerId]);
$myAccruedRent = $stmtRent->fetchColumn();

// Farmer's Stored Crops
$stmtDeposits = $pdo->prepare("
    SELECT d.*, c.chamber_name, c.storage_type
    FROM deposits d
    JOIN chambers c ON d.chamber_id = c.chamber_id
    WHERE d.farmer_id = ?
    ORDER BY d.deposit_id DESC LIMIT 5
");
$stmtDeposits->execute([$farmerId]);
$myDeposits = $stmtDeposits->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Farmer Dashboard | GrainVault</title>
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
            <a href="dashboard.php" class="nav-item active"><i class="fa-solid fa-chart-line"></i><span>Dashboard</span></a>
            <a href="inventory.php" class="nav-item"><i class="fa-solid fa-boxes-stacked"></i><span>My Inventory</span></a>
            <a href="receipts.php" class="nav-item"><i class="fa-solid fa-qrcode"></i><span>Digital Receipts</span></a>
            <a href="rent.php" class="nav-item"><i class="fa-solid fa-file-invoice-dollar"></i><span>Rent & Billing</span></a>
        </nav>
        <div class="sidebar-footer">
            <a href="../api/login.php?action=logout" class="nav-item logout-btn"><i class="fa-solid fa-right-from-bracket"></i><span>Logout</span></a>
        </div>
    </aside>

    <main class="main-content">
        <div class="topbar">
            <div>
                <h1>Welcome, <?= htmlspecialchars($_SESSION['full_name']) ?></h1>
                <p>Track your stored harvest, live chamber conditions, and digital warehouse receipts</p>
            </div>
            <div class="user-pill">
                <i class="fa-solid fa-tractor"></i>
                <span>Farmer Portal</span>
            </div>
        </div>

        <!-- FARMER KPI CARDS -->
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-top">
                    <span>My Stored Harvest</span>
                    <div class="stat-icon icon-green"><i class="fa-solid fa-wheat-awn"></i></div>
                </div>
                <h2><?= number_format($myStock, 0) ?> <small style="font-size:14px; color:var(--muted);">kg</small></h2>
            </div>

            <div class="stat-card">
                <div class="stat-top">
                    <span>Active Digital Receipts</span>
                    <div class="stat-icon icon-blue"><i class="fa-solid fa-file-circle-check"></i></div>
                </div>
                <h2><?= $myActiveReceipts ?></h2>
            </div>

            <div class="stat-card">
                <div class="stat-top">
                    <span>Current Accrued Rent</span>
                    <div class="stat-icon icon-gold"><i class="fa-solid fa-indian-rupee-sign"></i></div>
                </div>
                <h2>₹<?= number_format($myAccruedRent, 2) ?></h2>
            </div>
        </div>

        <!-- LIVE STORAGE CONDITIONS -->
        <div class="panel">
            <div class="panel-header">
                <h3><i class="fa-solid fa-temperature-half" style="color:var(--green);"></i> Live Warehouse Chamber Conditions</h3>
                <span class="badge badge-safe">Live Sensor Feed</span>
            </div>
            <div id="liveChambers" class="chamber-grid">
                <p style="color:var(--muted); font-size:13px;">Loading live sensor telemetry...</p>
            </div>
        </div>

        <!-- MY RECENT DEPOSITS -->
        <div class="panel">
            <div class="panel-header">
                <h3>My Recent Crop Deposits</h3>
                <a href="receipts.php" class="btn btn-primary btn-sm">View Digital Receipts</a>
            </div>
            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th>Receipt ID</th>
                            <th>Crop</th>
                            <th>Chamber</th>
                            <th>Quantity</th>
                            <th>Deposit Date</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($myDeposits)): ?>
                            <tr><td colspan="6" style="text-align:center; color:var(--muted);">No crop deposits recorded yet.</td></tr>
                        <?php else: ?>
                            <?php foreach ($myDeposits as $row): ?>
                            <tr>
                                <td><strong><?= htmlspecialchars($row['receipt_no']) ?></strong></td>
                                <td><?= htmlspecialchars($row['crop_name']) ?></td>
                                <td><?= htmlspecialchars($row['chamber_name']) ?></td>
                                <td><?= number_format($row['quantity_kg'], 1) ?> kg</td>
                                <td><?= htmlspecialchars($row['deposit_date']) ?></td>
                                <td>
                                    <span class="badge <?= $row['status'] === 'Stored' ? 'badge-safe' : 'badge-warn' ?>">
                                        <?= $row['status'] ?>
                                    </span>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </main>

    <script src="../assets/js/main.js"></script>
</body>
</html>