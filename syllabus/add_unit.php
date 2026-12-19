<?php
require_once '../includes/auth_check.php';
require_once '../config/database.php';
require_once '../includes/functions.php';

$user_id = $_SESSION['user_id'];
$subject_id = isset($_GET['subject_id']) ? (int)$_GET['subject_id'] : 0;
$errors = [];

// Get subject and verify ownership
$stmt = $pdo->prepare("SELECT * FROM subjects WHERE id = ? AND user_id = ?");
$stmt->execute([$subject_id, $user_id]);
$subject = $stmt->fetch();

if (!$subject) {
    set_flash('error', 'Subject not found.');
    redirect('index.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
        $errors[] = 'Invalid request. Please try again.';
    } else {
        $unit_number = !empty($_POST['unit_number']) ? (int)$_POST['unit_number'] : 0;
        $unit_name = trim($_POST['unit_name'] ?? '');
        $description = trim($_POST['description'] ?? '');
        
        if ($unit_number < 1) {
            $errors[] = 'Please enter a valid unit number.';
        }
        
        if (empty($unit_name)) {
            $errors[] = 'Unit name is required.';
        }
        
        if (empty($errors)) {
            $stmt = $pdo->prepare("
                INSERT INTO units (subject_id, unit_number, unit_name, description) 
                VALUES (?, ?, ?, ?)
            ");
            
            if ($stmt->execute([$subject_id, $unit_number, $unit_name, $description])) {
                set_flash('success', 'Unit added successfully!');
                redirect('subject_details.php?subject_id=' . $subject_id);
            } else {
                $errors[] = 'Failed to add unit. Please try again.';
            }
        }
    }
}

$page_title = 'Add Unit';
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
                            <h2><i class="bi bi-plus-circle"></i> Add Unit</h2>
                            <p class="text-muted">Adding to: <?php echo escape($subject['subject_name']); ?></p>
                        </div>
                        <a href="subject_details.php?subject_id=<?php echo $subject_id; ?>" class="btn btn-secondary">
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
                                    <label for="unit_number" class="form-label">Unit Number <span class="text-danger">*</span></label>
                                    <input type="number" class="form-control" id="unit_number" name="unit_number" 
                                           value="<?php echo escape($_POST['unit_number'] ?? ''); ?>"
                                           min="1" required placeholder="e.g., 1, 2, 3">
                                </div>
                                
                                <div class="mb-3">
                                    <label for="unit_name" class="form-label">Unit Name <span class="text-danger">*</span></label>
                                    <input type="text" class="form-control" id="unit_name" name="unit_name" 
                                           value="<?php echo escape($_POST['unit_name'] ?? ''); ?>"
                                           placeholder="e.g., Introduction, Arrays and Strings" required>
                                </div>
                                
                                <div class="mb-4">
                                    <label for="description" class="form-label">Description</label>
                                    <textarea class="form-control" id="description" name="description" rows="3"
                                              placeholder="Brief description of this unit..."><?php echo escape($_POST['description'] ?? ''); ?></textarea>
                                </div>
                                
                                <div class="d-flex gap-2">
                                    <button type="submit" class="btn btn-primary">
                                        <i class="bi bi-check-circle"></i> Add Unit
                                    </button>
                                    <a href="subject_details.php?subject_id=<?php echo $subject_id; ?>" class="btn btn-secondary">Cancel</a>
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
