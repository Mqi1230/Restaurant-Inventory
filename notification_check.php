<?php
// notification_check.php
// This script checks for items that are nearing expiration and marks them notified.
// You can run this script daily via cron or manually.

session_start();
// For CLI usage, you can comment out the session check below.
// if (!isset($_SESSION['user_id'])) {
//     exit('Unauthorized');
// }

include 'db.php';

$threshold_days = 7;
$threshold_date = date('Y-m-d', strtotime("+$threshold_days days"));

$stmt = $pdo->prepare("
    SELECT id, name, expiration_date
    FROM items
    WHERE expiration_date IS NOT NULL 
      AND expiration_date <= ? 
      AND notified = 0
");
$stmt->execute([$threshold_date]);
$expiring_items = $stmt->fetchAll(PDO::FETCH_ASSOC);

if (!empty($expiring_items)) {
    foreach ($expiring_items as $item) {
        // Here you can add notification logic (email, logs, etc.)
        // For now, we just mark item as notified
        
        $update = $pdo->prepare("UPDATE items SET notified = 1 WHERE id = ?");
        $update->execute([$item['id']]);
    }
    echo "Notified " . count($expiring_items) . " items nearing expiration.\n";
} else {
    echo "No items nearing expiration within $threshold_days day(s).\n";
}
