-- Gym Fees Management Database Setup
-- Run these commands in your hosting control panel's MySQL/phpMyAdmin

-- Create Database
CREATE DATABASE gym_db;
USE gym_db;

-- Create Members Table
CREATE TABLE members (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(150) NOT NULL UNIQUE,
    fee DECIMAL(10,2) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Insert Sample Data (Optional)
INSERT INTO members (name, email, fee) VALUES 
('Ahmed Ali', 'ahmed@email.com', 2000.00),
('Sara Khan', 'sara@email.com', 1500.00),
('Hassan Sheikh', 'hassan@email.com', 2500.00);

-- Check if table created successfully
SELECT * FROM members;