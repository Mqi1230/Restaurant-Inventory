<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
session_start();
require 'db.php';

$errors = [];
$successMessage = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username']); // Changed from employee_id to username
    $role = $_POST['role'];
    $name = trim($_POST['name']);
    $email = trim($_POST['email']);
    $phone = trim($_POST['phone']);
    $gender = $_POST['gender'];
    $age = intval($_POST['age']);
    $username = trim($_POST['username']);
    $imageFilename = null;

    if (empty($name) || empty($email) || empty($phone) || empty($username)) {
        $errors[] = 'All fields are required.';
    }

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
        $sql = "UPDATE employees SET role = ?, name = ?, email = ?, phone = ?, gender = ?, age = ?, username = ?";
        $params = [$role, $name, $email, $phone, $gender, $age, $username];

        if ($imageFilename) {
            $sql .= ", image = ?";
            $params[] = $imageFilename;
        }
        $sql .= " WHERE username = ?"; // Changed from employee_id to username
        $params[] = $username;

        error_log("SQL: $sql");
        error_log("Params: " . json_encode($params));

        try {
            $stmt = $pdo->prepare($sql);
            $stmt->execute($params);

            if ($stmt->rowCount() > 0) {
                $successMessage = "Employee updated successfully.";
                header("Location: manage_employee.php?message=" . urlencode($successMessage));
                exit();
            } else {
                $errors[] = "No changes were made. Please check the data.";
            }
        } catch (PDOException $e) {
            error_log("Database error: " . $e->getMessage());
            $errors[] = "An error occurred while updating the employee.";
        }
    } else {
        error_log("Validation errors: " . json_encode($errors));
    }
}
?>