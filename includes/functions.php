<?php
// Utility functions

/**
 * Sanitize output for HTML display
 */
function escape($string) {
    return htmlspecialchars($string, ENT_QUOTES, 'UTF-8');
}

/**
 * Redirect to a specified location
 */
function redirect($location) {
    header("Location: " . $location);
    exit();
}

/**
 * Set flash message in session
 */
function set_flash($type, $message) {
    $_SESSION['flash_type'] = $type;
    $_SESSION['flash_message'] = $message;
}

/**
 * Display and clear flash message
 */
function display_flash() {
    if (isset($_SESSION['flash_message'])) {
        $type = $_SESSION['flash_type'] ?? 'info';
        $message = $_SESSION['flash_message'];
        
        $alert_class = '';
        switch ($type) {
            case 'success':
                $alert_class = 'alert-success';
                break;
            case 'error':
                $alert_class = 'alert-danger';
                break;
            case 'warning':
                $alert_class = 'alert-warning';
                break;
            default:
                $alert_class = 'alert-info';
        }
        
        echo '<div class="alert ' . $alert_class . ' alert-dismissible fade show" role="alert">';
        echo escape($message);
        echo '<button type="button" class="btn-close" data-bs-dismiss="alert"></button>';
        echo '</div>';
        
        unset($_SESSION['flash_message']);
        unset($_SESSION['flash_type']);
    }
}

/**
 * Validate email format
 */
function validate_email($email) {
    return filter_var($email, FILTER_VALIDATE_EMAIL);
}

/**
 * Validate password strength
 */
function validate_password($password) {
    return strlen($password) >= 8;
}

/**
 * Generate CSRF token
 */
