<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

include 'db.php';

// Fetch the username from the employees table
$user_id = $_SESSION['user_id'];
$stmt = $pdo->prepare("SELECT username FROM employees WHERE id = :id");
$stmt->bindParam(':id', $user_id);
$stmt->execute();
$user = $stmt->fetch(PDO::FETCH_ASSOC);
$username = $user ? $user['username'] : '';

// Initialize filter variables
$start_date = null;
$end_date = null;
$time_period = null;

// Determine filtering criteria
if (isset($_GET['time_period']) && !empty($_GET['time_period'])) {
    $time_period = $_GET['time_period'];
    $current_date = date('Y-m-d');
    
    switch ($time_period) {
        case 'current_week':
            $start_date = date('Y-m-d', strtotime('monday this week'));
            $end_date = $current_date;
            break;
        case 'current_month':
            $start_date = date('Y-m-01');
            $end_date = $current_date;
            break;
        case 'current_year':
            $start_date = date('Y-01-01');
            $end_date = $current_date;
            break;
    }
} elseif (!empty($_GET['start_date']) && !empty($_GET['end_date'])) {
    $start_date = $_GET['start_date'];
    $end_date = $_GET['end_date'];
}

// Prepare SQL with join to items and user tables
$sql = "SELECT 
            ir.id,
            i.name AS item_name,
            ir.action,
            ir.quantity_change,
            ir.previous_stock,
            ir.new_stock,
            ir.changed_by,
            ir.changed_at,
            i.current_stock,
            i.min_stock,
            i.category,
            i.supplier_id
        FROM inventory_records ir
        JOIN items i ON ir.item_id = i.id
        ORDER BY ir.changed_at DESC";

$params = [];
if ($start_date && $end_date) {
    $sql = "SELECT 
                ir.id,
                i.name AS item_name,
                ir.action,
                ir.quantity_change,
                ir.previous_stock,
                ir.new_stock,
                ir.changed_by,
                ir.changed_at,
                i.current_stock,
                i.min_stock,
                i.category,
                i.supplier_id
            FROM inventory_records ir
            JOIN items i ON ir.item_id = i.id
            WHERE ir.changed_at BETWEEN ? AND ?
            ORDER BY ir.changed_at DESC";
    $params = [$start_date . " 00:00:00", $end_date . " 23:59:59"];
}

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8"/>
  <meta content="width=device-width, initial-scale=1" name="viewport"/>
  <title>Inventory Records</title>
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
    .filter-form {
      display: flex;
      flex-wrap: wrap;
      gap: 1rem;
      align-items: center;
      margin-bottom: 1rem;
    }
    .filter-form label {
      font-weight: 600;
    }
    .filter-form input, 
    .filter-form select {
      padding: 8px 10px;
      border: 1px solid #ccc;
      border-radius: 6px;
    }
    .btn-export {
      padding: 10px 16px;
      background-color: #9B6B56;
      color: white;
      border-radius: 6px;
      cursor: pointer;
      transition: background-color 0.3s;
      text-decoration: none;
      border: none;
    }
    .btn-export:hover {
      background-color: #7f5545;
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
          <a class="flex items-center space-x-2 cursor-pointer font-semibold text-[#9B6B56]" href="records.php">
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
    <main class="flex-1 p-6 overflow-auto">
      <div class="mb-4 border border-gray-100 rounded-lg p-2 text-gray-600 text-base">
        <span class="italic">Welcome <?= htmlspecialchars($username) ?></span>
      </div>

      <h1 class="text-2xl font-bold text-[#9B6B56] mb-4">Inventory Records</h1>

      <div class="panel">
        <form method="GET" action="" class="filter-form">
          <div>
            <label for="start_date">Start Date:</label>
            <input type="date" id="start_date" name="start_date" value="<?= htmlspecialchars($start_date ?? '') ?>" />
          </div>
          <div>
            <label for="end_date">End Date:</label>
            <input type="date" id="end_date" name="end_date" value="<?= htmlspecialchars($end_date ?? '') ?>" />
          </div>
          <div>
            <label for="time_period">Or Select Period:</label>
            <select id="time_period" name="time_period" onchange="this.form.submit()">
              <option value="">--Select--</option>
              <option value="current_week" <?= ($time_period == 'current_week') ? 'selected' : '' ?>>Current Week</option>
              <option value="current_month" <?= ($time_period == 'current_month') ? 'selected' : '' ?>>Current Month</option>
              <option value="current_year" <?= ($time_period == 'current_year') ? 'selected' : '' ?>>Current Year</option>
            </select>
          </div>
          <button type="submit" class="btn-export">Filter Records</button>
        </form>

        <div style="overflow-x: auto;">
          <table>
            <thead>
              <tr>
                <th>ID</th>
                <th>Item Name</th>
                <th>Change Qty</th>
                <th>Action</th>
                <th>Timestamp</th>
                <th>Prev Stock</th>
                <th>New Stock</th>
                <th>Current</th>
                <th>Min Stock</th>
                <th>Category</th>
                <th>Supplier</th>
                <th>Changed By</th>
              </tr>
            </thead>
            <tbody>
              <?php while ($row = $stmt->fetch(PDO::FETCH_ASSOC)): ?>
                <tr>
                  <td><?= htmlspecialchars($row['id'] ?? '') ?></td>
                  <td><?= htmlspecialchars($row['item_name']) ?></td>
                  <td><?= htmlspecialchars($row['quantity_change']) ?></td>
                  <td><?= htmlspecialchars($row['action']) ?></td>
                  <td><?= htmlspecialchars($row['changed_at']) ?></td>
                  <td><?= htmlspecialchars($row['previous_stock']) ?></td>
                  <td><?= htmlspecialchars($row['new_stock']) ?></td>
                  <td><?= htmlspecialchars($row['current_stock']) ?></td>
                  <td><?= htmlspecialchars($row['min_stock']) ?></td>
                  <td><?= htmlspecialchars($row['category']) ?></td>
                  <td><?= htmlspecialchars($row['supplier_id']) ?></td>
                  <td><?= htmlspecialchars($row['changed_by']) ?></td>
                </tr>
              <?php endwhile; ?>
            </tbody>
          </table>
        </div>
      </div>
    </main>
  </div>
</body>
</html>
