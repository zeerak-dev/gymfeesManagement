-- ============================================
-- Photo Feature Database Update
-- Adds photo column to members table
-- Run this in phpMyAdmin SQL tab
-- ============================================

-- Add photo column (stores Base64 encoded images)
ALTER TABLE members 
ADD COLUMN photo MEDIUMTEXT DEFAULT NULL 
COMMENT 'Base64 encoded member photo from webcam';

-- Verify column was added
DESCRIBE members;

-- Optional: Show sample data structure
SELECT id, name, phone, 
    CASE 
        WHEN photo IS NULL THEN 'No Photo'
        WHEN LENGTH(photo) > 0 THEN CONCAT('Photo: ', LENGTH(photo), ' bytes')
    END as photo_status
FROM members 
LIMIT 5;

-- ============================================
-- NOTES:
-- ============================================
-- 1. MEDIUMTEXT can store up to 16MB
-- 2. Actual photos will be ~30-50KB after compression
-- 3. NULL means no photo (fallback to letter avatar)
-- 4. No indexes needed on this column (BLOB/TEXT types)
-- ============================================

-- Verification Query (Run after adding members with photos)
-- SELECT COUNT(*) as members_with_photos FROM members WHERE photo IS NOT NULL;
-- SELECT COUNT(*) as members_without_photos FROM members WHERE photo IS NULL;
