<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

// Set Malaysia timezone
date_default_timezone_set('Asia/Kuala_Lumpur');

include 'db.php';

// Set MySQL connection timezone
$pdo->exec("SET time_zone='+08:00'");

// Fetch the username from the employees table
$user_id = $_SESSION['user_id'];
$stmt = $pdo->prepare("SELECT username FROM employees WHERE id = :id");
$stmt->bindParam(':id', $user_id);
$stmt->execute();
$user = $stmt->fetch(PDO::FETCH_ASSOC);
$username = $user ? $user['username'] : '';

// Initialize variables
$message = "";
$message_type = "";
$popup_message = "";

// CSRF token generation
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
        $message = "Invalid form submission. Please refresh and try again.";
        $message_type = "error";
    } else {
        $action = $_POST['action'] ?? '';

        if ($username === '') {
            $message = "User not found. Please contact administrator.";
            $message_type = "error";
        } else {
            $today = date('Y-m-d');
            $current_time_str = date('H:i:s');
            $current_day_of_week = (int)date('w'); // Sunday=0 ... Wednesday=3 ... Saturday=6
            
            // Wednesday is holiday
            if ($current_day_of_week === 3) { // Wednesday
                $message = "No work on Wednesdays. Attendance is not permitted today.";
                $message_type = "error";
            } else {
                // Set working hours based on day
                if ($current_day_of_week === 5 || $current_day_of_week === 6) { // Friday or Saturday
                    $start_work_str = '12:00:00';
                    $end_work_str = '22:00:00'; // 10pm on Friday/Saturday
                } else {
                    $start_work_str = '12:00:00'; // 12pm
                    $end_work_str = '19:00:00';  // 7pm other days
                }

                $now = new DateTime('now', new DateTimeZone('Asia/Kuala_Lumpur'));
                $start_work = new DateTime($today . ' ' . $start_work_str, new DateTimeZone('Asia/Kuala_Lumpur'));
                $end_work = new DateTime($today . ' ' . $end_work_str, new DateTimeZone('Asia/Kuala_Lumpur'));

                if ($now < $start_work) {
                    $interval = $start_work->diff($now);
                    $popup_message = "You are early by " . $interval->format('%h hours %I minutes');
                } elseif ($now > $end_work) {
                    $interval = $now->diff($end_work);
                    $popup_message = "You are late by " . $interval->format('%h hours %I minutes');
                } else {
                    $popup_message = "";
                }

                if ($action === 'clock_in') {
                    $stmt = $pdo->prepare("SELECT id, clock_in FROM attendance WHERE username = ? AND date = ?");
                    $stmt->execute([$username, $today]);
                    $record = $stmt->fetch(PDO::FETCH_ASSOC);

                    if ($record && !empty($record['clock_in'])) {
                        $message = "You already clocked in today at " . htmlspecialchars($record['clock_in']) . ".";
                        $message_type = "error";
                        $popup_message = "";
                    } else {
                        if ($record) {
                            $updateStmt = $pdo->prepare("UPDATE attendance SET clock_in = ?, status = 'present' WHERE id = ?");
                            $updateStmt->execute([$current_time_str, $record['id']]);
                        } else {
                            $insertStmt = $pdo->prepare("INSERT INTO attendance (username, date, clock_in, status) VALUES (?, ?, ?, 'present')");
                            $insertStmt->execute([$username, $today, $current_time_str]);
                        }
                        $message = "Clocked in successfully at " . htmlspecialchars($current_time_str) . ".";
                        $message_type = "success";
                    }
                } elseif ($action === 'clock_out') {
                    $stmt = $pdo->prepare("SELECT id, clock_in, clock_out FROM attendance WHERE username = ? AND date = ?");
                    $stmt->execute([$username, $today]);
                    $record = $stmt->fetch(PDO::FETCH_ASSOC);

                    if (!$record || empty($record['clock_in'])) {
                        $message = "You have not clocked in yet today.";
                        $message_type = "error";
                        $popup_message = "";
                    } elseif (!empty($record['clock_out'])) {
                        $message = "You already clocked out today at " . htmlspecialchars($record['clock_out']) . ".";
                        $message_type = "error";
                        $popup_message = "";
                    } else {
                        $updateStmt = $pdo->prepare("UPDATE attendance SET clock_out = ? WHERE id = ?");
                        $updateStmt->execute([$current_time_str, $record['id']]);
                        $message = "Clocked out successfully at " . htmlspecialchars($current_time_str) . ".";
                        $message_type = "success";
                    }
                } else {
                    $message = "Invalid action.";
                    $message_type = "error";
                    $popup_message = "";
                }
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8"/>
  <meta content="width=device-width, initial-scale=1" name="viewport"/>
  <title>Clock Attendance</title>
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
      padding: 1.5rem;
      margin-bottom: 1rem;
    }
    .message {
      padding: 1rem;
      margin-bottom: 1.5rem;
      border-radius: 0.5rem;
      font-weight: 600;
    }
    .message.success {
      background-color: #d1fae5;
      color: #065f46;
      border: 1px solid #10b981;
    }
    .message.error {
      background-color: #fee2e2;
      color: #991b1b;
      border: 1px solid #ef4444;
    }
    .button-group {
      display: flex;
      gap: 1rem;
      margin-top: 1.5rem;
    }
    .clock-btn {
      flex: 1;
      padding: 1.5rem;
      border-radius: 0.75rem;
      font-weight: 600;
      font-size: 1.1rem;
      cursor: pointer;
      border: none;
      color: white;
      transition: all 0.3s;
      display: flex;
      flex-direction: column;
      align-items: center;
      justify-content: center;
      box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
    }
    .clock-btn:hover {
      transform: translateY(-2px);
      box-shadow: 0 6px 8px rgba(0, 0, 0, 0.15);
    }
    .clock-btn:active {
      transform: translateY(0);
      box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
    }
    .clock-btn i {
      font-size: 1.75rem;
      margin-bottom: 0.5rem;
    }
    #clockIn {
      background: linear-gradient(135deg, #4f46e5 0%, #6d67e6 100%);
    }
    #clockIn:hover {
      background: linear-gradient(135deg, #4338ca 0%, #5b54d1 100%);
    }
    #clockOut {
      background: linear-gradient(135deg, #ef4444 0%, #f87171 100%);
    }
    #clockOut:hover {
      background: linear-gradient(135deg, #b91c1c 0%, #dc2626 100%);
    }
    .current-date {
      font-size: 1.25rem;
      color: #6b7280;
      margin-bottom: 2rem;
    }
    .time-info {
      font-size: 0.9rem;
      color: #6b7280;
      margin-top: 1rem;
      text-align: center;
    }
    .user-display {
      padding: 0.75rem;
      background-color: #f3f4f6;
      border-radius: 0.5rem;
      margin-bottom: 1.5rem;
    }
    .user-display p:first-child {
      font-weight: 500;
      margin-bottom: 0.25rem;
    }
    .user-display p:last-child {
      font-weight: 700;
      font-size: 1.1rem;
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
          <a class="flex items-center space-x-2 cursor-pointer font-semibold text-[#9B6B56]" href="employee_attendance.php">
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

      <h1 class="text-2xl font-bold text-[#9B6B56] mb-2">Clock Attendance</h1>
      <div class="current-date">
        Today is <?= date('l, F j, Y') ?>
        <div class="time-info">Current Time: <?= date('H:i:s') ?> (MYT)</div>
      </div>

      <?php if ($message !== ""): ?>
        <div class="message <?= $message_type === "success" ? "success" : "error" ?>">
          <?= htmlspecialchars($message) ?>
        </div>
      <?php endif; ?>

      <div class="panel">
        <form method="post" novalidate autocomplete="off" id="attendanceForm">
          <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>" />
          
          <div class="user-display">
            <p>You are clocking in/out as:</p>
            <p><?= htmlspecialchars($username) ?></p>
          </div>

          <div class="button-group">
            <button type="button" onclick="confirmAction('clock_in')" class="clock-btn" id="clockIn">
              <i class="fas fa-sign-in-alt"></i>
              <span>Clock In</span>
            </button>
            <button type="button" onclick="confirmAction('clock_out')" class="clock-btn" id="clockOut">
              <i class="fas fa-sign-out-alt"></i>
              <span>Clock Out</span>
            </button>
          </div>
          <input type="hidden" name="action" id="actionInput" value="">
        </form>
      </div>
    </main>
  </div>

  <?php if (!empty($popup_message) && $message_type === "success"): ?>
    <script>
      window.addEventListener("DOMContentLoaded", () => {
        alert("<?= htmlspecialchars($popup_message) ?>");
      });
    </script>
  <?php endif; ?>

  <script>
    function confirmAction(action) {
      const actionText = action === 'clock_in' ? 'Clock In' : 'Clock Out';
      const confirmMessage = `Are you sure you want to ${actionText}?\n\nUsername: <?= htmlspecialchars($username) ?>\nTime: ${new Date().toLocaleTimeString()}`;
      
      if (confirm(confirmMessage)) {
        document.getElementById('actionInput').value = action;
        document.getElementById('attendanceForm').submit();
      }
    }
    
    // Update clock every second
    function updateClock() {
      const now = new Date();
      const timeString = now.toLocaleTimeString('en-US', { 
        timeZone: 'Asia/Kuala_Lumpur',
        hour12: false 
      });
      document.querySelector('.time-info').textContent = `Current Time: ${timeString} (MYT)`;
    }
    
    setInterval(updateClock, 1000);
    updateClock(); // Initial call
  </script>
</body>
</html>