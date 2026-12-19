-- StudySpace - Part 3: Study Timer & Session Tracking
-- Database Migration Script
-- This script adds new tables for Focus Room without affecting existing data

USE studyspace_db;

-- Create study_sessions table
CREATE TABLE IF NOT EXISTS study_sessions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    subject_id INT DEFAULT NULL,
    unit_id INT DEFAULT NULL,
    topic_id INT DEFAULT NULL,
    session_type VARCHAR(30) DEFAULT 'Stopwatch',
    status ENUM('Running', 'Paused', 'Completed') DEFAULT 'Running',
    start_time DATETIME NOT NULL,
    end_time DATETIME DEFAULT NULL,
    paused_duration INT DEFAULT 0,
    duration_seconds INT DEFAULT 0,
    notes TEXT DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (subject_id) REFERENCES subjects(id) ON DELETE SET NULL,
    FOREIGN KEY (unit_id) REFERENCES units(id) ON DELETE SET NULL,
    FOREIGN KEY (topic_id) REFERENCES topics(id) ON DELETE SET NULL,
    INDEX idx_user_id (user_id),
    INDEX idx_subject_id (subject_id),
    INDEX idx_topic_id (topic_id),
    INDEX idx_status (status),
    INDEX idx_start_time (start_time)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Create session_pauses table
CREATE TABLE IF NOT EXISTS session_pauses (
    id INT AUTO_INCREMENT PRIMARY KEY,
    session_id INT NOT NULL,
    pause_start DATETIME NOT NULL,
    pause_end DATETIME DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (session_id) REFERENCES study_sessions(id) ON DELETE CASCADE,
    INDEX idx_session_id (session_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Migration complete
-- All new tables created with proper foreign keys and indexes
