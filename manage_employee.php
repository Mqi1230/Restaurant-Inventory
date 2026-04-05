<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

require 'db.php';

// Fetch the username from the employees table
$user_id = $_SESSION['user_id'];
$stmt = $pdo->prepare("SELECT username FROM employees WHERE id = :id");
$stmt->bindParam(':id', $user_id);
$stmt->execute();
$user = $stmt->fetch(PDO::FETCH_ASSOC);
$username = $user ? $user['username'] : '';

// Fetch employees for display (admins first, then by name)
$stmt = $pdo->query("SELECT * FROM employees ORDER BY role = 'admin' DESC, name ASC");
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8"/>
  <meta content="width=device-width, initial-scale=1" name="viewport"/>
  <title>Manage Employees</title>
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
    .employee-photo {
      width: 48px;
      height: 48px;
      object-fit: cover;
      border-radius: 8px;
      border: 1px solid #d1d5db;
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
          <a class="flex items-center space-x-2 cursor-pointer font-semibold text-[#9B6B56]" href="manage_employee.php">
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
        <h1 class="text-2xl font-bold text-[#9B6B56]">Employee Details</h1>
        <button class="bg-[#9B6B56] text-white px-4 py-2 rounded hover:bg-[#7f5545] transition"
                onclick="document.getElementById('employeeModal').style.display='block'">
          <i class="fas fa-plus mr-2"></i>Add New Employee
        </button>
      </div>

      <div class="panel">
        <div style="overflow-x: auto;">
          <table>
            <thead>
              <tr>
                <th>Image</th>
                <th>Username</th>
                <th>Name</th>
                <th>Role</th>
                <th>Phone</th>
                <th>Email</th>
                <th>Age</th>
                <th>Gender</th>
                <th>Actions</th>
              </tr>
            </thead>
            <tbody>
              <?php while ($row = $stmt->fetch(PDO::FETCH_ASSOC)): ?>
              <tr>
                <td>
                  <?php if ($row['image']): ?>
                    <img src="uploads/<?= htmlspecialchars($row['image']) ?>" alt="Employee Image" class="employee-photo" onerror="this.style.display='none'" />
                  <?php else: ?>
                    <span class="text-gray-400">No Image</span>
                  <?php endif; ?>
                </td>
                <td><?= htmlspecialchars($row['username']) ?></td>
                <td><?= htmlspecialchars($row['name']) ?></td>
                <td><?= htmlspecialchars($row['role']) ?></td>
                <td><?= htmlspecialchars($row['phone']) ?></td>
                <td><?= htmlspecialchars($row['email']) ?></td>
                <td><?= htmlspecialchars($row['age']) ?></td>
                <td><?= htmlspecialchars($row['gender']) ?></td>
                <td>
                  <i class="fas fa-edit action-btn" 
                     onclick='openEditModal(<?= json_encode($row, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>)'
                     title="Edit Employee"></i>
                  <form method="post" style="display:inline;" action="delete_employee.php" onsubmit="return confirm('Are you sure you want to delete this employee?')">
                    <input type="hidden" name="username" value="<?= htmlspecialchars($row['username']) ?>" />
                    <input type="hidden" name="action" value="delete" />
                    <button type="submit" class="action-btn" title="Delete Employee">
                      <i class="fas fa-trash-alt"></i>
                    </button>
                  </form>
                </td>
              </tr>
              <?php endwhile; ?>
            </tbody>
          </table>
        </div>
      </div>
    </main>
  </div>

  <!-- Add Employee Modal -->
  <div id="employeeModal" class="modal" aria-hidden="true" style="display:none;">
    <div class="modal-content">
      <h2>Add New Employee</h2>
      <div class="modal-scrollable">
        <form id="addEmployeeForm" method="post" action="add_employee.php" enctype="multipart/form-data">
          <div class="mb-4">
            <label for="role">Role:</label>
            <select id="role" name="role" required class="w-full p-2 border rounded">
              <option value="staff">Staff</option>
              <option value="admin">Admin</option>
            </select>
          </div>
          <div class="mb-4">
            <label for="name">Name:</label>
            <input type="text" id="name" name="name" required class="w-full p-2 border rounded">
          </div>
          <div class="mb-4">
            <label for="email">Email:</label>
            <input type="email" id="email" name="email" required class="w-full p-2 border rounded">
          </div>
          <div class="mb-4">
            <label for="phone">Phone:</label>
            <input type="text" id="phone" name="phone" required class="w-full p-2 border rounded">
          </div>
          <div class="mb-4">
            <label for="gender">Gender:</label>
            <select id="gender" name="gender" required class="w-full p-2 border rounded">
              <option value="Male">Male</option>
              <option value="Female">Female</option>
              <option value="Other">Other</option>
            </select>
          </div>
          <div class="mb-4">
            <label for="age">Age:</label>
            <input type="number" id="age" name="age" min="1" max="120" required class="w-full p-2 border rounded">
          </div>
          <div class="mb-4">
            <label for="username">Username:</label>
            <input type="text" id="username" name="username" required class="w-full p-2 border rounded">
          </div>
          <div class="mb-4">
            <label for="password">Password:</label>
            <input type="password" id="password" name="password" required class="w-full p-2 border rounded">
          </div>
          <div class="mb-4">
            <label for="image">Image:</label>
            <input type="file" id="image" name="image" accept="image/jpeg,image/png,image/gif,image/webp" class="w-full p-2 border rounded">
          </div>
          <div class="modal-buttons">
            <button type="submit" class="submit-btn">Add Employee</button>
            <button type="button" class="close-btn" onclick="document.getElementById('employeeModal').style.display='none'">Cancel</button>
          </div>
        </form>
      </div>
    </div>
  </div>

  <!-- Edit Employee Modal -->
  <div id="editEmployeeModal" class="modal" aria-hidden="true" style="display:none;">
    <div class="modal-content">
      <h2>Edit Employee</h2>
      <div class="modal-scrollable">
        <form id="editEmployeeForm" method="post" action="edit_employee.php" enctype="multipart/form-data">
          <input type="hidden" id="edit_username" name="username">
          <div class="mb-4">
            <label for="edit_role">Role:</label>
            <select id="edit_role" name="role" required class="w-full p-2 border rounded">
              <option value="staff">Staff</option>
              <option value="admin">Admin</option>
            </select>
          </div>
          <div class="mb-4">
            <label for="edit_name">Name:</label>
            <input type="text" id="edit_name" name="name" required class="w-full p-2 border rounded">
          </div>
          <div class="mb-4">
            <label for="edit_email">Email:</label>
            <input type="email" id="edit_email" name="email" required class="w-full p-2 border rounded">
          </div>
          <div class="mb-4">
            <label for="edit_phone">Phone:</label>
            <input type="text" id="edit_phone" name="phone" required class="w-full p-2 border rounded">
          </div>
          <div class="mb-4">
            <label for="edit_gender">Gender:</label>
            <select id="edit_gender" name="gender" required class="w-full p-2 border rounded">
              <option value="Male">Male</option>
              <option value="Female">Female</option>
              <option value="Other">Other</option>
            </select>
          </div>
          <div class="mb-4">
            <label for="edit_age">Age:</label>
            <input type="number" id="edit_age" name="age" min="1" max="120" required class="w-full p-2 border rounded">
          </div>
          <div class="mb-4">
            <label for="edit_image">Image:</label>
            <input type="file" id="edit_image" name="image" accept="image/jpeg,image/png,image/gif,image/webp" class="w-full p-2 border rounded">
          </div>
          <div class="modal-buttons">
            <button type="submit" class="submit-btn">Update Employee</button>
            <button type="button" class="close-btn" onclick="document.getElementById('editEmployeeModal').style.display='none'">Cancel</button>
          </div>
        </form>
      </div>
    </div>
  </div>

  <script>
  function openEditModal(employee) {
    document.body.classList.add('modal-open');
    document.getElementById('edit_username').value = employee.username;
    document.getElementById('edit_role').value = employee.role;
    document.getElementById('edit_name').value = employee.name;
    document.getElementById('edit_email').value = employee.email;
    document.getElementById('edit_phone').value = employee.phone;
    document.getElementById('edit_gender').value = employee.gender;
    document.getElementById('edit_age').value = employee.age;
    document.getElementById('editEmployeeModal').style.display = 'block';
  }

  function closeEditModal() {
    document.body.classList.remove('modal-open');
    document.getElementById('editEmployeeModal').style.display = 'none';
  }

  window.onclick = function(event) {
    if (event.target.classList.contains('modal')) {
      document.body.classList.remove('modal-open');
      event.target.style.display = 'none';
    }
  };
  </script>
</body>
</html>