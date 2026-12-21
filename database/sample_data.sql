-- Sample Data for StudySpace
-- This creates realistic study sessions, subjects, and syllabus data for testing

USE studyspace_db;

-- Get the user ID (assuming it's the student@example.com user)
SET @user_id = (SELECT id FROM users WHERE email = 'student@example.com' LIMIT 1);

-- Create sample semesters
INSERT INTO semesters (user_id, semester_number, academic_year, semester_name) VALUES
(@user_id, 5, '2026-2027', 'Fall 2026'),
(@user_id, 6, '2026-2027', 'Spring 2027');

SET @semester1_id = LAST_INSERT_ID();
SET @semester2_id = @semester1_id + 1;

-- Create sample subjects
INSERT INTO subjects (user_id, semester_id, subject_name, subject_code, credits, description) VALUES
(@user_id, @semester1_id, 'Data Structures & Algorithms', 'CS301', 4, 'Advanced data structures and algorithm design'),
(@user_id, @semester1_id, 'Database Management Systems', 'CS302', 4, 'Relational databases and SQL'),
(@user_id, @semester1_id, 'Operating Systems', 'CS303', 3, 'OS concepts and process management'),
(@user_id, @semester1_id, 'Computer Networks', 'CS304', 3, 'Network protocols and architecture'),
(@user_id, @semester2_id, 'Machine Learning', 'CS401', 4, 'Introduction to ML algorithms');

SET @subject1_id = LAST_INSERT_ID();
SET @subject2_id = @subject1_id + 1;
SET @subject3_id = @subject1_id + 2;
SET @subject4_id = @subject1_id + 3;
SET @subject5_id = @subject1_id + 4;

-- Create units for Data Structures
INSERT INTO units (subject_id, unit_number, unit_name, description) VALUES
(@subject1_id, 1, 'Arrays and Linked Lists', 'Basic data structures'),
(@subject1_id, 2, 'Stacks and Queues', 'Linear data structures'),
(@subject1_id, 3, 'Trees and Graphs', 'Hierarchical and network structures');

SET @unit1_id = LAST_INSERT_ID();
SET @unit2_id = @unit1_id + 1;
SET @unit3_id = @unit1_id + 2;

-- Create topics for Unit 1
INSERT INTO topics (unit_id, topic_name, description, status) VALUES
(@unit1_id, 'Array Operations', 'Insertion, deletion, traversal', 'Completed'),
(@unit1_id, 'Singly Linked Lists', 'Basic linked list operations', 'Completed'),
(@unit1_id, 'Doubly Linked Lists', 'Bidirectional linked lists', 'In Progress'),
(@unit1_id, 'Circular Linked Lists', 'Circular data structures', 'Not Started');

SET @topic1_id = LAST_INSERT_ID();
SET @topic2_id = @topic1_id + 1;
SET @topic3_id = @topic1_id + 2;
SET @topic4_id = @topic1_id + 3;

-- Create topics for Unit 2
INSERT INTO topics (unit_id, topic_name, description, status) VALUES
(@unit2_id, 'Stack Implementation', 'Array and linked list based', 'Completed'),
(@unit2_id, 'Stack Applications', 'Expression evaluation, backtracking', 'In Progress'),
(@unit2_id, 'Queue Implementation', 'Basic queue operations', 'Not Started'),
(@unit2_id, 'Priority Queues', 'Heap-based priority queues', 'Not Started');

SET @topic5_id = LAST_INSERT_ID();
SET @topic6_id = @topic5_id + 1;

-- Create units for Database Systems
INSERT INTO units (subject_id, unit_number, unit_name, description) VALUES
(@subject2_id, 1, 'Introduction to DBMS', 'Database fundamentals'),
(@subject2_id, 2, 'SQL Queries', 'Data manipulation and retrieval');

SET @db_unit1_id = LAST_INSERT_ID();
SET @db_unit2_id = @db_unit1_id + 1;

-- Create topics for Database
INSERT INTO topics (unit_id, topic_name, description, status) VALUES
(@db_unit1_id, 'Database Architecture', 'Three-schema architecture', 'Completed'),
(@db_unit1_id, 'ER Diagrams', 'Entity relationship modeling', 'Completed'),
(@db_unit2_id, 'SELECT Statements', 'Basic queries', 'Completed'),
(@db_unit2_id, 'JOINs and Subqueries', 'Advanced SQL', 'In Progress');

SET @db_topic1_id = LAST_INSERT_ID();
SET @db_topic2_id = @db_topic1_id + 1;
SET @db_topic3_id = @db_topic1_id + 2;
SET @db_topic4_id = @db_topic1_id + 3;

-- Create realistic study sessions over the past 7 days
-- Day 7 (oldest)
INSERT INTO study_sessions (user_id, subject_id, unit_id, topic_id, session_type, status, start_time, end_time, paused_duration, duration_seconds) VALUES
(@user_id, @subject1_id, @unit1_id, @topic1_id, 'Stopwatch', 'Completed', DATE_SUB(NOW(), INTERVAL 7 DAY) + INTERVAL 9 HOUR, DATE_SUB(NOW(), INTERVAL 7 DAY) + INTERVAL 10 HOUR + INTERVAL 15 MINUTE, 0, 4500),
(@user_id, @subject2_id, @db_unit1_id, @db_topic1_id, 'Pomodoro', 'Completed', DATE_SUB(NOW(), INTERVAL 7 DAY) + INTERVAL 14 HOUR, DATE_SUB(NOW(), INTERVAL 7 DAY) + INTERVAL 15 HOUR + INTERVAL 30 MINUTE, 300, 5100);

-- Day 6
INSERT INTO study_sessions (user_id, subject_id, unit_id, topic_id, session_type, status, start_time, end_time, paused_duration, duration_seconds) VALUES
(@user_id, @subject1_id, @unit1_id, @topic2_id, 'Stopwatch', 'Completed', DATE_SUB(NOW(), INTERVAL 6 DAY) + INTERVAL 10 HOUR, DATE_SUB(NOW(), INTERVAL 6 DAY) + INTERVAL 11 HOUR + INTERVAL 45 MINUTE, 0, 6300),
(@user_id, @subject3_id, NULL, NULL, 'Stopwatch', 'Completed', DATE_SUB(NOW(), INTERVAL 6 DAY) + INTERVAL 15 HOUR, DATE_SUB(NOW(), INTERVAL 6 DAY) + INTERVAL 16 HOUR, 0, 3600);

-- Day 5
INSERT INTO study_sessions (user_id, subject_id, unit_id, topic_id, session_type, status, start_time, end_time, paused_duration, duration_seconds) VALUES
(@user_id, @subject2_id, @db_unit2_id, @db_topic3_id, 'Pomodoro', 'Completed', DATE_SUB(NOW(), INTERVAL 5 DAY) + INTERVAL 9 HOUR, DATE_SUB(NOW(), INTERVAL 5 DAY) + INTERVAL 10 HOUR + INTERVAL 50 MINUTE, 600, 6000),
(@user_id, @subject1_id, @unit2_id, @topic5_id, 'Stopwatch', 'Completed', DATE_SUB(NOW(), INTERVAL 5 DAY) + INTERVAL 13 HOUR, DATE_SUB(NOW(), INTERVAL 5 DAY) + INTERVAL 14 HOUR + INTERVAL 20 MINUTE, 0, 4800);

-- Day 4
INSERT INTO study_sessions (user_id, subject_id, unit_id, topic_id, session_type, status, start_time, end_time, paused_duration, duration_seconds) VALUES
(@user_id, @subject1_id, @unit1_id, @topic3_id, 'Stopwatch', 'Completed', DATE_SUB(NOW(), INTERVAL 4 DAY) + INTERVAL 10 HOUR, DATE_SUB(NOW(), INTERVAL 4 DAY) + INTERVAL 12 HOUR, 0, 7200),
(@user_id, @subject4_id, NULL, NULL, 'Stopwatch', 'Completed', DATE_SUB(NOW(), INTERVAL 4 DAY) + INTERVAL 14 HOUR, DATE_SUB(NOW(), INTERVAL 4 DAY) + INTERVAL 15 HOUR + INTERVAL 30 MINUTE, 0, 5400);

-- Day 3
INSERT INTO study_sessions (user_id, subject_id, unit_id, topic_id, session_type, status, start_time, end_time, paused_duration, duration_seconds) VALUES
(@user_id, @subject2_id, @db_unit2_id, @db_topic4_id, 'Pomodoro', 'Completed', DATE_SUB(NOW(), INTERVAL 3 DAY) + INTERVAL 9 HOUR, DATE_SUB(NOW(), INTERVAL 3 DAY) + INTERVAL 10 HOUR + INTERVAL 25 MINUTE, 300, 4800),
(@user_id, @subject1_id, @unit2_id, @topic6_id, 'Stopwatch', 'Completed', DATE_SUB(NOW(), INTERVAL 3 DAY) + INTERVAL 15 HOUR, DATE_SUB(NOW(), INTERVAL 3 DAY) + INTERVAL 16 HOUR + INTERVAL 40 MINUTE, 0, 6000);

-- Day 2
INSERT INTO study_sessions (user_id, subject_id, unit_id, topic_id, session_type, status, start_time, end_time, paused_duration, duration_seconds) VALUES
(@user_id, @subject1_id, @unit1_id, @topic3_id, 'Stopwatch', 'Completed', DATE_SUB(NOW(), INTERVAL 2 DAY) + INTERVAL 11 HOUR, DATE_SUB(NOW(), INTERVAL 2 DAY) + INTERVAL 13 HOUR + INTERVAL 15 MINUTE, 900, 7200),
(@user_id, @subject3_id, NULL, NULL, 'Stopwatch', 'Completed', DATE_SUB(NOW(), INTERVAL 2 DAY) + INTERVAL 16 HOUR, DATE_SUB(NOW(), INTERVAL 2 DAY) + INTERVAL 17 HOUR + INTERVAL 10 MINUTE, 0, 4200);

-- Yesterday
INSERT INTO study_sessions (user_id, subject_id, unit_id, topic_id, session_type, status, start_time, end_time, paused_duration, duration_seconds) VALUES
(@user_id, @subject2_id, @db_unit2_id, @db_topic4_id, 'Pomodoro', 'Completed', DATE_SUB(NOW(), INTERVAL 1 DAY) + INTERVAL 10 HOUR, DATE_SUB(NOW(), INTERVAL 1 DAY) + INTERVAL 11 HOUR + INTERVAL 50 MINUTE, 600, 6000),
(@user_id, @subject1_id, @unit2_id, @topic6_id, 'Stopwatch', 'Completed', DATE_SUB(NOW(), INTERVAL 1 DAY) + INTERVAL 14 HOUR, DATE_SUB(NOW(), INTERVAL 1 DAY) + INTERVAL 15 HOUR + INTERVAL 35 MINUTE, 0, 5700);

-- Today (including your 21 second session which is already there)
INSERT INTO study_sessions (user_id, subject_id, unit_id, topic_id, session_type, status, start_time, end_time, paused_duration, duration_seconds) VALUES
(@user_id, @subject1_id, @unit1_id, @topic3_id, 'Stopwatch', 'Completed', DATE_SUB(NOW(), INTERVAL 3 HOUR), DATE_SUB(NOW(), INTERVAL 1 HOUR) + INTERVAL 45 MINUTE, 300, 6300);

-- Create some calendar events
INSERT INTO calendar_events (user_id, subject_id, title, description, event_type, start_datetime, end_datetime, is_all_day) VALUES
(@user_id, @subject1_id, 'Data Structures Mid-term Exam', 'Chapter 1-5', 'Exam', DATE_ADD(NOW(), INTERVAL 5 DAY) + INTERVAL 10 HOUR, DATE_ADD(NOW(), INTERVAL 5 DAY) + INTERVAL 12 HOUR, 0),
(@user_id, @subject2_id, 'SQL Assignment Submission', 'Complex queries assignment', 'Submission', DATE_ADD(NOW(), INTERVAL 3 DAY) + INTERVAL 23 HOUR + INTERVAL 59 MINUTE, NULL, 0),
(@user_id, @subject3_id, 'OS Lecture - Process Scheduling', 'Chapter 6', 'Lecture', DATE_ADD(NOW(), INTERVAL 1 DAY) + INTERVAL 9 HOUR, DATE_ADD(NOW(), INTERVAL 1 DAY) + INTERVAL 10 HOUR + INTERVAL 30 MINUTE, 0),
(@user_id, NULL, 'Study Group Session', 'Group project discussion', 'Personal', DATE_ADD(NOW(), INTERVAL 2 DAY) + INTERVAL 16 HOUR, DATE_ADD(NOW(), INTERVAL 2 DAY) + INTERVAL 18 HOUR, 0);

-- Create some tasks
INSERT INTO tasks (user_id, subject_id, topic_id, title, description, priority, status, due_date) VALUES
(@user_id, @subject1_id, @topic3_id, 'Practice Doubly Linked List Problems', 'Solve 10 problems from textbook', 'High', 'In Progress', DATE_ADD(NOW(), INTERVAL 1 DAY)),
(@user_id, @subject2_id, @db_topic4_id, 'Complete SQL JOIN exercises', 'Practice JOIN operations', 'High', 'Pending', DATE_ADD(NOW(), INTERVAL 2 DAY)),
(@user_id, @subject3_id, NULL, 'Read OS Chapter 7', 'Deadlock handling', 'Medium', 'Pending', DATE_ADD(NOW(), INTERVAL 4 DAY)),
(@user_id, @subject1_id, @topic6_id, 'Implement Stack using Array', 'Lab assignment', 'High', 'Completed', DATE_SUB(NOW(), INTERVAL 1 DAY)),
(@user_id, @subject4_id, NULL, 'Network Protocols Assignment', 'TCP/IP analysis', 'Medium', 'Pending', DATE_ADD(NOW(), INTERVAL 7 DAY));

SELECT 'Sample data inserted successfully!' AS message;
SELECT CONCAT('Total study sessions: ', COUNT(*)) AS sessions FROM study_sessions WHERE user_id = @user_id;
SELECT CONCAT('Total subjects: ', COUNT(*)) AS subjects FROM subjects WHERE user_id = @user_id;
SELECT CONCAT('Total topics: ', COUNT(*)) AS topics FROM topics t 
  INNER JOIN units u ON t.unit_id = u.id 
  INNER JOIN subjects s ON u.subject_id = s.id 
  WHERE s.user_id = @user_id;
