<?php
require '../config/database.php';
requireRole('farmer');

$farmerId = $_SESSION['farmer']['user_id'];

$stmt = $pdo->prepare("
    SELECT d.*, u.full_name AS farmer_name, u.phone, c.chamber_name, c.storage_type, c.rate_per_kg_month
    FROM deposits d
    JOIN users u ON d.farmer_id = u.user_id
    JOIN chambers c ON d.chamber_id = c.chamber_id
    WHERE d.farmer_id = ?
    ORDER BY d.deposit_id DESC
");
$stmt->execute([$farmerId]);
$receipts = $stmt->fetchAll();

// Build dynamic base URL so QR codes work across LAN IP, ngrok, or live domains
$scheme        = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
$host          = $_SERVER['HTTP_HOST'] ?? 'localhost';
$baseDir       = rtrim(dirname(dirname($_SERVER['SCRIPT_NAME'])), '/\\');
$verifyBaseUrl = "{$scheme}://{$host}{$baseDir}/verify.php";
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Digital Warehouse Receipts | GrainVault</title>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Outfit:wght@600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <link rel="stylesheet" href="../assets/css/style.css">
    <script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script>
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
            <a href="receipts.php" class="nav-item active"><i class="fa-solid fa-qrcode"></i><span>Digital Receipts</span></a>
            <a href="rent.php" class="nav-item"><i class="fa-solid fa-file-invoice-dollar"></i><span>Rent & Billing</span></a>
        </nav>
        <div class="sidebar-footer">
            <a href="../api/login.php?action=logout&role=farmer" class="nav-item logout-btn"><i class="fa-solid fa-right-from-bracket"></i><span>Logout</span></a>
        </div>
    </aside>

    <main class="main-content">
        <div class="topbar">
            <div>
                <h1>Digital Warehouse Receipts</h1>
                <p>Verifiable QR-enabled digital receipts for bank credit and inventory proof</p>
            </div>
            <button onclick="window.print()" class="btn btn-primary no-print">
                <i class="fa-solid fa-print"></i> Print All Receipts
            </button>
        </div>

        <?php if (empty($receipts)): ?>
            <div class="panel">
                <p style="color:var(--muted); font-size:14px;">No digital warehouse receipts generated yet.</p>
            </div>
        <?php else: ?>
            <div class="receipt-grid">
                <?php foreach ($receipts as $idx => $r): 
                    $qrPayload  = $verifyBaseUrl . "?receipt=" . urlencode($r['receipt_no']);
                    $netWeight  = $r['verified_weight_kg'] ?? $r['quantity_kg'];
                    $badgeClass = $r['status'] === 'Stored' ? 'badge-safe' : ($r['status'] === 'Rejected' ? 'badge-danger' : 'badge-warn');
                ?>
                <div class="e-receipt">
                    <div class="e-receipt-head">
                        <div>
                            <span style="font-size:10px; font-weight:800; color:var(--green); letter-spacing:1px;">DIGITAL WAREHOUSE RECEIPT</span>
                            <h3 style="font-family:'Outfit',sans-serif; font-size:18px; margin-top:3px;"><?= htmlspecialchars($r['receipt_no']) ?></h3>
                        </div>
                        <span class="badge <?= $badgeClass ?>">
                            <?= htmlspecialchars($r['status']) ?>
                        </span>
                    </div>

                    <div class="e-receipt-row"><span>Depositor</span><strong><?= htmlspecialchars($r['farmer_name']) ?></strong></div>
                    <div class="e-receipt-row"><span>Commodity</span><strong><?= htmlspecialchars($r['crop_name']) ?></strong></div>
                    <div class="e-receipt-row"><span>Quality Grade</span><strong><?= htmlspecialchars($r['quality_grade'] ?? 'Grade A (Premium)') ?></strong></div>
                    <div class="e-receipt-row"><span>Verified Weight</span><strong><?= number_format($netWeight, 1) ?> kg</strong></div>
                    <div class="e-receipt-row"><span>Chamber</span><strong><?= htmlspecialchars($r['chamber_name']) ?> (<?= htmlspecialchars($r['storage_type']) ?>)</strong></div>
                    <div class="e-receipt-row"><span>Deposit Date</span><strong><?= htmlspecialchars($r['deposit_date']) ?></strong></div>
                    <div class="e-receipt-row"><span>Storage Rate</span><strong>₹<?= number_format($r['rate_per_kg_month'], 2) ?> / kg / month</strong></div>

                    <div style="display:flex; align-items:center; justify-content:space-between; margin-top:16px; padding-top:14px; border-top:1px solid var(--border);">
                        <a href="<?= htmlspecialchars($qrPayload) ?>" target="_blank" title="Open Verification Page">
                            <div id="qr-<?= $idx ?>"></div>
                        </a>
                        <div style="text-align:right;">
                            <div style="font-size:11px; color:var(--muted); margin-bottom:8px;">Scan or click QR to verify</div>
                            <button onclick="printReceipt('<?= htmlspecialchars($r['receipt_no']) ?>')" class="btn btn-outline btn-sm no-print">
                                <i class="fa-solid fa-print"></i> Print Receipt
                            </button>
                        </div>
                    </div>

                    <script>
                        new QRCode(document.getElementById("qr-<?= $idx ?>"), {
                            text: <?= json_encode($qrPayload) ?>,
                            width: 74,
                            height: 74,
                            colorDark: "#164B32",
                            colorLight: "#ffffff"
                        });
                    </script>
                </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </main>

    <script src="../assets/js/main.js"></script>
</body>
</html>