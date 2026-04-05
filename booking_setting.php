<?php
session_start();

// Check admin authentication
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

include 'db.php';

// Fetch the username
$user_id = $_SESSION['user_id'];
$stmt = $pdo->prepare("SELECT username FROM employees WHERE id = :id");
$stmt->bindParam(':id', $user_id);
$stmt->execute();
$user = $stmt->fetch(PDO::FETCH_ASSOC);
$username = $user ? $user['username'] : '';

// Handle toggle availability
$update_message = '';
if (isset($_POST['toggle_attempt'])) {
    $new_status = isset($_POST['toggle']) ? 1 : 0;
    
    try {
        $pdo->beginTransaction();
        
        $stmt_update = $pdo->prepare("UPDATE booking_settings SET is_available = :status WHERE id = 1");
        $stmt_update->execute(['status' => $new_status]);
        
        // Verify update
        $stmt_check = $pdo->query("SELECT is_available FROM booking_settings WHERE id = 1");
        $verified_status = $stmt_check->fetchColumn();
        
        if ($verified_status == $new_status) {
            $pdo->commit();
            $update_message = '<div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded mb-4">Status updated successfully!</div>';
        } else {
            $pdo->rollBack();
            $update_message = '<div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded mb-4">Update failed - status not changed</div>';
        }
    } catch (Exception $e) {
        $pdo->rollBack();
        $update_message = '<div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded mb-4">Error: ' . htmlspecialchars($e->getMessage()) . '</div>';
    }
}

// Fetch current availability status
$current_status = 0;
try {
    $stmt = $pdo->query("SELECT is_available FROM booking_settings WHERE id = 1");
    $current_status = $stmt->fetchColumn();
} catch (Exception $e) {
    $update_message = '<div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded mb-4">Error fetching status: ' . htmlspecialchars($e->getMessage()) . '</div>';
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8"/>
  <meta content="width=device-width, initial-scale=1" name="viewport"/>
  <title>Booking Settings</title>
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
    /* Toggle Switch Styles */
    .toggle-checkbox:checked {
      right: 0;
      border-color: #4CAF50;
    }
    .toggle-checkbox:checked + .toggle-label {
      background-color: #4CAF50;
    }
    .toggle-label {
      transition: background 0.2s ease-in-out;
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

    <div class="panel">
      <h2 class="font-semibold text-lg mb-4">Booking Availability Settings</h2>
      
      <?= $update_message ?>
      
      <div class="flex items-center justify-between mb-4">
        <div>
          Current Status: 
          <span class="font-bold <?= $current_status ? 'text-green-600' : 'text-red-600' ?>">
            <?= $current_status ? 'OPEN' : 'CLOSED' ?>
          </span>
        </div>
        
        <form method="POST" id="toggle-form" class="flex items-center">
          <input type="hidden" name="toggle_attempt" value="1">
          <div class="relative inline-block w-12 mr-2 align-middle select-none">
            <input type="checkbox" name="toggle" id="toggle" 
                   class="toggle-checkbox absolute block w-6 h-6 rounded-full bg-white border-4 appearance-none cursor-pointer"
                   <?= $current_status ? 'checked' : '' ?>>
            <label for="toggle" class="toggle-label block overflow-hidden h-6 rounded-full bg-gray-300 cursor-pointer"></label>
          </div>
          <button type="submit" class="bg-[#9B6B56] text-white px-4 py-2 rounded hover:bg-[#7a5543] transition">
            Save Changes
          </button>
        </form>
      </div>
      
      <div class="text-sm text-gray-600">
        <p class="mb-2"><?= $current_status ? '✅ Bookings are currently being accepted' : '❌ Bookings are currently disabled' ?></p>
        <p>Toggle the switch and click "Save Changes" to <?= $current_status ? 'disable' : 'enable' ?> bookings</p>
      </div>
    </div>
   </main>
  </div>

  <script>
    document.getElementById('toggle-form').addEventListener('submit', function(e) {
      const toggle = document.getElementById('toggle');
      const statusText = document.querySelector('.font-bold');
      const statusMessage = document.querySelector('.text-sm p:first-child');
      
      // Update UI immediately while waiting for server response
      if (toggle.checked) {
        statusText.textContent = 'OPEN';
        statusText.classList.remove('text-red-600');
        statusText.classList.add('text-green-600');
        statusMessage.textContent = '✅ Bookings are currently being accepted';
      } else {
        statusText.textContent = 'CLOSED';
        statusText.classList.remove('text-green-600');
        statusText.classList.add('text-red-600');
        statusMessage.textContent = '❌ Bookings are currently disabled';
      }
    });
  </script>
</body>
</html>