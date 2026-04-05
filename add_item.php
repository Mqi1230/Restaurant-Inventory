<?php
session_start();

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

include "db.php";

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    // Handle image upload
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
        $newFileName = uniqid('', true) . "." . $fileExt;
        $dest = $uploadsDir . $newFileName;
        move_uploaded_file($fileTmp, $dest);
        $imagePath = $dest;
    } else {
        $imagePath = null;
    }

    // Collect form data
    $name = $_POST['name'] ?? '';
    $price = $_POST['price'] ?? 0;
    $currentStock = $_POST['current_stock'] ?? 0;
    $minStock = $_POST['min_stock'] ?? 0;
    $category = $_POST['category'] ?? '';
    $supplierIdInput = $_POST['supplier_id'] ?? null;
    $expirationDate = $_POST['expiration_date'] ?? null;

    // Make supplierId nullable: convert empty string to NULL
    $supplierId = (trim($supplierIdInput) === '') ? null : $supplierIdInput;

    try {
        // Begin transaction
        $pdo->beginTransaction();

        // Check if supplier ID exists in the database if provided
        if ($supplierId !== null) {
            $stmt = $pdo->prepare("SELECT COUNT(*) FROM suppliers WHERE id = ?");
            $stmt->execute([$supplierId]);
            if ($stmt->fetchColumn() == 0) {
                throw new Exception("Supplier ID does not exist.");
            }
        }

        // Insert item with nullable supplier_id
        $stmt = $pdo->prepare("
            INSERT INTO items 
            (image, name, price, current_stock, min_stock, category, supplier_id, expiration_date) 
            VALUES (?, ?, ?, ?, ?, ?, ?, ?)
        ");
        $stmt->execute([
            $imagePath,
            $name,
            $price,
            $currentStock,
            $minStock,
            $category,
            $supplierId,
            $expirationDate,
        ]);
        
        // Get the ID of the newly inserted item
        $itemId = $pdo->lastInsertId();
        
        // Add to supplier_items if supplier was provided
        if ($supplierId !== null) {
            $stmt = $pdo->prepare("
                INSERT INTO supplier_items (supplier_id, item_id)
                VALUES (?, ?)
            ");
            $stmt->execute([$supplierId, $itemId]);
        }

        // Record the inventory change
        $stmt = $pdo->prepare("
            INSERT INTO inventory_records (item_id, action, quantity_change, previous_stock, new_stock, changed_by)
            VALUES (?, 'add', ?, ?, ?, ?)
        ");
        $stmt->execute([
            $itemId,
            $currentStock,
            0,
            $currentStock,
            $_SESSION['user_id']
        ]);

        // Commit transaction if all succeeded
        $pdo->commit();
        
        $_SESSION['success'] = "Item added successfully";
        header("Location: inventory.php");
        exit;
        
    } catch (Exception $e) {
        // Rollback if any error occurred
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        
        // Delete uploaded file if transaction failed
        if (isset($dest) && file_exists($dest)) {
            unlink($dest);
        }
        
        $_SESSION['error'] = "Error adding item: " . $e->getMessage();
        header("Location: add_item.php");
        exit;
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>Add New Item - Halfday Cafe</title>
    <link 
      href="https://fonts.googleapis.com/css2?family=Playfair+Display&family=Open+Sans&display=swap" 
      rel="stylesheet"
    />
    <link 
      href="https://cdn.jsdelivr.net/npm/tailwindcss@2.2.19/dist/tailwind.min.css" 
      rel="stylesheet"
    />
    <style>
      body {
        font-family: 'Open Sans', sans-serif;
        background-color: #fafafa;
        padding: 2rem;
      }
      h1 {
        font-family: 'Playfair Display', serif;
        color: #9B6B56;
        text-align: center;
        margin-bottom: 2rem;
        font-size: 2rem;
      }
      form {
        background: white;
        max-width: 600px;
        margin: 0 auto;
        padding: 2rem 3rem;
        border-radius: 12px;
        box-shadow: 0 8px 16px rgba(0,0,0,0.1);
      }
      label {
        display: block;
        font-weight: 600;
        margin-top: 1rem;
        color: #374151;
      }
      input, select {
        width: 100%;
        padding: 0.5rem 0.75rem;
        margin-top: 0.25rem;
        border-radius: 8px;
        border: 1px solid #d1d5db;
        font-size: 1rem;
        font-family: 'Open Sans', sans-serif;
      }
      button {
        margin-top: 2rem;
        width: 100%;
        padding: 0.75rem;
        border-radius: 12px;
        font-weight: 600;
        font-size: 1.125rem;
        background-color: #9B6B56;
        color: white;
        border: none;
        cursor: pointer;
        transition: background-color 0.3s ease;
      }
      button:hover {
        background-color: #7f5545;
      }
      input::placeholder {
        color: #9ca3af;
      }
      .alert {
        padding: 1rem;
        margin-bottom: 1rem;
        border-radius: 8px;
      }
      .alert-success {
        background-color: #d1fae5;
        color: #065f46;
      }
      .alert-error {
        background-color: #fee2e2;
        color: #b91c1c;
      }
    </style>
</head>
<body>
  <h1>Add New Item</h1>
  
  <?php if (isset($_SESSION['success'])): ?>
    <div class="alert alert-success max-w-2xl mx-auto">
      <?= $_SESSION['success']; ?>
      <?php unset($_SESSION['success']); ?>
    </div>
  <?php endif; ?>
  
  <?php if (isset($_SESSION['error'])): ?>
    <div class="alert alert-error max-w-2xl mx-auto">
      <?= $_SESSION['error']; ?>
      <?php unset($_SESSION['error']); ?>
    </div>
  <?php endif; ?>
  
  <form method="POST" enctype="multipart/form-data" novalidate>
    <label for="image">Item Image (optional)</label>
    <input type="file" id="image" name="image" accept="image/*" />

    <label for="name">Item Name</label>
    <input type="text" id="name" name="name" placeholder="Enter item name" required />

    <label for="price">Price</label>
    <input type="number" id="price" name="price" step="0.01" min="0" placeholder="0.00" required />

    <label for="current_stock">Current Stock</label>
    <input type="number" id="current_stock" name="current_stock" min="0" placeholder="0" required />

    <label for="min_stock">Minimum Stock</label>
    <input type="number" id="min_stock" name="min_stock" min="0" placeholder="0" required />

    <label for="category">Category</label>
    <select id="category" name="category" required>
      <option value="" disabled selected>Select category</option>
      <option value="ingredients">Ingredients</option>
      <option value="packaging">Packaging</option>
      <option value="equipment & tools">Equipment & Tools</option>
      <option value="cleaning tools">Cleaning Tools</option>
      <option value="beverage">Beverage</option>
      <option value="frozen goods">Frozen Goods</option>
    </select>

    <label for="supplier_id">Supplier ID (optional)</label>
    <input type="number" id="supplier_id" name="supplier_id" min="1" placeholder="Leave empty if not assigned" />

    <label for="expiration_date">Expiration Date (optional)</label>
    <input type="date" id="expiration_date" name="expiration_date" />

    <button type="submit">Add Item</button>
  </form>
</body>
</html>