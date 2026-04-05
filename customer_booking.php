<?php
// Database configuration
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'halfday');

// Connect to database
try {
    $pdo = new PDO("mysql:host=".DB_HOST.";dbname=".DB_NAME, DB_USER, DB_PASS);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch(PDOException $e) {
    die("ERROR: Could not connect. " . $e->getMessage());
}

// Initialize message variable
$message = '';

// Fetch current booking availability status
$stmt = $pdo->query("SELECT is_available FROM booking_settings WHERE id = 1");
$is_available = $stmt->fetchColumn();

// Cafe opening hours (day of week => [opening hour, closing hour])
$opening_hours = [
    'Thursday' => [12, 19],
    'Friday' => [12, 22],
    'Saturday' => [12, 22],
    'Sunday' => [12, 19],
    'Monday' => [12, 19],
    'Tuesday' => [12, 19]
];

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    // Check if bookings are available
    if (!$is_available) {
        $message = '<div class="alert error">Bookings are currently closed. Please check back later.</div>';
    } else {
        // Validate and sanitize input
        $customer_name = isset($_POST['customer_name']) ? trim($_POST['customer_name']) : '';
        $email = isset($_POST['email']) ? trim($_POST['email']) : '';
        $phone = isset($_POST['phone']) ? trim($_POST['phone']) : '';
        $booking_date = isset($_POST['booking_date']) ? trim($_POST['booking_date']) : '';
        $booking_time = isset($_POST['booking_time']) ? trim($_POST['booking_time']) : '';
        $party_size = isset($_POST['party_size']) ? intval($_POST['party_size']) : 0;
        $special_requests = isset($_POST['special_requests']) ? trim($_POST['special_requests']) : '';

        // Basic validation
        if (empty($customer_name)) {
            $message = '<div class="alert error">Please enter your name.</div>';
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $message = '<div class="alert error">Please enter a valid email address.</div>';
        } elseif (empty($phone)) {
            $message = '<div class="alert error">Please enter your phone number.</div>';
        } elseif (empty($booking_date) || strtotime($booking_date) < strtotime('today')) {
            $message = '<div class="alert error">Please select a valid future date.</div>';
        } elseif (empty($booking_time)) {
            $message = '<div class="alert error">Please select a time.</div>';
        } elseif ($party_size < 1 || $party_size > 20) {
            $message = '<div class="alert error">Party size must be between 1 and 20.</div>';
        } else {
            // Additional validation for day and time
            $day_of_week = date('l', strtotime($booking_date));
            $booking_hour = (int)explode(':', $booking_time)[0];
            
            // Check if cafe is open on this day
            if (!isset($opening_hours[$day_of_week])) {
                $message = '<div class="alert error">Sorry, we are closed on '.$day_of_week.'s.</div>';
            } else {
                $opening_time = $opening_hours[$day_of_week][0];
                $closing_time = $opening_hours[$day_of_week][1] - 1; // Last booking 1 hour before closing
                
                // Check if booking time is within opening hours
                if ($booking_hour < $opening_time || $booking_hour >= $closing_time) {
                    $message = '<div class="alert error">Booking time must be between '.$opening_time.':00 and '.$closing_time.':00 on '.$day_of_week.'s.</div>';
                } else {
                    // Prepare and execute the SQL query
                    try {
                        $sql = "INSERT INTO bookings (customer_name, email, phone, booking_date, booking_time, party_size, special_requests) VALUES (:customer_name, :email, :phone, :booking_date, :booking_time, :party_size, :special_requests)";
                        $stmt = $pdo->prepare($sql);
                        $stmt->bindParam(':customer_name', $customer_name);
                        $stmt->bindParam(':email', $email);
                        $stmt->bindParam(':phone', $phone);
                        $stmt->bindParam(':booking_date', $booking_date);
                        $stmt->bindParam(':booking_time', $booking_time);
                        $stmt->bindParam(':party_size', $party_size);
                        $stmt->bindParam(':special_requests', $special_requests);
                        $stmt->execute();

                        $message = '<div class="alert success">Booking successful! We look forward to serving you.</div>';
                    } catch(PDOException $e) {
                        $message = '<div class="alert error">Error saving booking: ' . $e->getMessage() . '</div>';
                    }
                }
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Halfday Cafe - Table Reservation</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/tailwindcss@2.2.19/dist/tailwind.min.css" rel="stylesheet" />
    <style>
        :root {
            --primary: #6d4c41;
            --primary-light: #9c786c;
            --primary-dark: #40241a;
            --secondary: #f5f5f5;
            --accent: #ffab91;
            --text: #333;
            --text-light: #666;
            --success: #4caf50;
            --error: #f44336;
        }
        
        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }
        
        body {
            font-family: 'Poppins', sans-serif;
            background-color: #f9f5f2;
            color: var(--text);
            line-height: 1.6;
        }
        
        .container {
            max-width: 800px;
            margin: 0 auto;
            padding: 2rem;
        }
        
        header {
            text-align: center;
            margin-bottom: 2rem;
        }
        
        h1 {
            color: var(--primary-dark);
            font-size: 2.5rem;
            margin-bottom: 0.5rem;
        }
        
        .subtitle {
            color: var(--primary-light);
            font-size: 1.1rem;
            font-weight: 300;
        }
        
        .booking-form {
            background: white;
            padding: 2rem;
            border-radius: 10px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
        }
        
        .form-group {
            margin-bottom: 1.5rem;
        }
        
        label {
            display: block;
            margin-bottom: 0.5rem;
            font-weight: 500;
            color: var(--primary-dark);
        }
        
        input, textarea, select {
            width: 100%;
            padding: 0.8rem;
            border: 1px solid #ddd;
            border-radius: 5px;
            font-family: inherit;
            font-size: 1rem;
            transition: border 0.3s;
        }
        
        input:focus, textarea:focus, select:focus {
            outline: none;
            border-color: var(--primary-light);
            box-shadow: 0 0 0 3px rgba(109, 76, 65, 0.1);
        }
        
        button {
            background-color: var(--primary);
            color: white;
            border: none;
            padding: 1rem 2rem;
            font-size: 1rem;
            border-radius: 5px;
            cursor: pointer;
            transition: background-color 0.3s;
            font-weight: 500;
            text-transform: uppercase;
            letter-spacing: 1px;
            width: 100%;
        }
        
        button:hover {
            background-color: var(--primary-dark);
        }
        
        .alert {
            padding: 1rem;
            margin-bottom: 1.5rem;
            border-radius: 5px;
            font-weight: 500;
        }
        
        .alert.success {
            background-color: rgba(76, 175, 80, 0.1);
            color: var(--success);
            border-left: 4px solid var(--success);
        }
        
        .alert.error {
            background-color: rgba(244, 67, 54, 0.1);
            color: var(--error);
            border-left: 4px solid var(--error);
        }
        
        @media (max-width: 600px) {
            .container {
                padding: 1rem;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <a href="homepage.php" style="text-decoration: none; color: var(--primary); font-weight: 500; margin-bottom: 20px; display: inline-block;">&lt;- Back to Homepage</a>
        
        <header>
            <h1>Halfday Cafe</h1>
            <p class="subtitle">Book your table for a delightful experience</p>
        </header>
        
        <?php echo $message; ?>
        
        <form method="POST" class="booking-form">
            <div class="form-group">
                <label for="customer_name">Full Name</label>
                <input type="text" id="customer_name" name="customer_name" placeholder="Your name" required>
            </div>
            
            <div class="form-row">
                <div class="form-group">
                    <label for="email">Email Address</label>
                    <input type="email" id="email" name="email" placeholder="your@email.com" required>
                </div>
                
                <div class="form-group">
                    <label for="phone">Phone Number</label>
                    <input type="tel" id="phone" name="phone" placeholder="+1 (123) 456-7890" required>
                </div>
            </div>
            
            <div class="form-row">
                <div class="form-group">
                    <label for="booking_date">Booking Date</label>
                    <input type="date" id="booking_date" name="booking_date" required>
                </div>
                
                <div class="form-group">
                    <label for="booking_time">Time</label>
                    <input type="time" id="booking_time" name="booking_time" min="12:00" required>
                </div>
                
                <div class="form-group">
                    <label for="party_size">Party Size</label>
                    <input type="number" id="party_size" name="party_size" min="1" max="20" placeholder="2" required>
                </div>
            </div>
            
            <div class="form-group">
                <label for="special_requests">Special Requests (Optional)</label>
                <textarea id="special_requests" name="special_requests" placeholder="Dietary restrictions, allergies, special occasions..."></textarea>
            </div>
            
            <button type="submit">Reserve Your Table</button>
        </form>
    </div>
    
    <script>
        // Set minimum date to today
        const dateInput = document.getElementById('booking_date');
        dateInput.min = new Date().toISOString().split('T')[0];
        
        // Set default time to next full hour during opening times
        const now = new Date();
        const nextHour = new Date(now.getTime() + 60 * 60 * 1000);
        const currentHour = nextHour.getHours();
        
        // Default to 12pm if before opening time, or next full hour if during opening hours
        const defaultHour = currentHour < 12 ? 12 : currentHour;
        document.getElementById('booking_time').value = 
            defaultHour.toString().padStart(2, '0') + ':00';
        
        // Update time constraints when date changes
        dateInput.addEventListener('change', function() {
            const day = new Date(this.value).getDay();
            const timeInput = document.getElementById('booking_time');
            
            // Days: 0=Sunday, 1=Monday, ..., 6=Saturday
            const dayMapping = {
                0: 'Sunday',
                1: 'Monday',
                2: 'Tuesday',
                3: 'Wednesday',
                4: 'Thursday',
                5: 'Friday',
                6: 'Saturday'
            };
            
            const dayName = dayMapping[day];
            
            // Set min and max times based on day
            const openingHours = {
                'Thursday': { open: 12, close: 19 },
                'Friday': { open: 12, close: 22 },
                'Saturday': { open: 12, close: 22 },
                'Sunday': { open: 12, close: 19 },
                'Monday': { open: 12, close: 19 },
                'Tuesday': { open: 12, close: 19 }
            };
            
            const hours = openingHours[dayName];
            if (hours) {
                timeInput.min = hours.open.toString().padStart(2, '0') + ':00';
                timeInput.max = (hours.close - 1).toString().padStart(2, '0') + ':00';
                timeInput.value = hours.open.toString().padStart(2, '0') + ':00';
            }
        });
    </script>
</body>
</html>
