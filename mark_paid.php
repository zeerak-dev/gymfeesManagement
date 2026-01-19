<?php
// 💰 Mark Member as Paid API
require_once 'auth_check.php';
require_once 'db_connect.php';
require_once 'payment_helper.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
    exit;
}

$memberId = $_POST['id'] ?? 0;

if (!$memberId) {
    echo json_encode(['success' => false, 'message' => 'Member ID required']);
    exit;
}

try {
    if (markAsPaid($conn, $memberId)) {
        echo json_encode([
            'success' => true, 
            'message' => 'Payment marked as received! Next due date: ' . date('d M Y', strtotime('+30 days'))
        ]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Failed to update payment status']);
    }
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}

$conn->close();
?>
