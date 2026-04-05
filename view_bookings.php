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

// Initialize variables
$search_query = isset($_GET['search']) ? trim($_GET['search']) : '';
$date_filter = isset($_GET['date']) ? trim($_GET['date']) : '';

// Get all bookings
try {
    $query = "SELECT * FROM bookings";
    $conditions = [];
    $params = [];
    
    if (!empty($search_query)) {
        $conditions[] = "(customer_name LIKE :search OR email LIKE :search OR phone LIKE :search)";
        $params[':search'] = "%$search_query%";
    }
    
    if (!empty($date_filter)) {
        $conditions[] = "booking_date = :date";
        $params[':date'] = $date_filter;
    }
    
    if (!empty($conditions)) {
        $query .= " WHERE " . implode(" AND ", $conditions);
    }
    
    $query .= " ORDER BY booking_date, booking_time";
    
    $stmt = $pdo->prepare($query);
    foreach ($params as $key => $value) {
        $stmt->bindValue($key, $value);
    }
    $stmt->execute();
    $bookings = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch(PDOException $e) {
    $message = '<div class="alert alert-danger">Error retrieving bookings: ' . $e->getMessage() . '</div>';
}

// Handle mark as completed
if (isset($_GET['complete'])) {
    $booking_id = intval($_GET['complete']);
    try {
        // Check current status
        $checkStmt = $pdo->prepare("SELECT status FROM bookings WHERE id = :id");
        $checkStmt->bindParam(':id', $booking_id);
        $checkStmt->execute();
        $booking = $checkStmt->fetch();
        
        if ($booking && in_array($booking['status'], ['completed', 'cancelled'])) {
            $message = '<div class="alert alert-warning">Cannot modify a booking that is already completed or cancelled.</div>';
        } else {
            $stmt = $pdo->prepare("UPDATE bookings SET status = 'completed' WHERE id = :id");
            $stmt->bindParam(':id', $booking_id);
            $stmt->execute();
            
            $message = '<div class="alert alert-success">Booking marked as completed.</div>';
            
            // Refresh the bookings list
            header("Location: view_bookings.php");
            exit;
        }
    } catch(PDOException $e) {
        $message = '<div class="alert alert-danger">Error updating booking: ' . $e->getMessage() . '</div>';
    }
}

// Handle cancel booking
if (isset($_GET['cancel'])) {
    $booking_id = intval($_GET['cancel']);
    try {
        // Check current status
        $checkStmt = $pdo->prepare("SELECT status FROM bookings WHERE id = :id");
        $checkStmt->bindParam(':id', $booking_id);
        $checkStmt->execute();
        $booking = $checkStmt->fetch();
        
        if ($booking && in_array($booking['status'], ['completed', 'cancelled'])) {
            $message = '<div class="alert alert-warning">Cannot modify a booking that is already completed or cancelled.</div>';
        } else {
            $stmt = $pdo->prepare("UPDATE bookings SET status = 'cancelled' WHERE id = :id");
            $stmt->bindParam(':id', $booking_id);
            $stmt->execute();
            
            $message = '<div class="alert alert-success">Booking cancelled successfully.</div>';
            
            // Refresh the bookings list
            header("Location: view_bookings.php");
            exit;
        }
    } catch(PDOException $e) {
        $message = '<div class="alert alert-danger">Error cancelling booking: ' . $e->getMessage() . '</div>';
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8"/>
  <meta content="width=device-width, initial-scale=1" name="viewport"/>
  <title>Booking Records</title>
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
    .action-btn {
      color: #9B6B56;
      margin: 0 5px;
      cursor: pointer;
    }
    .action-btn:hover {
      color: #7f5545;
    }
    .status-completed {
      color: #4CAF50;
      font-weight: 500;
    }
    .status-cancelled {
      color: #F44336;
      font-weight: 500;
    }
    .status-pending {
      color: #FF9800;
      font-weight: 500;
    }
    .search-filters {
      display: flex;
      gap: 1rem;
      margin-bottom: 1rem;
      flex-wrap: wrap;
    }
    .search-filters .form-group {
      flex: 1;
      min-width: 200px;
    }
    .search-filters input {
      width: 100%;
      padding: 8px 10px;
      border: 1px solid #ccc;
      border-radius: 8px;
    }
    .alert {
      padding: 0.75rem 1.25rem;
      margin-bottom: 1rem;
      border: 1px solid transparent;
      border-radius: 0.25rem;
    }
    .alert-success {
      color: #155724;
      background-color: #d4edda;
      border-color: #c3e6cb;
    }
    .alert-danger {
      color: #721c24;
      background-color: #f8d7da;
      border-color: #f5c6cb;
    }
    .alert-warning {
      color: #856404;
      background-color: #fff3cd;
      border-color: #ffeeba;
    }
    .no-actions {
      color: #6c757d;
      font-style: italic;
    }
    .special-requests {
      max-width: 200px;
      white-space: nowrap;
      overflow: hidden;
      text-overflow: ellipsis;
    }
    .special-requests:hover {
      white-space: normal;
      overflow: visible;
      position: absolute;
      background: white;
      border: 1px solid #ddd;
      padding: 10px;
      z-index: 100;
      max-width: 300px;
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
          <a class="flex items-center space-x-2 cursor-pointer font-semibold text-[#9B6B56]" href="view_bookings.php">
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

      <h1 class="text-2xl font-bold text-[#9B6B56] mb-4">Booking Records</h1>

      <?php if (isset($message)) echo $message; ?>

      <div class="panel">
        <div class="search-filters">
          <div class="form-group">
            <label for="search">Search</label>
            <input type="text" id="search" placeholder="Search by name, email or phone" value="<?= htmlspecialchars($search_query) ?>">
          </div>
          <div class="form-group">
            <label for="date">Filter by Date</label>
            <input type="date" id="date" value="<?= htmlspecialchars($date_filter) ?>">
          </div>
          <div class="form-group" style="align-self: flex-end;">
            <button onclick="applyFilters()" class="bg-[#9B6B56] text-white px-4 py-2 rounded hover:bg-[#7f5545] transition">
              Apply Filters
            </button>
            <?php if (!empty($search_query) || !empty($date_filter)): ?>
              <a href="view_bookings.php" class="bg-gray-300 text-gray-700 px-4 py-2 rounded hover:bg-gray-400 transition ml-2">
                Clear Filters
              </a>
            <?php endif; ?>
          </div>
        </div>

        <div style="overflow-x: auto;">
          <table>
            <thead>
              <tr>
                <th>Name</th>
                <th>Email</th>
                <th>Phone</th>
                <th>Date</th>
                <th>Time</th>
                <th>Party Size</th>
                <th>Special Requests</th>
                <th>Status</th>
                <th>Actions</th>
              </tr>
            </thead>
            <tbody>
              <?php if (empty($bookings)): ?>
                <tr>
                  <td colspan="9" style="text-align: center; padding: 20px;">No bookings found.</td>
                </tr>
              <?php else: ?>
                <?php foreach ($bookings as $booking): ?>
                  <tr>
                    <td><?= htmlspecialchars($booking['customer_name']) ?></td>
                    <td><?= htmlspecialchars($booking['email']) ?></td>
                    <td><?= htmlspecialchars($booking['phone']) ?></td>
                    <td><?= htmlspecialchars($booking['booking_date']) ?></td>
                    <td><?= htmlspecialchars(substr($booking['booking_time'], 0, 5)) ?></td>
                    <td><?= htmlspecialchars($booking['party_size']) ?></td>
                    <td class="special-requests" title="<?= htmlspecialchars($booking['special_requests']) ?>">
                      <?= !empty($booking['special_requests']) ? htmlspecialchars($booking['special_requests']) : 'None' ?>
                    </td>
                    <td class="status-<?= htmlspecialchars($booking['status'] ?? 'pending') ?>">
                      <?= ucfirst(htmlspecialchars($booking['status'] ?? 'pending')) ?>
                    </td>
                    <td>
                      <?php if (!in_array($booking['status'] ?? 'pending', ['completed', 'cancelled'])): ?>
                        <a href="view_bookings.php?complete=<?= $booking['id'] ?>" class="action-btn" title="Mark as Completed" onclick="return confirm('Mark this booking as completed?')">
                          <i class="fas fa-check-circle"></i>
                        </a>
                        <a href="view_bookings.php?cancel=<?= $booking['id'] ?>" class="action-btn" title="Cancel Booking" onclick="return confirm('Cancel this booking?')">
                          <i class="fas fa-times-circle"></i>
                        </a>
                      <?php else: ?>
                        <span class="no-actions">No actions available</span>
                      <?php endif; ?>
                    </td>
                  </tr>
                <?php endforeach; ?>
              <?php endif; ?>
            </tbody>
          </table>
        </div>
      </div>
    </main>
  </div>

  <script>
    function applyFilters() {
      const search = document.getElementById('search').value;
      const date = document.getElementById('date').value;
      
      let url = 'view_bookings.php?';
      if (search) url += 'search=' + encodeURIComponent(search);
      if (date) {
        url += (search ? '&' : '') + 'date=' + encodeURIComponent(date);
      }
      
      // Remove trailing ? if no parameters
      if (url.endsWith('?')) {
        url = url.slice(0, -1);
      }
      
      window.location.href = url;
    }
    
    // Auto-submit filter form when date changes
    document.getElementById('date').addEventListener('change', applyFilters);
  </script>
</body>
</html>