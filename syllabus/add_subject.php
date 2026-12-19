<?php
require_once '../includes/auth_check.php';
require_once '../config/database.php';
require_once '../includes/functions.php';

$user_id = $_SESSION['user_id'];
$semester_id = isset($_GET['semester_id']) ? (int)$_GET['semester_id'] : 0;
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
        $subject_name = trim($_POST['subject_name'] ?? '');
        $subject_code = trim($_POST['subject_code'] ?? '');
        $credits = !empty($_POST['credits']) ? (int)$_POST['credits'] : null;
        $description = trim($_POST['description'] ?? '');
        
        // Validation
        if (empty($subject_name)) {
            $errors[] = 'Subject name is required.';
        }
        
        // Insert
        if (empty($errors)) {
            $stmt = $pdo->prepare("
                INSERT INTO subjects (user_id, semester_id, subject_name, subject_code, credits, description) 
                VALUES (?, ?, ?, ?, ?, ?)
            ");
            
            if ($stmt->execute([$user_id, $semester_id, $subject_name, $subject_code, $credits, $description])) {
                set_flash('success', 'Subject added successfully!');
                redirect('subjects.php?semester_id=' . $semester_id);
            } else {
                $errors[] = 'Failed to add subject. Please try again.';
            }
        }
    }
}

$page_title = 'Add Subject';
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
                            <h2><i class="bi bi-plus-circle"></i> Add Subject</h2>
                            <p class="text-muted">
                                Adding to: 
                                <?php if (!empty($semester['semester_name'])): ?>
                                    <?php echo escape($semester['semester_name']); ?>
                                <?php else: ?>
                                    Semester <?php echo $semester['semester_number']; ?>
                                <?php endif; ?>
                            </p>
                        </div>
                        <a href="subjects.php?semester_id=<?php echo $semester_id; ?>" class="btn btn-secondary">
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
                                    <label for="subject_name" class="form-label">Subject Name <span class="text-danger">*</span></label>
                                    <input type="text" class="form-control" id="subject_name" name="subject_name" 
                                           value="<?php echo escape($_POST['subject_name'] ?? ''); ?>"
                                           placeholder="e.g., Data Structures, Web Development" required>
                                </div>
                                
                                <div class="mb-3">
                                    <label for="subject_code" class="form-label">Subject Code</label>
                                    <input type="text" class="form-control" id="subject_code" name="subject_code" 
                                           value="<?php echo escape($_POST['subject_code'] ?? ''); ?>"
                                           placeholder="e.g., CS301, WEB201">
                                </div>
                                
                                <div class="mb-3">
                                    <label for="credits" class="form-label">Credits</label>
                                    <input type="number" class="form-control" id="credits" name="credits" 
                                           value="<?php echo escape($_POST['credits'] ?? ''); ?>"
                                           min="0" max="20" placeholder="e.g., 3, 4">
                                </div>
                                
                                <div class="mb-4">
                                    <label for="description" class="form-label">Description</label>
                                    <textarea class="form-control" id="description" name="description" rows="3"
                                              placeholder="Brief description of this subject..."><?php echo escape($_POST['description'] ?? ''); ?></textarea>
                                </div>
                                
                                <div class="d-flex gap-2">
                                    <button type="submit" class="btn btn-primary">
                                        <i class="bi bi-check-circle"></i> Add Subject
                                    </button>
                                    <a href="subjects.php?semester_id=<?php echo $semester_id; ?>" class="btn btn-secondary">Cancel</a>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
                
                <div class="col-lg-4">
                    <div class="card dashboard-card">
                        <div class="card-body">
                            <h5 class="card-title">About Subjects</h5>
                            <p class="text-muted">Subjects are the courses you study in a semester.</p>
                            <ul class="text-muted">
                                <li>Add subject name and code</li>
                                <li>Specify credit hours if applicable</li>
                                <li>Each subject can have multiple units</li>
                                <li>Track progress for each subject separately</li>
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
