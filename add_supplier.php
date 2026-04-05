<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

require 'db.php';

function e($str) {
    return htmlspecialchars($str, ENT_QUOTES, 'UTF-8');
}

$successMessage = $_SESSION['success_message'] ?? '';
$errorMessage = '';
unset($_SESSION['success_message']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name']);
    $contact_info = trim($_POST['contact_info']);
    $items_supplied = $_POST['items_supplied'] ?? [];

    if (empty($name) || empty($contact_info)) {
        $errorMessage = 'Both name and contact info are required.';
    } else {
        try {
            $pdo->beginTransaction();
            
            // Insert supplier
            $stmt = $pdo->prepare("INSERT INTO suppliers (name, contact_info) VALUES (?, ?)");
            $stmt->execute([$name, $contact_info]);
            $supplier_id = $pdo->lastInsertId();
            
            // Insert supplied items if any
            if (!empty($items_supplied)) {
                $stmt = $pdo->prepare("INSERT INTO supplier_items (supplier_id, item_id) VALUES (?, ?)");
                foreach ($items_supplied as $item_id) {
                    $item_id = intval($item_id);
                    if ($item_id > 0) {
                        $stmt->execute([$supplier_id, $item_id]);
                    }
                }
            }
            
            $pdo->commit();
            $_SESSION['success_message'] = "Supplier added successfully!";
            header("Location: suppliers.php");
            exit();
        } catch (PDOException $e) {
            $pdo->rollBack();
            $errorMessage = "Database error: " . $e->getMessage();
        }
    }
}

