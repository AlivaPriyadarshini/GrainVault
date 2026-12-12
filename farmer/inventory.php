<?php
require '../config/database.php';
requireRole('farmer');

$farmerId = $_SESSION['farmer']['user_id'];

$chambers = $pdo->query("
    SELECT c.chamber_id, c.chamber_name, c.storage_type, c.rate_per_kg_month,
           c.capacity_kg - COALESCE(SUM(CASE WHEN d.status IN ('Stored', 'Pending Withdrawal') THEN COALESCE(d.verified_weight_kg, d.quantity_kg) ELSE 0 END), 0) AS available_kg
    FROM chambers c
    LEFT JOIN deposits d ON c.chamber_id = d.chamber_id
    GROUP BY c.chamber_id
    ORDER BY c.chamber_name ASC
")->fetchAll();

$stmt = $pdo->prepare("
    SELECT d.*, c.chamber_name, c.storage_type, c.rate_per_kg_month,
           GREATEST(1, DATEDIFF(CURDATE(), d.deposit_date)) AS days_stored,
           ROUND(COALESCE(d.verified_weight_kg, d.quantity_kg) * c.rate_per_kg_month * (GREATEST(1, DATEDIFF(CURDATE(), d.deposit_date)) / 30), 2) AS accrued_rent
    FROM deposits d
    JOIN chambers c ON d.chamber_id = c.chamber_id
    WHERE d.farmer_id = ?
    ORDER BY d.deposit_id DESC
");
$stmt->execute([$farmerId]);
$inventory = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Inventory | GrainVault</title>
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
            <a href="inventory.php" class="nav-item active"><i class="fa-solid fa-boxes-stacked"></i><span>My Inventory</span></a>
            <a href="receipts.php" class="nav-item"><i class="fa-solid fa-qrcode"></i><span>Digital Receipts</span></a>
            <a href="rent.php" class="nav-item"><i class="fa-solid fa-file-invoice-dollar"></i><span>Rent & Billing</span></a>
        </nav>
        <div class="sidebar-footer">
            <a href="../api/login.php?action=logout&role=farmer" class="nav-item logout-btn"><i class="fa-solid fa-right-from-bracket"></i><span>Logout</span></a>
        </div>
    </aside>

    <main class="main-content">
        <div class="topbar">
            <div>
                <h1>My Stored Inventory</h1>
                <p>Submit crop harvest for warehouse inspection and request withdrawals</p>
            </div>
        </div>

        <?php if (isset($_GET['error']) && $_GET['error'] === 'capacity'): ?>
            <div style="background:var(--danger-bg); color:var(--danger); padding:12px 16px; border-radius:10px; margin-bottom:18px; font-size:13px; font-weight:700;">
                Error: Quantity exceeds available capacity in the selected chamber.
            </div>
        <?php elseif (isset($_GET['error']) && $_GET['error'] === 'invalid'): ?>
            <div style="background:var(--danger-bg); color:var(--danger); padding:12px 16px; border-radius:10px; margin-bottom:18px; font-size:13px; font-weight:700;">
                Error: Invalid form input. Please verify all fields and retry.
            </div>
        <?php elseif (isset($_GET['success'])): ?>
            <div style="background:#E1F3E4; color:#287441; padding:12px 16px; border-radius:10px; margin-bottom:18px; font-size:13px; font-weight:700;">
                Deposit request submitted! Awaiting Warehouse Admin quality inspection & weight verification.
            </div>
        <?php elseif (isset($_GET['requested'])): ?>
            <div style="background:#FFF1D9; color:#9E6819; padding:12px 16px; border-radius:10px; margin-bottom:18px; font-size:13px; font-weight:700;">
                Withdrawal request sent to Warehouse Admin! Stock will release once approved.
            </div>
        <?php endif; ?>

        <div class="panel">
            <div class="panel-header">
                <h3>Submit New Crop Deposit</h3>
            </div>
            <form action="../api/deposits.php" method="POST" class="form-grid">
                <input type="hidden" name="source" value="farmer">
                <div class="form-group">
                    <label>Select Chamber (Available Space)</label>
                    <select name="chamber_id" class="form-control" required>
                        <?php foreach ($chambers as $c): ?>
                            <option value="<?= $c['chamber_id'] ?>">
                                <?= htmlspecialchars($c['chamber_name']) ?> (<?= number_format($c['available_kg'], 0) ?> kg free · ₹<?= $c['rate_per_kg_month'] ?>/kg/mo)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label>Crop Name</label>
                    <input type="text" name="crop_name" class="form-control" placeholder="e.g., Wheat, Potatoes, Basmati Rice" required>
                </div>

                <div class="form-group">
                    <label>Expected Quality Grade</label>
                    <select name="quality_grade" class="form-control" required>
                        <option value="Grade A (Premium)">Grade A (Premium)</option>
                        <option value="Grade B (Standard)">Grade B (Standard)</option>
                        <option value="Grade C (Moisture High)">Grade C (Moisture High)</option>
                    </select>
                </div>

                <div class="form-group">
                    <label>Estimated Quantity (kg)</label>
                    <input type="number" step="0.1" min="1" name="quantity_kg" class="form-control" placeholder="1500" required>
                </div>

                <div class="form-group">
                    <label>Deposit Date</label>
                    <input type="date" name="deposit_date" class="form-control" value="<?= date('Y-m-d') ?>" required>
                </div>

                <div class="form-group">
                    <button type="submit" class="btn btn-primary" style="width:100%;">
                        <i class="fa-solid fa-seedling"></i> Request Deposit
                    </button>
                </div>
            </form>
        </div>

        <div class="panel">
            <div class="panel-header">
                <h3>All Crop Batches</h3>
            </div>
            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th>Receipt ID</th>
                            <th>Crop & Grade</th>
                            <th>Weight</th>
                            <th>Chamber</th>
                            <th>Days</th>
                            <th>Accrued Rent</th>
                            <th>Status</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($inventory)): ?>
                            <tr><td colspan="8" style="text-align:center; color:var(--muted);">No inventory records found. Submit your first crop above!</td></tr>
                        <?php else: ?>
                            <?php foreach ($inventory as $item): 
                                $badgeClass = $item['status'] === 'Stored' ? 'badge-safe' : ($item['status'] === 'Rejected' ? 'badge-danger' : 'badge-warn');
                                $displayWeight = $item['verified_weight_kg'] ?? $item['quantity_kg'];
                            ?>
                            <tr>
                                <td><strong><?= htmlspecialchars($item['receipt_no']) ?></strong></td>
                                <td><?= htmlspecialchars($item['crop_name']) ?><br><small style="color:var(--muted);"><?= htmlspecialchars($item['quality_grade'] ?? 'Grade A (Premium)') ?></small></td>
                                <td>
                                    <strong><?= number_format($displayWeight, 1) ?> kg</strong>
                                    <?php if ($item['verified_weight_kg']): ?>
                                        <br><small style="color:var(--green);">Verified</small>
                                    <?php endif; ?>
                                </td>
                                <td><?= htmlspecialchars($item['chamber_name']) ?></td>
                                <td><?= $item['days_stored'] ?> days</td>
                                <td><strong>₹<?= number_format($item['accrued_rent'], 2) ?></strong></td>
                                <td>
                                    <span class="badge <?= $badgeClass ?>">
                                        <?= htmlspecialchars($item['status']) ?>
                                    </span>
                                </td>
                                <td>
                                    <?php if ($item['status'] === 'Stored'): ?>
                                        <form action="../api/withdrawals.php" method="POST" style="display:inline;">
                                            <input type="hidden" name="action" value="request">
                                            <input type="hidden" name="deposit_id" value="<?= $item['deposit_id'] ?>">
                                            <button type="submit" class="btn btn-outline btn-sm" onclick="return confirm('Send withdrawal request to Admin for <?= $displayWeight ?> kg of <?= htmlspecialchars($item['crop_name']) ?>?');">
                                                Request Withdrawal
                                            </button>
                                        </form>
                                    <?php elseif ($item['status'] === 'Pending Deposit'): ?>
                                        <span class="badge badge-warn">Awaiting Inspection</span>
                                    <?php elseif ($item['status'] === 'Pending Withdrawal'): ?>
                                        <span class="badge badge-warn">Awaiting Approval</span>
                                    <?php else: ?>
                                        <span style="color:var(--muted); font-size:12px;"><?= htmlspecialchars($item['status']) ?></span>
                                    <?php endif; ?>
                                </td>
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