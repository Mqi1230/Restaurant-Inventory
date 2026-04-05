<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}
include 'db.php';

$error = '';
$id = $_GET['id'] ?? null;
$name = '';
$contact_info = '';
$selected_items = [];

// Fetch supplier data if editing
if ($id) {
    $stmt = $pdo->prepare('SELECT * FROM suppliers WHERE id = ?');
    $stmt->execute([$id]);
    $supplier = $stmt->fetch();
    
    if ($supplier) {
        $name = $supplier['name'];
        $contact_info = $supplier['contact_info'];
        
        // Fetch currently supplied items
        $stmt = $pdo->prepare('SELECT item_id FROM supplier_items WHERE supplier_id = ?');
        $stmt->execute([$id]);
        $selected_items = $stmt->fetchAll(PDO::FETCH_COLUMN);
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = $_POST['id'];
    $name = trim($_POST['name']);
    $contact_info = trim($_POST['contact_info']);
    $items_supplied = $_POST['items_supplied'] ?? [];

    if (!$name || !$contact_info) {
        $error = 'Please provide supplier name and contact info.';
    } else {
        // Update supplier information
        $stmt = $pdo->prepare('UPDATE suppliers SET name = ?, contact_info = ? WHERE id = ?');
        $stmt->execute([$name, $contact_info, $id]);

        // Clear existing items supplied for this supplier
        $stmtDelete = $pdo->prepare('DELETE FROM supplier_items WHERE supplier_id = ?');
        $stmtDelete->execute([$id]);

        // Insert new items supplied
        if (!empty($items_supplied)) {
            $stmtLink = $pdo->prepare('INSERT INTO supplier_items (supplier_id, item_id) VALUES (?, ?)');
            foreach ($items_supplied as $item_id) {
                $stmtLink->execute([$id, intval($item_id)]);
            }
        }

        header('Location: suppliers.php');
        exit;
    }
}

// Fetch all items to show in popup list
$itemsStmt = $pdo->query('SELECT id, name, image FROM items ORDER BY name ASC');
$items = $itemsStmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title><?= $id ? 'Edit' : 'Add' ?> Supplier</title>
    <link href="https://cdn.jsdelivr.net/npm/tailwindcss@latest/dist/tailwind.min.css" rel="stylesheet" />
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
            margin-top: 12px;
            font-weight: bold;
            color: #374151;
        }
        input, button {
            padding: 8px;
            margin-top: 4px;
            max-width: 100%;
            border-radius: 8px;
            border: 1px solid #d1d5db;
            font-size: 1rem;
            font-family: 'Open Sans', sans-serif;
        }
        button {
            background-color: #9B6B56;
            color: white;
            border: none;
            cursor: pointer;
            transition: background-color 0.3s ease;
        }
        button:hover {
            background-color: #7f5545;
        }
        /* Popup modal styles */
        .modal {
            display: none;
            position: fixed;
            z-index: 10;
            left: 0; top: 0; width: 100%; height: 100%;
            overflow-y: auto;
            background: rgba(0,0,0,0.5);
        }
        .modal-content {
            background: white;
            margin: 50px auto;
            padding: 20px;
            border-radius: 8px;
            max-width: 800px;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 15px;
        }
        th, td {
            padding: 8px;
            border: 1px solid #ddd;
            text-align: left;
        }
        th {
            background-color: #9B6B56;
            color: white;
        }
        img.item-image {
            max-width: 50px;
            max-height: 50px;
            border-radius: 5px;
        }
        #searchItems {
            width: 100%;
            padding: 8px;
            margin-bottom: 10px;
            border-radius: 6px;
            border: 1px solid #ccc;
            box-sizing: border-box;
        }
        .checkbox-cell {
            text-align: center;
        }
        #selectedItemsList {
            margin-top: 10px;
            padding: 10px;
            background: #f5f5f5;
            border-radius: 8px;
        }
        .selected-item {
            display: inline-block;
            margin-right: 8px;
            margin-bottom: 8px;
            padding: 4px 8px;
            background: #e0e0e0;
            border-radius: 4px;
        }
    </style>
