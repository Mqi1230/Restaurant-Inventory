<?php
session_start();

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

include "db.php";

if ($_SERVER['REQUEST_METHOD'] === 'GET' && isset($_GET['id'])) {
    $id = intval($_GET['id']);
    $stmt = $pdo->prepare("SELECT * FROM items WHERE id = ?");
    $stmt->execute([$id]);
    $item = $stmt->fetch();
    if (!$item) {
        die("Item not found.");
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = intval($_POST['id']);
    $name = $_POST['name'];
    $price = $_POST['price'];
    $newStock = intval($_POST['current_stock']);
    $minStock = intval($_POST['min_stock']);
    $category = $_POST['category'];
    $supplierId = $_POST['supplier_id'];
    $expirationDate = $_POST['expiration_date'] ?? null;

    // Get the existing item data including current stock
    $stmt = $pdo->prepare("SELECT image, current_stock FROM items WHERE id = ?");
    $stmt->execute([$id]);
    $existing = $stmt->fetch();
    if (!$existing) die("Item not found.");

    $previousStock = $existing['current_stock'];
    $quantityChange = $newStock - $previousStock;
    $imagePath = $existing['image'];

    if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
        $fileTmp = $_FILES['image']['tmp_name'];
        $fileName = $_FILES['image']['name'];
        $fileExt = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));
        $allowed = ['jpg', 'jpeg', 'png', 'gif'];
        if (!in_array($fileExt, $allowed)) {
            die("Unsupported image type.");
        }
        $uploadsDir = 'uploads/';
        if (!is_dir($uploadsDir)) mkdir($uploadsDir, 0755, true);
        $newFileName = uniqid() . "." . $fileExt;
        $dest = $uploadsDir . $newFileName;
        move_uploaded_file($fileTmp, $dest);
        $imagePath = $dest;
    }

    $stmt = $pdo->prepare("UPDATE items SET image=?, name=?, price=?, current_stock=?, min_stock=?, category=?, supplier_id=?, expiration_date=? WHERE id=?");
    $stmt->execute([$imagePath, $name, $price, $newStock, $minStock, $category, $supplierId, $expirationDate, $id]);

    // Record the inventory change if stock was modified
    if ($quantityChange != 0) {
        $stmt = $pdo->prepare("
            INSERT INTO inventory_records (item_id, action, quantity_change, previous_stock, new_stock, changed_by)
            VALUES (?, 'edit', ?, ?, ?, ?)
        ");
        $stmt->execute([
            $id, // The ID of the edited item
            $quantityChange, // Quantity change (difference in stock)
            $previousStock, // Previous stock before edit
            $newStock, // New stock after edit
            $_SESSION['user_id'] // The ID of the user who made the change
        ]);
    }

    header("Location: inventory.php");
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8" />
<meta name="viewport" content="width=device-width, initial-scale=1" />
<title>Edit Item</title>
<link rel="stylesheet" href="css/styles.css" />
</head>
<body>
<h1>Edit Item</h1>
<form action="" method="POST" enctype="multipart/form-data">
    <input type="hidden" name="id" value="<?=htmlspecialchars($item['id'])?>">
    <label>Current Image:</label><br>
    <img src="<?=htmlspecialchars($item['image'])?>" alt="<?=htmlspecialchars($item['name'])?>" width="100"><br><br>

    <label>Change Image (optional):</label>
    <input type="file" name="image" accept="image/*"><br>

    <label>Name:</label>
    <input type="text" name="name" value="<?=htmlspecialchars($item['name'])?>" required><br>

    <label>Price:</label>
    <input type="number" step="0.01" name="price" value="<?=htmlspecialchars($item['price'])?>" required><br>

    <label>Current Stock:</label>
    <input type="number" name="current_stock" value="<?=htmlspecialchars($item['current_stock'])?>" required><br>

    <label>Minimum Stock:</label>
    <input type="number" name="min_stock" value="<?=htmlspecialchars($item['min_stock'])?>" required><br>

    <label>Category:</label>
    <select name="category" required>
      <option value="">-- Select Category --</option>
      <option value="ingredients" <?=($item['category'] == "ingredients") ? "selected" : ""?>>Ingredients</option>
      <option value="packaging" <?=($item['category'] == "packaging") ? "selected" : ""?>>Packaging</option>
      <option value="equipment & tools" <?=($item['category'] == "equipment & tools") ? "selected" : ""?>>Equipment & Tools</option>
      <option value="cleaning tools" <?=($item['category'] == "cleaning tools") ? "selected" : ""?>>Cleaning Tools</option>
      <option value="beverage" <?=($item['category'] == "beverage") ? "selected" : ""?>>Beverage</option>
      <option value="frozen goods" <?=($item['category'] == "frozen goods") ? "selected" : ""?>>Frozen Goods</option>
    </select><br>

    <label>Expiration Date:</label>
    <input type="date" name="expiration_date" value="<?=htmlspecialchars($item['expiration_date'])?>"><br>

    <label>Supplier ID:</label>
    <input type="number" name="supplier_id" value="<?=htmlspecialchars($item['supplier_id'])?>" required><br>

    <button type="submit">Update Item</button>
</form>
</body>
</html>