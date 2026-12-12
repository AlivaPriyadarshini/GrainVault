<?php
require '../config/database.php';
requireRole('admin');

// Handle Add Chamber Form
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_chamber'])) {
    $name     = trim($_POST['chamber_name']);
    $type     = $_POST['storage_type'];
    $temp     = (float)$_POST['target_temp'];
    $humidity = (float)$_POST['target_humidity'];
    $cap      = (int)$_POST['capacity_kg'];
    $rate     = (float)$_POST['rate_per_kg_month'];

    $stmt = $pdo->prepare("
        INSERT INTO chambers (chamber_name, storage_type, target_temp, current_temp, current_humidity, capacity_kg, rate_per_kg_month)
        VALUES (?, ?, ?, ?, ?, ?, ?)
    ");
    $stmt->execute([$name, $type, $temp, $temp, $humidity, $cap, $rate]);
    header("Location: chambers.php?added=1");
    exit;
}

// Fetch Chambers with Used Capacity
$chambers = $pdo->query("
    SELECT c.*, COALESCE(SUM(d.quantity_kg), 0) AS used_kg
    FROM chambers c
    LEFT JOIN deposits d ON c.chamber_id = d.chamber_id AND d.status = 'Stored'
    GROUP BY c.chamber_id
    ORDER BY c.chamber_id ASC
")->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Chambers | GrainVault</title>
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
            <a href="chambers.php" class="nav-item active"><i class="fa-solid fa-temperature-half"></i><span>Chambers</span></a>
            <a href="deposits.php" class="nav-item"><i class="fa-solid fa-boxes-stacked"></i><span>Deposits</span></a>
            <a href="farmers.php" class="nav-item"><i class="fa-solid fa-tractor"></i><span>Farmers</span></a>
        </nav>
        <div class="sidebar-footer">
            <a href="../api/login.php?action=logout&role=admin" class="nav-item logout-btn"><i class="fa-solid fa-right-from-bracket"></i><span>Logout</span></a>
        </div>
    </aside>

    <main class="main-content">
        <div class="topbar">
            <div>
                <h1>Storage Chambers</h1>
                <p>Configure cold storage & dry grain chambers, rates, and capacities</p>
            </div>
        </div>

        <!-- ADD NEW CHAMBER -->
        <div class="panel">
            <div class="panel-header">
                <h3>Add New Chamber</h3>
            </div>
            <form method="POST" class="form-grid">
                <input type="hidden" name="add_chamber" value="1">
                <div class="form-group">
                    <label>Chamber Name</label>
                    <input type="text" name="chamber_name" class="form-control" placeholder="e.g., Cold Vault D-1" required>
                </div>
                <div class="form-group">
                    <label>Storage Type</label>
                    <select name="storage_type" class="form-control">
                        <option value="Cold Storage">Cold Storage</option>
                        <option value="Dry Grain">Dry Grain</option>
                    </select>
                </div>
                <div class="form-group">
                    <label>Target Temp (°C)</label>
                    <input type="number" step="0.1" name="target_temp" class="form-control" placeholder="4.0" required>
                </div>
                <div class="form-group">
                    <label>Target Humidity (%)</label>
                    <input type="number" step="0.1" name="target_humidity" class="form-control" placeholder="80.0" required>
                </div>
                <div class="form-group">
                    <label>Capacity (kg)</label>
                    <input type="number" name="capacity_kg" class="form-control" placeholder="40000" required>
                </div>
                <div class="form-group">
                    <label>Rate (₹ / kg / month)</label>
                    <input type="number" step="0.01" name="rate_per_kg_month" class="form-control" placeholder="1.20" required>
                </div>
                <div class="form-group">
                    <button type="submit" class="btn btn-primary" style="width:100%;">Add Chamber</button>
                </div>
            </form>
        </div>

        <!-- CHAMBERS LIST -->
        <div class="panel">
            <div class="panel-header">
                <h3>All Configured Chambers</h3>
            </div>
            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th>Chamber</th>
                            <th>Type</th>
                            <th>Target / Live Temp</th>
                            <th>Humidity</th>
                            <th>Capacity Utilization</th>
                            <th>Monthly Rate</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($chambers as $c): 
                            $pct = $c['capacity_kg'] > 0 ? round(($c['used_kg'] / $c['capacity_kg']) * 100, 1) : 0;
                        ?>
                        <tr>
                            <td><strong><?= htmlspecialchars($c['chamber_name']) ?></strong></td>
                            <td><?= htmlspecialchars($c['storage_type']) ?></td>
                            <td><?= $c['target_temp'] ?>°C / <strong><?= $c['current_temp'] ?>°C</strong></td>
                            <td><?= $c['current_humidity'] ?>%</td>
                            <td><?= number_format($c['used_kg']) ?> / <?= number_format($c['capacity_kg']) ?> kg (<strong><?= $pct ?>%</strong>)</td>
                            <td>₹<?= number_format($c['rate_per_kg_month'], 2) ?> / kg</td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </main>

</body>
</html>