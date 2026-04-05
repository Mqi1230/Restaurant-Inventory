<?php
// login.php
session_start();
include 'db.php';

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = trim($_POST['password'] ?? '');

    // Changed to query employees table instead of users
    $stmt = $pdo->prepare('SELECT * FROM employees WHERE username = ? LIMIT 1');
    $stmt->execute([$username]);
    $employee = $stmt->fetch();

    // Plaintext password check (using password field from employees table)
    if ($employee && $password === $employee['password']) {
        // Set session variables that inventory.php expects
        $_SESSION['user_id'] = $employee['id'];
        $_SESSION['username'] = $employee['username'];
        $_SESSION['role'] = $employee['role'];

        header('Location: dashboard.php');
        exit;
    } else {
        $error = "Invalid username or password.";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>Login - Halfday Cafe</title>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display&family=Open+Sans&display=swap" rel="stylesheet" />
    <link href="https://cdn.jsdelivr.net/npm/tailwindcss@2.2.19/dist/tailwind.min.css" rel="stylesheet" />
    <style>
        body {
            font-family: 'Open Sans', sans-serif;
            background-color: #fafafa;
            display: flex;
            align-items: center;
            justify-content: center;
            height: 100vh;
        }
        form {
            background: white;
            padding: 2rem;
            border-radius: 12px;
            width: 300px;
            box-shadow: 0 8px 16px rgba(0,0,0,0.1);
        }
        h2 {
            margin-bottom: 1rem;
            text-align: center;
            font-family: 'Playfair Display', serif;
            color: #9B6B56;
            font-size: 2rem;
        }
        label {
            display: block;
            margin-top: 1rem;
            font-weight: bold;
            font-size: 1.2rem;
        }
        input[type=text], input[type=password] {
            width: 100%;
            padding: 10px;
            margin-top: 4px;
            border-radius: 6px;
            border: 1px solid #ccc;
            box-sizing: border-box;
            font-size: 1rem;
        }
        button {
            margin-top: 1.5rem;
            width: 100%;
            padding: 10px;
            background-color: #9B6B56;
            color: white;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            font-size: 1.2rem;
        }
        button:hover {
            background-color: #7f5545;
        }
        .error {
            color: red;
            margin-top: 1rem;
            text-align: center;
        }
    </style>
</head>
<body>
    <form method="POST" action="">
        <h2>Login</h2>
        <label for="username">Username</label>
        <input type="text" name="username" required autofocus />
        <label for="password">Password</label>
        <input type="password" name="password" required />
        <button type="submit">Login</button>
        <?php if ($error): ?>
            <p class="error"><?=htmlspecialchars($error)?></p>
        <?php endif; ?>
    </form>
</body>
</html>