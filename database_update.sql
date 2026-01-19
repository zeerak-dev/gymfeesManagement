-- Database Update SQL Commands
-- Run these in phpMyAdmin to update the existing table

-- Option 1: Add new phone column and remove email (Recommended)
ALTER TABLE members ADD COLUMN phone VARCHAR(15) NOT NULL AFTER name;
ALTER TABLE members DROP COLUMN email;

-- Option 2: If you want to rename existing email column to phone
-- ALTER TABLE members CHANGE email phone VARCHAR(15) NOT NULL;

-- Verify the table structure
DESCRIBE members;