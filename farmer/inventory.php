<?php
require '../config/database.php';
requireRole('farmer');

$farmerId = $_SESSION['user_id'];

$stmt = $pdo->prepare("
    SELECT d.*, c.chamber_name, c.storage_type, c.rate_per_kg_month,
           GREATEST(1, DATEDIFF(CURDATE(), d.deposit_date)) AS days_stored,
           ROUND(d.quantity_kg * c.rate_per_kg_month * (GREATEST(1, DATEDIFF(CURDATE(), d.deposit_date)) / 30), 2) AS accrued_rent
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
            <a href="../api/login.php?action=logout" class="nav-item logout-btn"><i class="fa-solid fa-right-from-bracket"></i><span>Logout</span></a>
        </div>
    </aside>

    <main class="main-content">
        <div class="topbar">
            <div>
                <h1>My Stored Inventory</h1>
                <p>Track stored quantities, storage chambers, and request withdrawals</p>
            </div>
        </div>

        <?php if (isset($_GET['withdrawn'])): ?>
            <div style="background:#E1F3E4; color:#287441; padding:12px 16px; border-radius:10px; margin-bottom:18px; font-size:13px; font-weight:700;">
                Withdrawal completed and final storage rent settled!
            </div>
        <?php endif; ?>

        <div class="panel">
            <div class="panel-header">
                <h3>All Crop Batches</h3>
            </div>
            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th>Receipt ID</th>
                            <th>Crop Name</th>
                            <th>Quantity</th>
                            <th>Chamber</th>
                            <th>Days Stored</th>
                            <th>Accrued Rent</th>
                            <th>Status</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($inventory)): ?>
                            <tr><td colspan="8" style="text-align:center; color:var(--muted);">No inventory records found.</td></tr>
                        <?php else: ?>
                            <?php foreach ($inventory as $item): ?>
                            <tr>
                                <td><strong><?= htmlspecialchars($item['receipt_no']) ?></strong></td>
                                <td><?= htmlspecialchars($item['crop_name']) ?></td>
                                <td><strong><?= number_format($item['quantity_kg'], 1) ?> kg</strong></td>
                                <td><?= htmlspecialchars($item['chamber_name']) ?> (<?= htmlspecialchars($item['storage_type']) ?>)</td>
                                <td><?= $item['days_stored'] ?> days</td>
                                <td><strong>₹<?= number_format($item['accrued_rent'], 2) ?></strong></td>
                                <td>
                                    <span class="badge <?= $item['status'] === 'Stored' ? 'badge-safe' : 'badge-warn' ?>">
                                        <?= $item['status'] ?>
                                    </span>
                                </td>
                                <td>
                                    <?php if ($item['status'] === 'Stored'): ?>
                                        <form action="../api/withdrawals.php" method="POST" style="display:inline;">
                                            <input type="hidden" name="deposit_id" value="<?= $item['deposit_id'] ?>">
                                            <button type="submit" class="btn btn-outline btn-sm" onclick="return confirm('Withdraw <?= $item['quantity_kg'] ?> kg of <?= htmlspecialchars($item['crop_name']) ?> and settle ₹<?= $item['accrued_rent'] ?>?');">
                                                Request Withdrawal
                                            </button>
                                        </form>
                                    <?php else: ?>
                                        <span style="color:var(--muted); font-size:12px;">Withdrawn</span>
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