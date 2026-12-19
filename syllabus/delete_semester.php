<?php
require_once '../includes/auth_check.php';
require_once '../config/database.php';
require_once '../includes/functions.php';

$user_id = $_SESSION['user_id'];
$semester_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

// Get semester and verify ownership
$stmt = $pdo->prepare("SELECT * FROM semesters WHERE id = ? AND user_id = ?");
$stmt->execute([$semester_id, $user_id]);
$semester = $stmt->fetch();

if (!$semester) {
    set_flash('error', 'Semester not found.');
    redirect('index.php');
}

// Get stats for confirmation
$stats = get_semester_stats($pdo, $semester_id, $user_id);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
        set_flash('error', 'Invalid request.');
        redirect('index.php');
    }
    
    // Delete semester (cascade will delete subjects, units, topics)
    $stmt = $pdo->prepare("DELETE FROM semesters WHERE id = ? AND user_id = ?");
    if ($stmt->execute([$semester_id, $user_id])) {
        set_flash('success', 'Semester deleted successfully!');
    } else {
        set_flash('error', 'Failed to delete semester.');
    }
    redirect('index.php');
}

$page_title = 'Delete Semester';
$css_path = '../assets/css/style.css';
$active_page = 'syllabus';
include '../includes/header.php';
?>

<div class="dashboard-layout">
    <?php include '../includes/navbar.php'; ?>
    
    <div class="main-content">
        <div class="container-fluid">
            <div class="row justify-content-center">
                <div class="col-lg-6">
                    <div class="card dashboard-card border-danger">
                        <div class="card-body">
                            <div class="text-center mb-4">
                                <i class="bi bi-exclamation-triangle text-danger" style="font-size: 3rem;"></i>
                                <h4 class="mt-3">Delete Semester?</h4>
                            </div>
                            
                            <div class="alert alert-danger">
                                <strong>Warning:</strong> This action cannot be undone!
                            </div>
                            
                            <p class="mb-3">You are about to delete:</p>
                            <ul>
                                <li><strong>Semester <?php echo $semester['semester_number']; ?></strong>
                                    <?php if (!empty($semester['semester_name'])): ?>
                                        (<?php echo escape($semester['semester_name']); ?>)
                                    <?php endif; ?>
                                </li>
                                <li><?php echo $stats['total_subjects']; ?> subject(s)</li>
                                <li><?php echo $stats['total_topics']; ?> topic(s)</li>
                            </ul>
                            
                            <p class="text-danger"><strong>All associated data will be permanently deleted.</strong></p>
                            
                            <form method="POST" action="" class="mt-4">
                                <input type="hidden" name="csrf_token" value="<?php echo generate_csrf_token(); ?>">
                                <div class="d-flex gap-2">
                                    <button type="submit" class="btn btn-danger">
                                        <i class="bi bi-trash"></i> Yes, Delete Semester
                                    </button>
                                    <a href="index.php" class="btn btn-secondary">
                                        <i class="bi bi-x-circle"></i> Cancel
                                    </a>
                                </div>
                            </form>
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
