<?php
session_start();

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

include "db.php";

if (isset($_GET['id'])) {
    $id = intval($_GET['id']);
    
    // First get the item's current stock before deletion
    $stmt = $pdo->prepare("SELECT current_stock FROM items WHERE id = ?");
    $stmt->execute([$id]);
    $item = $stmt->fetch();
    
    if ($item) {
        $currentStock = $item['current_stock'];
        
        // Record the inventory change before deleting
        $stmt = $pdo->prepare("
            INSERT INTO inventory_records (item_id, action, quantity_change, previous_stock, new_stock, changed_by)
            VALUES (?, 'delete', ?, ?, ?, ?)
        ");
        $stmt->execute([
            $id, // The ID of the deleted item
            $currentStock, // Quantity change (full stock being removed)
            $currentStock, // Previous stock (before deletion)
            0, // New stock (0 since the item is deleted)
            $_SESSION['user_id'] // The ID of the user who made the change
        ]);
        
        // Now delete the item
        $stmt = $pdo->prepare("DELETE FROM items WHERE id = ?");
        $stmt->execute([$id]);
    }
}

header("Location: inventory.php");
exit;
?>