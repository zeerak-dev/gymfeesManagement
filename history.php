<?php
// 🔐 Protected Page - Login required
require_once 'auth_check.php';
include 'db_connect.php';

// Get current active members
$activeQuery = "SELECT id, name, phone, fee, gender, photo, created_at, 'active' as status 
                FROM members 
                ORDER BY created_at DESC";
$activeResult = $conn->query($activeQuery);

// Get deleted members from history
$historyQuery = "SELECT original_member_id, name, phone, fee, gender, photo, created_at, deleted_at, deleted_by 
                 FROM members_history 
                 ORDER BY deleted_at DESC";
$historyResult = $conn->query($historyQuery);

// Get statistics
$totalRegistered = 0;
$currentlyActive = $activeResult->num_rows;
$totalDeleted = $historyResult->num_rows;
$totalRegistered = $currentlyActive + $totalDeleted;

$maleCount = 0;
$femaleCount = 0;

// Count gender distribution (active members)
$genderQuery = "SELECT gender, COUNT(*) as count FROM members GROUP BY gender";
$genderResult = $conn->query($genderQuery);
while ($row = $genderResult->fetch_assoc()) {
    if ($row['gender'] === 'Male') $maleCount += $row['count'];
    if ($row['gender'] === 'Female') $femaleCount += $row['count'];
}

