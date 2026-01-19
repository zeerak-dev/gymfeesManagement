-- Custom Registration Date Feature
-- This allows setting custom registration date for members

-- Update created_at column to allow manual date setting
ALTER TABLE `members` 
MODIFY COLUMN `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP;

-- Update created_at to datetime for better control
ALTER TABLE `members`
MODIFY COLUMN `created_at` datetime DEFAULT CURRENT_TIMESTAMP;

-- Verify the change
DESCRIBE members;

-- Note: 
-- This change allows admin to set custom registration dates
-- for members who registered earlier but are being added now.
-- The 30-day payment cycle will calculate from the custom date.
