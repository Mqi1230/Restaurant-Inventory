<?php
session_start();
error_reporting(E_ALL);
ini_set('display_errors', 1);

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

// Set Malaysia timezone
date_default_timezone_set('Asia/Kuala_Lumpur');

include 'db.php';

// Set MySQL connection timezone
$pdo->exec("SET time_zone='+08:00'");

// Fetch the current user's username
$user_id = $_SESSION['user_id'];
$stmt = $pdo->prepare("SELECT username FROM employees WHERE id = :id");
$stmt->bindParam(':id', $user_id);
$stmt->execute();
$user = $stmt->fetch(PDO::FETCH_ASSOC);
$username = $user ? $user['username'] : '';

// Fetch all attendance records with usernames
$stmt = $pdo->query("SELECT a.id, a.username, a.status, a.clock_in, a.clock_out, a.date 
                    FROM attendance a
                    ORDER BY a.date DESC, a.username ASC");
$attendanceRecords = $stmt->fetchAll(PDO::FETCH_ASSOC);

$lateClockIns = [];
$lateEmployees = [];

function escape($string) {
    return htmlspecialchars($string, ENT_QUOTES, 'UTF-8');
}

// Function to check if clock-in is late
function isLateClockIn($date, $clockInTime) {
    $dayOfWeek = date('w', strtotime($date)); // 0 (Sunday) to 6 (Saturday)
    
    // Wednesday is holiday - shouldn't have clock-ins
    if ($dayOfWeek == 3) return false;
    
    // Friday or Saturday (extended hours)
    if ($dayOfWeek == 5 || $dayOfWeek == 6) {
        $lateThreshold = '12:00:00'; // 12pm for Friday/Saturday
    } else {
        $lateThreshold = '12:00:00'; // 12pm for other days
    }
    
    return $clockInTime > $lateThreshold;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8"/>
  <meta content="width=device-width, initial-scale=1" name="viewport"/>
  <title>Attendance Records</title>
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
    .status-present {
      color: #059669;
      font-weight: 600;
    }
    .status-absent, .status-late {
      color: #ef4444;
      font-weight: 600;
    }
    .notification {
      position: fixed;
      top: 50%;
      left: 50%;
      transform: translate(-50%, -50%);
      background: #ef4444;
      color: white;
      padding: 1.5rem 2rem;
      border-radius: 0.5rem;
      box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
      z-index: 1000;
      display: none;
      font-weight: 600;
      max-width: 500px;
      text-align: center;
    }
    .notification-close {
      position: absolute;
      top: 0.5rem;
      right: 0.5rem;
      background: none;
      border: none;
      color: white;
      font-size: 1.2rem;
      cursor: pointer;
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
    .time-info {
      font-size: 0.9rem;
      color: #6b7280;
      margin-top: 0.5rem;
      text-align: right;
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
      <a class="flex items-center space-x-2 cursor-pointer font-semibold text-[#9B6B56]" href="attendance_record.php">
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
      <span class="italic">Welcome <?= escape($username) ?></span>
      <div class="time-info">Current Time: <span id="currentTime"><?= date('H:i:s') ?></span> (MYT)</div>
    </div>

    <div class="panel">
      <h2 class="font-semibold text-lg mb-4">Attendance Records</h2>
      <?php if (count($attendanceRecords) === 0): ?>
        <p>No attendance records found.</p>
      <?php else: ?>
        <table aria-label="Employee attendance records">
          <thead>
            <tr>
              <th>Username</th>
              <th>Status</th>
              <th>Clock In</th>
              <th>Clock Out</th>
              <th>Date</th>
              <th>Day</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($attendanceRecords as $record):
              $clockInTime = $record['clock_in'];
              $clockOutTime = $record['clock_out'];
              $date = $record['date'];
              $dayOfWeek = date('l', strtotime($date));
              
              $isLate = false;
              if ($clockInTime) {
                  $isLate = isLateClockIn($date, $clockInTime);
                  if ($isLate) {
                      $lateClockIns[] = [
                          'username' => $record['username'],
                          'clock_in' => $clockInTime,
                          'date' => $date,
                      ];
                      $lateEmployees[] = $record['username'];
                  }
              }
              
              $statusClass = strtolower($record['status']);
              if ($isLate && $statusClass === 'present') {
                  $statusClass = 'late';
              }
            ?>
            <tr>
              <td><?= escape($record['username'] ?? 'Unknown') ?></td>
              <td class="status-<?= escape($statusClass) ?>">
                <?= escape(ucfirst($statusClass)) ?>
                <?= $isLate ? ' (Late)' : '' ?>
              </td>
              <td><?= escape($clockInTime ? date('h:i A', strtotime($clockInTime)) : '-') ?></td>
              <td><?= escape($clockOutTime ? date('h:i A', strtotime($clockOutTime)) : '-') ?></td>
              <td><?= escape(date('Y-m-d', strtotime($date))) ?></td>
              <td><?= escape($dayOfWeek) ?></td>
            </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      <?php endif; ?>
    </div>
   </main>
  </div>

  <div id="notification" class="notification" role="alert" aria-live="assertive" tabindex="0">
    <button class="notification-close" onclick="closeNotification()">
      <i class="fas fa-times"></i>
    </button>
    <p>Late Employees: <?= escape(implode(', ', array_unique($lateEmployees))) ?></p>
    <p>These employees clocked in after 12:00 PM</p>
  </div>

  <script>
    // Update clock every second
    function updateClock() {
      const now = new Date();
      const timeString = now.toLocaleTimeString('en-US', { 
        timeZone: 'Asia/Kuala_Lumpur',
        hour12: false 
      });
      document.getElementById('currentTime').textContent = timeString;
    }
    
    setInterval(updateClock, 1000);
    updateClock(); // Initial call

    const lateClockIns = <?= json_encode($lateClockIns) ?>;
    const notification = document.getElementById('notification');
    
    function closeNotification() {
      notification.style.display = 'none';
    }

    if (lateClockIns.length > 0) {
      notification.style.display = 'block';
      notification.focus();
      
      // Close notification when clicking outside of it
      document.addEventListener('click', function(event) {
        if (!notification.contains(event.target)) {
          closeNotification();
        }
      });
    }
  </script>
</body>
</html>