<?php
require '../config/database.php';
header('Content-Type: application/json');

// Optional: Simulate a spike on a specific chamber for live hackathon demo (?spike=1)
if (isset($_GET['spike'])) {
    $chamberId = (int)$_GET['spike'];
    $stmt = $pdo->prepare("UPDATE chambers SET current_temp = target_temp + 3.5 WHERE chamber_id = ?");
    $stmt->execute([$chamberId]);
}

$chambers = $pdo->query("SELECT * FROM chambers ORDER BY chamber_id ASC")->fetchAll();

foreach ($chambers as &$c) {
    $tempDelta = rand(-2, 2) / 10;
    $humDelta  = rand(-5, 5) / 10;

    $newTemp = round($c['current_temp'] + $tempDelta, 1);
    $newHum  = round(max(30, min(98, $c['current_humidity'] + $humDelta)), 1);

    $c['current_temp']     = $newTemp;
    $c['current_humidity'] = $newHum;
    $c['alert']            = ($newTemp > ($c['target_temp'] + 2.0));

    $upd = $pdo->prepare("UPDATE chambers SET current_temp = ?, current_humidity = ? WHERE chamber_id = ?");
    $upd->execute([$newTemp, $newHum, $c['chamber_id']]);
}

echo json_encode($chambers);
?>