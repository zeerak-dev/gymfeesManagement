<?php
include 'db_connect.php';

// Start session to track recent submissions (prevent double submission)
session_start();

// Check if form was submitted
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Generate a unique submission token
    $submissionToken = md5($name . $phone . time());
    
    // Check if this exact submission was just made (within last 3 seconds)
    if (isset($_SESSION['last_submission'])) {
        $timeDiff = time() - $_SESSION['last_submission']['time'];
        $lastToken = $_SESSION['last_submission']['data'];
        $currentData = md5($_POST['name'] . $_POST['phone'] . $_POST['fee']);
        
        // If same data submitted within 3 seconds, it's a duplicate
        if ($timeDiff < 3 && $lastToken === $currentData) {
            // Redirect silently to avoid duplicate
            header('Location: view_member.php');
            exit();
        }
    }
    
    $name = $_POST['name'];
    $phone = $_POST['phone'];
    $fee = $_POST['fee'];
    $gender = isset($_POST['gender']) && in_array($_POST['gender'], ['Male', 'Female']) ? $_POST['gender'] : 'Male';
    $photo = isset($_POST['photo']) && !empty($_POST['photo']) ? $_POST['photo'] : null;
    
    // Check if custom registration date provided, otherwise use today
    $registrationDate = isset($_POST['registration_date']) && !empty($_POST['registration_date']) 
        ? $_POST['registration_date'] 
        : date('Y-m-d');
    
    // Store submission info to prevent duplicates
    $_SESSION['last_submission'] = [
        'time' => time(),
        'data' => md5($name . $phone . $fee)
    ];
    
    // Use prepared statement to prevent SQL injection
    // Note: created_at will use custom date, last_payment_date same as created_at initially
    $stmt = $conn->prepare("INSERT INTO members (name, phone, fee, gender, photo, created_at, last_payment_date, payment_status) VALUES (?, ?, ?, ?, ?, ?, ?, 'paid')");
    $stmt->bind_param("ssdssss", $name, $phone, $fee, $gender, $photo, $registrationDate, $registrationDate);
    
    if ($stmt->execute()) {
        ?>
        <!DOCTYPE html>
        <html lang="en">
        <head>
            <meta charset="UTF-8">
            <meta name="viewport" content="width=device-width, initial-scale=1.0">
            <title>Member Added Successfully</title>
            <link rel="stylesheet" href="style.css">
            <style>
                .success-container {
                    display: flex;
                    justify-content: center;
                    align-items: center;
                    min-height: 100vh;
                    padding: 20px;
                }
                .success-card {
                    background: rgba(45, 45, 45, 0.95);
                    padding: 40px;
                    border-radius: 15px;
                    text-align: center;
                    box-shadow: 0 15px 35px rgba(0, 0, 0, 0.3);
                    border: 1px solid rgba(255, 255, 255, 0.1);
                    max-width: 500px;
                    width: 100%;
                }
                .success-icon {
                    font-size: 4rem;
                    color: #10ac84;
                    margin-bottom: 20px;
                    animation: bounceIn 1s ease-in-out;
                }
                .success-title {
                    color: #ffffff;
                    font-size: 2rem;
                    margin-bottom: 15px;
                    font-weight: 600;
                }
                .success-message {
                    color: rgba(255, 255, 255, 0.8);
                    font-size: 1.1rem;
                    margin-bottom: 20px;
                }
                .countdown {
                    color: #ff6b6b;
                    font-size: 1.2rem;
                    font-weight: bold;
                }
                @keyframes bounceIn {
                    0% { transform: scale(0.3); opacity: 0; }
                    50% { transform: scale(1.05); }
                    70% { transform: scale(0.9); }
                    100% { transform: scale(1); opacity: 1; }
                }
            </style>
        </head>
        <body>
            <div class="success-container">
                <div class="success-card">
                    <div class="success-icon">✅</div>
                    <h1 class="success-title">Success!</h1>
                    <p class="success-message">New member <strong><?= htmlspecialchars($name) ?></strong> has been added successfully!</p>
                    <p class="countdown">Redirecting to members list in <span id="timer">2</span> seconds...</p>
                </div>
            </div>
            
            <script>
                let countdown = 2;
                const timer = document.getElementById('timer');
                
                const interval = setInterval(() => {
                    countdown--;
                    timer.textContent = countdown;
                    
                    if (countdown <= 0) {
                        clearInterval(interval);
                        window.location.href = 'view_member.php';
                    }
                }, 1000);
            </script>
        </body>
        </html>
        <?php
    } else {
        ?>
        <!DOCTYPE html>
        <html lang="en">
        <head>
            <meta charset="UTF-8">
            <meta name="viewport" content="width=device-width, initial-scale=1.0">
            <title>Error</title>
            <link rel="stylesheet" href="style.css">
        </head>
        <body>
            <div class="success-container">
                <div class="success-card">
                    <div class="success-icon" style="color: #ff4757;">❌</div>
                    <h1 class="success-title">Error!</h1>
                    <p class="success-message">There was an error adding the member: <?= $stmt->error ?></p>
                    <a href="index.php" class="btn">Try Again</a>
                </div>
            </div>
        </body>
        </html>
        <?php
    }
    
    $stmt->close();
} else {
    echo "Invalid request method";
}

$conn->close();
?>
