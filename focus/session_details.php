<?php
require_once '../includes/auth_check.php';
require_once '../config/database.php';
require_once '../includes/functions.php';

$user_id = $_SESSION['user_id'];
$session_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

// Get session and verify ownership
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
    WHERE ss.id = ? AND ss.user_id = ?
");
$stmt->execute([$session_id, $user_id]);
$session = $stmt->fetch();

if (!$session) {
    set_flash('error', 'Session not found.');
    redirect('index.php');
}

// Handle notes update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['notes'])) {
    if (verify_csrf_token($_POST['csrf_token'] ?? '')) {
        $notes = trim($_POST['notes']);
        $stmt = $pdo->prepare("UPDATE study_sessions SET notes = ? WHERE id = ? AND user_id = ?");
        if ($stmt->execute([$notes, $session_id, $user_id])) {
            set_flash('success', 'Notes saved successfully!');
            redirect('session_details.php?id=' . $session_id);
        }
    }
}

$page_title = 'Session Details';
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
                <h2><i class="bi bi-clock-history"></i> Session Details</h2>
                <div>
                    <a href="session_history.php" class="btn btn-secondary">
                        <i class="bi bi-arrow-left"></i> Back to History
                    </a>
                    <a href="index.php" class="btn btn-primary">
                        <i class="bi bi-play-fill"></i> Start New Session
                    </a>
                </div>
            </div>
            
            <div class="row">
                <div class="col-lg-8">
                    <div class="card dashboard-card">
                        <div class="card-body">
                            <?php if ($session['status'] === 'Completed'): ?>
                                <div class="alert alert-success">
                                    <i class="bi bi-check-circle"></i> Study Session Completed!
                                </div>
                            <?php endif; ?>
                            
                            <div class="session-details-grid">
                                <?php if ($session['subject_name']): ?>
                                <div class="detail-item">
                                    <label>Subject</label>
                                    <p><?php echo escape($session['subject_name']); ?></p>
                                </div>
                                <?php endif; ?>
                                
                                <?php if ($session['unit_name']): ?>
                                <div class="detail-item">
                                    <label>Unit</label>
                                    <p><?php echo escape($session['unit_name']); ?></p>
                                </div>
                                <?php endif; ?>
                                
                                <?php if ($session['topic_name']): ?>
                                <div class="detail-item">
                                    <label>Topic</label>
                                    <p><?php echo escape($session['topic_name']); ?></p>
                                </div>
                                <?php endif; ?>
                                
                                <div class="detail-item">
                                    <label>Session Type</label>
                                    <p><span class="badge bg-primary"><?php echo escape($session['session_type']); ?></span></p>
                                </div>
                                
                                <div class="detail-item">
                                    <label>Date</label>
                                    <p><?php echo date('F j, Y', strtotime($session['start_time'])); ?></p>
                                </div>
                                
                                <div class="detail-item">
                                    <label>Start Time</label>
                                    <p><?php echo date('h:i A', strtotime($session['start_time'])); ?></p>
                                </div>
                                
                                <?php if ($session['end_time']): ?>
                                <div class="detail-item">
                                    <label>End Time</label>
                                    <p><?php echo date('h:i A', strtotime($session['end_time'])); ?></p>
                                </div>
                                <?php endif; ?>
                                
                                <div class="detail-item">
                                    <label>Study Duration</label>
                                    <p class="text-success fw-bold"><?php echo format_time_hms($session['duration_seconds']); ?></p>
                                </div>
                                
                                <?php if ($session['paused_duration'] > 0): ?>
                                <div class="detail-item">
                                    <label>Paused Duration</label>
                                    <p><?php echo format_time_hms($session['paused_duration']); ?></p>
                                </div>
                                <?php endif; ?>
                            </div>
                            
                            <div class="mt-4">
                                <h5>Session Notes</h5>
                                <form method="POST" action="">
                                    <input type="hidden" name="csrf_token" value="<?php echo generate_csrf_token(); ?>">
                                    <textarea class="form-control" name="notes" rows="4" 
                                              placeholder="Add notes about this study session..."><?php echo escape($session['notes'] ?? ''); ?></textarea>
                                    <button type="submit" class="btn btn-primary mt-2">
                                        <i class="bi bi-save"></i> Save Notes
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="col-lg-4">
                    <div class="card dashboard-card">
                        <div class="card-body text-center">
                            <div class="session-duration-display">
                                <div class="duration-large">
                                    <?php echo format_time_hms($session['duration_seconds']); ?>
                                </div>
                                <p class="text-muted">Total Study Time</p>
                            </div>
                        </div>
                    </div>
                    
                    <div class="card dashboard-card mt-3">
                        <div class="card-body">
                            <h6>Quick Actions</h6>
                            <div class="d-grid gap-2">
                                <a href="session_history.php" class="btn btn-outline-primary">
                                    <i class="bi bi-clock-history"></i> View All Sessions
                                </a>
                                <a href="session_statistics.php" class="btn btn-outline-primary">
                                    <i class="bi bi-graph-up"></i> View Statistics
                                </a>
                                <a href="index.php" class="btn btn-primary">
                                    <i class="bi bi-play-fill"></i> Start New Session
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php
$js_path = '../assets/js/script.js';
include '../includes/footer.php';
?>
