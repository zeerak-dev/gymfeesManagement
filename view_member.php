<?php
// 🔐 Protected Page - Login required
require_once 'auth_check.php';
include 'db_connect.php';
require_once 'payment_helper.php';

// Get unpaid count for notification
$unpaidCount = getUnpaidCount($conn);

// Get search parameter
$search = isset($_GET['search']) ? $_GET['search'] : '';

// Filter by payment status (removed - now handled by JavaScript)
// Filter by gender (removed - now handled by JavaScript)

// Build query with search only
$baseQuery = "SELECT *, DATEDIFF(CURDATE(), last_payment_date) as days_since_payment FROM members";
$whereConditions = [];
$params = [];
$types = "";

// Add search condition
if ($search) {
    $whereConditions[] = "(name LIKE ? OR phone LIKE ?)";
    $searchParam = "%$search%";
    $params[] = $searchParam;
    $params[] = $searchParam;
    $types .= "ss";
}

// Build final query (removed status filter - now handled by JavaScript)
if (!empty($whereConditions)) {
    $baseQuery .= " WHERE " . implode(" AND ", $whereConditions);
}
$baseQuery .= " ORDER BY days_since_payment DESC, id DESC";

// Execute query
if (!empty($params)) {
    $stmt = $conn->prepare($baseQuery);
    if (!empty($types)) {
        $stmt->bind_param($types, ...$params);
    }
    $stmt->execute();
    $result = $stmt->get_result();
} else {
    $result = $conn->query($baseQuery);
}

