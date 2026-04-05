<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
session_start();
require 'db.php'; // Include database connection

$errors = [];
$successMessage = '';

// Handle add employee
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Input values
    $role = $_POST['role'];
    $name = trim($_POST['name']);
    $email = trim($_POST['email']);
    $phone = trim($_POST['phone']);
    $gender = $_POST['gender'];
    $age = intval($_POST['age']);
    $username = trim($_POST['username']);
    $password = $_POST['password']; // Plaintext password
    $imageFilename = null;

    // Validate inputs
    if (empty($name) || empty($email) || empty($phone) || empty($username) || empty($password)) {
        $errors[] = 'All fields are required.';
    }

    // Check if username already exists
    $stmt = $pdo->prepare("SELECT username FROM employees WHERE username = ?");
    $stmt->execute([$username]);
    if ($stmt->fetch()) {
        $errors[] = 'Username already exists.';
    }

    // Handle image upload
    if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
        $img = $_FILES['image'];
        $allowedTypes = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
        if (in_array($img['type'], $allowedTypes, true) && $img['size'] <= 2 * 1024 * 1024) {
            $ext = strtolower(pathinfo($img['name'], PATHINFO_EXTENSION));
            $imageFilename = 'employee_' . time() . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
            move_uploaded_file($img['tmp_name'], 'uploads/' . $imageFilename);
        } else {
            $errors[] = 'Invalid image file.';
        }
    }

    if (empty($errors)) {
        // Insert directly into employees table (no separate users table)
        $stmt = $pdo->prepare("
            INSERT INTO employees 
            (username, password, role, name, email, phone, gender, age, image) 
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
        ");
        
        // Using plaintext password (as per your requirements)
        $stmt->execute([
            $username,
            $password, // Storing as plaintext
            $role,
            $name,
            $email,
            $phone,
            $gender,
            $age,
            $imageFilename
        ]);
        
        $successMessage = "Employee added successfully.";
        header("Location: manage_employee.php?message=" . urlencode($successMessage));
        exit();
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Add Employee</title>
    <!-- Add your CSS styles here -->
</head>
<body>
    <h1>Add New Employee</h1>
    
    <?php if (!empty($errors)): ?>
        <div class="errors">
            <?php foreach ($errors as $error): ?>
                <p><?= htmlspecialchars($error) ?></p>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
    
    <form method="POST" enctype="multipart/form-data">
        <div>
            <label for="role">Role:</label>
            <select name="role" required>
                <option value="admin">Admin</option>
                <option value="staff">Staff</option>
            </select>
        </div>
        
        <div>
            <label for="name">Full Name:</label>
            <input type="text" name="name" required>
        </div>
        
        <div>
            <label for="email">Email:</label>
            <input type="email" name="email" required>
        </div>
        
        <div>
            <label for="phone">Phone:</label>
            <input type="tel" name="phone" required>
        </div>
        
        <div>
            <label for="gender">Gender:</label>
            <select name="gender" required>
                <option value="Male">Male</option>
                <option value="Female">Female</option>
                <option value="Other">Other</option>
            </select>
        </div>
        
        <div>
            <label for="age">Age:</label>
            <input type="number" name="age" min="18" max="65" required>
        </div>
        
        <div>
            <label for="username">Username:</label>
            <input type="text" name="username" required>
        </div>
        
        <div>
            <label for="password">Password:</label>
            <input type="password" name="password" required>
        </div>
        
        <div>
            <label for="image">Profile Image:</label>
            <input type="file" name="image" accept="image/*">
        </div>
        
        <button type="submit">Add Employee</button>
    </form>
</body>
</html>