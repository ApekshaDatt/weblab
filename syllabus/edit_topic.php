<?php
require_once '../includes/auth_check.php';
require_once '../config/database.php';
require_once '../includes/functions.php';

$user_id = $_SESSION['user_id'];
$topic_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$errors = [];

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
        $errors[] = 'Invalid request. Please try again.';
    } else {
        $topic_name = trim($_POST['topic_name'] ?? '');
        $description = trim($_POST['description'] ?? '');
        
        if (empty($topic_name)) {
            $errors[] = 'Topic name is required.';
        }
        
        if (empty($errors)) {
            $stmt = $pdo->prepare("
                UPDATE topics 
                SET topic_name = ?, description = ? 
                WHERE id = ?
            ");
            
            if ($stmt->execute([$topic_name, $description, $topic_id])) {
                set_flash('success', 'Topic updated successfully!');
                redirect('subject_details.php?subject_id=' . $topic['subject_id']);
            } else {
                $errors[] = 'Failed to update topic. Please try again.';
            }
        }
    }
} else {
    $_POST = $topic;
}

$page_title = 'Edit Topic';
$css_path = '../assets/css/style.css';
$active_page = 'syllabus';
include '../includes/header.php';
?>

<div class="dashboard-layout">
    <?php include '../includes/navbar.php'; ?>
    
    <div class="main-content">
        <div class="container-fluid">
            <div class="row">
                <div class="col-lg-8">
                    <div class="d-flex justify-content-between align-items-center mb-4">
                        <h2><i class="bi bi-pencil"></i> Edit Topic</h2>
                        <a href="subject_details.php?subject_id=<?php echo $topic['subject_id']; ?>" class="btn btn-secondary">
                            <i class="bi bi-arrow-left"></i> Back
                        </a>
                    </div>
                    
                    <?php if (!empty($errors)): ?>
                        <div class="alert alert-danger">
                            <ul class="mb-0">
                                <?php foreach ($errors as $error): ?>
                                    <li><?php echo escape($error); ?></li>
                                <?php endforeach; ?>
                            </ul>
                        </div>
                    <?php endif; ?>
                    
                    <div class="card dashboard-card">
                        <div class="card-body">
                            <form method="POST" action="">
                                <input type="hidden" name="csrf_token" value="<?php echo generate_csrf_token(); ?>">
                                
                                <div class="mb-3">
                                    <label for="topic_name" class="form-label">Topic Name <span class="text-danger">*</span></label>
                                    <input type="text" class="form-control" id="topic_name" name="topic_name" 
                                           value="<?php echo escape($_POST['topic_name'] ?? ''); ?>" required>
                                </div>
                                
                                <div class="mb-4">
                                    <label for="description" class="form-label">Description</label>
                                    <textarea class="form-control" id="description" name="description" rows="3"><?php echo escape($_POST['description'] ?? ''); ?></textarea>
                                </div>
                                
                                <div class="d-flex gap-2">
                                    <button type="submit" class="btn btn-primary">
                                        <i class="bi bi-check-circle"></i> Save Changes
                                    </button>
                                    <a href="subject_details.php?subject_id=<?php echo $topic['subject_id']; ?>" class="btn btn-secondary">Cancel</a>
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
