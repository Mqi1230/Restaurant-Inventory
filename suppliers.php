<?php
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

$suppliersStmt = $pdo->query('SELECT * FROM suppliers ORDER BY id ASC');
$itemsStmt = $pdo->query('SELECT id, name, image FROM items ORDER BY name ASC');
$items = $itemsStmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8"/>
  <meta content="width=device-width, initial-scale=1" name="viewport"/>
  <title>Supplier Details</title>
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
      color: #9B6B56;
      margin: 0 5px;
      cursor: pointer;
    }
    .action-btn:hover {
      color: #7f5545;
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
      max-width: 800px;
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
    .checkbox-cell {
      text-align: center;
    }
    #selectedItemsDisplay {
      margin-top: 10px;
      font-style: italic;
      color: #333;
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
          <a class="flex items-center space-x-2 cursor-pointer" href="inventory.php">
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
          <a class="flex items-center space-x-2 cursor-pointer font-semibold text-[#9B6B56]" href="suppliers.php">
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

      <div class="flex justify-between items-center mb-4">
        <h1 class="text-2xl font-bold text-[#9B6B56]">Supplier Details</h1>
        <?php if ($role === 'admin' || $role === 'manager'): ?>
          <button id="openAddSupplierBtn" class="bg-[#9B6B56] text-white px-4 py-2 rounded hover:bg-[#7f5545] transition">
            <i class="fas fa-plus mr-2"></i>Add Supplier
          </button>
        <?php endif; ?>
      </div>

      <div class="panel">
        <div style="overflow-x: auto;">
          <table>
            <thead>
              <tr>
                <th>Supplier ID</th>
                <th>Supplier Name</th>
                <th>Contact Info</th>
                <th>Items Supplied (IDs)</th>
                <?php if ($role === 'admin' || $role === 'manager'): ?>
                  <th>Actions</th>
                <?php endif; ?>
              </tr>
            </thead>
            <tbody>
              <?php while ($supplier = $suppliersStmt->fetch()): ?>
              <tr>
                <td><?= htmlspecialchars($supplier['id']) ?></td>
                <td><?= htmlspecialchars($supplier['name']) ?></td>
                <td><?= htmlspecialchars($supplier['contact_info']) ?></td>
                <td>
                  <?php
                  $itemIdsStmt = $pdo->prepare('SELECT item_id FROM supplier_items WHERE supplier_id = ?');
                  $itemIdsStmt->execute([$supplier['id']]);
                  $itemIds = $itemIdsStmt->fetchAll(PDO::FETCH_COLUMN);
                  echo $itemIds ? implode(', ', $itemIds) : 'None';
                  ?>
                </td>
                <?php if ($role === 'admin' || $role === 'manager'): ?>
                <td>
                  <i class="fas fa-edit action-btn" onclick="openEditSupplierModal(<?= $supplier['id'] ?>)" title="Edit Supplier"></i>
                  <a href="delete_supplier.php?id=<?= $supplier['id'] ?>" class="action-btn" onclick="return confirm('Confirm delete?')" title="Delete Supplier">
                    <i class="fas fa-trash-alt"></i>
                  </a>
                </td>
                <?php endif; ?>
              </tr>
              <?php endwhile; ?>
            </tbody>
          </table>
        </div>
      </div>
    </main>
  </div>

  <!-- Add Supplier Modal -->
  <div id="addSupplierModal" class="modal" aria-hidden="true" style="display:none;">
    <div class="modal-content">
      <h2>Add New Supplier</h2>
      <div class="modal-scrollable">
        <form id="addSupplierForm" action="add_supplier.php" method="POST">
          <div class="mb-4">
            <label for="supplierName">Supplier Name:</label>
            <input type="text" id="supplierName" name="name" required class="w-full p-2 border rounded" />
          </div>
          <div class="mb-4">
            <label for="supplierContact">Contact Info:</label>
            <input type="text" id="supplierContact" name="contact_info" required class="w-full p-2 border rounded" />
          </div>
          <div class="mb-4">
            <label>Items Supplied:</label>
            <button type="button" id="openItemSelection" class="bg-[#9B6B56] text-white px-4 py-2 rounded hover:bg-[#7f5545] transition">
              <i class="fas fa-list mr-2"></i>Select Items
            </button>
            <div id="selectedItemsDisplay" class="mt-2">No items selected.</div>
            <div id="hiddenInputsContainer"></div>
          </div>
          <div class="modal-buttons">
            <button type="submit" class="submit-btn">Add Supplier</button>
            <button type="button" id="closeAddSupplier" class="close-btn">Cancel</button>
          </div>
        </form>
      </div>
    </div>
  </div>

  <!-- Edit Supplier Modal -->
  <div id="editSupplierModal" class="modal" aria-hidden="true" style="display:none;">
    <div class="modal-content">
      <h2>Edit Supplier</h2>
      <div class="modal-scrollable">
        <form id="editSupplierForm" method="POST">
          <input type="hidden" id="editSupplierId" name="id" />
          <div class="mb-4">
            <label for="editSupplierName">Supplier Name:</label>
            <input type="text" id="editSupplierName" name="name" required class="w-full p-2 border rounded" />
          </div>
          <div class="mb-4">
            <label for="editSupplierContact">Contact Info:</label>
            <input type="text" id="editSupplierContact" name="contact_info" required class="w-full p-2 border rounded" />
          </div>
          <div class="mb-4">
            <label>Items Supplied:</label>
            <button type="button" id="openEditItemSelection" class="bg-[#9B6B56] text-white px-4 py-2 rounded hover:bg-[#7f5545] transition">
              <i class="fas fa-list mr-2"></i>Select Items
            </button>
            <div id="editSelectedItemsDisplay" class="mt-2">No items selected.</div>
            <div id="editHiddenInputsContainer"></div>
          </div>
          <div class="modal-buttons">
            <button type="submit" class="submit-btn">Update Supplier</button>
            <button type="button" id="closeEditSupplier" class="close-btn">Cancel</button>
          </div>
        </form>
      </div>
    </div>
  </div>

  <!-- Item Selection Modal -->
  <div id="itemSelectionModal" class="modal" aria-hidden="true" style="display:none;">
    <div class="modal-content">
      <h2>Select Items</h2>
      <div class="mb-4">
        <input type="text" id="itemSearch" placeholder="Search by ID or name..." class="w-full p-2 border rounded" />
      </div>
      <div style="overflow-x: auto;">
        <table>
          <thead>
            <tr>
              <th>Select</th>
              <th>Item ID</th>
              <th>Item Name</th>
              <th>Image</th>
            </tr>
          </thead>
          <tbody id="itemsTableBody">
            <?php foreach ($items as $item): ?>
            <tr>
              <td class="checkbox-cell"><input type="checkbox" class="itemCheckbox" data-id="<?= htmlspecialchars($item['id']) ?>" data-name="<?= htmlspecialchars($item['name']) ?>" /></td>
              <td><?= htmlspecialchars($item['id']) ?></td>
              <td><?= htmlspecialchars($item['name']) ?></td>
              <td>
                <?php if ($item['image']): ?>
                <img src="<?= htmlspecialchars($item['image']) ?>" alt="<?= htmlspecialchars($item['name']) ?>" class="item-image" />
                <?php else: ?>
                No image
                <?php endif; ?>
              </td>
            </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
      <div class="modal-buttons">
        <button id="confirmItemSelection" type="button" class="submit-btn">Confirm Selection</button>
        <button id="closeItemSelection" type="button" class="close-btn">Cancel</button>
      </div>
    </div>
  </div>

  <script>
  // Track selected item IDs
  let selectedItemIds = new Set();
  let editSelectedItemIds = new Set();

  // Modal open/close functions
  document.getElementById('openAddSupplierBtn').addEventListener('click', () => {
    document.body.classList.add('modal-open');
    document.getElementById('addSupplierModal').style.display = 'block';
  });

  document.getElementById('closeAddSupplier').addEventListener('click', () => {
    document.body.classList.remove('modal-open');
    document.getElementById('addSupplierModal').style.display = 'none';
  });

  document.getElementById('closeEditSupplier').addEventListener('click', () => {
    document.body.classList.remove('modal-open');
    document.getElementById('editSupplierModal').style.display = 'none';
  });

  document.getElementById('openItemSelection').addEventListener('click', () => {
    document.body.classList.add('modal-open');
    document.getElementById('itemSelectionModal').style.display = 'block';
    document.getElementById('itemSearch').value = '';
    filterItems('');
    // Initialize checkboxes based on previously selected items
    document.querySelectorAll('.itemCheckbox').forEach(checkbox => {
      checkbox.checked = selectedItemIds.has(checkbox.getAttribute('data-id'));
    });
  });

  document.getElementById('closeItemSelection').addEventListener('click', () => {
    document.body.classList.remove('modal-open');
    document.getElementById('itemSelectionModal').style.display = 'none';
  });

  // Close modals on outside click
  window.onclick = function(event) {
    if (event.target.classList.contains('modal')) {
      document.body.classList.remove('modal-open');
      event.target.style.display = 'none';
    }
  };

  // Filter items in popup by search
  document.getElementById('itemSearch').addEventListener('input', e => {
    filterItems(e.target.value);
  });

  function filterItems(query) {
    query = query.toLowerCase();
    document.querySelectorAll('#itemsTableBody tr').forEach(row => {
      const id = row.cells[1].textContent.toLowerCase();
      const name = row.cells[2].textContent.toLowerCase();
      row.style.display = (id.includes(query) || name.includes(query)) ? '' : 'none';
    });
  }

  // Confirm selection button in popup
  document.getElementById('confirmItemSelection').addEventListener('click', () => {
    selectedItemIds.clear();
    document.querySelectorAll('.itemCheckbox:checked').forEach(checkbox => {
      selectedItemIds.add(checkbox.getAttribute('data-id'));
    });
    updateSelectedItemsDisplay();
    document.body.classList.remove('modal-open');
    document.getElementById('itemSelectionModal').style.display = 'none';
  });

  // Update display of selected items and hidden inputs in main form
  function updateSelectedItemsDisplay() {
    const selectedItemsDisplay = document.getElementById('selectedItemsDisplay');
    const hiddenInputsContainer = document.getElementById('hiddenInputsContainer');
    
    if (selectedItemIds.size === 0) {
      selectedItemsDisplay.textContent = 'No items selected.';
      hiddenInputsContainer.innerHTML = '';
      return;
    }
    const idsArray = Array.from(selectedItemIds);
    selectedItemsDisplay.textContent = `Selected Item IDs: ${idsArray.join(', ')}`;
    // Clear hidden inputs
    hiddenInputsContainer.innerHTML = '';
    // Add hidden inputs for each selected item id
    idsArray.forEach(id => {
      const input = document.createElement('input');
      input.type = 'hidden';
      input.name = 'items_supplied[]';
      input.value = id;
      hiddenInputsContainer.appendChild(input);
    });
  }

  // Open Edit Supplier Modal
  function openEditSupplierModal(supplierId) {
    document.body.classList.add('modal-open');
    // Fetch supplier data via AJAX
    fetch(`get_supplier.php?id=${supplierId}`)
      .then(response => response.json())
      .then(data => {
        document.getElementById('editSupplierId').value = data.id;
        document.getElementById('editSupplierName').value = data.name;
        document.getElementById('editSupplierContact').value = data.contact_info;

        // Clear previous selections
        editSelectedItemIds.clear();
        document.getElementById('editSelectedItemsDisplay').textContent = 'No items selected.';
        document.getElementById('editHiddenInputsContainer').innerHTML = '';

        // Fetch and display the items supplied
        fetch(`get_items_supplied.php?supplier_id=${supplierId}`)
          .then(response => response.json())
          .then(items => {
            items.forEach(item => {
              editSelectedItemIds.add(item.item_id);
              const input = document.createElement('input');
              input.type = 'hidden';
              input.name = 'items_supplied[]';
              input.value = item.item_id;
              document.getElementById('editHiddenInputsContainer').appendChild(input);
            });
            updateEditSelectedItemsDisplay();
          });

        document.getElementById('editSupplierModal').style.display = 'block';
      });
  }

  // Update display of selected items in Edit Supplier Modal
  function updateEditSelectedItemsDisplay() {
    const editSelectedItemsDisplay = document.getElementById('editSelectedItemsDisplay');
    if (editSelectedItemIds.size === 0) {
      editSelectedItemsDisplay.textContent = 'No items selected.';
      return;
    }
    const idsArray = Array.from(editSelectedItemIds);
    editSelectedItemsDisplay.textContent = `Selected Item IDs: ${idsArray.join(', ')}`;
  }

  // Handle Edit Item Selection button
  document.getElementById('openEditItemSelection').addEventListener('click', () => {
    document.body.classList.add('modal-open');
    document.getElementById('itemSelectionModal').style.display = 'block';
    document.getElementById('itemSearch').value = '';
    filterItems('');
    // Initialize checkboxes based on previously selected items
    document.querySelectorAll('.itemCheckbox').forEach(checkbox => {
      checkbox.checked = editSelectedItemIds.has(checkbox.getAttribute('data-id'));
    });
  });

  // Handle confirm selection for edit modal
  document.getElementById('confirmItemSelection').addEventListener('click', () => {
    if (document.getElementById('editSupplierModal').style.display === 'block') {
      editSelectedItemIds.clear();
      document.querySelectorAll('.itemCheckbox:checked').forEach(checkbox => {
        editSelectedItemIds.add(checkbox.getAttribute('data-id'));
      });
      updateEditSelectedItemsDisplay();
      // Update hidden inputs
      document.getElementById('editHiddenInputsContainer').innerHTML = '';
      editSelectedItemIds.forEach(id => {
        const input = document.createElement('input');
        input.type = 'hidden';
        input.name = 'items_supplied[]';
        input.value = id;
        document.getElementById('editHiddenInputsContainer').appendChild(input);
      });
    }
    document.body.classList.remove('modal-open');
    document.getElementById('itemSelectionModal').style.display = 'none';
  });

  // Handle Edit Supplier Form Submission
  document.getElementById('editSupplierForm').addEventListener('submit', function(event) {
    event.preventDefault();
    const formData = new FormData(this);
    
    fetch('edit_supplier.php', {
      method: 'POST',
      body: formData
    })
    .then(response => response.text())
    .then(result => {
      document.body.classList.remove('modal-open');
      document.getElementById('editSupplierModal').style.display = 'none';
      location.reload(); // Reload the page to see changes
    })
    .catch(error => console.error('Error:', error));
  });
  </script>
</body>
</html>