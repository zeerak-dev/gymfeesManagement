<?php
include 'db_connect.php';

// Set headers for CSV download
header('Content-Type: text/csv');
header('Content-Disposition: attachment; filename="gym_members_' . date('Y-m-d') . '.csv"');

// Create file pointer
$output = fopen('php://output', 'w');

// Add CSV headers
fputcsv($output, array('ID', 'Name', 'Phone Number', 'Monthly Fee (Rs)', 'Joined Date'));

// Get all members from database
$result = $conn->query("SELECT * FROM members ORDER BY id DESC");

// Add data rows
while($row = $result->fetch_assoc()) {
    fputcsv($output, array(
        $row['id'],
        $row['name'], 
        $row['phone'],
        $row['fee'],
        $row['created_at']
    ));
}

// Close file pointer
fclose($output);
$conn->close();
exit();
?>