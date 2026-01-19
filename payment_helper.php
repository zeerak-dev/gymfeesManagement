<?php
// 💰 Payment Helper Functions
// Include this file where payment checks are needed

/**
 * Check if member's payment is due (30+ days)
 * @param string $lastPaymentDate - Last payment date (YYYY-MM-DD)
 * @return array - ['is_overdue' => bool, 'days_overdue' => int, 'next_due_date' => string]
 */
function checkPaymentStatus($lastPaymentDate) {
    if (empty($lastPaymentDate)) {
        return [
            'is_overdue' => false,
            'days_overdue' => 0,
            'next_due_date' => date('Y-m-d'),
            'status' => 'paid'
        ];
    }
    
    $lastPayment = new DateTime($lastPaymentDate);
    $today = new DateTime();
    $nextDue = clone $lastPayment;
    $nextDue->modify('+30 days');
    
    $daysDiff = $today->diff($lastPayment)->days;
    $daysOverdue = max(0, $daysDiff - 30);
    $isOverdue = $daysDiff >= 30;
    
    return [
        'is_overdue' => $isOverdue,
        'days_overdue' => $daysOverdue,
        'next_due_date' => $nextDue->format('Y-m-d'),
        'next_due_formatted' => $nextDue->format('d M Y'),
        'days_remaining' => max(0, 30 - $daysDiff),
        'status' => $isOverdue ? 'unpaid' : 'paid'
    ];
}

/**
 * Get status badge HTML
 * @param string $lastPaymentDate
 * @return string - HTML badge
 */
function getPaymentBadge($lastPaymentDate) {
    $status = checkPaymentStatus($lastPaymentDate);
    
    if ($status['is_overdue']) {
        $overdueText = $status['days_overdue'] > 0 
            ? " - {$status['days_overdue']} days overdue!" 
            : " - Due today!";
        
        return '<span class="payment-badge unpaid">🔴 UNPAID' . $overdueText . '</span>';
    } else {
        $remainingText = $status['days_remaining'] > 0 
            ? " - {$status['days_remaining']} days left" 
            : "";
        
        return '<span class="payment-badge paid">✅ PAID' . $remainingText . '</span>';
    }
}

/**
 * Mark member as paid (updates payment date to today)
 * @param mysqli $conn - Database connection
 * @param int $memberId - Member ID
 * @return bool - Success or failure
 */
function markAsPaid($conn, $memberId) {
    $today = date('Y-m-d');
    $stmt = $conn->prepare("UPDATE members SET last_payment_date = ?, payment_status = 'paid' WHERE id = ?");
    $stmt->bind_param("si", $today, $memberId);
    $result = $stmt->execute();
    $stmt->close();
    return $result;
}

/**
 * Get count of unpaid members
 * @param mysqli $conn - Database connection
 * @return int - Count of unpaid members
 */
function getUnpaidCount($conn) {
    $query = "SELECT COUNT(*) as count FROM members 
              WHERE DATEDIFF(CURDATE(), last_payment_date) >= 30";
    $result = $conn->query($query);
    $row = $result->fetch_assoc();
    return (int)$row['count'];
}

/**
 * Get list of unpaid members
 * @param mysqli $conn - Database connection
 * @return array - List of unpaid members
 */
function getUnpaidMembers($conn) {
    $query = "SELECT id, name, phone, fee, last_payment_date, 
              DATEDIFF(CURDATE(), last_payment_date) as days_since_payment,
              (DATEDIFF(CURDATE(), last_payment_date) - 30) as days_overdue
              FROM members 
              WHERE DATEDIFF(CURDATE(), last_payment_date) >= 30
              ORDER BY days_overdue DESC";
    
    $result = $conn->query($query);
    $unpaidMembers = [];
    
    while ($row = $result->fetch_assoc()) {
        $unpaidMembers[] = $row;
    }
    
    return $unpaidMembers;
}
?>
