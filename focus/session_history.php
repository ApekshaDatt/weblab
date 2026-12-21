<?php
require_once '../includes/auth_check.php';
require_once '../config/database.php';
require_once '../includes/functions.php';

$user_id = $_SESSION['user_id'];

// Get filter parameters
$filter = $_GET['filter'] ?? 'all';
$subject_filter = isset($_GET['subject_id']) ? (int)$_GET['subject_id'] : null;
$sort = $_GET['sort'] ?? 'recent';

// Build query
$query = "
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
";

$params = [$user_id];

// Apply date filter
if ($filter === 'today') {
    $query .= " AND DATE(ss.start_time) = CURDATE()";
} elseif ($filter === 'yesterday') {
    $query .= " AND DATE(ss.start_time) = DATE_SUB(CURDATE(), INTERVAL 1 DAY)";
} elseif ($filter === 'week') {
    $query .= " AND ss.start_time >= DATE_SUB(NOW(), INTERVAL 7 DAY)";
} elseif ($filter === 'month') {
    $query .= " AND ss.start_time >= DATE_SUB(NOW(), INTERVAL 30 DAY)";
}

// Apply subject filter
if ($subject_filter) {
    $query .= " AND ss.subject_id = ?";
    $params[] = $subject_filter;
}

// Apply sorting
if ($sort === 'recent') {
    $query .= " ORDER BY ss.start_time DESC";
} elseif ($sort === 'oldest') {
    $query .= " ORDER BY ss.start_time ASC";
} elseif ($sort === 'longest') {
    $query .= " ORDER BY ss.duration_seconds DESC";
} elseif ($sort === 'shortest') {
    $query .= " ORDER BY ss.duration_seconds ASC";
}

$stmt = $pdo->prepare($query);
$stmt->execute($params);
$sessions = $stmt->fetchAll();

// Get subjects for filter
$stmt = $pdo->prepare("SELECT id, subject_name FROM subjects WHERE user_id = ? ORDER BY subject_name ASC");
$stmt->execute([$user_id]);
$subjects = $stmt->fetchAll();

$page_title = 'Study History';
$css_path = '../assets/css/style.css';
$active_page = 'focus';
include '../includes/header.php';
?>

