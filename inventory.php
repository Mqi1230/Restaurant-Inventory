<?php
// inventory.php
session_start();
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}
$role = $_SESSION['role'];

include 'db.php';

// Fetch the username from the employees table
$user_id = $_SESSION['user_id'];
$stmt = $pdo->prepare("SELECT username FROM employees WHERE id = :id");
$stmt->bindParam(':id', $user_id);
$stmt->execute();
$user = $stmt->fetch(PDO::FETCH_ASSOC);
$username = $user ? $user['username'] : '';

$today = date('Y-m-d');
$threshold_days = 7;
$threshold_date = date('Y-m-d', strtotime("+$threshold_days days"));

// Fetch low stock items
$lowStockStmt = $pdo->query("SELECT * FROM items WHERE current_stock <= min_stock");
$lowStockItems = $lowStockStmt->fetchAll(PDO::FETCH_ASSOC);

// Fetch expiring items within threshold
$expiringStmt = $pdo->prepare("SELECT * FROM items WHERE expiration_date IS NOT NULL AND expiration_date BETWEEN ? AND ?");
$expiringStmt->execute([$today, $threshold_date]);
$expiringItems = $expiringStmt->fetchAll(PDO::FETCH_ASSOC);

// Fetch all items with supplier names
$itemsStmt = $pdo->query("
    SELECT i.*, s.name as supplier_name 
    FROM items i
    LEFT JOIN suppliers s ON i.supplier_id = s.id
    ORDER BY i.id ASC
");
$items = $itemsStmt->fetchAll(PDO::FETCH_ASSOC);

// Fetch all suppliers for the checklist
$suppliersStmt = $pdo->query("SELECT id, name FROM suppliers ORDER BY name ASC");
$suppliers = $suppliersStmt->fetchAll(PDO::FETCH_ASSOC);

// Fetch supplier items with item names
$supplierItemsStmt = $pdo->query("
    SELECT si.supplier_id, si.item_id, i.name as item_name 
    FROM supplier_items si
    JOIN items i ON si.item_id = i.id
    ORDER BY si.supplier_id, i.name
");
$supplierItems = $supplierItemsStmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8"/>
  <meta content="width=device-width, initial-scale=1" name="viewport"/>
  <title>Manage Inventory</title>
  <script src="https://cdn.tailwindcss.com"></script>
  <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.3/css/all.min.css" rel="stylesheet"/>
  <style>
    .divider {
      border-top: 1px solid #e5e7eb;
      margin: 0.5rem 0;
    }
    .panel {
      background-color: #eee5dc;
      border: 1px solid #e5e7eb;
      border-radius: 0.5rem;
      padding: 1rem;
      margin-bottom: 1rem;
    }
    .low-stock-alert {
      color: red;
    }
    table {
      width: 100%;
      border-collapse: collapse;
      margin-top: 1rem;
    }
    th, td {
      padding: 0.75rem;
      text-align: left;
      border: 1px solid #ddd;
    }
    th {
      background-color: #9B6B56;
      color: white;
    }
    tr:nth-child(even) {
      background-color: #f9f9f9;
    }
    tr:hover {
      background-color: #f1f1f1;
    }
    .item-image {
      max-width: 50px;
      max-height: 50px;
      border-radius: 5px;
      object-fit: cover;
    }
    .action-btn {
      cursor: pointer;
      border: none;
      background: transparent;
      padding: 4px 8px;
      font-size: 1.25rem;
      color: #9B6B56;
      transition: color 0.3s ease;
    }
    .action-btn:hover {
      color: #7f5545;
    }
    
    /* Modal Styles */
    body.modal-open {
      overflow: hidden;
    }
    .modal {
      display: none;
      position: fixed;
      z-index: 1050;
      left: 0;
      top: 0;
      width: 100%;
      height: 100%;
      background-color: rgba(0,0,0,0.5);
      overflow-y: auto;
    }
    .modal-content {
      background-color: white;
      margin: 5% auto;
      padding: 25px 30px;
      border-radius: 16px;
      max-width: 550px;
      box-shadow: 0 8px 16px rgba(0,0,0,0.3);
      position: relative;
    }
    .modal-content h2 {
      color: #9B6B56;
      font-weight: 700;
      font-size: 1.75rem;
      margin-bottom: 20px;
    }
    .modal-content label {
      font-weight: 600;
      margin-top: 15px;
      display: block;
    }
    .modal-content input,
    .modal-content select,
    .modal-content textarea {
      width: 100%;
      padding: 8px 10px;
      margin-top: 6px;
      border: 1px solid #ccc;
      border-radius: 8px;
      box-sizing: border-box;
      font-size: 1rem;
    }
    .modal-scrollable {
      max-height: 65vh;
      overflow-y: auto;
      padding-right: 10px;
    }
    .modal-buttons {
      margin-top: 25px;
      display: flex;
      justify-content: flex-end;
      gap: 12px;
    }
    .modal-buttons button {
      padding: 10px 24px;
      border-radius: 8px;
      font-weight: 700;
      font-size: 1rem;
      cursor: pointer;
      border: none;
    }
    .modal-buttons button.submit-btn {
      background-color: #9B6B56;
      color: white;
    }
    .modal-buttons button.close-btn {
      background-color: #ddd;
      color: #444;
    }
    
    /* Supplier Checklist Styles */
    .supplier-checklist {
      max-height: 200px;
      overflow-y: auto;
      border: 1px solid #ddd;
      border-radius: 8px;
      padding: 10px;
      margin-top: 6px;
    }
    .supplier-option {
      display: flex;
      align-items: center;
      padding: 8px 0;
      border-bottom: 1px solid #eee;
    }
    .supplier-option:last-child {
      border-bottom: none;
    }
    .supplier-option input {
      width: auto;
      margin-right: 10px;
    }
    
    /* Supplier Items Table Styles */
    .supplier-items-table {
      margin-top: 2rem;
    }
    .supplier-items-table h3 {
      color: #9B6B56;
      font-size: 1.25rem;
      margin-bottom: 1rem;
    }
    
    /* Popup Notification */
    #popupNotification {
      display: none;
      position: fixed;
      z-index: 1100;
      left: 50%;
      top: 20px;
      transform: translateX(-50%);
      background-color: #fee2e2;
      border: 2px solid #b91c1c;
      color: #b91c1c;
      font-weight: 700;
      padding: 1rem 2rem;
      border-radius: 10px;
      min-width: 320px;
      max-width: 90%;
      text-align: center;
    }
  </style>
</head>
<body class="min-h-screen flex items-center justify-center p-6 bg-cover bg-center" 
      style="background-image: url('images/BG.jpg')">

  <div class="bg-white rounded-lg w-full max-w-6xl flex flex-col md:flex-row shadow-sm min-h-[600px]">
    <!-- Sidebar -->
    <nav class="w-56 bg-white border-r border-gray-200 flex flex-col justify-between py-6 px-4 rounded-lg">
      <ul class="space-y-3 text-sm text-gray-700">
        <li>
          <a class="flex items-center space-x-2 cursor-pointer" href="dashboard.php">
            <span>Dashboard</span>
          </a>
        </li>
        <div class="divider"></div>
        <li>
          <a class="flex items-center space-x-2 cursor-pointer font-semibold text-[#9B6B56]" href="inventory.php">
            <span>Manage Inventory</span>
          </a>
        </li>
        <div class="divider"></div>
        <li>
          <a class="flex items-center space-x-2 cursor-pointer" href="records.php">
            <span>Inventory Records</span>
          </a>
        </li>
        <div class="divider"></div>
        <li>
          <a class="flex items-center space-x-2 cursor-pointer" href="suppliers.php">
            <span>Supplier Details</span>
          </a>
        </li>
        <div class="divider"></div>
        <li>
          <a class="flex items-center space-x-2 cursor-pointer" href="manage_employee.php">
            <span>Employee Details</span>
          </a>
        </li>
        <div class="divider"></div>
        <li>
          <a class="flex items-center space-x-2 cursor-pointer" href="view_bookings.php">
            <span>Booking Record</span>
          </a>
        </li>
        <div class="divider"></div>
        <li>
          <a class="flex items-center space-x-2 cursor-pointer" href="booking_setting.php">
            <span>Booking Setting</span>
          </a>
        </li>
        <div class="divider"></div>
        <li>
          <a class="flex items-center space-x-2 cursor-pointer" href="employee_attendance.php">
            <span>Clock Attendance</span>
          </a>
        </li>
        <div class="divider"></div>
        <li>
          <a class="flex items-center space-x-2 cursor-pointer" href="attendance_record.php">
            <span>Attendance Record</span>
          </a>
        </li>
      </ul>
      <div>
        <a class="flex items-center space-x-2 text-xs text-gray-600" href="logout.php">
          <span>Logout</span>
          <i class="fas fa-door-open"></i>
        </a>
      </div>
    </nav>
    
    <!-- Main content -->
    <main class="flex-1 p-6">
      <div class="mb-4 border border-gray-100 rounded-lg p-2 text-gray-600 text-base">
        <span class="italic">Welcome <?= htmlspecialchars($username) ?></span>
      </div>

      <div class="flex justify-between items-center mb-6">
        <h1 class="text-2xl font-bold text-[#9B6B56]">Manage Inventory</h1>
        <?php if ($role === 'admin' || $role === 'manager'): ?>
          <button class="bg-[#9B6B56] text-white px-4 py-2 rounded hover:bg-[#7f5545] transition"
                  onclick="openAddModal()">
            Add New Item
          </button>
        <?php endif; ?>
      </div>

      <?php if (($role === 'admin' || $role === 'manager') && (count($lowStockItems) > 0 || count($expiringItems) > 0)): ?>
        <div class="panel mb-6">
          <h2 class="font-semibold text-lg mb-2">Inventory Alerts</h2>
          <?php if (count($lowStockItems) > 0): ?>
            <p class="low-stock-alert mb-2">
              <strong>Low Stock:</strong> <?= htmlspecialchars(implode(', ', array_map(fn($i) => $i['name'], $lowStockItems))) ?>
            </p>
          <?php endif; ?>
          <?php if (count($expiringItems) > 0): ?>
            <p class="low-stock-alert">
              <strong>Expiring Soon (Next <?= $threshold_days ?> days):</strong> <?= htmlspecialchars(implode(', ', array_map(fn($i) => $i['name'], $expiringItems))) ?>
            </p>
          <?php endif; ?>
        </div>
      <?php endif; ?>

      <div class="panel">
        <table aria-label="Inventory Table">
          <thead>
            <tr>
              <th>ID</th>
              <th>Image</th>
              <th>Name</th>
              <th>Price</th>
              <th>Current Stock</th>
              <th>Minimum Stock</th>
              <th>Category</th>
              <th>Expiration Date</th>
              <th>Supplier</th>
              <?php if ($role === 'admin' || $role === 'manager'): ?>
                <th>Actions</th>
              <?php endif; ?>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($items as $item):
              $isLowStock = ($item['current_stock'] <= $item['min_stock']);
              $isExpiringSoon = false;
              if (!empty($item['expiration_date'])) {
                $expiryTimestamp = strtotime($item['expiration_date']);
                $now = time();
                $daysDiff = ($expiryTimestamp - $now) / 86400;
                $isExpiringSoon = ($daysDiff >= 0 && $daysDiff <= $threshold_days);
              }
            ?>
            <tr class="<?= $isLowStock ? 'bg-red-50' : '' ?> <?= $isExpiringSoon ? 'bg-yellow-50' : '' ?>">
              <td><?= htmlspecialchars($item['id']) ?></td>
              <td>
                <?php if (!empty($item['image'])): ?>
                  <img src="<?= htmlspecialchars($item['image']) ?>" alt="<?= htmlspecialchars($item['name']) ?>" class="item-image" />
                <?php else: ?>No image<?php endif; ?>
              </td>
              <td><?= htmlspecialchars($item['name']) ?></td>
              <td>$<?= number_format($item['price'], 2) ?></td>
              <td><?= htmlspecialchars($item['current_stock']) ?></td>
              <td><?= htmlspecialchars($item['min_stock']) ?></td>
              <td><?= htmlspecialchars($item['category']) ?></td>
              <td><?= htmlspecialchars($item['expiration_date'] ?? '-') ?></td>
              <td>
                <?= $item['supplier_id'] ? htmlspecialchars($item['supplier_name'] . ' (ID: ' . $item['supplier_id'] . ')') : '-' ?>
              </td>
              <?php if ($role === 'admin' || $role === 'manager'): ?>
              <td>
                <button class="action-btn" title="Edit <?= htmlspecialchars($item['name']) ?>" 
                        onclick='openEditModal(<?= htmlspecialchars(json_encode($item, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP)) ?>)'>
                  <i class="fas fa-edit"></i>
                </button>
                <a href="delete_item.php?id=<?= htmlspecialchars($item['id']) ?>" class="action-btn" 
                   title="Delete <?= htmlspecialchars($item['name']) ?>" 
                   onclick="return confirm('Are you sure you want to delete this item?')">
                  <i class="fas fa-trash-alt"></i>
                </a>
              </td>
              <?php endif; ?>
            </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>

      <!-- Supplier Items Table -->
      <div class="panel supplier-items-table">
        <h3 class="font-semibold text-lg">Supplier Items Relationship</h3>
        <table aria-label="Supplier Items Table">
          <thead>
            <tr>
              <th>Supplier ID</th>
              <th>Item ID</th>
              <th>Item Name</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($supplierItems as $supplierItem): ?>
            <tr>
              <td><?= htmlspecialchars($supplierItem['supplier_id']) ?></td>
              <td><?= htmlspecialchars($supplierItem['item_id']) ?></td>
              <td><?= htmlspecialchars($supplierItem['item_name']) ?></td>
            </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </main>
  </div>

  <!-- Add Item Modal -->
  <div id="addItemModal" class="modal" aria-hidden="true" style="display:none;">
    <div class="modal-content">
      <h2>Add New Item</h2>
      <div class="modal-scrollable">
        <form action="add_item.php" method="POST" enctype="multipart/form-data">
          <div class="mb-4">
            <label for="add-image" class="block">Image Upload:</label>
            <input type="file" id="add-image" name="image" accept="image/*" required class="w-full p-2 border rounded" />
          </div>
          <div class="mb-4">
            <label for="add-name" class="block">Name:</label>
            <input type="text" id="add-name" name="name" required class="w-full p-2 border rounded" />
          </div>
          <div class="grid grid-cols-2 gap-4 mb-4">
            <div>
              <label for="add-price" class="block">Price:</label>
              <input type="number" step="0.01" id="add-price" name="price" required class="w-full p-2 border rounded" />
            </div>
            <div>
              <label for="add-current_stock" class="block">Current Stock:</label>
              <input type="number" id="add-current_stock" name="current_stock" required class="w-full p-2 border rounded" />
            </div>
          </div>
          <div class="grid grid-cols-2 gap-4 mb-4">
            <div>
              <label for="add-min_stock" class="block">Minimum Stock:</label>
              <input type="number" id="add-min_stock" name="min_stock" required class="w-full p-2 border rounded" />
            </div>
            <div>
              <label for="add-category" class="block">Category:</label>
              <select id="add-category" name="category" required class="w-full p-2 border rounded">
                <option value="">-- Select Category --</option>
                <option value="ingredients">Ingredients</option>
                <option value="packaging">Packaging</option>
                <option value="equipment & tools">Equipment & Tools</option>
                <option value="cleaning tools">Cleaning Tools</option>
                <option value="beverage">Beverage</option>
                <option value="frozen goods">Frozen Goods</option>
              </select>
            </div>
          </div>
          <div class="mb-4">
            <label for="add-expiration_date" class="block">Expiration Date:</label>
            <input type="date" id="add-expiration_date" name="expiration_date" class="w-full p-2 border rounded" />
          </div>
          <div class="mb-4">
            <label for="add-supplier_id" class="block">Supplier:</label>
            <div class="supplier-checklist">
              <?php foreach ($suppliers as $supplier): ?>
                <div class="supplier-option">
                  <input type="radio" id="supplier-<?= $supplier['id'] ?>" name="supplier_id" value="<?= $supplier['id'] ?>" required>
                  <label for="supplier-<?= $supplier['id'] ?>"><?= htmlspecialchars($supplier['name']) ?> (ID: <?= $supplier['id'] ?>)</label>
                </div>
              <?php endforeach; ?>
            </div>
          </div>
          <div class="modal-buttons">
            <button type="submit" class="submit-btn">Add Item</button>
            <button type="button" class="close-btn" onclick="closeAddModal()">Cancel</button>
          </div>
        </form>
      </div>
    </div>
  </div>

  <!-- Edit Item Modal -->
  <div id="editItemModal" class="modal" aria-hidden="true" style="display:none;">
    <div class="modal-content">
      <h2>Edit Item</h2>
      <div class="modal-scrollable">
        <form id="editItemForm" method="POST" action="edit_item.php" enctype="multipart/form-data">
          <input type="hidden" name="id" id="edit-id" />
          <div class="mb-4">
            <label for="edit-image" class="block">Change Image (optional):</label>
            <input type="file" id="edit-image" name="image" accept="image/*" class="w-full p-2 border rounded" />
          </div>
          <div class="mb-4">
            <label for="edit-name" class="block">Name:</label>
            <input type="text" id="edit-name" name="name" required class="w-full p-2 border rounded" />
          </div>
          <div class="grid grid-cols-2 gap-4 mb-4">
            <div>
              <label for="edit-price" class="block">Price:</label>
              <input type="number" step="0.01" id="edit-price" name="price" required class="w-full p-2 border rounded" />
            </div>
            <div>
              <label for="edit-current_stock" class="block">Current Stock:</label>
              <input type="number" id="edit-current_stock" name="current_stock" required class="w-full p-2 border rounded" />
            </div>
          </div>
          <div class="grid grid-cols-2 gap-4 mb-4">
            <div>
              <label for="edit-min_stock" class="block">Minimum Stock:</label>
              <input type="number" id="edit-min_stock" name="min_stock" required class="w-full p-2 border rounded" />
            </div>
            <div>
              <label for="edit-category" class="block">Category:</label>
              <select id="edit-category" name="category" required class="w-full p-2 border rounded">
                <option value="">-- Select Category --</option>
                <option value="ingredients">Ingredients</option>
                <option value="packaging">Packaging</option>
                <option value="equipment & tools">Equipment & Tools</option>
                <option value="cleaning tools">Cleaning Tools</option>
                <option value="beverage">Beverage</option>
                <option value="frozen goods">Frozen Goods</option>
              </select>
            </div>
          </div>
          <div class="mb-4">
            <label for="edit-expiration_date" class="block">Expiration Date:</label>
            <input type="date" id="edit-expiration_date" name="expiration_date" class="w-full p-2 border rounded" />
          </div>
          <div class="mb-4">
            <label for="edit-supplier_id" class="block">Supplier:</label>
            <div class="supplier-checklist">
              <?php foreach ($suppliers as $supplier): ?>
                <div class="supplier-option">
                  <input type="radio" id="edit-supplier-<?= $supplier['id'] ?>" name="supplier_id" value="<?= $supplier['id'] ?>" required>
                  <label for="edit-supplier-<?= $supplier['id'] ?>"><?= htmlspecialchars($supplier['name']) ?> (ID: <?= $supplier['id'] ?>)</label>
                </div>
              <?php endforeach; ?>
            </div>
          </div>
          <div class="modal-buttons">
            <button type="submit" class="submit-btn">Update Item</button>
            <button type="button" class="close-btn" onclick="closeEditModal()">Cancel</button>
          </div>
        </form>
      </div>
    </div>
  </div>

  <!-- Popup Notification -->
  <div id="popupNotification" role="alert" style="display:none;">
    <div id="popupContent"></div>
    <button onclick="closePopup()" class="mt-2 bg-[#b91c1c] text-white px-4 py-1 rounded">Close</button>
  </div>

  <script>
  function openAddModal() {
    document.body.classList.add('modal-open');
    document.getElementById('addItemModal').style.display = 'block';
  }

  function closeAddModal() {
    document.body.classList.remove('modal-open');
    document.getElementById('addItemModal').style.display = 'none';
  }

  function openEditModal(item) {
    document.body.classList.add('modal-open');
    document.getElementById('edit-id').value = item.id;
    document.getElementById('edit-name').value = item.name;
    document.getElementById('edit-price').value = item.price;
    document.getElementById('edit-current_stock').value = item.current_stock;
    document.getElementById('edit-min_stock').value = item.min_stock;
    document.getElementById('edit-category').value = item.category;
    document.getElementById('edit-expiration_date').value = item.expiration_date || '';
    
    // Select the correct supplier radio button
    const supplierRadio = document.getElementById(`edit-supplier-${item.supplier_id}`);
    if (supplierRadio) {
      supplierRadio.checked = true;
    }
    
    document.getElementById('editItemModal').style.display = 'block';
  }

  function closeEditModal() {
    document.body.classList.remove('modal-open');
    document.getElementById('editItemModal').style.display = 'none';
  }

  function showPopup(message) {
    const popup = document.getElementById('popupNotification');
    const content = document.getElementById('popupContent');
    content.innerText = message;
    popup.style.display = 'block';
    
    // Auto-close after 8 seconds
    setTimeout(closePopup, 8000);
  }

  function closePopup() {
    document.getElementById('popupNotification').style.display = 'none';
  }

  window.onload = () => {
    const lowStockItems = <?= json_encode($lowStockItems) ?>;
    const expiringItems = <?= json_encode($expiringItems) ?>;

    let messages = [];
    if (lowStockItems.length > 0) {
      messages.push("Low Stock:\n" + lowStockItems.map(i => i.name + " (Stock: " + i.current_stock + ")").join(", "));
    }
    if (expiringItems.length > 0) {
      messages.push("Expiring Soon:\n" + expiringItems.map(i => i.name + " (Expires: " + i.expiration_date + ")").join(", "));
    }

    if (messages.length > 0) {
      showPopup(messages.join("\n\n"));
    }
  };

  window.onclick = (event) => {
    if (event.target.classList.contains('modal')) {
      document.body.classList.remove('modal-open');
      event.target.style.display = 'none';
    }
  };
  </script>
</body>
</html>