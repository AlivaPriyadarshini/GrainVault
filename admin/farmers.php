<?php
require '../config/database.php';
requireRole('admin');

$farmers = $pdo->query("
    SELECT u.user_id, u.full_name, u.email, u.phone, u.created_at,
           COUNT(CASE WHEN d.status = 'Stored' THEN 1 END) AS active_receipts,
           COALESCE(SUM(CASE WHEN d.status = 'Stored' THEN d.quantity_kg ELSE 0 END), 0) AS total_stored_kg
    FROM users u
    LEFT JOIN deposits d ON u.user_id = d.farmer_id
    WHERE u.role = 'farmer'
    GROUP BY u.user_id
    ORDER BY u.created_at DESC
")->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Farmers Directory | GrainVault</title>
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
            <a href="chambers.php" class="nav-item"><i class="fa-solid fa-temperature-half"></i><span>Chambers</span></a>
            <a href="deposits.php" class="nav-item"><i class="fa-solid fa-boxes-stacked"></i><span>Deposits</span></a>
            <a href="farmers.php" class="nav-item active"><i class="fa-solid fa-tractor"></i><span>Farmers</span></a>
        </nav>
        <div class="sidebar-footer">
            <a href="../api/login.php?action=logout&role=admin" class="nav-item logout-btn"><i class="fa-solid fa-right-from-bracket"></i><span>Logout</span></a>
        </div>
    </aside>

    <main class="main-content">
        <div class="topbar">
            <div>
                <h1>Registered Farmers</h1>
                <p>View farmer accounts, active warehouse receipts, and stored crop totals</p>
            </div>
        </div>

        <div class="panel">
            <div class="panel-header">
                <h3>Farmer Accounts (<?= count($farmers) ?>)</h3>
            </div>
            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th>Farmer Name</th>
                            <th>Email</th>
                            <th>Phone</th>
                            <th>Active Receipts</th>
                            <th>Total Stored Stock</th>
                            <th>Joined Date</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($farmers as $f): ?>
                        <tr>
                            <td><strong><?= htmlspecialchars($f['full_name']) ?></strong></td>
                            <td><?= htmlspecialchars($f['email']) ?></td>
                            <td><?= htmlspecialchars($f['phone']) ?></td>
                            <td><span class="badge badge-safe"><?= $f['active_receipts'] ?> Active</span></td>
                            <td><strong><?= number_format($f['total_stored_kg'], 1) ?> kg</strong></td>
                            <td><?= date('d M Y', strtotime($f['created_at'])) ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </main>

</body>
</html>