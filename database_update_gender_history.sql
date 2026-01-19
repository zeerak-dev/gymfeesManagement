-- =====================================================
-- DATABASE UPDATE: GENDER & HISTORY TRACKING
-- =====================================================
-- Features: 
--   1. Add gender column for Male/Female filtering
--   2. Add deleted_at for tracking deletions
--   3. Create members_history table for deleted members
-- =====================================================

-- Step 1: Add gender column (default 'Male' for existing members)
ALTER TABLE members 
ADD COLUMN gender ENUM('Male', 'Female') NOT NULL DEFAULT 'Male' 
AFTER phone;

-- Step 2: Add deleted_at column for soft delete tracking
ALTER TABLE members 
ADD COLUMN deleted_at DATETIME NULL DEFAULT NULL 
AFTER photo;

-- Step 3: Create members_history table for deleted members backup
CREATE TABLE IF NOT EXISTS members_history (
    id INT AUTO_INCREMENT PRIMARY KEY,
    original_member_id INT NOT NULL,
    name VARCHAR(255) NOT NULL,
    phone VARCHAR(20) NOT NULL,
    fee DECIMAL(10,2) NOT NULL,
    gender ENUM('Male', 'Female') NOT NULL DEFAULT 'Male',
    created_at DATE NOT NULL,
    last_payment_date DATE NOT NULL,
    payment_status VARCHAR(20) NOT NULL,
    photo MEDIUMTEXT,
    deleted_at DATETIME NOT NULL,
    deleted_by VARCHAR(50) DEFAULT 'admin',
    INDEX idx_deleted_at (deleted_at),
    INDEX idx_original_member_id (original_member_id),
    INDEX idx_gender (gender)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- =====================================================
-- VERIFICATION QUERIES (Run after update)
-- =====================================================

-- Verify gender column added
-- SHOW COLUMNS FROM members LIKE 'gender';

-- Verify deleted_at column added
-- SHOW COLUMNS FROM members LIKE 'deleted_at';

-- Verify members_history table created
-- SHOW TABLES LIKE 'members_history';

-- Check structure
-- DESCRIBE members;
-- DESCRIBE members_history;

-- =====================================================
-- SUCCESS!
-- =====================================================
-- ✅ Gender column added (Male/Female)
-- ✅ Deleted_at tracking enabled
-- ✅ Members_history table created
-- ✅ All existing members set to 'Male'
-- =====================================================
