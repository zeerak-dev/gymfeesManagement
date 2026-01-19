<?php
// 🔐 Protected Page - Login required
require_once 'auth_check.php';
include 'db_connect.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode([
        'success' => false,
        'message' => 'Method not allowed'
    ]);
    exit;
}

// Get PIN from request
$pin = $_POST['pin'] ?? '';

// Verify PIN (Change this to your desired PIN)
define('CLEAR_ALL_PIN', '1234'); // ⚠️ CHANGE THIS PIN!

if ($pin !== CLEAR_ALL_PIN) {
    http_response_code(403);
    echo json_encode([
        'success' => false,
        'message' => '❌ Incorrect PIN! Access denied.'
    ]);
    exit;
}

try {
    // Step 1: Backup all members to history table before clearing
    $backupQuery = "INSERT INTO members_history (original_member_id, name, phone, fee, gender, created_at, last_payment_date, payment_status, photo, deleted_at, deleted_by) 
                    SELECT id, name, phone, fee, gender, created_at, last_payment_date, payment_status, photo, NOW(), 'admin_clear_all' 
                    FROM members";
    
    if (!$conn->query($backupQuery)) {
        throw new Exception('Failed to backup members: ' . $conn->error);
    }
    
    // Step 2: Now clear all members
    if (!$conn->query('TRUNCATE TABLE members')) {
        throw new Exception($conn->error);
    }

    echo json_encode([
        'success' => true,
        'message' => '✅ All members cleared successfully (History saved).'
    ]);
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Failed to clear members: ' . $e->getMessage()
    ]);
}
?>
