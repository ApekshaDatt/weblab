<?php
require_once '../includes/auth_check.php';
require_once '../config/database.php';
require_once '../includes/functions.php';

$user_id = $_SESSION['user_id'];
$unit_id = isset($_GET['unit_id']) ? (int)$_GET['unit_id'] : 0;
$errors = [];

// Get unit and verify ownership
$stmt = $pdo->prepare("
    SELECT u.*, s.user_id, s.id as subject_id, s.subject_name
    FROM units u 
    INNER JOIN subjects s ON u.subject_id = s.id 
    WHERE u.id = ? AND s.user_id = ?
");
$stmt->execute([$unit_id, $user_id]);
$unit = $stmt->fetch();

if (!$unit) {
    set_flash('error', 'Unit not found.');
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
                INSERT INTO topics (unit_id, topic_name, description, status) 
                VALUES (?, ?, ?, 'Not Started')
            ");
            
            if ($stmt->execute([$unit_id, $topic_name, $description])) {
                set_flash('success', 'Topic added successfully!');
                redirect('subject_details.php?subject_id=' . $unit['subject_id']);
            } else {
                $errors[] = 'Failed to add topic. Please try again.';
            }
        }
    }
}

$page_title = 'Add Topic';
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
                        <div>
                            <h2><i class="bi bi-plus-circle"></i> Add Topic</h2>
                            <p class="text-muted">
                                Adding to: <?php echo escape($unit['subject_name']); ?> - 
                                Unit <?php echo $unit['unit_number']; ?>: <?php echo escape($unit['unit_name']); ?>
                            </p>
                        </div>
                        <a href="subject_details.php?subject_id=<?php echo $unit['subject_id']; ?>" class="btn btn-secondary">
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
                                           value="<?php echo escape($_POST['topic_name'] ?? ''); ?>"
                                           placeholder="e.g., Introduction to Arrays, Loops in C++" required>
                                </div>
                                
                                <div class="mb-4">
                                    <label for="description" class="form-label">Description</label>
                                    <textarea class="form-control" id="description" name="description" rows="3"
                                              placeholder="Brief description of this topic..."><?php echo escape($_POST['description'] ?? ''); ?></textarea>
                                </div>
                                
                                <div class="alert alert-info">
                                    <i class="bi bi-info-circle"></i> New topics will be marked as "Not Started" by default.
                                </div>
                                
                                <div class="d-flex gap-2">
                                    <button type="submit" class="btn btn-primary">
                                        <i class="bi bi-check-circle"></i> Add Topic
                                    </button>
                                    <a href="subject_details.php?subject_id=<?php echo $unit['subject_id']; ?>" class="btn btn-secondary">Cancel</a>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
                
                <div class="col-lg-4">
                    <div class="card dashboard-card">
                        <div class="card-body">
                            <h5 class="card-title">About Topics</h5>
                            <p class="text-muted">Topics are the individual learning items within a unit.</p>
                            <ul class="text-muted">
                                <li>Add specific topics you need to study</li>
                                <li>Track status as you learn</li>
                                <li>Mark as: Not Started, In Progress, or Completed</li>
                            </ul>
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