function generate_csrf_token() {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/**
 * Verify CSRF token
 */
function verify_csrf_token($token) {
    return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}

/**
 * Get current user data
 */
function get_current_user($pdo) {
    if (!isset($_SESSION['user_id'])) {
        return null;
    }
    
    $stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
    $stmt->execute([$_SESSION['user_id']]);
    return $stmt->fetch();
}

/**
 * Handle file upload for profile photo
 */
function upload_profile_photo($file) {
    $allowed_types = ['image/jpeg', 'image/jpg', 'image/png', 'image/webp'];
    $max_size = 2 * 1024 * 1024; // 2MB
    $upload_dir = __DIR__ . '/../assets/uploads/profile_photos/';
    
    // Check if file was uploaded
    if ($file['error'] !== UPLOAD_ERR_OK) {
        return ['success' => false, 'message' => 'File upload failed.'];
    }
    
    // Check file size
    if ($file['size'] > $max_size) {
        return ['success' => false, 'message' => 'File size must be less than 2MB.'];
    }
    
    // Check MIME type
    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $mime_type = finfo_file($finfo, $file['tmp_name']);
    finfo_close($finfo);
    
    if (!in_array($mime_type, $allowed_types)) {
        return ['success' => false, 'message' => 'Only JPG, JPEG, PNG, and WebP images are allowed.'];
    }
    
    // Generate unique filename
    $extension = pathinfo($file['name'], PATHINFO_EXTENSION);
    $filename = uniqid('profile_', true) . '.' . $extension;
    $filepath = $upload_dir . $filename;
    
    // Create directory if it doesn't exist
    if (!is_dir($upload_dir)) {
        mkdir($upload_dir, 0755, true);
    }
    
    // Move uploaded file
    if (move_uploaded_file($file['tmp_name'], $filepath)) {
        return ['success' => true, 'filename' => 'assets/uploads/profile_photos/' . $filename];
    }
    
    return ['success' => false, 'message' => 'Failed to save uploaded file.'];
}

/**
 * Delete old profile photo
 */
function delete_profile_photo($photo_path) {
    if (!empty($photo_path) && file_exists(__DIR__ . '/../' . $photo_path)) {
        unlink(__DIR__ . '/../' . $photo_path);
    }
}

/**
 * Get profile photo URL
 */
function get_profile_photo($photo_path) {
    if (!empty($photo_path) && file_exists(__DIR__ . '/../' . $photo_path)) {
        return $photo_path;
    }
    return 'https://ui-avatars.com/api/?name=' . urlencode($_SESSION['user_name'] ?? 'User') . '&background=4f46e5&color=ffffff&size=200';
}

/**
 * Format date
 */
function format_date($date) {
    return date('F j, Y', strtotime($date));
}
?>

// ============================================
// SYLLABUS MANAGEMENT FUNCTIONS (Part 2)
// ============================================

/**
 * Calculate progress percentage
 */
function calculate_progress($completed, $total) {
    if ($total == 0) {
        return 0;
    }
    return round(($completed / $total) * 100, 1);
}

/**
 * Get semester statistics
 */
function get_semester_stats($pdo, $semester_id, $user_id) {
    // Verify ownership
    $stmt = $pdo->prepare("SELECT id FROM semesters WHERE id = ? AND user_id = ?");
    $stmt->execute([$semester_id, $user_id]);
    if (!$stmt->fetch()) {
        return null;
    }
    
    // Get total subjects
    $stmt = $pdo->prepare("SELECT COUNT(*) as total FROM subjects WHERE semester_id = ?");
    $stmt->execute([$semester_id]);
    $total_subjects = $stmt->fetchColumn();
    
    // Get total and completed topics
    $stmt = $pdo->prepare("
        SELECT 
            COUNT(*) as total_topics,
            SUM(CASE WHEN t.status = 'Completed' THEN 1 ELSE 0 END) as completed_topics
        FROM topics t
        INNER JOIN units u ON t.unit_id = u.id
        INNER JOIN subjects s ON u.subject_id = s.id
        WHERE s.semester_id = ?
    ");
    $stmt->execute([$semester_id]);
    $result = $stmt->fetch();
    
    return [
        'total_subjects' => $total_subjects,
        'total_topics' => $result['total_topics'] ?? 0,
        'completed_topics' => $result['completed_topics'] ?? 0,
        'progress' => calculate_progress($result['completed_topics'] ?? 0, $result['total_topics'] ?? 0)
    ];
}

/**
 * Get subject statistics
 */
function get_subject_stats($pdo, $subject_id, $user_id) {
    // Verify ownership
    $stmt = $pdo->prepare("SELECT id FROM subjects WHERE id = ? AND user_id = ?");
    $stmt->execute([$subject_id, $user_id]);
    if (!$stmt->fetch()) {
        return null;
    }
    
    // Get total units
    $stmt = $pdo->prepare("SELECT COUNT(*) as total FROM units WHERE subject_id = ?");
    $stmt->execute([$subject_id]);
    $total_units = $stmt->fetchColumn();
    
    // Get total and completed topics
    $stmt = $pdo->prepare("
        SELECT 
            COUNT(*) as total_topics,
            SUM(CASE WHEN t.status = 'Completed' THEN 1 ELSE 0 END) as completed_topics
        FROM topics t
        INNER JOIN units u ON t.unit_id = u.id
        WHERE u.subject_id = ?
    ");
    $stmt->execute([$subject_id]);
    $result = $stmt->fetch();
    
    return [
        'total_units' => $total_units,
        'total_topics' => $result['total_topics'] ?? 0,
        'completed_topics' => $result['completed_topics'] ?? 0,
        'progress' => calculate_progress($result['completed_topics'] ?? 0, $result['total_topics'] ?? 0)
    ];
}

/**
 * Get unit statistics
 */
function get_unit_stats($pdo, $unit_id) {
    $stmt = $pdo->prepare("
        SELECT 
            COUNT(*) as total_topics,
            SUM(CASE WHEN status = 'Completed' THEN 1 ELSE 0 END) as completed_topics
        FROM topics
        WHERE unit_id = ?
    ");
    $stmt->execute([$unit_id]);
    $result = $stmt->fetch();
    
    return [
        'total_topics' => $result['total_topics'] ?? 0,
        'completed_topics' => $result['completed_topics'] ?? 0,
        'progress' => calculate_progress($result['completed_topics'] ?? 0, $result['total_topics'] ?? 0)
    ];
}

/**
 * Get overall syllabus statistics for a user
 */
function get_overall_stats($pdo, $user_id) {
    // Total semesters
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM semesters WHERE user_id = ?");
    $stmt->execute([$user_id]);
    $total_semesters = $stmt->fetchColumn();
    
    // Total subjects
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM subjects WHERE user_id = ?");
    $stmt->execute([$user_id]);
    $total_subjects = $stmt->fetchColumn();
    
    // Total units
    $stmt = $pdo->prepare("
        SELECT COUNT(DISTINCT u.id) 
        FROM units u
        INNER JOIN subjects s ON u.subject_id = s.id
        WHERE s.user_id = ?
    ");
    $stmt->execute([$user_id]);
    $total_units = $stmt->fetchColumn();
    
    // Total and completed topics
    $stmt = $pdo->prepare("
        SELECT 
            COUNT(*) as total_topics,
            SUM(CASE WHEN t.status = 'Completed' THEN 1 ELSE 0 END) as completed_topics,
            SUM(CASE WHEN t.status = 'In Progress' THEN 1 ELSE 0 END) as in_progress_topics,
            SUM(CASE WHEN t.status = 'Not Started' THEN 1 ELSE 0 END) as not_started_topics
        FROM topics t
        INNER JOIN units u ON t.unit_id = u.id
        INNER JOIN subjects s ON u.subject_id = s.id
        WHERE s.user_id = ?
    ");
    $stmt->execute([$user_id]);
    $result = $stmt->fetch();
    
    return [
        'total_semesters' => $total_semesters,
        'total_subjects' => $total_subjects,
        'total_units' => $total_units,
        'total_topics' => $result['total_topics'] ?? 0,
        'completed_topics' => $result['completed_topics'] ?? 0,
        'in_progress_topics' => $result['in_progress_topics'] ?? 0,
        'not_started_topics' => $result['not_started_topics'] ?? 0,
        'progress' => calculate_progress($result['completed_topics'] ?? 0, $result['total_topics'] ?? 0)
    ];
}

/**
 * Get progress bar color based on percentage
 */
function get_progress_color($progress) {
    if ($progress >= 75) {
        return 'success';
    } elseif ($progress >= 50) {
        return 'info';
    } elseif ($progress >= 25) {
        return 'warning';
    } else {
        return 'secondary';
    }
}

/**
 * Get status badge class
 */
function get_status_badge($status) {
    switch ($status) {
        case 'Completed':
            return 'bg-success';
        case 'In Progress':
            return 'bg-warning';
        case 'Not Started':
            return 'bg-secondary';
        default:
            return 'bg-secondary';
    }
}

// ============================================
// FOCUS ROOM FUNCTIONS (Part 3)
// ============================================

/**
 * Get active study session for a user
 */
function get_active_session($pdo, $user_id) {
    $stmt = $pdo->prepare("
        SELECT * FROM study_sessions 
        WHERE user_id = ? AND status IN ('Running', 'Paused')
        ORDER BY id DESC LIMIT 1
    ");
    $stmt->execute([$user_id]);
    return $stmt->fetch();
}

/**
 * Calculate elapsed time for a session
 */
function calculate_session_elapsed_time($session, $current_time = null) {
    if ($current_time === null) {
        $current_time = new DateTime();
    } elseif (is_string($current_time)) {
        $current_time = new DateTime($current_time);
    }
    
    $start_time = new DateTime($session['start_time']);
    
    if ($session['status'] === 'Completed') {
        return $session['duration_seconds'];
    }
    
    if ($session['status'] === 'Paused') {
        // Find the current pause start time
        global $pdo;
        $stmt = $pdo->prepare("
            SELECT pause_start FROM session_pauses 
            WHERE session_id = ? AND pause_end IS NULL 
            ORDER BY id DESC LIMIT 1
        ");
        $stmt->execute([$session['id']]);
        $pause = $stmt->fetch();
        
        if ($pause) {
            $pause_start = new DateTime($pause['pause_start']);
            $elapsed = $pause_start->getTimestamp() - $start_time->getTimestamp() - $session['paused_duration'];
        } else {
            $elapsed = $current_time->getTimestamp() - $start_time->getTimestamp() - $session['paused_duration'];
        }
    } else {
        // Running
        $elapsed = $current_time->getTimestamp() - $start_time->getTimestamp() - $session['paused_duration'];
    }
    
    return max(0, $elapsed);
}

/**
 * Format seconds to HH:MM:SS
 */
function format_time_hms($seconds) {
    $hours = floor($seconds / 3600);
    $minutes = floor(($seconds % 3600) / 60);
    $secs = $seconds % 60;
    return sprintf('%02d:%02d:%02d', $hours, $minutes, $secs);
}

/**
 * Format seconds to readable duration
 */
function format_duration($seconds) {
    $hours = floor($seconds / 3600);
    $minutes = floor(($seconds % 3600) / 60);
    $secs = $seconds % 60;
    
    $parts = [];
    if ($hours > 0) {
        $parts[] = $hours . ' hour' . ($hours != 1 ? 's' : '');
    }
    if ($minutes > 0) {
        $parts[] = $minutes . ' minute' . ($minutes != 1 ? 's' : '');
    }
    if ($secs > 0 || empty($parts)) {
        $parts[] = $secs . ' second' . ($secs != 1 ? 's' : '');
    }
    
    return implode(', ', $parts);
}

/**
 * Get total study time for user
 */
function get_total_study_time($pdo, $user_id, $start_date = null, $end_date = null) {
    $query = "SELECT SUM(duration_seconds) as total FROM study_sessions WHERE user_id = ? AND status = 'Completed'";
    $params = [$user_id];
    
    if ($start_date) {
        $query .= " AND DATE(start_time) >= ?";
        $params[] = $start_date;
    }
    
    if ($end_date) {
        $query .= " AND DATE(start_time) <= ?";
        $params[] = $end_date;
    }
    
    $stmt = $pdo->prepare($query);
    $stmt->execute($params);
    $result = $stmt->fetch();
    
    return (int)($result['total'] ?? 0);
}

/**
 * Get study time by subject
 */
function get_study_time_by_subject($pdo, $user_id) {
    $stmt = $pdo->prepare("
        SELECT 
            s.id,
            s.subject_name,
            SUM(ss.duration_seconds) as total_seconds,
            COUNT(ss.id) as session_count
        FROM subjects s
        LEFT JOIN study_sessions ss ON s.id = ss.subject_id AND ss.status = 'Completed'
        WHERE s.user_id = ?
        GROUP BY s.id, s.subject_name
        HAVING total_seconds > 0
        ORDER BY total_seconds DESC
    ");
    $stmt->execute([$user_id]);
    return $stmt->fetchAll();
}

/**
 * Get study time by topic
 */
function get_study_time_by_topic($pdo, $user_id, $limit = 10) {
    $stmt = $pdo->prepare("
        SELECT 
            t.id,
            t.topic_name,
            s.subject_name,
            u.unit_name,
            SUM(ss.duration_seconds) as total_seconds,
            COUNT(ss.id) as session_count
        FROM topics t
        INNER JOIN units u ON t.unit_id = u.id
        INNER JOIN subjects s ON u.subject_id = s.id
        LEFT JOIN study_sessions ss ON t.id = ss.topic_id AND ss.status = 'Completed'
        WHERE s.user_id = ?
        GROUP BY t.id, t.topic_name, s.subject_name, u.unit_name
        HAVING total_seconds > 0
        ORDER BY total_seconds DESC
        LIMIT ?
    ");
    $stmt->execute([$user_id, $limit]);
    return $stmt->fetchAll();
}

/**
 * Get study statistics
 */
function get_study_statistics($pdo, $user_id) {
    $stats = [];
    
    // Total study time
    $stats['total_time'] = get_total_study_time($pdo, $user_id);
    
    // Today's study time
    $stats['today_time'] = get_total_study_time($pdo, $user_id, date('Y-m-d'), date('Y-m-d'));
    
    // Last 7 days
    $stats['week_time'] = get_total_study_time($pdo, $user_id, date('Y-m-d', strtotime('-7 days')));
    
    // Last 30 days
    $stats['month_time'] = get_total_study_time($pdo, $user_id, date('Y-m-d', strtotime('-30 days')));
    
    // Total sessions
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM study_sessions WHERE user_id = ? AND status = 'Completed'");
    $stmt->execute([$user_id]);
    $stats['total_sessions'] = $stmt->fetchColumn();
    
    // Average session duration
    if ($stats['total_sessions'] > 0) {
        $stats['avg_duration'] = round($stats['total_time'] / $stats['total_sessions']);
    } else {
        $stats['avg_duration'] = 0;
    }
    
    return $stats;
}

/**
 * Get recent study sessions
 */
function get_recent_sessions($pdo, $user_id, $limit = 5) {
    $stmt = $pdo->prepare("
        SELECT 
            ss.*,
            s.subject_name,
            u.unit_name,
            t.topic_name
        FROM study_sessions ss
        LEFT JOIN subjects s ON ss.subject_id = s.id
        LEFT JOIN units u ON ss.unit_id = u.id
        LEFT JOIN topics t ON ss.topic_id = t.id
        WHERE ss.user_id = ? AND ss.status = 'Completed'
        ORDER BY ss.start_time DESC
        LIMIT ?
    ");
    $stmt->execute([$user_id, $limit]);
    return $stmt->fetchAll();
}

// ============================================
// CALENDAR & TASK MANAGEMENT FUNCTIONS (Part 4)
// ============================================

/**
 * Get event type color
 */
function get_event_color($event_type) {
    $colors = [
        'Exam' => '#dc2626',
        'Assignment' => '#ea580c',
        'Submission' => '#d97706',
        'Lecture' => '#059669',
        'Personal' => '#7c3aed',
        'Other' => '#4f46e5'
    ];
    return $colors[$event_type] ?? '#4f46e5';
}

/**
 * Get event type icon
 */
function get_event_icon($event_type) {
    $icons = [
        'Exam' => 'bi-file-earmark-text',
        'Assignment' => 'bi-clipboard-check',
        'Submission' => 'bi-cloud-upload',
        'Lecture' => 'bi-book',
        'Personal' => 'bi-heart',
        'Other' => 'bi-calendar-event'
    ];
    return $icons[$event_type] ?? 'bi-calendar-event';
}

/**
 * Get priority badge class
 */
function get_priority_badge($priority) {
    $badges = [
        'Low' => 'bg-secondary',
        'Medium' => 'bg-warning',
        'High' => 'bg-danger'
    ];
    return $badges[$priority] ?? 'bg-secondary';
}

/**
 * Get task status badge class
 */
function get_task_status_badge($status) {
    $badges = [
        'Pending' => 'bg-secondary',
        'In Progress' => 'bg-info',
        'Completed' => 'bg-success'
    ];
    return $badges[$status] ?? 'bg-secondary';
}

/**
 * Get events for a specific date range
 */
function get_events_by_date_range($pdo, $user_id, $start_date, $end_date) {
    $stmt = $pdo->prepare("
        SELECT 
            ce.*,
            s.subject_name
        FROM calendar_events ce
        LEFT JOIN subjects s ON ce.subject_id = s.id
        WHERE ce.user_id = ?
        AND DATE(ce.start_datetime) BETWEEN ? AND ?
        ORDER BY ce.start_datetime ASC
    ");
    $stmt->execute([$user_id, $start_date, $end_date]);
    return $stmt->fetchAll();
}

/**
 * Get upcoming events
 */
function get_upcoming_events($pdo, $user_id, $limit = 5) {
    $stmt = $pdo->prepare("
        SELECT 
            ce.*,
            s.subject_name
        FROM calendar_events ce
        LEFT JOIN subjects s ON ce.subject_id = s.id
        WHERE ce.user_id = ?
        AND ce.start_datetime >= NOW()
        ORDER BY ce.start_datetime ASC
        LIMIT ?
    ");
    $stmt->execute([$user_id, $limit]);
    return $stmt->fetchAll();
}

/**
 * Get today's events
 */
function get_today_events($pdo, $user_id) {
    $today = date('Y-m-d');
    $stmt = $pdo->prepare("
        SELECT 
            ce.*,
            s.subject_name
        FROM calendar_events ce
        LEFT JOIN subjects s ON ce.subject_id = s.id
        WHERE ce.user_id = ?
        AND DATE(ce.start_datetime) = ?
        ORDER BY ce.start_datetime ASC
    ");
    $stmt->execute([$user_id, $today]);
    return $stmt->fetchAll();
}

/**
 * Get tasks by status
 */
function get_tasks_by_status($pdo, $user_id, $status = null) {
    if ($status) {
        $stmt = $pdo->prepare("
            SELECT 
                t.*,
                s.subject_name,
                top.topic_name,
                ce.title as event_title
            FROM tasks t
            LEFT JOIN subjects s ON t.subject_id = s.id
            LEFT JOIN topics top ON t.topic_id = top.id
            LEFT JOIN calendar_events ce ON t.event_id = ce.id
            WHERE t.user_id = ? AND t.status = ?
            ORDER BY 
                CASE 
                    WHEN t.due_date IS NULL THEN 1 
                    ELSE 0 
                END,
                t.due_date ASC,
                t.created_at DESC
        ");
        $stmt->execute([$user_id, $status]);
    } else {
        $stmt = $pdo->prepare("
            SELECT 
                t.*,
                s.subject_name,
                top.topic_name,
                ce.title as event_title
            FROM tasks t
            LEFT JOIN subjects s ON t.subject_id = s.id
            LEFT JOIN topics top ON t.topic_id = top.id
            LEFT JOIN calendar_events ce ON t.event_id = ce.id
            WHERE t.user_id = ?
            ORDER BY 
                CASE 
                    WHEN t.due_date IS NULL THEN 1 
                    ELSE 0 
                END,
                t.due_date ASC,
                t.created_at DESC
        ");
        $stmt->execute([$user_id]);
    }
    return $stmt->fetchAll();
}

/**
 * Get today's tasks
 */
function get_today_tasks($pdo, $user_id) {
    $today = date('Y-m-d');
    $stmt = $pdo->prepare("
        SELECT 
            t.*,
            s.subject_name,
            top.topic_name,
            ce.title as event_title
        FROM tasks t
        LEFT JOIN subjects s ON t.subject_id = s.id
        LEFT JOIN topics top ON t.topic_id = top.id
        LEFT JOIN calendar_events ce ON t.event_id = ce.id
        WHERE t.user_id = ?
        AND DATE(t.due_date) = ?
        AND t.status != 'Completed'
        ORDER BY t.priority DESC, t.due_date ASC
    ");
    $stmt->execute([$user_id, $today]);
    return $stmt->fetchAll();
}

/**
 * Get overdue tasks
 */
function get_overdue_tasks($pdo, $user_id) {
    $stmt = $pdo->prepare("
        SELECT 
            t.*,
            s.subject_name,
            top.topic_name,
            ce.title as event_title
        FROM tasks t
        LEFT JOIN subjects s ON t.subject_id = s.id
        LEFT JOIN topics top ON t.topic_id = top.id
        LEFT JOIN calendar_events ce ON t.event_id = ce.id
        WHERE t.user_id = ?
        AND t.due_date < NOW()
        AND t.status != 'Completed'
        ORDER BY t.due_date ASC
    ");
    $stmt->execute([$user_id]);
    return $stmt->fetchAll();
}

/**
 * Get task statistics
 */
function get_task_statistics($pdo, $user_id) {
    $stmt = $pdo->prepare("
        SELECT 
            COUNT(*) as total_tasks,
            SUM(CASE WHEN status = 'Pending' THEN 1 ELSE 0 END) as pending_tasks,
            SUM(CASE WHEN status = 'In Progress' THEN 1 ELSE 0 END) as in_progress_tasks,
            SUM(CASE WHEN status = 'Completed' THEN 1 ELSE 0 END) as completed_tasks,
            SUM(CASE WHEN due_date < NOW() AND status != 'Completed' THEN 1 ELSE 0 END) as overdue_tasks,
            SUM(CASE WHEN DATE(due_date) = CURDATE() AND status != 'Completed' THEN 1 ELSE 0 END) as today_tasks
        FROM tasks
        WHERE user_id = ?
    ");
    $stmt->execute([$user_id]);
    return $stmt->fetch();
}

/**
 * Get tasks associated with an event
 */
function get_event_tasks($pdo, $event_id, $user_id) {
    $stmt = $pdo->prepare("
        SELECT 
            t.*,
            s.subject_name,
            top.topic_name
        FROM tasks t
        LEFT JOIN subjects s ON t.subject_id = s.id
        LEFT JOIN topics top ON t.topic_id = top.id
        WHERE t.event_id = ? AND t.user_id = ?
        ORDER BY t.status ASC, t.priority DESC, t.due_date ASC
    ");
    $stmt->execute([$event_id, $user_id]);
    return $stmt->fetchAll();
}

/**
 * Check if user owns event
 */
function verify_event_ownership($pdo, $event_id, $user_id) {
    $stmt = $pdo->prepare("SELECT id FROM calendar_events WHERE id = ? AND user_id = ?");
    $stmt->execute([$event_id, $user_id]);
    return $stmt->fetch() !== false;
}

/**
 * Check if user owns task
 */
function verify_task_ownership($pdo, $task_id, $user_id) {
    $stmt = $pdo->prepare("SELECT id FROM tasks WHERE id = ? AND user_id = ?");
    $stmt->execute([$task_id, $user_id]);
    return $stmt->fetch() !== false;
}

/**
 * Format datetime for display
 */
function format_datetime($datetime) {
    if (empty($datetime)) {
        return 'N/A';
    }
    return date('M j, Y g:i A', strtotime($datetime));
}

/**
 * Format date only
 */
function format_date_only($datetime) {
    if (empty($datetime)) {
        return 'N/A';
    }
    return date('M j, Y', strtotime($datetime));
}

/**
 * Format time only
 */
function format_time_only($datetime) {
    if (empty($datetime)) {
        return 'N/A';
    }
    return date('g:i A', strtotime($datetime));
}

/**
 * Check if task is overdue
 */
function is_task_overdue($task) {
    if (empty($task['due_date']) || $task['status'] === 'Completed') {
        return false;
    }
    return strtotime($task['due_date']) < time();
}

/**
 * Get relative time (e.g., "2 hours ago", "in 3 days")
 */
function get_relative_time($datetime) {
    if (empty($datetime)) {
        return 'N/A';
    }
    
    $timestamp = strtotime($datetime);
    $diff = time() - $timestamp;
    $future = $diff < 0;
    $diff = abs($diff);
    
    $units = [
        31536000 => 'year',
        2592000 => 'month',
        604800 => 'week',
        86400 => 'day',
        3600 => 'hour',
        60 => 'minute',
        1 => 'second'
    ];
    
    foreach ($units as $seconds => $unit) {
        $value = floor($diff / $seconds);
        if ($value >= 1) {
            $plural = $value > 1 ? 's' : '';
            if ($future) {
                return "in $value $unit$plural";
            } else {
                return "$value $unit$plural ago";
            }
        }
    }
    
    return 'just now';
}
