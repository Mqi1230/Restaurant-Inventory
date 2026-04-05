<?php
// index.php
session_start();
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}
$role = $_SESSION['role'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>Dashboard - Halfday Cafe</title>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display&family=Open+Sans&display=swap" rel="stylesheet" />
    <link href="https://cdn.jsdelivr.net/npm/tailwindcss@2.2.19/dist/tailwind.min.css" rel="stylesheet" />
    <style>
        body {
            font-family: 'Open Sans', sans-serif;
            background-color: #fafafa;
            padding: 2rem;
        }
        h1 {
            margin-bottom: 1rem;
            font-family: 'Playfair Display', serif;
            color: #9B6B56;
        }
        nav ul {
            list-style: none;
            padding: 0;
            display: flex;
            flex-wrap: wrap;
            gap: 1rem;
        }
        nav ul li {
            display: inline;
        }
        nav ul li a {
            text-decoration: none;
            color: #9B6B56;
            font-weight: 600;
            padding: 10px 15px;
            border: 1px solid #9B6B56;
            border-radius: 8px;
            transition: background-color 0.3s, color 0.3s;
        }
        nav ul li a:hover {
            background-color: #9B6B56;
            color: white;
        }
        .logout {
            margin-left: auto;
            background-color: #9B6B56;
            color: white;
            padding: 10px 15px;
            border-radius: 8px;
            text-decoration: none;
            transition: background-color 0.3s;
        }
        .logout:hover {
            background-color: #7f5545;
        }
        .welcome-message {
            margin-bottom: 2rem;
        }
        .dashboard-container {
            display: flex;
            flex-direction: column;
            gap: 1.5rem;
        }
    </style>
</head>
<body>
    <div class="dashboard-container">
        <h1 class="welcome-message">Welcome, <?=htmlspecialchars($_SESSION['username']);?></h1>
        <nav>
            <ul>
                <li><a href="inventory.php">Manage Stock</a></li>
                <li><a href="suppliers.php">Supplier Info</a></li>
                <li><a href="records.php">Inventory Records</a></li>
                <li><a href="manage_bookings.php">Manage Booking</a></li>
                <li><a href="manage_employee.php">Manage Employee</a></li>
                <li><a href="logout.php" class="logout">Logout</a></li>
            </ul>
        </nav>
    </div>
</body>
</html>
