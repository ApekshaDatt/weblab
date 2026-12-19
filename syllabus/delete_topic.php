<?php
require_once '../includes/auth_check.php';
require_once '../config/database.php';
require_once '../includes/functions.php';

$user_id = $_SESSION['user_id'];
$topic_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

// Get topic and verify ownership
$stmt = $pdo->prepare("
    SELECT t.*, u.id as unit_id, s.id as subject_id, s.user_id
    FROM topics t
    INNER JOIN units u ON t.unit_id = u.id
    INNER JOIN subjects s ON u.subject_id = s.id
    WHERE t.id = ? AND s.user_id = ?
");
$stmt->execute([$topic_id, $user_id]);
$topic = $stmt->fetch();

if (!$topic) {
    set_flash('error', 'Topic not found.');
    redirect('index.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
        set_flash('error', 'Invalid request.');
        redirect('subject_details.php?subject_id=' . $topic['subject_id']);
    }
    
    $stmt = $pdo->prepare("DELETE FROM topics WHERE id = ?");
    if ($stmt->execute([$topic_id])) {
        set_flash('success', 'Topic deleted successfully!');
    } else {
        set_flash('error', 'Failed to delete topic.');
    }
    redirect('subject_details.php?subject_id=' . $topic['subject_id']);
}

$page_title = 'Delete Topic';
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
                                <h4 class="mt-3">Delete Topic?</h4>
                            </div>
                            
                            <div class="alert alert-danger">
                                <strong>Warning:</strong> This action cannot be undone!
                            </div>
                            
                            <p class="mb-3">You are about to delete:</p>
                            <p><strong><?php echo escape($topic['topic_name']); ?></strong></p>
                            <?php if (!empty($topic['description'])): ?>
                                <p class="text-muted"><?php echo escape($topic['description']); ?></p>
                            <?php endif; ?>
                            
                            <form method="POST" action="" class="mt-4">
                                <input type="hidden" name="csrf_token" value="<?php echo generate_csrf_token(); ?>">
                                <div class="d-flex gap-2">
                                    <button type="submit" class="btn btn-danger">
                                        <i class="bi bi-trash"></i> Yes, Delete Topic
                                    </button>
                                    <a href="subject_details.php?subject_id=<?php echo $topic['subject_id']; ?>" class="btn btn-secondary">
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
