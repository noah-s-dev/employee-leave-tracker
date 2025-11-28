-- Employee Leave Tracker Database Setup
-- Run this script to create the database and tables

CREATE DATABASE IF NOT EXISTS employee_leave_tracker;
USE employee_leave_tracker;

-- Create users table
CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) UNIQUE NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    first_name VARCHAR(50) NOT NULL,
    last_name VARCHAR(50) NOT NULL,
    role ENUM('employee', 'manager') DEFAULT 'employee',
    department VARCHAR(100),
    phone VARCHAR(20),
    hire_date DATE,
    is_active BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- Create leave_types table
CREATE TABLE leave_types (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(50) NOT NULL,
    description TEXT,
    max_days_per_year INT DEFAULT 30,
    is_active BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Create leave_requests table
CREATE TABLE leave_requests (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    leave_type_id INT NOT NULL,
    start_date DATE NOT NULL,
    end_date DATE NOT NULL,
    total_days INT NOT NULL,
    reason TEXT NOT NULL,
    status ENUM('pending', 'approved', 'rejected') DEFAULT 'pending',
    manager_id INT,
    manager_comments TEXT,
    applied_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    reviewed_at TIMESTAMP NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (leave_type_id) REFERENCES leave_types(id),
    FOREIGN KEY (manager_id) REFERENCES users(id)
);

-- Create leave_balance table to track remaining leave days
CREATE TABLE leave_balance (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    leave_type_id INT NOT NULL,
    year YEAR NOT NULL,
    allocated_days INT DEFAULT 0,
    used_days INT DEFAULT 0,
    remaining_days INT DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (leave_type_id) REFERENCES leave_types(id),
    UNIQUE KEY unique_user_leave_year (user_id, leave_type_id, year)
);

-- Insert default leave types
INSERT INTO leave_types (name, description, max_days_per_year) VALUES
('Annual Leave', 'Yearly vacation leave', 21),
('Sick Leave', 'Medical leave for illness', 10),
('Personal Leave', 'Personal time off', 5),
('Maternity Leave', 'Maternity leave for new mothers', 90),
('Paternity Leave', 'Paternity leave for new fathers', 14),
('Emergency Leave', 'Emergency situations', 3);

-- Insert sample users (password is 'password123' hashed)
INSERT INTO users (username, email, password, first_name, last_name, role, department, phone, hire_date) VALUES
('admin', 'admin@company.com', '$2y$10$zIvGZw5P8ZaCLVaA73cVHOmg4eMHkWDJ.3PAcWZ5HW9Gxp.chdc7m', 'Admin', 'User', 'manager', 'Administration', '555-0001', '2020-01-01'),
('john.doe', 'john.doe@company.com', '$2y$10$kO87pyVAEU3bNEfzXCSeLePC8SnnHawj1ehPh51uN7n2BQicpZTZe', 'John', 'Doe', 'employee', 'IT', '555-0002', '2021-03-15'),
('jane.smith', 'jane.smith@company.com', '$2y$10$iZNB6UBN4rXVCgQA/DbrC.zZot9P9heN8yQosxxjoISi2aGRkLnQK', 'Jane', 'Smith', 'manager', 'HR', '555-0003', '2020-06-01'),
('mike.wilson', 'mike.wilson@company.com', '$2y$10$JfHF1tuamjU5lILmx2meXufocT7PJKLEnKDhaNUZSMJxZbkUJ0rEm', 'Mike', 'Wilson', 'employee', 'Sales', '555-0004', '2022-01-10'),
('sarah.johnson', 'sarah.johnson@company.com', '$2y$10$zIvGZw5P8ZaCLVaA73cVHOmg4eMHkWDJ.3PAcWZ5HW9Gxp.chdc7m', 'Sarah', 'Johnson', 'employee', 'Marketing', '555-0005', '2021-09-20');

-- Initialize leave balances for current year
INSERT INTO leave_balance (user_id, leave_type_id, year, allocated_days, remaining_days)
SELECT u.id, lt.id, YEAR(CURDATE()), lt.max_days_per_year, lt.max_days_per_year
FROM users u
CROSS JOIN leave_types lt
WHERE u.role = 'employee';

-- Insert sample leave requests
INSERT INTO leave_requests (user_id, leave_type_id, start_date, end_date, total_days, reason, status, manager_id, applied_at) VALUES
(2, 1, '2024-12-23', '2024-12-27', 5, 'Christmas vacation with family', 'approved', 1, '2024-12-01 10:00:00'),
(4, 2, '2024-12-15', '2024-12-16', 2, 'Flu symptoms, need rest', 'pending', 3, '2024-12-14 08:30:00'),
(5, 1, '2025-01-15', '2025-01-19', 5, 'Personal vacation', 'pending', 1, '2024-12-10 14:20:00'),
(2, 3, '2024-11-20', '2024-11-20', 1, 'Personal appointment', 'approved', 1, '2024-11-15 09:15:00');

-- Create indexes for better performance
CREATE INDEX idx_leave_requests_user_id ON leave_requests(user_id);
CREATE INDEX idx_leave_requests_status ON leave_requests(status);
CREATE INDEX idx_leave_requests_dates ON leave_requests(start_date, end_date);
CREATE INDEX idx_users_role ON users(role);
CREATE INDEX idx_users_active ON users(is_active);

-- Create a view for leave request details
CREATE VIEW leave_request_details AS
SELECT 
    lr.id,
    lr.user_id,
    CONCAT(u.first_name, ' ', u.last_name) AS employee_name,
    u.department,
    lt.name AS leave_type,
    lr.start_date,
    lr.end_date,
    lr.total_days,
    lr.reason,
    lr.status,
    lr.manager_comments,
    CONCAT(m.first_name, ' ', m.last_name) AS manager_name,
    lr.applied_at,
    lr.reviewed_at
FROM leave_requests lr
JOIN users u ON lr.user_id = u.id
JOIN leave_types lt ON lr.leave_type_id = lt.id
LEFT JOIN users m ON lr.manager_id = m.id;

