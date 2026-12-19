-- StudySpace Database Setup
-- Database: studyspace_db

-- Create database if not exists
CREATE DATABASE IF NOT EXISTS studyspace_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

-- Use the database
USE studyspace_db;

-- Drop existing tables if they exist
DROP TABLE IF EXISTS users;

-- Create users table
CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    full_name VARCHAR(100) NOT NULL,
    email VARCHAR(150) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    college_name VARCHAR(150) DEFAULT NULL,
    course VARCHAR(100) DEFAULT NULL,
    branch VARCHAR(100) DEFAULT NULL,
    semester TINYINT DEFAULT NULL,
    profile_photo VARCHAR(255) DEFAULT NULL,
    bio VARCHAR(255) DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_email (email)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Insert a sample student for testing (password: password123)
INSERT INTO users (full_name, email, password, college_name, course, branch, semester, bio) 
VALUES (
    'Sample Student',
    'student@example.com',
    '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi',
    'Sample University',
    'Computer Science',
    'Software Engineering',
    5,
    'Passionate about learning and building great things!'
);
