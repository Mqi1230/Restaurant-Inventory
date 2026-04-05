<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

include 'db.php';

// Fetch the username from the employees table
$user_id = $_SESSION['user_id']; // Get the user ID from the session
$stmt = $pdo->prepare("SELECT username FROM employees WHERE id = :id");
$stmt->bindParam(':id', $user_id);
$stmt->execute();
$user = $stmt->fetch(PDO::FETCH_ASSOC);

// Check if the user was found and retrieve the username
$username = $user ? $user['username'] : ''; // Default to 'User ' if not found

// Fetch low stock items
$lowStockStmt = $pdo->query("SELECT * FROM items WHERE current_stock <= min_stock");
$lowStockItems = $lowStockStmt->fetchAll(PDO::FETCH_ASSOC);

// Fetch only pending bookings (assuming status field exists)
$bookingsStmt = $pdo->query("SELECT * FROM bookings WHERE status = 'pending' ORDER BY booking_date, booking_time");
$bookings = $bookingsStmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8"/>
  <meta content="width=device-width, initial-scale=1" name="viewport"/>
  <title>Inventory Dashboard</title>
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
      display: flex;
      justify-content: center;
      align-items: center;
      flex-direction: column;
    }
    .time {
      font-size: 3rem;
      font-weight: bold;
      text-align: center;
    }
    .date {
      font-size: 1.5rem;
      margin-top: 0.5rem;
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
    .status-pending {
      color: #e67e22;
      font-weight: bold;
    }
    .action-btn {
      padding: 0.25rem 0.5rem;
      border-radius: 0.25rem;
      font-size: 0.875rem;
      cursor: pointer;
    }
    .confirm-btn {
      background-color: #2ecc71;
      color: white;
      border: none;
      margin-right: 0.5rem;
    }
    .cancel-btn {
      background-color: #e74c3c;
      color: white;
      border: none;
    }
  </style>
</head>
<body class="min-h-screen flex items-center justify-center p-6 bg-cover bg-center" 
      style="background-image: url('images/BG.jpg')">


  <div class="bg-white rounded-lg w-full max-w-6xl flex flex-col md:flex-row shadow-sm min-h-[600px]">
   <!-- Sidebar remains unchanged -->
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

    <!-- Current Date and Time Panel -->
    <div class="panel">
      <div class="time" id="time"></div>
      <div class="date" id="date"></div>
    </div>

    <!-- Low Stock Alert Panel -->
    <div class="panel">
      <h2 class="font-semibold text-lg">Low Stock Alert</h2>
      <?php if (count($lowStockItems) > 0): ?>
        <p class="low-stock-alert">
          Low Stock Items: <?= htmlspecialchars(implode(', ', array_map(fn($i) => $i['name'], $lowStockItems))) ?>
        </p>
      <?php else: ?>
        <p>No low stock items at this time.</p>
      <?php endif; ?>
    </div>

    <!-- Pending Bookings Panel -->
    <div class="panel">
      <h2 class="font-semibold text-lg">Pending Bookings</h2>
      <?php if (count($bookings) > 0): ?>
        <table>
          <thead>
            <tr>
              <th>Name</th>
              <th>Date</th>
              <th>Time</th>
              <th>Party Size</th>
              <th>Status</th>
              <th>Actions</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($bookings as $booking): ?>
              <tr>
                <td><?= htmlspecialchars($booking['customer_name']) ?></td>
                <td><?= htmlspecialchars($booking['booking_date']) ?></td>
                <td><?= htmlspecialchars(substr($booking['booking_time'], 0, 5)) ?></td>
                <td><?= htmlspecialchars($booking['party_size']) ?></td>
                <td class="status-pending">Pending</td>
                <td>
                  <button class="action-btn confirm-btn" onclick="updateBookingStatus(<?= $booking['id'] ?>, 'confirmed')">
                    <i class="fas fa-check"></i> Confirm
                  </button>
                  <button class="action-btn cancel-btn" onclick="updateBookingStatus(<?= $booking['id'] ?>, 'cancelled')">
                    <i class="fas fa-times"></i> Cancel
                  </button>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      <?php else: ?>
        <p>No pending bookings at this time.</p>
      <?php endif; ?>
    </div>
   </main>
  </div>

  <script>
    // Function to update the current time and date
    function updateTimeAndDate() {
      const now = new Date();
      const optionsTime = { hour: '2-digit', minute: '2-digit', second: '2-digit', hour12: false };
      const optionsDate = { year: 'numeric', month: 'long', day: 'numeric' };
      document.getElementById('time').textContent = now.toLocaleTimeString('en-GB', optionsTime);
      document.getElementById('date').textContent = now.toLocaleDateString('en-GB', optionsDate);
    }

    // Update the time and date every second
    setInterval(updateTimeAndDate, 1000);
    updateTimeAndDate(); // Initial call to display immediately

    // Function to update booking status
    function updateBookingStatus(bookingId, status) {
      if (confirm(`Are you sure you want to ${status} this booking?`)) {
        fetch('update_booking_status.php', {
          method: 'POST',
          headers: {
            'Content-Type': 'application/x-www-form-urlencoded',
          },
          body: `id=${bookingId}&status=${status}`
        })
        .then(response => response.json())
        .then(data => {
          if (data.success) {
            alert(`Booking ${status} successfully!`);
            location.reload(); // Refresh to show updated list
          } else {
            alert('Error updating booking: ' + data.message);
          }
        })
        .catch(error => {
          alert('Error: ' + error);
        });
      }
    }
  </script>
</body>
</html>