-- ============================================================
-- Hostel Complaints Management System - Database Schema
-- GitHub/Public Version
-- ============================================================

CREATE DATABASE IF NOT EXISTS hostel_cms;
USE hostel_cms;

-- --------------------------------------------------------
-- Table: hostels
-- --------------------------------------------------------
CREATE TABLE IF NOT EXISTS hostels (
    hostel_id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- --------------------------------------------------------
-- Table: users
-- --------------------------------------------------------
CREATE TABLE IF NOT EXISTS users (
    user_id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(150) NOT NULL UNIQUE,
    username VARCHAR(50) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    role ENUM('student','attendant','munshi','assistant_super','warden','superintendent') NOT NULL,
    hostel_id INT DEFAULT NULL,
    room_number VARCHAR(20) DEFAULT NULL,
    ag_number VARCHAR(50) DEFAULT NULL,
    phone VARCHAR(20) DEFAULT NULL,
    profile_image VARCHAR(255) DEFAULT NULL,
    is_active TINYINT(1) DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (hostel_id) REFERENCES hostels(hostel_id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- --------------------------------------------------------
-- Table: complaint_categories
-- --------------------------------------------------------
CREATE TABLE IF NOT EXISTS complaint_categories (
    category_id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    icon VARCHAR(50) DEFAULT 'fa-tools',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- --------------------------------------------------------
-- Table: worker_categories
-- --------------------------------------------------------
CREATE TABLE IF NOT EXISTS worker_categories (
    worker_cat_id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- --------------------------------------------------------
-- Table: complaints
-- --------------------------------------------------------
CREATE TABLE IF NOT EXISTS complaints (
    complaint_id INT AUTO_INCREMENT PRIMARY KEY,
    unique_complaint_id VARCHAR(20) NOT NULL UNIQUE,
    user_id INT NOT NULL,
    hostel_id INT NOT NULL,
    category_id INT NOT NULL,
    worker_category_id INT DEFAULT NULL,
    title VARCHAR(200) NOT NULL,
    description TEXT NOT NULL,
    priority ENUM('Low','Medium','High','Urgent') NOT NULL DEFAULT 'Medium',
    image_path VARCHAR(255) DEFAULT NULL,
    status ENUM('Pending','Assigned_AS','Assigned_Attendant','In-Progress','Resolved','Verified','Closed','Reopened','Escalated') NOT NULL DEFAULT 'Pending',
    assigned_to_assistant INT DEFAULT NULL,
    assigned_to_attendant INT DEFAULT NULL,
    reopen_count INT DEFAULT 0,
    escalated_to_superintendent TINYINT(1) DEFAULT 0,
    escalation_level TINYINT DEFAULT 0,
    resolution_note TEXT DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE,
    FOREIGN KEY (hostel_id) REFERENCES hostels(hostel_id),
    FOREIGN KEY (category_id) REFERENCES complaint_categories(category_id),
    FOREIGN KEY (worker_category_id) REFERENCES worker_categories(worker_cat_id) ON DELETE SET NULL,
    FOREIGN KEY (assigned_to_assistant) REFERENCES users(user_id) ON DELETE SET NULL,
    FOREIGN KEY (assigned_to_attendant) REFERENCES users(user_id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- --------------------------------------------------------
-- Table: complaint_status_history
-- --------------------------------------------------------
CREATE TABLE IF NOT EXISTS complaint_status_history (
    history_id INT AUTO_INCREMENT PRIMARY KEY,
    complaint_id INT NOT NULL,
    status VARCHAR(50) NOT NULL,
    changed_by INT NOT NULL,
    remarks TEXT DEFAULT NULL,
    changed_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (complaint_id) REFERENCES complaints(complaint_id) ON DELETE CASCADE,
    FOREIGN KEY (changed_by) REFERENCES users(user_id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- --------------------------------------------------------
-- Table: email_logs
-- --------------------------------------------------------
CREATE TABLE IF NOT EXISTS email_logs (
    log_id INT AUTO_INCREMENT PRIMARY KEY,
    complaint_id INT NOT NULL,
    sent_to VARCHAR(150) NOT NULL,
    subject VARCHAR(255) NOT NULL,
    message TEXT NOT NULL,
    status ENUM('sent','failed') DEFAULT 'sent',
    sent_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (complaint_id) REFERENCES complaints(complaint_id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ============================================================
-- SEED DATA
-- ============================================================

INSERT INTO hostels (name) VALUES 
('Block A - Khadija Hall'),
('Block B - Fatima Hall'),
('Block C - Maryam Hall');

INSERT INTO complaint_categories (name, icon) VALUES 
('Fan Not Working', 'fa-fan'),
('Broken Door', 'fa-door-open'),
('Leaking Pipe', 'fa-faucet'),
('Electrical Issue', 'fa-bolt'),
('Cleanliness', 'fa-broom'),
('Furniture Repair', 'fa-chair'),
('Water Supply', 'fa-droplet'),
('Wi-Fi / Internet', 'fa-wifi'),
('Others', 'fa-ellipsis');

INSERT INTO worker_categories (name) VALUES 
('Plumber'),
('Electrician'),
('Carpenter'),
('Mason'),
('Cleaning Staff'),
('General Maintenance'),
('IT / Network');

-- Demo users only. Replace passwords using your PHP seed script.
INSERT INTO users (name, email, username, password, role, hostel_id, room_number, phone) VALUES
('Student User', 'student@example.com', 'student', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'student', 1, 'A-101', '03000000001'),
('Attendant User', 'attendant@example.com', 'attendant', '$2y$10$2S3UQJDDlFqTHqjKFmOlcemw6wy2KD69YNuzJBsYRMJNBnxWKRVm6', 'attendant', 1, NULL, '03000000002'),
('Munshi User', 'munshi@example.com', 'munshi', '$2y$10$2S3UQJDDlFqTHqjKFmOlcemw6wy2KD69YNuzJBsYRMJNBnxWKRVm6', 'munshi', 1, NULL, '03000000003'),
('Assistant Superintendent User', 'assistant@example.com', 'asst_super', '$2y$10$YFoWGOqz0VKZ3L3gApRxUeAFDamHJwegAH3X6dXXXr1uDXbUVsmZW', 'assistant_super', 1, NULL, '03000000004'),
('Warden User', 'warden@example.com', 'warden', '$2y$10$TBqTfQgT2UbXX9BVvEPHvek8f6EuVUJpTj0MiALwF5eGO/IFJiHOq', 'warden', NULL, NULL, '03000000005'),
('Superintendent User', 'superintendent@example.com', 'super', '$2y$10$dzaHO7IvdFgNvRn5kSEPleIpQlvdA/VXmIPqxuE.2RJjcmqnJiMgC', 'superintendent', 1, NULL, '03000000006');

-- ============================================================
-- Public Repository Note
-- ============================================================
-- This schema is prepared for GitHub/public academic submission.
-- It contains only database structure and safe demo data.
-- No real student records, complaint data, passwords, or credentials are included.