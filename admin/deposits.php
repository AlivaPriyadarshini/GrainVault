<?php
require '../config/database.php';
requireRole('admin');

$farmers  = $pdo->query("SELECT user_id, full_name, phone FROM users WHERE role = 'farmer' ORDER BY full_name ASC")->fetchAll();
$chambers = $pdo->query("
    SELECT c.chamber_id, c.chamber_name, c.rate_per_kg_month,
           c.capacity_kg - COALESCE(SUM(CASE WHEN d.status IN ('Stored', 'Pending Withdrawal') THEN COALESCE(d.verified_weight_kg, d.quantity_kg) ELSE 0 END), 0) AS available_kg
    FROM chambers c
    LEFT JOIN deposits d ON c.chamber_id = d.chamber_id
    GROUP BY c.chamber_id
    ORDER BY c.chamber_name ASC
")->fetchAll();

$deposits = $pdo->query("
    SELECT d.*, u.full_name AS farmer_name, c.chamber_name, c.rate_per_kg_month,
           GREATEST(1, DATEDIFF(CURDATE(), d.deposit_date)) AS days_stored,
           ROUND(COALESCE(d.verified_weight_kg, d.quantity_kg) * c.rate_per_kg_month * (GREATEST(1, DATEDIFF(CURDATE(), d.deposit_date)) / 30), 2) AS accrued_rent
    FROM deposits d
    JOIN users u ON d.farmer_id = u.user_id
    JOIN chambers c ON d.chamber_id = c.chamber_id
    ORDER BY FIELD(d.status, 'Pending Deposit', 'Pending Withdrawal', 'Stored', 'Withdrawn', 'Rejected'), d.deposit_id DESC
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
            <a href="../api/login.php?action=logout&role=admin" class="nav-item logout-btn"><i class="fa-solid fa-right-from-bracket"></i><span>Logout</span></a>
        </div>
    </aside>

    <main class="main-content">
        <div class="topbar">
            <div>
                <h1>Crop Deposits, Inspection & Receipts</h1>
                <p>Inspect incoming farmer harvests, verify net weights, and approve withdrawals</p>
            </div>
        </div>

        <?php if (isset($_GET['error']) && $_GET['error'] === 'capacity'): ?>
            <div style="background:var(--danger-bg); color:var(--danger); padding:12px 16px; border-radius:10px; margin-bottom:18px; font-size:13px; font-weight:700;">
                Error: Verified weight exceeds available capacity in the selected chamber.
            </div>
        <?php elseif (isset($_GET['success'])): ?>
            <div style="background:#E1F3E4; color:#287441; padding:12px 16px; border-radius:10px; margin-bottom:18px; font-size:13px; font-weight:700;">
                Direct deposit recorded and Digital Warehouse Receipt issued!
            </div>
        <?php elseif (isset($_GET['approved'])): ?>
            <div style="background:#E1F3E4; color:#287441; padding:12px 16px; border-radius:10px; margin-bottom:18px; font-size:13px; font-weight:700;">
                Farmer deposit inspected, weight verified, and Digital Warehouse Receipt activated!
            </div>
        <?php elseif (isset($_GET['rejected'])): ?>
            <div style="background:var(--danger-bg); color:var(--danger); padding:12px 16px; border-radius:10px; margin-bottom:18px; font-size:13px; font-weight:700;">
                Deposit request marked as Rejected.
            </div>
        <?php elseif (isset($_GET['withdrawn'])): ?>
            <div style="background:#E1F3E4; color:#287441; padding:12px 16px; border-radius:10px; margin-bottom:18px; font-size:13px; font-weight:700;">
                Withdrawal approved, stock released, and storage rent settled!
            </div>
        <?php endif; ?>

        <!-- DIRECT ADMIN DEPOSIT FORM -->
        <div class="panel">
            <div class="panel-header">
                <h3>Register Direct Warehouse Deposit</h3>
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
                    <label>Storage Chamber (Available)</label>
                    <select name="chamber_id" class="form-control" required>
                        <?php foreach ($chambers as $c): ?>
                            <option value="<?= $c['chamber_id'] ?>"><?= htmlspecialchars($c['chamber_name']) ?> (<?= number_format($c['available_kg'], 0) ?> kg free · ₹<?= $c['rate_per_kg_month'] ?>/kg)</option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label>Crop Name</label>
                    <input type="text" name="crop_name" class="form-control" placeholder="e.g., Wheat, Potatoes" required>
                </div>

                <div class="form-group">
                    <label>Inspected Quality Grade</label>
                    <select name="quality_grade" class="form-control" required>
                        <option value="Grade A (Premium)">Grade A (Premium)</option>
                        <option value="Grade B (Standard)">Grade B (Standard)</option>
                        <option value="Grade C (Moisture High)">Grade C (Moisture High)</option>
                    </select>
                </div>

                <div class="form-group">
                    <label>Verified Weight (kg)</label>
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

        <!-- ALL DEPOSITS & INSPECTION LEDGER -->
        <div class="panel">
            <div class="panel-header" style="flex-wrap:wrap; gap:10px;">
                <h3>Warehouse Inventory, Inspection & Rent Ledger</h3>
                <div style="display:flex; gap:8px;">
                    <input type="text" id="ledgerSearch" class="form-control" placeholder="Search receipt, farmer, crop..." style="padding:7px 12px; font-size:13px;" onkeyup="filterLedger()">
                    <select id="statusFilter" class="form-control" style="padding:7px 12px; font-size:13px;" onchange="filterLedger()">
                        <option value="">All Statuses</option>
                        <option value="Pending Deposit">Pending Deposit</option>
                        <option value="Stored">Stored</option>
                        <option value="Pending Withdrawal">Pending Withdrawal</option>
                        <option value="Withdrawn">Withdrawn</option>
                    </select>
                </div>
            </div>
            <div class="table-wrap">
                <table id="ledgerTable">
                    <thead>
                        <tr>
                            <th>Receipt ID</th>
                            <th>Farmer</th>
                            <th>Crop & Grade</th>
                            <th>Weight (kg)</th>
                            <th>Chamber</th>
                            <th>Accrued Rent</th>
                            <th>Status</th>
                            <th>Inspection / Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($deposits as $d): 
                            $badgeClass = $d['status'] === 'Stored' ? 'badge-safe' : ($d['status'] === 'Rejected' ? 'badge-danger' : 'badge-warn');
                            $displayWeight = $d['verified_weight_kg'] ?? $d['quantity_kg'];
                        ?>
                        <tr data-status="<?= htmlspecialchars($d['status']) ?>">
                            <td><strong><?= htmlspecialchars($d['receipt_no']) ?></strong></td>
                            <td><?= htmlspecialchars($d['farmer_name']) ?></td>
                            <td><?= htmlspecialchars($d['crop_name']) ?><br><small style="color:var(--muted);"><?= htmlspecialchars($d['quality_grade'] ?? 'Grade A (Premium)') ?></small></td>
                            <td><strong><?= number_format($displayWeight, 1) ?> kg</strong></td>
                            <td><?= htmlspecialchars($d['chamber_name']) ?></td>
                            <td><strong>₹<?= number_format($d['accrued_rent'], 2) ?></strong></td>
                            <td>
                                <span class="badge <?= $badgeClass ?>">
                                    <?= htmlspecialchars($d['status']) ?>
                                </span>
                            </td>
                            <td>
                                <?php if ($d['status'] === 'Pending Deposit'): ?>
                                    <form action="../api/deposits.php" method="POST" style="display:flex; flex-wrap:wrap; gap:6px; align-items:center;">
                                        <input type="hidden" name="action" value="approve_deposit">
                                        <input type="hidden" name="deposit_id" value="<?= $d['deposit_id'] ?>">
                                        <select name="quality_grade" class="form-control" style="padding:4px 8px; font-size:12px; width:auto;">
                                            <option value="Grade A (Premium)" <?= ($d['quality_grade'] ?? '') === 'Grade A (Premium)' ? 'selected' : '' ?>>Grade A</option>
                                            <option value="Grade B (Standard)" <?= ($d['quality_grade'] ?? '') === 'Grade B (Standard)' ? 'selected' : '' ?>>Grade B</option>
                                            <option value="Grade C (Moisture High)" <?= ($d['quality_grade'] ?? '') === 'Grade C (Moisture High)' ? 'selected' : '' ?>>Grade C</option>
                                        </select>
                                        <input type="number" step="0.1" name="verified_weight_kg" value="<?= $d['quantity_kg'] ?>" class="form-control" style="padding:4px 8px; font-size:12px; width:85px;" title="Actual Weighed kg" required>
                                        <button type="submit" class="btn btn-primary btn-sm">Approve</button>
                                    </form>
                                    <form action="../api/deposits.php" method="POST" style="display:inline-block; margin-top:4px;">
                                        <input type="hidden" name="action" value="reject_deposit">
                                        <input type="hidden" name="deposit_id" value="<?= $d['deposit_id'] ?>">
                                        <button type="submit" class="btn btn-danger btn-sm" onclick="return confirm('Reject this deposit request?');">Reject</button>
                                    </form>
                                <?php elseif ($d['status'] === 'Pending Withdrawal'): ?>
                                    <form action="../api/withdrawals.php" method="POST" style="display:inline;">
                                        <input type="hidden" name="action" value="approve">
                                        <input type="hidden" name="deposit_id" value="<?= $d['deposit_id'] ?>">
                                        <button type="submit" class="btn btn-primary btn-sm" onclick="return confirm('Approve farmer withdrawal request and settle ₹<?= $d['accrued_rent'] ?> rent?');">
                                            Approve Withdrawal
                                        </button>
                                    </form>
                                <?php elseif ($d['status'] === 'Stored'): ?>
                                    <form action="../api/withdrawals.php" method="POST" style="display:inline;">
                                        <input type="hidden" name="action" value="approve">
                                        <input type="hidden" name="deposit_id" value="<?= $d['deposit_id'] ?>">
                                        <button type="submit" class="btn btn-danger btn-sm" onclick="return confirm('Release stock and settle ₹<?= $d['accrued_rent'] ?> rent?');">
                                            Release Stock
                                        </button>
                                    </form>
                                <?php else: ?>
                                    <span style="color:var(--muted); font-size:12px;">Closed</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </main>

    <script>
    function filterLedger() {
        const query = document.getElementById('ledgerSearch').value.toLowerCase();
        const status = document.getElementById('statusFilter').value;
        document.querySelectorAll('#ledgerTable tbody tr').forEach(row => {
            const textMatch = row.innerText.toLowerCase().includes(query);
            const statusMatch = !status || row.dataset.status === status;
            row.style.display = (textMatch && statusMatch) ? '' : 'none';
        });
    }
    </script>
</body>
</html>