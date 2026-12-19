<?php
require_once '../includes/auth_check.php';
require_once '../config/database.php';
require_once '../includes/functions.php';

$user_id = $_SESSION['user_id'];
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
        $errors[] = 'Invalid request. Please try again.';
    } else {
        $semester_number = !empty($_POST['semester_number']) ? (int)$_POST['semester_number'] : 0;
        $academic_year = trim($_POST['academic_year'] ?? '');
        $semester_name = trim($_POST['semester_name'] ?? '');
        
        // Validation
        if ($semester_number < 1 || $semester_number > 12) {
            $errors[] = 'Please enter a valid semester number (1-12).';
        }
        
        // Check for duplicate
        if (empty($errors)) {
            $stmt = $pdo->prepare("SELECT id FROM semesters WHERE user_id = ? AND semester_number = ?");
            $stmt->execute([$user_id, $semester_number]);
            if ($stmt->fetch()) {
                $errors[] = 'You have already created this semester.';
            }
        }
        
        // Insert
        if (empty($errors)) {
            $stmt = $pdo->prepare("
                INSERT INTO semesters (user_id, semester_number, academic_year, semester_name) 
                VALUES (?, ?, ?, ?)
            ");
            
            if ($stmt->execute([$user_id, $semester_number, $academic_year, $semester_name])) {
                set_flash('success', 'Semester added successfully!');
                redirect('index.php');
            } else {
                $errors[] = 'Failed to add semester. Please try again.';
            }
        }
    }
}

$page_title = 'Add Semester';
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
                        <h2><i class="bi bi-plus-circle"></i> Add Semester</h2>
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
                                    <label for="semester_number" class="form-label">Semester Number <span class="text-danger">*</span></label>
                                    <select class="form-select" id="semester_number" name="semester_number" required>
                                        <option value="">Select Semester</option>
                                        <?php for ($i = 1; $i <= 12; $i++): ?>
                                            <option value="<?php echo $i; ?>" <?php echo (isset($_POST['semester_number']) && $_POST['semester_number'] == $i) ? 'selected' : ''; ?>>
                                                Semester <?php echo $i; ?>
                                            </option>
                                        <?php endfor; ?>
                                    </select>
                                </div>
                                
                                <div class="mb-3">
                                    <label for="academic_year" class="form-label">Academic Year</label>
                                    <input type="text" class="form-control" id="academic_year" name="academic_year" 
                                           value="<?php echo escape($_POST['academic_year'] ?? ''); ?>"
                                           placeholder="e.g., 2024-2025">
                                    <small class="text-muted">Optional: Enter the academic year for this semester</small>
                                </div>
                                
                                <div class="mb-4">
                                    <label for="semester_name" class="form-label">Semester Name</label>
                                    <input type="text" class="form-control" id="semester_name" name="semester_name" 
                                           value="<?php echo escape($_POST['semester_name'] ?? ''); ?>"
                                           placeholder="e.g., Fall Semester, Spring 2024">
                                    <small class="text-muted">Optional: Give a custom name to this semester</small>
                                </div>
                                
                                <div class="d-flex gap-2">
                                    <button type="submit" class="btn btn-primary">
                                        <i class="bi bi-check-circle"></i> Add Semester
                                    </button>
                                    <a href="index.php" class="btn btn-secondary">Cancel</a>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
                
                <div class="col-lg-4">
                    <div class="card dashboard-card">
                        <div class="card-body">
                            <h5 class="card-title">About Semesters</h5>
                            <p class="text-muted">Semesters help you organize your academic syllabus chronologically.</p>
                            <ul class="text-muted">
                                <li>Each semester can contain multiple subjects</li>
                                <li>Track progress for each semester separately</li>
                                <li>Add custom names for better organization</li>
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
