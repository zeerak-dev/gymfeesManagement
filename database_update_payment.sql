-- 💰 Payment Tracking System Database Update
-- Run this SQL in phpMyAdmin

-- Add new columns to members table
ALTER TABLE members 
ADD COLUMN last_payment_date DATE DEFAULT NULL AFTER created_at,
ADD COLUMN payment_status ENUM('paid', 'unpaid') DEFAULT 'paid' AFTER last_payment_date;

-- Set initial payment date as created_at for existing members
UPDATE members 
SET last_payment_date = DATE(created_at)
WHERE last_payment_date IS NULL;

-- Check the updated table structure
DESCRIBE members;

-- View updated data
SELECT id, name, created_at, last_payment_date, payment_status FROM members;
