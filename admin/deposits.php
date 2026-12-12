<?php
require '../config/database.php';
requireRole('admin');

$farmers  = $pdo->query("SELECT user_id, full_name, phone FROM users WHERE role = 'farmer' ORDER BY full_name ASC")->fetchAll();
$chambers = $pdo->query("SELECT chamber_id, chamber_name, storage_type, rate_per_kg_month FROM chambers")->fetchAll();

$deposits = $pdo->query("
    SELECT d.*, u.full_name AS farmer_name, c.chamber_name, c.rate_per_kg_month,
           GREATEST(1, DATEDIFF(CURDATE(), d.deposit_date)) AS days_stored,
           ROUND(d.quantity_kg * c.rate_per_kg_month * (GREATEST(1, DATEDIFF(CURDATE(), d.deposit_date)) / 30), 2) AS accrued_rent
    FROM deposits d
    JOIN users u ON d.farmer_id = u.user_id
    JOIN chambers c ON d.chamber_id = c.chamber_id
    ORDER BY d.deposit_id DESC
")->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Crop Deposits | GrainVault</title>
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
            <a href="deposits.php" class="nav-item active"><i class="fa-solid fa-boxes-stacked"></i><span>Deposits</span></a>
            <a href="farmers.php" class="nav-item"><i class="fa-solid fa-tractor"></i><span>Farmers</span></a>
        </nav>
        <div class="sidebar-footer">
            <a href="../api/login.php?action=logout" class="nav-item logout-btn"><i class="fa-solid fa-right-from-bracket"></i><span>Logout</span></a>
        </div>
    </aside>

    <main class="main-content">
        <div class="topbar">
            <div>
                <h1>Crop Deposits & Receipts</h1>
                <p>Issue digital warehouse receipts and manage crop withdrawals</p>
            </div>
        </div>

        <?php if (isset($_GET['error']) && $_GET['error'] === 'capacity'): ?>
            <div style="background:var(--danger-bg); color:var(--danger); padding:12px 16px; border-radius:10px; margin-bottom:18px; font-size:13px; font-weight:700;">
                Error: Quantity exceeds available capacity in the selected chamber.
            </div>
        <?php elseif (isset($_GET['success'])): ?>
            <div style="background:#E1F3E4; color:#287441; padding:12px 16px; border-radius:10px; margin-bottom:18px; font-size:13px; font-weight:700;">
                Deposit recorded and Digital Warehouse Receipt generated!
            </div>
        <?php endif; ?>

        <!-- NEW DEPOSIT FORM -->
        <div class="panel">
            <div class="panel-header">
                <h3>Register New Crop Deposit</h3>
            </div>
            <form action="../api/deposits.php" method="POST" class="form-grid">
                <div class="form-group">
                    <label>Select Farmer</label>
                    <select name="farmer_id" class="form-control" required>
                        <option value="">-- Choose Farmer --</option>
                        <?php foreach ($farmers as $f): ?>
                            <option value="<?= $f['user_id'] ?>"><?= htmlspecialchars($f['full_name']) ?> (<?= htmlspecialchars($f['phone']) ?>)</option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label>Storage Chamber</label>
                    <select name="chamber_id" class="form-control" required>
                        <?php foreach ($chambers as $c): ?>
                            <option value="<?= $c['chamber_id'] ?>"><?= htmlspecialchars($c['chamber_name']) ?> (₹<?= $c['rate_per_kg_month'] ?>/kg/mo)</option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label>Crop Name</label>
                    <input type="text" name="crop_name" class="form-control" placeholder="e.g., Wheat, Potatoes, Basmati Rice" required>
                </div>

                <div class="form-group">
                    <label>Quantity (kg)</label>
                    <input type="number" step="0.1" name="quantity_kg" class="form-control" placeholder="5000" required>
                </div>

                <div class="form-group">
                    <label>Deposit Date</label>
                    <input type="date" name="deposit_date" class="form-control" value="<?= date('Y-m-d') ?>" required>
                </div>

                <div class="form-group">
                    <button type="submit" class="btn btn-primary" style="width:100%;">
                        <i class="fa-solid fa-file-circle-plus"></i> Issue Receipt
                    </button>
                </div>
            </form>
        </div>

        <!-- ALL DEPOSITS TABLE -->
        <div class="panel">
            <div class="panel-header">
                <h3>Warehouse Inventory & Rent Ledger</h3>
            </div>
            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th>Receipt ID</th>
                            <th>Farmer</th>
                            <th>Crop & Qty</th>
                            <th>Chamber</th>
                            <th>Days</th>
                            <th>Accrued Rent</th>
                            <th>Status</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($deposits as $d): ?>
                        <tr>
                            <td><strong><?= htmlspecialchars($d['receipt_no']) ?></strong></td>
                            <td><?= htmlspecialchars($d['farmer_name']) ?></td>
                            <td><?= htmlspecialchars($d['crop_name']) ?> (<strong><?= number_format($d['quantity_kg'], 1) ?> kg</strong>)</td>
                            <td><?= htmlspecialchars($d['chamber_name']) ?></td>
                            <td><?= $d['days_stored'] ?> days</td>
                            <td><strong>₹<?= number_format($d['accrued_rent'], 2) ?></strong></td>
                            <td>
                                <span class="badge <?= $d['status'] === 'Stored' ? 'badge-safe' : 'badge-warn' ?>">
                                    <?= $d['status'] ?>
                                </span>
                            </td>
                            <td>
                                <?php if ($d['status'] === 'Stored'): ?>
                                    <form action="../api/withdrawals.php" method="POST" style="display:inline;">
                                        <input type="hidden" name="deposit_id" value="<?= $d['deposit_id'] ?>">
                                        <button type="submit" class="btn btn-danger btn-sm" onclick="return confirm('Release stock and settle ₹<?= $d['accrued_rent'] ?> rent?');">
                                            Release Stock
                                        </button>
                                    </form>
                                <?php else: ?>
                                    <span style="color:var(--muted); font-size:12px;">Settled</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </main>

</body>
</html>