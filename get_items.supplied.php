<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}
include 'db.php';

$supplierId = $_GET['supplier_id'] ?? null;
if ($supplierId) {
    $stmt = $pdo->prepare('SELECT item_id FROM supplier_items WHERE supplier_id = ?');
    $stmt->execute([$supplierId]);
    $items = $stmt->fetchAll(PDO::FETCH_ASSOC);
    echo json_encode($items);
}
?>