</head>
<body>

<h1><?= $id ? 'Edit' : 'Add' ?> Supplier</h1>

<?php if ($error): ?>
<p style="color:red"><?= htmlspecialchars($error) ?></p>
<?php endif; ?>

<form id="supplierForm" method="post" action="">
    <input type="hidden" name="id" value="<?= htmlspecialchars($id) ?>" />
    <label for="name">Supplier Name:</label>
    <input type="text" id="name" name="name" value="<?= htmlspecialchars($name) ?>" required />

    <label for="contact_info">Contact Info:</label>
    <input type="text" id="contact_info" name="contact_info" value="<?= htmlspecialchars($contact_info) ?>" required />

    <label>Items Supplied:</label>
    <button type="button" id="openPopupBtn">Select Items</button>
    
    <div id="selectedItemsList">
        <?php if (!empty($selected_items)): ?>
            <?php 
            // Get names of selected items
            if (!empty($selected_items)) {
                $placeholders = implode(',', array_fill(0, count($selected_items), '?'));
                $stmt = $pdo->prepare("SELECT name FROM items WHERE id IN ($placeholders)");
                $stmt->execute($selected_items);
                $selected_item_names = $stmt->fetchAll(PDO::FETCH_COLUMN);
            } else {
                $selected_item_names = [];
            }
            
            foreach ($selected_item_names as $item_name): ?>
                <span class="selected-item"><?= htmlspecialchars($item_name) ?></span>
            <?php endforeach; ?>
        <?php else: ?>
            <p>No items selected</p>
        <?php endif; ?>
    </div>

    <!-- Hidden inputs for selected items -->
    <div id="selectedItemsContainer">
        <?php foreach ($selected_items as $item_id): ?>
            <input type="hidden" name="items_supplied[]" value="<?= htmlspecialchars($item_id) ?>" />
        <?php endforeach; ?>
    </div>

    <br>
    <button type="submit"><?= $id ? 'Update' : 'Add' ?> Supplier</button>
    <a href="suppliers.php" style="margin-left:10px;">Cancel</a>
</form>

<!-- Popup Modal -->
<div id="itemsPopup" class="modal" aria-hidden="true" aria-labelledby="itemsPopupLabel" role="dialog">
    <div class="modal-content" role="document">
        <h2 id="itemsPopupLabel">Select Items Supplied</h2>
        <input type="text" id="searchItems" placeholder="Search items by name or ID..."/>
        <table>
            <thead>
                <tr>
                    <th class="checkbox-cell"><input type="checkbox" id="selectAllCheckbox" title="Select/Deselect All" /></th>
                    <th>Item ID</th>
                    <th>Item Name</th>
                    <th>Image</th>
                </tr>
            </thead>
            <tbody id="itemsTableBody">
                <?php foreach ($items as $item): ?>
                <tr>
                    <td class="checkbox-cell"><input type="checkbox" class="itemCheckbox" data-id="<?= htmlspecialchars($item['id']) ?>" data-name="<?= htmlspecialchars($item['name']) ?>" <?= in_array($item['id'], $selected_items) ? 'checked' : '' ?> /></td>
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
        <br>
        <button type="button" id="confirmSelectionBtn" class="btn">Confirm</button>
        <button type="button" id="closePopupBtn" class="btn" style="background-color:gray;margin-left:10px;">Close</button>
    </div>
</div>

<script>
const openPopupBtn = document.getElementById('openPopupBtn');
const itemsPopup = document.getElementById('itemsPopup');
const closePopupBtn = document.getElementById('closePopupBtn');
const confirmSelectionBtn = document.getElementById('confirmSelectionBtn');
const selectedItemsContainer = document.getElementById('selectedItemsContainer');
const selectedItemsList = document.getElementById('selectedItemsList');
const selectAllCheckbox = document.getElementById('selectAllCheckbox');
const itemCheckboxes = document.getElementsByClassName('itemCheckbox');
const searchInput = document.getElementById('searchItems');

