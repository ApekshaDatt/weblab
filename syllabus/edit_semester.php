<?php
require_once '../includes/auth_check.php';
require_once '../config/database.php';
require_once '../includes/functions.php';

$user_id = $_SESSION['user_id'];
$semester_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$errors = [];

// Get semester and verify ownership
$stmt = $pdo->prepare("SELECT * FROM semesters WHERE id = ? AND user_id = ?");
$stmt->execute([$semester_id, $user_id]);
$semester = $stmt->fetch();

if (!$semester) {
    set_flash('error', 'Semester not found.');
    redirect('index.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
        $errors[] = 'Invalid request. Please try again.';
    } else {
        $academic_year = trim($_POST['academic_year'] ?? '');
        $semester_name = trim($_POST['semester_name'] ?? '');
        
        // Update
        if (empty($errors)) {
            $stmt = $pdo->prepare("
                UPDATE semesters 
                SET academic_year = ?, semester_name = ? 
                WHERE id = ? AND user_id = ?
            ");
            
            if ($stmt->execute([$academic_year, $semester_name, $semester_id, $user_id])) {
                set_flash('success', 'Semester updated successfully!');
                redirect('index.php');
            } else {
                $errors[] = 'Failed to update semester. Please try again.';
            }
        }
    }
} else {
    $_POST = $semester;
}

$page_title = 'Edit Semester';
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
                        <h2><i class="bi bi-pencil"></i> Edit Semester</h2>
                        <a href="index.php" class="btn btn-secondary">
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
                                    <label class="form-label">Semester Number</label>
                                    <input type="text" class="form-control" value="Semester <?php echo $semester['semester_number']; ?>" disabled>
                                    <small class="text-muted">Semester number cannot be changed</small>
                                </div>
                                
                                <div class="mb-3">
                                    <label for="academic_year" class="form-label">Academic Year</label>
                                    <input type="text" class="form-control" id="academic_year" name="academic_year" 
                                           value="<?php echo escape($_POST['academic_year'] ?? ''); ?>"
                                           placeholder="e.g., 2024-2025">
                                </div>
                                
                                <div class="mb-4">
                                    <label for="semester_name" class="form-label">Semester Name</label>
                                    <input type="text" class="form-control" id="semester_name" name="semester_name" 
                                           value="<?php echo escape($_POST['semester_name'] ?? ''); ?>"
                                           placeholder="e.g., Fall Semester, Spring 2024">
                                </div>
                                
                                <div class="d-flex gap-2">
                                    <button type="submit" class="btn btn-primary">
                                        <i class="bi bi-check-circle"></i> Save Changes
                                    </button>
                                    <a href="index.php" class="btn btn-secondary">Cancel</a>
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