<div class="dashboard-layout">
    <?php include '../includes/navbar.php'; ?>
    
    <div class="main-content">
        <div class="container-fluid">
            <?php display_flash(); ?>
            
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h2><i class="bi bi-clock-history"></i> Study History</h2>
                <div>
                    <a href="session_statistics.php" class="btn btn-outline-primary">
                        <i class="bi bi-graph-up"></i> Study Insights
                    </a>
                    <a href="index.php" class="btn btn-primary">
                        <i class="bi bi-play-fill"></i> Start Session
                    </a>
                </div>
            </div>
                <div>
                    <a href="session_statistics.php" class="btn btn-outline-primary">
                        <i class="bi bi-graph-up"></i> Statistics
                    </a>
                    <a href="index.php" class="btn btn-primary">
                        <i class="bi bi-play-fill"></i> Start Session
                    </a>
                </div>
            </div>
            
            <!-- Filters -->
            <div class="card dashboard-card mb-4">
                <div class="card-body">
                    <div class="row g-3">
                        <div class="col-md-4">
                            <label class="form-label">Date Range</label>
                            <select class="form-select" onchange="window.location.href='?filter=' + this.value + '&subject_id=<?php echo $subject_filter ?? ''; ?>&sort=<?php echo $sort; ?>'">
                                <option value="all" <?php echo $filter === 'all' ? 'selected' : ''; ?>>All Time</option>
                                <option value="today" <?php echo $filter === 'today' ? 'selected' : ''; ?>>Today</option>
                                <option value="yesterday" <?php echo $filter === 'yesterday' ? 'selected' : ''; ?>>Yesterday</option>
                                <option value="week" <?php echo $filter === 'week' ? 'selected' : ''; ?>>Last 7 Days</option>
                                <option value="month" <?php echo $filter === 'month' ? 'selected' : ''; ?>>Last 30 Days</option>
                            </select>
                        </div>
                        
                        <div class="col-md-4">
                            <label class="form-label">Subject</label>
                            <select class="form-select" onchange="window.location.href='?filter=<?php echo $filter; ?>&subject_id=' + this.value + '&sort=<?php echo $sort; ?>'">
                                <option value="">All Subjects</option>
                                <?php foreach ($subjects as $subject): ?>
                                    <option value="<?php echo $subject['id']; ?>" <?php echo $subject_filter == $subject['id'] ? 'selected' : ''; ?>>
                                        <?php echo escape($subject['subject_name']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        
                        <div class="col-md-4">
                            <label class="form-label">Sort By</label>
                            <select class="form-select" onchange="window.location.href='?filter=<?php echo $filter; ?>&subject_id=<?php echo $subject_filter ?? ''; ?>&sort=' + this.value">
                                <option value="recent" <?php echo $sort === 'recent' ? 'selected' : ''; ?>>Most Recent</option>
                                <option value="oldest" <?php echo $sort === 'oldest' ? 'selected' : ''; ?>>Oldest</option>
                                <option value="longest" <?php echo $sort === 'longest' ? 'selected' : ''; ?>>Longest Duration</option>
                                <option value="shortest" <?php echo $sort === 'shortest' ? 'selected' : ''; ?>>Shortest Duration</option>
                            </select>
                        </div>
                    </div>
                </div>
            </div>
            
            <?php if (count($sessions) > 0): ?>
                <!-- Sessions List -->
                <div class="row">
                    <?php foreach ($sessions as $session): ?>
                    <div class="col-md-6 col-lg-4 mb-3">
                        <div class="card dashboard-card session-history-card">
                            <div class="card-body">
                                <div class="d-flex justify-content-between align-items-start mb-2">
                                    <span class="badge bg-primary"><?php echo escape($session['session_type']); ?></span>
                                    <span class="text-muted small"><?php echo date('M j, Y', strtotime($session['start_time'])); ?></span>
                                </div>
                                
                                <?php if ($session['topic_name']): ?>
                                    <h6 class="card-title"><?php echo escape($session['topic_name']); ?></h6>
                                    <p class="text-muted small mb-2">
                                        <?php echo escape($session['subject_name']); ?>
                                        <?php if ($session['unit_name']): ?>
                                            • <?php echo escape($session['unit_name']); ?>
                                        <?php endif; ?>
                                    </p>
                                <?php elseif ($session['subject_name']): ?>
                                    <h6 class="card-title"><?php echo escape($session['subject_name']); ?></h6>
                                    <?php if ($session['unit_name']): ?>
                                        <p class="text-muted small mb-2"><?php echo escape($session['unit_name']); ?></p>
                                    <?php endif; ?>
                                <?php else: ?>
                                    <h6 class="card-title">General Study Session</h6>
                                <?php endif; ?>
                                
                                <div class="session-time-info">
                                    <div class="time-display">
                                        <i class="bi bi-clock"></i>
                                        <strong><?php echo format_time_hms($session['duration_seconds']); ?></strong>
                                    </div>
                                    <div class="time-range">
                                        <?php echo date('h:i A', strtotime($session['start_time'])); ?> - 
                                        <?php echo date('h:i A', strtotime($session['end_time'])); ?>
                                    </div>
                                </div>
                                
                                <a href="session_details.php?id=<?php echo $session['id']; ?>" class="btn btn-sm btn-outline-primary w-100 mt-2">
                                    <i class="bi bi-eye"></i> View Details
                                </a>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <!-- Empty State -->
                <div class="card dashboard-card">
                    <div class="card-body text-center py-5">
                        <div class="empty-state">
                            <i class="bi bi-clock-history"></i>
                            <h4>No Study Sessions Found</h4>
                            <p class="text-muted">
                                <?php if ($filter !== 'all' || $subject_filter): ?>
                                    Try adjusting your filters or start a new study session
                                <?php else: ?>
                                    Start your first study session to begin tracking your progress
                                <?php endif; ?>
                            </p>
                            <a href="index.php" class="btn btn-primary mt-3">
                                <i class="bi bi-play-fill"></i> Start Your First Session
                            </a>
                        </div>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php
$js_path = '../assets/js/script.js';
include '../includes/footer.php';
?>