// Open popup
openPopupBtn.addEventListener('click', () => {
    itemsPopup.style.display = 'block';
    itemsPopup.setAttribute('aria-hidden', 'false');

    // Initialize checkboxes based on previously selected items
    const selectedIds = Array.from(selectedItemsContainer.querySelectorAll('input[type="hidden"]')).map(input => input.value);
    document.querySelectorAll('.itemCheckbox').forEach(checkbox => {
        checkbox.checked = selectedIds.includes(checkbox.getAttribute('data-id'));
    });
    
    // Update "Select All" checkbox state
    updateSelectAllCheckbox();
});

// Close popup
closePopupBtn.addEventListener('click', () => {
    itemsPopup.style.display = 'none';
    itemsPopup.setAttribute('aria-hidden', 'true');
});

// Close popup on outside click
window.onclick = function(event) {
    if (event.target == itemsPopup) {
        itemsPopup.style.display = 'none';
        itemsPopup.setAttribute('aria-hidden', 'true');
    }
};

// Update "Select All" checkbox based on current selections
function updateSelectAllCheckbox() {
    const allChecked = Array.from(itemCheckboxes).every(checkbox => checkbox.checked);
    const someChecked = Array.from(itemCheckboxes).some(checkbox => checkbox.checked);
    
    selectAllCheckbox.checked = allChecked;
    selectAllCheckbox.indeterminate = someChecked && !allChecked;
}

// Select/Deselect all functionality
selectAllCheckbox.addEventListener('change', () => {
    for (let checkbox of itemCheckboxes) {
        checkbox.checked = selectAllCheckbox.checked;
    }
});

// Update "Select All" when individual checkboxes change
document.getElementById('itemsTableBody').addEventListener('change', (e) => {
    if (e.target.classList.contains('itemCheckbox')) {
        updateSelectAllCheckbox();
    }
});

// Search/filter items in popup
searchInput.addEventListener('input', () => {
    const filter = searchInput.value.toLowerCase();
    const rows = document.querySelectorAll('#itemsTableBody tr');
    rows.forEach(row => {
        const id = row.cells[1].textContent.toLowerCase();
        const name = row.cells[2].textContent.toLowerCase();
        if(id.includes(filter) || name.includes(filter)){
            row.style.display = '';
        } else {
            row.style.display = 'none';
        }
    });
});

// Confirm selection - transfer selected IDs to hidden inputs in main form
confirmSelectionBtn.addEventListener('click', () => {
    // Gather checked items
    let selectedItems = [];
    for (let checkbox of itemCheckboxes) {
        if (checkbox.checked) {
            selectedItems.push({
                id: checkbox.dataset.id,
                name: checkbox.dataset.name
            });
        }
    }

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
    selectedItemsList.innerHTML = '';
    if (selectedItems.length > 0) {
        selectedItems.forEach(item => {
            const span = document.createElement('span');
            span.className = 'selected-item';
            span.textContent = item.name;
            selectedItemsList.appendChild(span);
        });
    } else {
        selectedItemsList.innerHTML = '<p>No items selected</p>';
    }

    // Close popup
    itemsPopup.style.display = 'none';
    itemsPopup.setAttribute('aria-hidden', 'true');
});

// Initialize the selected items display on page load
document.addEventListener('DOMContentLoaded', () => {
    const selectedIds = Array.from(selectedItemsContainer.querySelectorAll('input[type="hidden"]')).map(input => input.value);
    if (selectedIds.length > 0) {
        // Check the checkboxes in the popup that correspond to selected items
        document.querySelectorAll('.itemCheckbox').forEach(checkbox => {
            if (selectedIds.includes(checkbox.getAttribute('data-id'))) {
                checkbox.checked = true;
            }
        });
        updateSelectAllCheckbox();
    }
});
</script>

</body>
</html>