// Get statistics
$stats = $conn->query("SELECT COUNT(*) as total_members, SUM(fee) as total_revenue, AVG(fee) as avg_fee FROM members");
$statsData = $stats->fetch_assoc();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gym Members - Gym Fees Management</title>
    <link rel="stylesheet" href="style.css">
    <style>
        /* Dashboard Stats Cards */
        .dashboard-stats {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }
        
        .stat-card {
            background: rgba(45, 45, 45, 0.9);
            padding: 20px;
            border-radius: 10px;
            text-align: center;
            border: 1px solid rgba(255, 255, 255, 0.1);
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.3);
        }
        
        .stat-number {
            font-size: 2rem;
            font-weight: bold;
            color: #ff6b6b;
            margin-bottom: 5px;
        }
        
        .stat-label {
            color: rgba(255, 255, 255, 0.8);
            font-size: 0.9rem;
        }
        
        /* Search Bar */
        .search-container {
            margin-bottom: 30px;
            text-align: center;
        }
        
        .search-box {
            width: 100%;
            max-width: 400px;
            padding: 15px 20px;
            border: 2px solid rgba(255, 255, 255, 0.2);
            border-radius: 25px;
            background: rgba(60, 60, 60, 0.8);
            color: #ffffff;
            font-size: 1rem;
            text-align: center;
        }
        
        .search-box:focus {
            outline: none;
            border-color: #ff6b6b;
            box-shadow: 0 0 0 3px rgba(255, 107, 107, 0.2);
        }
        
        /* Action Buttons */
        .action-links {
            display: flex;
            justify-content: center;
            align-items: center;
            flex-wrap: wrap;
            gap: 16px;
            margin-bottom: 32px;
        }

        .action-links .btn {
            min-width: 180px;
        }
        
        .action-links .btn-info {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-width: 180px;
        }
        
        .action-links .btn-info:hover {
            background: linear-gradient(135deg, #5568d3 0%, #6a3f8c 100%);
            transform: translateY(-2px);
        }

        .action-links .btn-danger {
            min-width: 200px;
        }
        
        /* Member Cards Grid */
        .members-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }
        
        .member-card {
            background: rgba(45, 45, 45, 0.9);
            border-radius: 15px;
            padding: 25px;
            border: 1px solid rgba(255, 255, 255, 0.1);
            box-shadow: 0 8px 25px rgba(0, 0, 0, 0.3);
            transition: all 0.3s ease;
            position: relative;
            overflow: hidden;
        }
        
        /* Gender Badge */
        .gender-badge {
            position: absolute;
            top: 15px;
            right: 15px;
            font-size: 1.5rem;
            background: rgba(0, 0, 0, 0.5);
            width: 40px;
            height: 40px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            border: 2px solid rgba(255, 255, 255, 0.2);
            z-index: 10;
        }
        
        .member-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 15px 35px rgba(255, 107, 107, 0.2);
            border-color: rgba(255, 107, 107, 0.3);
        }
        
        .member-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 4px;
            background: linear-gradient(135deg, #ff6b6b, #ff4757);
        }
        
        .member-avatar {
            width: 60px;
            height: 60px;
            background: linear-gradient(135deg, #ff6b6b, #ff4757);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.5rem;
            color: white;
            margin-bottom: 15px;
            font-weight: bold;
        }
        
        /* Member Photo (Actual Camera Photo) */
        .member-photo {
            width: 80px;
            height: 80px;
            border-radius: 50%;
            object-fit: cover;
            border: 3px solid #ff6b6b;
            box-shadow: 0 5px 15px rgba(255, 107, 107, 0.3);
            margin-bottom: 15px;
            transition: transform 0.3s ease;
        }
        
        .member-photo:hover {
            transform: scale(1.1);
            box-shadow: 0 8px 20px rgba(255, 107, 107, 0.5);
        }
        
        .member-name {
            font-size: 1.3rem;
            font-weight: 600;
            color: #ffffff;
            margin-bottom: 10px;
        }
        
        .member-details {
            color: rgba(255, 255, 255, 0.9);
            margin-bottom: 15px;
        }
        
        .member-detail {
            display: flex;
            align-items: center;
            margin-bottom: 8px;
            color: rgba(255, 255, 255, 0.95);
            font-size: 0.95rem;
        }
        
        .member-detail span {
            margin-right: 10px;
            font-size: 1.1rem;
        }
        
        .member-fee {
            font-size: 1.2rem;
            font-weight: bold;
            color: #10ac84;
            text-align: center;
            padding: 10px;
            background: rgba(16, 172, 132, 0.1);
            border-radius: 8px;
            margin-bottom: 15px;
        }
        
        .member-actions {
            display: flex;
            gap: 10px;
        }
        
        .action-btn {
            flex: 1;
            padding: 8px 12px;
            border: none;
            border-radius: 6px;
            font-size: 0.9rem;
            cursor: pointer;
            transition: all 0.3s ease;
            text-decoration: none;
            text-align: center;
            display: inline-block;
        }
        
        .edit-btn {
            background: linear-gradient(135deg, #3742fa, #2f3542);
            color: white;
        }
        
        .edit-btn:hover {
            background: linear-gradient(135deg, #2f3542, #3742fa);
        }
        
        .delete-btn {
            background: linear-gradient(135deg, #ff4757, #ff3742);
            color: white;
        }
        
        .delete-btn:hover {
            background: linear-gradient(135deg, #ff3742, #ff2f2f);
        }
        
        /* Payment Status Styles */
        .payment-badge {
            display: inline-block;
            padding: 8px 16px;
            border-radius: 20px;
            font-size: 0.85rem;
            font-weight: 600;
            margin-bottom: 10px;
        }
        
        .payment-badge.paid {
            background: rgba(16, 172, 132, 0.2);
            color: #10ac84;
            border: 1px solid rgba(16, 172, 132, 0.3);
        }
        
        .payment-badge.unpaid {
            background: rgba(255, 71, 87, 0.2);
            color: #ff4757;
            border: 1px solid rgba(255, 71, 87, 0.3);
            animation: pulse-red 2s ease-in-out infinite;
        }
        
        @keyframes pulse-red {
            0%, 100% { opacity: 1; }
            50% { opacity: 0.7; }
        }
        
        .member-card.unpaid {
            border: 2px solid rgba(255, 71, 87, 0.5);
            background: linear-gradient(160deg, rgba(255, 71, 87, 0.1), rgba(108, 92, 231, 0.08));
        }
        
        .pay-btn {
            background: linear-gradient(135deg, #10ac84, #00d2d3);
            color: white;
        }
        
        .pay-btn:hover {
            background: linear-gradient(135deg, #00d2d3, #10ac84);
        }
        
        /* Notification Bar */
        .notification-bar {
            background: linear-gradient(120deg, rgba(255, 71, 87, 0.95), rgba(231, 76, 60, 0.85));
            padding: 15px 20px;
            border-radius: 10px;
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            box-shadow: 0 5px 15px rgba(255, 71, 87, 0.3);
            animation: slideDown 0.5s ease-out;
        }
        
        @keyframes slideDown {
            from { transform: translateY(-20px); opacity: 0; }
            to { transform: translateY(0); opacity: 1; }
        }
        
        .notification-bar .message {
            display: flex;
            align-items: center;
            gap: 10px;
            font-weight: 600;
        }
        
        .notification-bar .icon {
            font-size: 1.5rem;
        }
        
        .filter-buttons {
            display: flex;
            gap: 10px;
            margin-bottom: 20px;
            flex-wrap: wrap;
        }
        
        .filter-btn {
            padding: 10px 20px;
            border-radius: 20px;
            border: 2px solid rgba(255, 255, 255, 0.2);
            background: rgba(255, 255, 255, 0.05);
            color: #fff;
            cursor: pointer;
            transition: all 0.3s ease;
            text-decoration: none;
            display: inline-block;
        }
        
        .filter-btn:hover, .filter-btn.active {
            background: rgba(255, 107, 107, 0.3);
            border-color: #ff6b6b;
        }
        
        .empty-state {
            text-align: center;
            padding: 60px 20px;
            color: rgba(255, 255, 255, 0.6);
            grid-column: 1 / -1;
        }
        
        .empty-state h3 {
            font-size: 1.5rem;
            margin-bottom: 10px;
            color: rgba(255, 255, 255, 0.8);
        }
        
        @media (max-width: 768px) {
            .members-grid {
                grid-template-columns: 1fr;
            }
            
            .dashboard-stats {
                grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
            }
            
            /* Mobile: Phone number ko white aur clear dikhayen */
            .member-detail {
                color: rgba(255, 255, 255, 1) !important;
                font-size: 1rem;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>🏋️ Gym Members</h1>
            <p>Complete member management dashboard</p>
        </div>
        
        <div class="content">
            <!-- Unpaid Members Notification -->
            <?php if ($unpaidCount > 0): ?>
                <div class="notification-bar">
                    <div class="message">
                        <span class="icon">⚠️</span>
                        <span><strong><?= $unpaidCount ?></strong> member<?= $unpaidCount > 1 ? 's' : '' ?> ha<?= $unpaidCount > 1 ? 've' : 's' ?> pending fee payment!</span>
                    </div>
                    <a href="?status=unpaid" class="btn" style="background: rgba(255,255,255,0.2);">View Unpaid</a>
                </div>
            <?php endif; ?>
            
            <!-- Filter Buttons -->
            <div class="filter-buttons">
                <a href="javascript:void(0)" class="filter-btn active" data-filter="all" id="allFilter">
                    📋 All Members
                </a>
                <a href="javascript:void(0)" class="filter-btn" data-filter="paid" id="paidFilter">
                    ✅ Paid (<span id="paidCount"><?= ($statsData['total_members'] ?? 0) - $unpaidCount ?></span>)
                </a>
                <a href="javascript:void(0)" class="filter-btn" data-filter="unpaid" id="unpaidFilter">
                    🔴 Unpaid (<span id="unpaidCount"><?= $unpaidCount ?></span>)
                </a>
                <a href="javascript:void(0)" class="filter-btn" data-filter="male" id="maleFilter">
                    👨 Men (<span id="maleCount">0</span>)
                </a>
                <a href="javascript:void(0)" class="filter-btn" data-filter="female" id="femaleFilter">
                    👩 Women (<span id="femaleCount">0</span>)
                </a>
            </div>
            
            <!-- Dashboard Stats -->
            <div class="dashboard-stats">
                <div class="stat-card">
                    <div class="stat-number"><?= $statsData['total_members'] ?? 0 ?></div>
                    <div class="stat-label">Total Members</div>
                </div>
                <div class="stat-card">
                    <div class="stat-number">Rs <?= number_format($statsData['total_revenue'] ?? 0) ?></div>
                    <div class="stat-label">Total Revenue</div>
                </div>
                <div class="stat-card">
                    <div class="stat-number">Rs <?= number_format($statsData['avg_fee'] ?? 0) ?></div>
                    <div class="stat-label">Average Fee</div>
                </div>
            </div>
            
            <!-- Search Bar -->
            <div class="search-container">
                <input type="text" id="searchBox" class="search-box" placeholder="🔍 Search members by name or phone..." value="<?= htmlspecialchars($search) ?>">
            </div>
            
            <!-- Action Buttons -->
            <div class="action-links">
                <a href="history.php" class="btn btn-info">
                    📊 View History
                </a>
                <a href="export_csv.php" class="btn btn-secondary">
                    � Download CSV Data
                </a>
                <a href="index.php" class="btn">
                    ➕ Add New Member
                </a>
                <button type="button" class="btn btn-danger" id="resetMembers">
                    🧹 Clear All Members
                </button>
                <a href="logout.php" class="btn btn-ghost" style="margin-left: auto;">
                    🚪 Logout
                </a>
            </div>
            
            <!-- Members Grid -->
            <div class="members-grid">
                <?php if ($result && $result->num_rows > 0): ?>
                    <?php while($row = $result->fetch_assoc()): 
                        $paymentStatus = checkPaymentStatus($row['last_payment_date']);
                        $cardClass = $paymentStatus['is_overdue'] ? 'member-card unpaid' : 'member-card';
                    ?>
                    <div class="<?= $cardClass ?>" data-gender="<?= strtolower($row['gender']) ?>" data-payment="<?= $paymentStatus['is_overdue'] ? 'unpaid' : 'paid' ?>">
                        <!-- Gender Icon Badge -->
                        <div class="gender-badge">
                            <?= $row['gender'] === 'Female' ? '👩' : '👨' ?>
                        </div>
                        
                        <!-- Member Photo or Avatar -->
                        <?php if (!empty($row['photo'])): ?>
                            <img src="<?= htmlspecialchars($row['photo']) ?>" alt="<?= htmlspecialchars($row['name']) ?>" class="member-photo">
                        <?php else: ?>
                            <div class="member-avatar">
                                <?= strtoupper(substr($row['name'], 0, 1)) ?>
                            </div>
                        <?php endif; ?>
                        
                        <div class="member-name"><?= htmlspecialchars($row['name']) ?></div>
                        
                        <!-- Payment Status Badge -->
                        <?= getPaymentBadge($row['last_payment_date']) ?>
                        
                        <div class="member-details">
                            <div class="member-detail">
                                <span>📞</span> <?= htmlspecialchars($row['phone']) ?>
                            </div>
                            <div class="member-detail">
                                <span>📅</span> Joined: <?= date('d M Y', strtotime($row['created_at'])) ?>
                            </div>
                            <div class="member-detail">
                                <span>💰</span> <?= $paymentStatus['is_overdue'] ? 'Last Paid' : 'Next Due' ?>: <?= $paymentStatus['next_due_formatted'] ?>
                            </div>
                        </div>
                        <div class="member-fee">
                            Monthly Fee: Rs <?= number_format($row['fee'], 2) ?>
                        </div>
                        <div class="member-actions">
                            <?php if ($paymentStatus['is_overdue']): ?>
                                <button class="action-btn pay-btn" data-id="<?= $row['id'] ?>" data-name="<?= htmlspecialchars($row['name'], ENT_QUOTES) ?>">💰 Mark Paid</button>
                            <?php endif; ?>
                            <a href="edit_member.php?id=<?= $row['id'] ?>" class="action-btn edit-btn">✏️ Edit</a>
                            <button class="action-btn delete-btn" data-id="<?= $row['id'] ?>" data-name="<?= htmlspecialchars($row['name'], ENT_QUOTES) ?>">🗑️ Delete</button>
                        </div>
                    </div>
                    <?php endwhile; ?>
                <?php else: ?>
                    <div class="empty-state">
                        <h3>😔 No Members Found</h3>
                        <p>Add your first member to get started!</p>
                        <a href="index.php" class="btn" style="margin-top: 20px;">➕ Add First Member</a>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
    
    <script>
        // Real-time search functionality
        document.getElementById('searchBox').addEventListener('input', function() {
            const searchTerm = this.value;
            
            clearTimeout(window.searchTimeout);
            window.searchTimeout = setTimeout(function() {
                if (searchTerm.length === 0) {
                    window.location.href = 'view_member.php';
                } else if (searchTerm.length >= 2) {
                    window.location.href = 'view_member.php?search=' + encodeURIComponent(searchTerm);
                }
            }, 500);
        });
        
        const resetButton = document.getElementById('resetMembers');
        if (resetButton) {
            resetButton.addEventListener('click', () => {
                // First confirmation
                if (!confirm('⚠️ WARNING: This will delete ALL members permanently!\n\nAre you absolutely sure?')) {
                    return;
                }

                // Ask for PIN
                const pin = prompt('🔐 Enter Security PIN to continue:\n\n(Contact admin if you don\'t know the PIN)');
                
                // If user cancelled
                if (pin === null) {
                    return;
                }
                
                // If PIN is empty
                if (!pin || pin.trim() === '') {
                    alert('❌ PIN is required to clear all members!');
                    return;
                }

                resetButton.disabled = true;
                resetButton.textContent = '⏳ Verifying PIN...';

                fetch('clear_all.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/x-www-form-urlencoded'
                    },
                    body: 'pin=' + encodeURIComponent(pin)
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        alert('✅ ' + data.message + '\n\nAll members have been removed.');
                        location.reload();
                    } else {
                        alert('❌ ' + data.message);
                    }
                })
                .catch(() => {
                    alert('❌ Error clearing members. Please try again.');
                })
                .finally(() => {
                    resetButton.disabled = false;
                    resetButton.textContent = '🧹 Clear All Members';
                });
            });
        }
 
        // Delete member function with event delegation
        document.addEventListener('click', function(e) {
            if (e.target && e.target.classList.contains('delete-btn')) {
                const id = e.target.getAttribute('data-id');
                const name = e.target.getAttribute('data-name');
                
                if (confirm('Are you sure you want to delete member "' + name + '"?')) {
                    console.log('Deleting member with ID:', id);
                    
                    fetch('delete_member.php', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/x-www-form-urlencoded',
                        },
                        body: 'id=' + id
                    })
                    .then(response => {
                        console.log('Response status:', response.status);
                        return response.json();
                    })
                    .then(data => {
                        console.log('Response data:', data);
                        if (data.success) {
                            alert('Member deleted successfully!');
                            location.reload();
                        } else {
                            alert('Error deleting member: ' + data.message);
                        }
                    })
                    .catch(error => {
                        console.error('Error:', error);
                        alert('Error deleting member. Please try again.');
                    });
                }
            }
        });
        
        // Mark as Paid functionality
        document.addEventListener('click', function(e) {
            if (e.target && e.target.classList.contains('pay-btn')) {
                const id = e.target.getAttribute('data-id');
                const name = e.target.getAttribute('data-name');
                
                if (confirm('Mark "' + name + '" as PAID for this month?')) {
                    const btn = e.target;
                    btn.disabled = true;
                    btn.textContent = '⏳ Processing...';
                    
                    fetch('mark_paid.php', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/x-www-form-urlencoded',
                        },
                        body: 'id=' + id
                    })
                    .then(response => response.json())
                    .then(data => {
                        if (data.success) {
                            alert('✅ ' + data.message);
                            location.reload();
                        } else {
                            alert('❌ Error: ' + data.message);
                            btn.disabled = false;
                            btn.textContent = '💰 Mark Paid';
                        }
                    })
                    .catch(error => {
                        console.error('Error:', error);
                        alert('Error updating payment status');
                        btn.disabled = false;
                        btn.textContent = '💰 Mark Paid';
                    });
                }
            }
        });
        
        // Browser Notification Support
        function requestNotificationPermission() {
            if ('Notification' in window && Notification.permission === 'default') {
                Notification.requestPermission();
            }
        }
        
        function showNotification(title, body) {
            if ('Notification' in window && Notification.permission === 'granted') {
                new Notification(title, {
                    body: body,
                    icon: '💰',
                    badge: '⚠️',
                    tag: 'gym-payment',
                    requireInteraction: true
                });
            }
        }
        
        // Check for unpaid members and show notification
        const unpaidCount = <?= $unpaidCount ?>;
        if (unpaidCount > 0) {
            requestNotificationPermission();
            
            // Show notification if permission granted
            if ('Notification' in window && Notification.permission === 'granted') {
                showNotification(
                    '⚠️ Gym Payment Alert',
                    unpaidCount + ' member' + (unpaidCount > 1 ? 's have' : ' has') + ' pending fee payment!'
                );
            }
        }
        
        // Gender filtering functionality
        console.log('🔧 Filter system initializing...');
        
        let currentGenderFilter = 'all';
        let currentPaymentFilter = 'all';
        const allFilter = document.getElementById('allFilter');
        const paidFilter = document.getElementById('paidFilter');
        const unpaidFilter = document.getElementById('unpaidFilter');
        const maleFilter = document.getElementById('maleFilter');
        const femaleFilter = document.getElementById('femaleFilter');
        const allMembersCard = document.querySelectorAll('.member-card');
        
        console.log('✅ Found buttons:', {
            allFilter: allFilter ? 'Yes' : 'No',
            paidFilter: paidFilter ? 'Yes' : 'No',
            unpaidFilter: unpaidFilter ? 'Yes' : 'No',
            maleFilter: maleFilter ? 'Yes' : 'No',
            femaleFilter: femaleFilter ? 'Yes' : 'No'
        });
        console.log('✅ Found member cards:', allMembersCard.length);
        
        // Count members by gender and payment status
        function updateCounts() {
            let maleCount = 0;
            let femaleCount = 0;
            let paidCount = 0;
            let unpaidCountCalc = 0;
            
            allMembersCard.forEach(card => {
                const gender = card.getAttribute('data-gender');
                const payment = card.getAttribute('data-payment');
                
                if (gender === 'male') maleCount++;
                if (gender === 'female') femaleCount++;
                if (payment === 'paid') paidCount++;
                if (payment === 'unpaid') unpaidCountCalc++;
            });
            
            document.getElementById('maleCount').textContent = maleCount;
            document.getElementById('femaleCount').textContent = femaleCount;
            document.getElementById('paidCount').textContent = paidCount;
            document.getElementById('unpaidCount').textContent = unpaidCountCalc;
        }
        
        // Apply combined filters (gender + payment status)
        function applyFilters() {
            allMembersCard.forEach(card => {
                const gender = card.getAttribute('data-gender');
                const payment = card.getAttribute('data-payment');
                
                let showCard = true;
                
                // Apply gender filter
                if (currentGenderFilter === 'male' && gender !== 'male') {
                    showCard = false;
                } else if (currentGenderFilter === 'female' && gender !== 'female') {
                    showCard = false;
                }
                
                // Apply payment filter
                if (currentPaymentFilter === 'paid' && payment !== 'paid') {
                    showCard = false;
                } else if (currentPaymentFilter === 'unpaid' && payment !== 'unpaid') {
                    showCard = false;
                }
                
                // Show or hide card
                card.style.display = showCard ? '' : 'none';
            });
        }
        
        // Set active button
        function setActiveButton(button) {
            document.querySelectorAll('.filter-btn').forEach(btn => {
                btn.classList.remove('active');
            });
            if (button) {
                button.classList.add('active');
            }
        }
        
        // All Members filter
        allFilter.addEventListener('click', (e) => {
            console.log('🔵 All Members clicked');
            e.preventDefault();
            currentGenderFilter = 'all';
            currentPaymentFilter = 'all';
            setActiveButton(allFilter);
            applyFilters();
        });
        
        // Paid filter
        paidFilter.addEventListener('click', (e) => {
            console.log('✅ Paid clicked');
            e.preventDefault();
            currentPaymentFilter = 'paid';
            currentGenderFilter = 'all'; // Reset gender filter
            setActiveButton(paidFilter);
            applyFilters();
        });
        
        // Unpaid filter
        unpaidFilter.addEventListener('click', (e) => {
            console.log('🔴 Unpaid clicked');
            e.preventDefault();
            currentPaymentFilter = 'unpaid';
            currentGenderFilter = 'all'; // Reset gender filter
            setActiveButton(unpaidFilter);
            applyFilters();
        });
        
        // Male filter
        maleFilter.addEventListener('click', (e) => {
            console.log('👨 Men clicked');
            e.preventDefault();
            currentGenderFilter = 'male';
            currentPaymentFilter = 'all'; // Reset payment filter
            setActiveButton(maleFilter);
            applyFilters();
        });
        
        // Female filter
        femaleFilter.addEventListener('click', (e) => {
            console.log('👩 Women clicked');
            e.preventDefault();
            currentGenderFilter = 'female';
            currentPaymentFilter = 'all'; // Reset payment filter
            setActiveButton(femaleFilter);
            applyFilters();
        });
        
        // Count members by gender
        function updateGenderCounts() {
            // Already handled in updateCounts() function above
        }
        
        // Apply gender filter (old function - now replaced by applyFilters)
        function applyGenderFilter(gender) {
            // This function is no longer used
        }
        
        // Gender filter click handlers (old - now replaced above)
        // maleFilter and femaleFilter click handlers already defined above
        
        // Initialize counts on page load
        console.log('🎯 Initializing counts...');
        updateCounts();
        console.log('✅ Filter system ready!');
        
        // Auto-check every 5 minutes for new unpaid members
        setInterval(function() {
            fetch('view_member.php')
                .then(response => response.text())
                .then(html => {
                    // Simple check - count unpaid badges in response
                    const tempDiv = document.createElement('div');
                    tempDiv.innerHTML = html;
                    const newUnpaidCount = tempDiv.querySelectorAll('.payment-badge.unpaid').length;
                    
                    if (newUnpaidCount > unpaidCount) {
                        showNotification(
                            '⚠️ Payment Update',
                            newUnpaidCount + ' members need to pay fees!'
                        );
                    }
                })
                .catch(error => console.log('Check failed:', error));
        }, 300000); // 5 minutes
    </script>
</body>
</html>
