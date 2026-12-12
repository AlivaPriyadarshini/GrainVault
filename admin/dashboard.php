<?php
require '../config/database.php';
requireRole('admin');

// KPI Metrics
$totalStock =$pdo->query("SELECT COALESCE(SUM(quantity_kg), 0) FROM deposits WHERE status = 'Stored'")->fetchColumn();
$activeChambers =$pdo->query("SELECT COUNT(*) FROM chambers")->fetchColumn();
$totalFarmers =$pdo->query("SELECT COUNT(*) FROM users WHERE role = 'farmer'")->fetchColumn();

// Total Live Accrued Rent across active deposits
$totalRent =$pdo->query("
    SELECT COALESCE(SUM(d.quantity_kg * c.rate_per_kg_month * (GREATEST(1, DATEDIFF(CURDATE(), d.deposit_date)) / 30)), 0)
    FROM deposits d
    JOIN chambers c ON d.chamber_id = c.chamber_id
    WHERE d.status = 'Stored'
")->fetchColumn();

// Recent Deposits
$recentDeposits =$pdo->query("
    SELECT d.*, u.full_name AS farmer_name, c.chamber_name
    FROM deposits d
    JOIN users u ON d.farmer_id = u.user_id
    JOIN chambers c ON d.chamber_id = c.chamber_id
    ORDER BY d.deposit_id DESC LIMIT 5
")->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard | GrainVault</title>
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
            <a href="chambers.php" class="nav-item"><i class="fa-solid fa-temperature-half"></i><span>Chambers</span></a>
            <a href="deposits.php" class="nav-item"><i class="fa-solid fa-boxes-stacked"></i><span>Deposits</span></a>
            <a href="farmers.php" class="nav-item"><i class="fa-solid fa-tractor"></i><span>Farmers</span></a>
        </nav>
        <div class="sidebar-footer">
            <a href="../api/login.php?action=logout" class="nav-item logout-btn"><i class="fa-solid fa-right-from-bracket"></i><span>Logout</span></a>
        </div>
    </aside>

    <main class="main-content">
        <div class="topbar">
            <div>
                <h1>Warehouse Overview</h1>
                <p>Real-time chamber conditions, stored stock, and rent analytics</p>
            </div>
            <div class="user-pill">
                <i class="fa-solid fa-user-shield"></i>
                <span><?= htmlspecialchars($_SESSION['full_name']) ?> (Admin)</span>
            </div>
        </div>

        <!-- KPI CARDS -->
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-top">
                    <span>Total Stored Stock</span>
                    <div class="stat-icon icon-green"><i class="fa-solid fa-wheat-awn"></i></div>
                </div>
                <h2><?= number_format($totalStock, 0) ?> <small style="font-size:14px; color:var(--muted);">kg</small></h2>
            </div>

            <div class="stat-card">
                <div class="stat-top">
                    <span>Active Chambers</span>
                    <div class="stat-icon icon-blue"><i class="fa-solid fa-warehouse"></i></div>
                </div>
                <h2><?= $activeChambers ?></h2>
            </div>

            <div class="stat-card">
                <div class="stat-top">
                    <span>Registered Farmers</span>
                    <div class="stat-icon icon-gold"><i class="fa-solid fa-users"></i></div>
                </div>
                <h2><?= $totalFarmers ?></h2>
            </div>

            <div class="stat-card">
                <div class="stat-top">
                    <span>Live Accrued Rent</span>
                    <div class="stat-icon icon-green"><i class="fa-solid fa-indian-rupee-sign"></i></div>
                </div>
                <h2>₹<?= number_format($totalRent, 2) ?></h2>
            </div>
        </div>

        <!-- LIVE CHAMBER MONITORING -->
        <div class="panel">
            <div class="panel-header">
                <h3><i class="fa-solid fa-tower-broadcast" style="color:var(--green);"></i> Live Chamber Telemetry</h3>
                <button id="simulateSpikeBtn" data-chamber="2" class="btn btn-outline btn-sm">
                    <i class="fa-solid fa-fire"></i> Simulate Temp Spike
                </button>
            </div>
            <div id="liveChambers" class="chamber-grid">
                <p style="color:var(--muted); font-size:13px;">Loading live sensor telemetry...</p>
            </div>
        </div>

        <!-- RECENT DEPOSITS -->
        <div class="panel">
            <div class="panel-header">
                <h3>Recent Warehouse Deposits</h3>
                <a href="deposits.php" class="btn btn-primary btn-sm">+ New Deposit</a>
            </div>
            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th>Receipt ID</th>
                            <th>Farmer</th>
                            <th>Crop</th>
                            <th>Chamber</th>
                            <th>Quantity</th>
                            <th>Deposit Date</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($recentDeposits as$row): ?>
                        <tr>
                            <td><strong><?= htmlspecialchars($row['receipt_no']) ?></strong></td>
                            <td><?= htmlspecialchars($row['farmer_name']) ?></td>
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
                    </tbody>
                </table>
            </div>
        </div>
    </main>

    <script src="../assets/js/main.js"></script>
</body>
</html>