// Fetch all items for selection
$itemsStmt = $pdo->query('SELECT id, name, image FROM items ORDER BY name ASC');
$items = $itemsStmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>Add Supplier - Admin Panel</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600&display=swap" rel="stylesheet" />
    <link href="https://cdn.jsdelivr.net/npm/tailwindcss@2.2.19/dist/tailwind.min.css" rel="stylesheet" />
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.3/css/all.min.css" rel="stylesheet" />
    <style>
        body { font-family:'Inter', sans-serif; background:#f8f9fa; color:#374151; }
        .form-container { max-width:800px; margin:2rem auto; padding:2rem; background:white; border-radius:0.5rem; box-shadow:0 4px 6px rgba(0,0,0,0.1); }
        .btn-primary { background-color:#9B6B56; color:white; }
        .btn-primary:hover { background-color:#7f5545; }
        .modal { display:none; position:fixed; z-index:50; left:0; top:0; width:100%; height:100%; background-color:rgba(0,0,0,0.5); }
        .modal-content { background-color:white; margin:5% auto; padding:2rem; border-radius:0.5rem; width:80%; max-width:800px; max-height:80vh; overflow-y:auto; }
        .item-image { width:50px; height:50px; object-fit:cover; border-radius:0.25rem; }
        .selected-item { display:inline-flex; align-items:center; margin-right:0.5rem; margin-bottom:0.5rem; padding:0.25rem 0.5rem; background-color:#eee5dc; border-radius:0.25rem; }
        .selected-item-remove { margin-left:0.5rem; color:#9B6B56; cursor:pointer; }
        .checkbox-cell { width:50px; text-align:center; }
    </style>
</head>
<body class="bg-gray-100">
    <div class="form-container">
        <h1 class="text-2xl font-bold text-[#9B6B56] mb-6">Add New Supplier</h1>
        
        <a href="suppliers.php" class="text-[#9B6B56] hover:underline mb-4 inline-block">
            <i class="fas fa-arrow-left mr-2"></i>Back to Suppliers
        </a>

        <?php if ($successMessage): ?>
            <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded mb-4">
                <?= e($successMessage) ?>
            </div>
        <?php endif; ?>
        
        <?php if ($errorMessage): ?>
            <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded mb-4">
                <?= e($errorMessage) ?>
            </div>
        <?php endif; ?>

        <form id="addSupplierForm" method="post" action="add_supplier.php" class="space-y-4">
            <div>
                <label class="block text-gray-700 font-medium mb-2" for="name">Supplier Name</label>
                <input type="text" id="name" name="name" required 
                       class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-[#9B6B56]">
            </div>

            <div>
                <label class="block text-gray-700 font-medium mb-2" for="contact_info">Contact Info</label>
                <input type="text" id="contact_info" name="contact_info" required 
                       class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-[#9B6B56]">
                <p class="text-gray-500 text-sm mt-1">Phone, email, or other contact details</p>
            </div>

            <div>
                <label class="block text-gray-700 font-medium mb-2">Items Supplied</label>
                <button type="button" id="openPopupBtn" class="btn-primary px-4 py-2 rounded-md">
                    <i class="fas fa-list mr-2"></i>Select Items
                </button>
                
                <div id="selectedItemsList" class="mt-3">
                    <p class="text-gray-500">No items selected</p>
                </div>
                
                <div id="selectedItemsContainer"></div>
            </div>

            <div class="pt-4">
                <button type="submit" class="btn-primary px-6 py-2 rounded-md">
                    <i class="fas fa-save mr-2"></i>Add Supplier
                </button>
            </div>
        </form>
    </div>

    <!-- Items Selection Modal -->
    <div id="itemsPopup" class="modal">
        <div class="modal-content">
            <div class="flex justify-between items-center mb-4">
                <h2 class="text-xl font-bold text-[#9B6B56]">Select Items Supplied</h2>
                <button id="closePopupBtn" class="text-gray-500 hover:text-gray-700">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            
            <input type="text" id="searchItems" placeholder="Search items..." 
                   class="w-full px-3 py-2 border border-gray-300 rounded-md mb-4" />
            
            <div class="overflow-x-auto">
                <table class="w-full border-collapse">
                    <thead>
                        <tr class="bg-[#9B6B56] text-white">
                            <th class="checkbox-cell p-2">
                                <input type="checkbox" id="selectAllCheckbox" class="h-4 w-4" />
                            </th>
                            <th class="p-2 text-left">ID</th>
                            <th class="p-2 text-left">Name</th>
                            <th class="p-2 text-left">Image</th>
                        </tr>
                    </thead>
                    <tbody id="itemsTableBody" class="divide-y divide-gray-200">
                        <?php foreach ($items as $item): ?>
                        <tr>
                            <td class="checkbox-cell p-2">
                                <input type="checkbox" class="itemCheckbox h-4 w-4" 
                                       data-id="<?= e($item['id']) ?>" 
                                       data-name="<?= e($item['name']) ?>" />
                            </td>
                            <td class="p-2"><?= e($item['id']) ?></td>
                            <td class="p-2"><?= e($item['name']) ?></td>
                            <td class="p-2">
                                <?php if ($item['image']): ?>
                                    <img src="<?= e($item['image']) ?>" 
                                         alt="<?= e($item['name']) ?>" 
                                         class="item-image" />
                                <?php else: ?>
                                    <span class="text-gray-400">No image</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            
            <div class="mt-4 flex justify-end">
                <button id="confirmSelectionBtn" class="btn-primary px-4 py-2 rounded-md">
                    <i class="fas fa-check mr-2"></i>Confirm Selection
                </button>
            </div>
        </div>
    </div>

    <script>
    // DOM Elements
    const openPopupBtn = document.getElementById('openPopupBtn');
    const itemsPopup = document.getElementById('itemsPopup');
    const closePopupBtn = document.getElementById('closePopupBtn');
    const confirmSelectionBtn = document.getElementById('confirmSelectionBtn');
    const selectAllCheckbox = document.getElementById('selectAllCheckbox');
    const searchInput = document.getElementById('searchItems');
    const selectedItemsContainer = document.getElementById('selectedItemsContainer');
    const selectedItemsList = document.getElementById('selectedItemsList');
    const itemCheckboxes = document.querySelectorAll('.itemCheckbox');

    // Open popup
    openPopupBtn.addEventListener('click', () => {
        itemsPopup.style.display = 'block';
        updateSelectAllCheckbox();
    });

    // Close popup
    closePopupBtn.addEventListener('click', () => {
        itemsPopup.style.display = 'none';
    });

    // Close popup when clicking outside
    window.addEventListener('click', (event) => {
        if (event.target === itemsPopup) {
            itemsPopup.style.display = 'none';
        }
    });

    // Search functionality
    searchInput.addEventListener('input', () => {
        const searchTerm = searchInput.value.toLowerCase();
        document.querySelectorAll('#itemsTableBody tr').forEach(row => {
            const id = row.cells[1].textContent.toLowerCase();
            const name = row.cells[2].textContent.toLowerCase();
            row.style.display = (id.includes(searchTerm) || name.includes(searchTerm)) ? '' : 'none';
        });
    });

    // Update "Select All" checkbox
    function updateSelectAllCheckbox() {
        const allChecked = Array.from(itemCheckboxes).every(checkbox => checkbox.checked);
        const someChecked = Array.from(itemCheckboxes).some(checkbox => checkbox.checked);
        
        selectAllCheckbox.checked = allChecked;
        selectAllCheckbox.indeterminate = someChecked && !allChecked;
    }

    // Select/Deselect all items
    selectAllCheckbox.addEventListener('change', () => {
        itemCheckboxes.forEach(checkbox => {
            checkbox.checked = selectAllCheckbox.checked;
        });
    });

    // Update "Select All" when individual checkboxes change
    document.getElementById('itemsTableBody').addEventListener('change', (e) => {
        if (e.target.classList.contains('itemCheckbox')) {
            updateSelectAllCheckbox();
        }
    });

    // Remove selected item
    function removeSelectedItem(itemId) {
        // Remove from selected items list
        document.querySelector(`.selected-item[data-id="${itemId}"]`).remove();
        
        // Remove from hidden inputs
        document.querySelector(`input[name="items_supplied[]"][value="${itemId}"]`).remove();
        
        // Uncheck in modal
        const checkbox = document.querySelector(`.itemCheckbox[data-id="${itemId}"]`);
        if (checkbox) checkbox.checked = false;
        
        // Update "No items selected" message if needed
        if (selectedItemsContainer.children.length === 0) {
            selectedItemsList.innerHTML = '<p class="text-gray-500">No items selected</p>';
        }
    }

    // Confirm selection
    confirmSelectionBtn.addEventListener('click', () => {
        const selectedItems = [];
        const selectedNames = [];
        
        // Get selected items
        document.querySelectorAll('.itemCheckbox:checked').forEach(checkbox => {
            selectedItems.push({
                id: checkbox.dataset.id,
                name: checkbox.dataset.name
            });
        });

        // Update hidden inputs
        selectedItemsContainer.innerHTML = '';
        selectedItems.forEach(item => {
            const input = document.createElement('input');
            input.type = 'hidden';
            input.name = 'items_supplied[]';
            input.value = item.id;
            selectedItemsContainer.appendChild(input);
        });

        // Update visible selected items list
        if (selectedItems.length > 0) {
            selectedItemsList.innerHTML = '';
            selectedItems.forEach(item => {
                const div = document.createElement('div');
                div.className = 'selected-item';
                div.dataset.id = item.id;
                div.innerHTML = `
                    ${item.name}
                    <span class="selected-item-remove" onclick="removeSelectedItem(${item.id})">
                        <i class="fas fa-times"></i>
                    </span>
                `;
                selectedItemsList.appendChild(div);
            });
        } else {
            selectedItemsList.innerHTML = '<p class="text-gray-500">No items selected</p>';
        }

        // Close popup
        itemsPopup.style.display = 'none';
    });
    </script>
</body>
</html>