<?php
require '../config/database.php';
requireAnyRole();
header('Content-Type: application/json');

if (isset($_GET['simulate_spike'])) {
    requireRole('admin');
    $chamberId = (int)$_GET['simulate_spike'];
    $pdo->prepare("UPDATE chambers SET current_temp = max_safe_temp + 4.2, current_humidity = LEAST(95.0, current_humidity + 12.0) WHERE chamber_id = ?")
        ->execute([$chamberId]);
}

$chambers = $pdo->query("
    SELECT c.*,
           COALESCE(SUM(CASE WHEN d.status IN ('Stored', 'Pending Withdrawal') THEN COALESCE(d.verified_weight_kg, d.quantity_kg) ELSE 0 END), 0) AS used_kg
    FROM chambers c
    LEFT JOIN deposits d ON c.chamber_id = d.chamber_id
    GROUP BY c.chamber_id
    ORDER BY c.chamber_id ASC
")->fetchAll();

foreach ($chambers as &$c) {
    $deltaTemp = (mt_rand(-3, 3) / 10);
    $deltaHum  = (mt_rand(-5, 5) / 10);

    $newTemp = round($c['current_temp'] + $deltaTemp, 1);
    $newHum  = round(max(35.0, min(95.0, $c['current_humidity'] + $deltaHum)), 1);

    $pdo->prepare("UPDATE chambers SET current_temp = ?, current_humidity = ? WHERE chamber_id = ?")
        ->execute([$newTemp, $newHum, $c['chamber_id']]);

    $c['current_temp']     = $newTemp;
    $c['current_humidity'] = $newHum;
    $c['available_kg']     = max(0, $c['capacity_kg'] - $c['used_kg']);
    $c['temp_alert']       = $newTemp > $c['max_safe_temp'];
    $c['humidity_alert']   = $newHum > 80.0;
    $c['is_alert']         = $c['temp_alert'] || $c['humidity_alert'];
}

echo json_encode($chambers);
?>