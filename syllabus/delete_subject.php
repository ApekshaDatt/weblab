<?php
require_once '../includes/auth_check.php';
require_once '../config/database.php';
require_once '../includes/functions.php';

$user_id = $_SESSION['user_id'];
$subject_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

// Get subject and verify ownership
$stmt = $pdo->prepare("SELECT * FROM subjects WHERE id = ? AND user_id = ?");
$stmt->execute([$subject_id, $user_id]);
$subject = $stmt->fetch();

if (!$subject) {
    set_flash('error', 'Subject not found.');
    redirect('index.php');
}

$stats = get_subject_stats($pdo, $subject_id, $user_id);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
        set_flash('error', 'Invalid request.');
        redirect('subjects.php?semester_id=' . $subject['semester_id']);
    }
    
    $stmt = $pdo->prepare("DELETE FROM subjects WHERE id = ? AND user_id = ?");
    if ($stmt->execute([$subject_id, $user_id])) {
        set_flash('success', 'Subject deleted successfully!');
    } else {
        set_flash('error', 'Failed to delete subject.');
    }
    redirect('subjects.php?semester_id=' . $subject['semester_id']);
}

$page_title = 'Delete Subject';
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
                                <h4 class="mt-3">Delete Subject?</h4>
                            </div>
                            
                            <div class="alert alert-danger">
                                <strong>Warning:</strong> This action cannot be undone!
                            </div>
                            
                            <p class="mb-3">You are about to delete:</p>
                            <ul>
                                <li><strong><?php echo escape($subject['subject_name']); ?></strong></li>
                                <li><?php echo $stats['total_units']; ?> unit(s)</li>
                                <li><?php echo $stats['total_topics']; ?> topic(s)</li>
                            </ul>
                            
                            <p class="text-danger"><strong>All associated data will be permanently deleted.</strong></p>
                            
                            <form method="POST" action="" class="mt-4">
                                <input type="hidden" name="csrf_token" value="<?php echo generate_csrf_token(); ?>">
                                <div class="d-flex gap-2">
                                    <button type="submit" class="btn btn-danger">
                                        <i class="bi bi-trash"></i> Yes, Delete Subject
                                    </button>
                                    <a href="subjects.php?semester_id=<?php echo $subject['semester_id']; ?>" class="btn btn-secondary">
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
