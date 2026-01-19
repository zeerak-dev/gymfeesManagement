<?php
// 🔐 Protected Page - Login required
require_once 'auth_check.php';
include 'db_connect.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = $_POST['id'];
    
    try {
        // Step 1: Get member data before deletion for history backup
        $selectStmt = $conn->prepare("SELECT id, name, phone, fee, gender, created_at, last_payment_date, payment_status, photo FROM members WHERE id = ?");
        $selectStmt->bind_param("i", $id);
        $selectStmt->execute();
        $result = $selectStmt->get_result();
        $member = $result->fetch_assoc();
        $selectStmt->close();
        
        if ($member) {
            // Step 2: Save to history table before deleting
            $historyStmt = $conn->prepare("INSERT INTO members_history (original_member_id, name, phone, fee, gender, created_at, last_payment_date, payment_status, photo, deleted_at, deleted_by) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, NOW(), 'admin')");
            $historyStmt->bind_param("issdsssss", 
                $member['id'],
                $member['name'],
                $member['phone'],
                $member['fee'],
                $member['gender'],
                $member['created_at'],
                $member['last_payment_date'],
                $member['payment_status'],
                $member['photo']
            );
            $historyStmt->execute();
            $historyStmt->close();
            
            // Step 3: Now delete from members table
            $stmt = $conn->prepare("DELETE FROM members WHERE id = ?");
            $stmt->bind_param("i", $id);
            
            if ($stmt->execute()) {
                echo json_encode(['success' => true, 'message' => '✅ Member deleted successfully (History saved)']);
            } else {
                echo json_encode(['success' => false, 'message' => 'Error deleting member']);
            }
            
            $stmt->close();
        } else {
            echo json_encode(['success' => false, 'message' => 'Member not found']);
        }
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    }
} else {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
}

$conn->close();
?>