// Count gender from history
$genderHistoryQuery = "SELECT gender, COUNT(*) as count FROM members_history GROUP BY gender";
$genderHistoryResult = $conn->query($genderHistoryQuery);
while ($row = $genderHistoryResult->fetch_assoc()) {
    if ($row['gender'] === 'Male') $maleCount += $row['count'];
    if ($row['gender'] === 'Female') $femaleCount += $row['count'];
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Member History - Gym Management</title>
    <link rel="stylesheet" href="style.css">
    <style>
        .history-header {
            background: rgba(45, 45, 45, 0.95);
            padding: 30px;
            border-radius: 15px;
            margin-bottom: 30px;
            border: 1px solid rgba(255, 255, 255, 0.1);
        }
        
        .history-title {
            font-size: 2rem;
            margin-bottom: 20px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }
        
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }
        
        .stat-box {
            background: rgba(30, 30, 30, 0.8);
            padding: 20px;
            border-radius: 12px;
            border: 1px solid rgba(255, 255, 255, 0.1);
            text-align: center;
        }
        
        .stat-number {
            font-size: 2.5rem;
            font-weight: bold;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }
        
        .stat-label {
            font-size: 0.9rem;
            color: rgba(255, 255, 255, 0.7);
            margin-top: 5px;
        }
        
        .filter-tabs {
            display: flex;
            gap: 15px;
            margin-bottom: 25px;
            flex-wrap: wrap;
        }
        
        .tab-btn {
            padding: 12px 24px;
            background: rgba(45, 45, 45, 0.9);
            border: 2px solid rgba(255, 255, 255, 0.2);
            border-radius: 10px;
            color: white;
            cursor: pointer;
            transition: all 0.3s ease;
            font-size: 1rem;
        }
        
        .tab-btn.active {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            border-color: #667eea;
            box-shadow: 0 4px 15px rgba(102, 126, 234, 0.4);
        }
        
        .tab-btn:hover {
            border-color: #667eea;
            transform: translateY(-2px);
        }
        
        .history-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }
        
        .history-card {
            background: rgba(45, 45, 45, 0.9);
            border-radius: 12px;
            padding: 20px;
            border: 1px solid rgba(255, 255, 255, 0.1);
            position: relative;
            transition: all 0.3s ease;
        }
        
        .history-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.3);
        }
        
        .history-card.deleted {
            border-color: rgba(255, 107, 107, 0.5);
            background: rgba(60, 30, 30, 0.5);
        }
        
        .history-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 4px;
            background: linear-gradient(135deg, #10ac84 0%, #0fb881 100%);
            border-radius: 12px 12px 0 0;
        }
        
        .history-card.deleted::before {
            background: linear-gradient(135deg, #ff6b6b 0%, #ff4757 100%);
        }
        
        .status-badge {
            position: absolute;
            top: 15px;
            right: 15px;
            padding: 6px 12px;
            border-radius: 20px;
            font-size: 0.75rem;
            font-weight: bold;
        }
        
        .status-badge.active {
            background: rgba(16, 172, 132, 0.2);
            color: #10ac84;
            border: 1px solid #10ac84;
        }
        
        .status-badge.deleted {
            background: rgba(255, 107, 107, 0.2);
            color: #ff6b6b;
            border: 1px solid #ff6b6b;
        }
        
        .gender-icon {
            position: absolute;
            top: 15px;
            left: 15px;
            font-size: 1.3rem;
            background: rgba(0, 0, 0, 0.5);
            width: 35px;
            height: 35px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            border: 2px solid rgba(255, 255, 255, 0.2);
        }
        
        .member-photo-small {
            width: 60px;
            height: 60px;
            border-radius: 50%;
            object-fit: cover;
            border: 3px solid #667eea;
            margin-bottom: 10px;
        }
        
        .member-avatar-small {
            width: 60px;
            height: 60px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.5rem;
            color: white;
            margin-bottom: 10px;
            font-weight: bold;
        }
        
        .history-name {
            font-size: 1.1rem;
            font-weight: bold;
            margin: 10px 0;
            color: white;
        }
        
        .history-detail {
            font-size: 0.9rem;
            color: rgba(255, 255, 255, 0.7);
            margin: 5px 0;
        }
        
        .history-detail span {
            margin-right: 5px;
        }
        
        .action-buttons {
            display: flex;
            gap: 10px;
            margin-bottom: 30px;
        }
        
        @media (max-width: 768px) {
            .history-grid {
                grid-template-columns: 1fr;
            }
            
            .stats-grid {
                grid-template-columns: repeat(2, 1fr);
            }
            
            .filter-tabs {
                flex-direction: column;
            }
            
            .tab-btn {
                width: 100%;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="history-header">
            <h1 class="history-title">📊 Member History & Statistics</h1>
            
            <!-- Statistics -->
            <div class="stats-grid">
                <div class="stat-box">
                    <div class="stat-number"><?= $totalRegistered ?></div>
                    <div class="stat-label">Total Registered</div>
                </div>
                <div class="stat-box">
                    <div class="stat-number"><?= $currentlyActive ?></div>
                    <div class="stat-label">✅ Currently Active</div>
                </div>
                <div class="stat-box">
                    <div class="stat-number"><?= $totalDeleted ?></div>
                    <div class="stat-label">❌ Deleted Members</div>
                </div>
                <div class="stat-box">
                    <div class="stat-number">👨 <?= $maleCount ?></div>
                    <div class="stat-label">Male Members</div>
                </div>
                <div class="stat-box">
                    <div class="stat-number">👩 <?= $femaleCount ?></div>
                    <div class="stat-label">Female Members</div>
                </div>
            </div>
        </div>
        
        <!-- Action Buttons -->
        <div class="action-buttons">
            <a href="view_member.php" class="btn">⬅️ Back to Dashboard</a>
            <a href="export_csv.php" class="btn btn-secondary">📥 Download CSV</a>
        </div>
        
        <!-- Filter Tabs -->
        <div class="filter-tabs">
            <button class="tab-btn active" data-filter="all">📋 All Members (<?= $totalRegistered ?>)</button>
            <button class="tab-btn" data-filter="active">✅ Active Only (<?= $currentlyActive ?>)</button>
            <button class="tab-btn" data-filter="deleted">❌ Deleted Only (<?= $totalDeleted ?>)</button>
            <button class="tab-btn" data-filter="male">👨 Male (<?= $maleCount ?>)</button>
            <button class="tab-btn" data-filter="female">👩 Female (<?= $femaleCount ?>)</button>
        </div>
        
        <!-- Active Members Section -->
        <h2 style="color: white; margin: 30px 0 20px 0; display: flex; align-items: center; gap: 10px;">
            <span style="color: #10ac84;">✅</span> Active Members (<?= $currentlyActive ?>)
        </h2>
        <div class="history-grid" id="activeMembersGrid">
            <?php 
            $activeResult->data_seek(0); // Reset pointer
            while($row = $activeResult->fetch_assoc()): 
            ?>
            <div class="history-card" data-status="active" data-gender="<?= strtolower($row['gender']) ?>">
                <div class="gender-icon"><?= $row['gender'] === 'Female' ? '👩' : '👨' ?></div>
                <span class="status-badge active">✅ Active</span>
                
                <?php if (!empty($row['photo'])): ?>
                    <img src="<?= htmlspecialchars($row['photo']) ?>" alt="<?= htmlspecialchars($row['name']) ?>" class="member-photo-small">
                <?php else: ?>
                    <div class="member-avatar-small">
                        <?= strtoupper(substr($row['name'], 0, 1)) ?>
                    </div>
                <?php endif; ?>
                
                <div class="history-name"><?= htmlspecialchars($row['name']) ?></div>
                
                <div class="history-detail">
                    <span>📞</span> <?= htmlspecialchars($row['phone']) ?>
                </div>
                <div class="history-detail">
                    <span>📅</span> Joined: <?= date('d M Y', strtotime($row['created_at'])) ?>
                </div>
                <div class="history-detail">
                    <span>💰</span> Fee: Rs <?= number_format($row['fee'], 2) ?>
                </div>
            </div>
            <?php endwhile; ?>
        </div>
        
        <!-- Deleted Members Section -->
        <?php if ($totalDeleted > 0): ?>
        <h2 style="color: white; margin: 50px 0 20px 0; display: flex; align-items: center; gap: 10px;">
            <span style="color: #ff6b6b;">❌</span> Deleted Members History (<?= $totalDeleted ?>)
        </h2>
        <div class="history-grid" id="deletedMembersGrid">
            <?php 
            $historyResult->data_seek(0); // Reset pointer
            while($row = $historyResult->fetch_assoc()): 
            ?>
            <div class="history-card deleted" data-status="deleted" data-gender="<?= strtolower($row['gender']) ?>">
                <div class="gender-icon"><?= $row['gender'] === 'Female' ? '👩' : '👨' ?></div>
                <span class="status-badge deleted">❌ Deleted</span>
                
                <?php if (!empty($row['photo'])): ?>
                    <img src="<?= htmlspecialchars($row['photo']) ?>" alt="<?= htmlspecialchars($row['name']) ?>" class="member-photo-small">
                <?php else: ?>
                    <div class="member-avatar-small">
                        <?= strtoupper(substr($row['name'], 0, 1)) ?>
                    </div>
                <?php endif; ?>
                
                <div class="history-name"><?= htmlspecialchars($row['name']) ?></div>
                
                <div class="history-detail">
                    <span>📞</span> <?= htmlspecialchars($row['phone']) ?>
                </div>
                <div class="history-detail">
                    <span>📅</span> Joined: <?= date('d M Y', strtotime($row['created_at'])) ?>
                </div>
                <div class="history-detail">
                    <span>🗑️</span> Deleted: <?= date('d M Y H:i', strtotime($row['deleted_at'])) ?>
                </div>
                <div class="history-detail">
                    <span>💰</span> Fee: Rs <?= number_format($row['fee'], 2) ?>
                </div>
            </div>
            <?php endwhile; ?>
        </div>
        <?php endif; ?>
    </div>
    
    <script>
        // Filter functionality
        const tabButtons = document.querySelectorAll('.tab-btn');
        const historyCards = document.querySelectorAll('.history-card');
        
        tabButtons.forEach(btn => {
            btn.addEventListener('click', () => {
                // Remove active class from all buttons
                tabButtons.forEach(b => b.classList.remove('active'));
                // Add active class to clicked button
                btn.classList.add('active');
                
                const filter = btn.getAttribute('data-filter');
                
                historyCards.forEach(card => {
                    const status = card.getAttribute('data-status');
                    const gender = card.getAttribute('data-gender');
                    
                    if (filter === 'all') {
                        card.style.display = '';
                    } else if (filter === 'active') {
                        card.style.display = status === 'active' ? '' : 'none';
                    } else if (filter === 'deleted') {
                        card.style.display = status === 'deleted' ? '' : 'none';
                    } else if (filter === 'male') {
                        card.style.display = gender === 'male' ? '' : 'none';
                    } else if (filter === 'female') {
                        card.style.display = gender === 'female' ? '' : 'none';
                    }
                });
            });
        });
    </script>
</body>
</html>

<?php
$conn->close();
?>
