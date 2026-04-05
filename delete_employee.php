<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
session_start();
require 'db.php'; // Include database connection

// Handle delete employee
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username']);

    // Validate username
    if (!empty($username)) {
        // Prepare and execute the delete statement
        $stmt = $pdo->prepare("DELETE FROM employees WHERE username = ?");
        $stmt->execute([$username]);

        // Redirect back to manage_employee.php with a success message
        header("Location: manage_employee.php?message=Employee deleted successfully.");
        exit();
    } else {
        // Redirect back with an error message
        header("Location: manage_employee.php?error=Invalid username.");
        exit();
    }
}
?>