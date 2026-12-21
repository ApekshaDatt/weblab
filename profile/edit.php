<?php
require_once '../includes/auth_check.php';
require_once '../config/database.php';
require_once '../includes/functions.php';

$current_user = get_logged_in_user($pdo);
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Validate CSRF token
    if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
        $errors[] = 'Invalid request. Please try again.';
    } else {
        $full_name = trim($_POST['full_name'] ?? '');
        $college_name = trim($_POST['college_name'] ?? '');
        $course = trim($_POST['course'] ?? '');
        $branch = trim($_POST['branch'] ?? '');
        $semester = !empty($_POST['semester']) ? (int)$_POST['semester'] : null;
        $bio = trim($_POST['bio'] ?? '');
        
        // Validation
        if (empty($full_name)) {
            $errors[] = 'Full name is required.';
        }
        
        if (strlen($bio) > 255) {
            $errors[] = 'Bio must not exceed 255 characters.';
        }
        
        // Handle profile photo upload
        $profile_photo = $current_user['profile_photo'];
        if (!empty($_FILES['profile_photo']['name'])) {
            $upload_result = upload_profile_photo($_FILES['profile_photo']);
            
            if ($upload_result['success']) {
                // Delete old photo if exists
                if (!empty($current_user['profile_photo'])) {
                    delete_profile_photo($current_user['profile_photo']);
                }
                $profile_photo = $upload_result['filename'];
            } else {
                $errors[] = $upload_result['message'];
            }
        }
        
        // Update database if no errors
        if (empty($errors)) {
            $stmt = $pdo->prepare("
                UPDATE users 
                SET full_name = ?, college_name = ?, course = ?, branch = ?, semester = ?, bio = ?, profile_photo = ? 
                WHERE id = ?
            ");
            
            if ($stmt->execute([$full_name, $college_name, $course, $branch, $semester, $bio, $profile_photo, $_SESSION['user_id']])) {
                $_SESSION['user_name'] = $full_name;
                set_flash('success', 'Profile updated successfully!');
                redirect('index.php');
            } else {
                $errors[] = 'Failed to update profile. Please try again.';
            }
        }
    }
} else {
    // Pre-populate form with current data
    $_POST = $current_user;
}

$profile_photo = get_profile_photo($current_user['profile_photo']);

$page_title = 'Edit Profile';
$css_path = '../assets/css/style.css';
$active_page = 'profile';
include '../includes/header.php';
?>

<div class="dashboard-layout">
    <?php include '../includes/navbar.php'; ?>
    
    <div class="main-content">
        <div class="container-fluid">
            <?php display_flash(); ?>
            
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h2><i class="bi bi-pencil"></i> Edit Profile</h2>
                <a href="index.php" class="btn btn-secondary">
                    <i class="bi bi-arrow-left"></i> Back to Profile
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
            
            <div class="row">
                <div class="col-lg-8">
                    <div class="card dashboard-card">
                        <div class="card-body">
                            <form method="POST" action="" enctype="multipart/form-data">
                                <input type="hidden" name="csrf_token" value="<?php echo generate_csrf_token(); ?>">
                                
                                <div class="mb-4 text-center">
                                    <img src="<?php echo escape($profile_photo); ?>" alt="Profile Photo" 
                                         class="profile-photo-preview mb-3" id="photoPreview">
                                    <div>
                                        <label for="profile_photo" class="btn btn-outline-primary">
                                            <i class="bi bi-camera"></i> Change Photo
                                        </label>
                                        <input type="file" class="d-none" id="profile_photo" name="profile_photo" 
                                               accept="image/jpeg,image/jpg,image/png,image/webp">
                                        <p class="text-muted mt-2 mb-0">JPG, JPEG, PNG or WebP (Max 2MB)</p>
                                    </div>
                                </div>
                                
                                <div class="mb-3">
                                    <label for="full_name" class="form-label">Full Name <span class="text-danger">*</span></label>
                                    <input type="text" class="form-control" id="full_name" name="full_name" 
                                           value="<?php echo escape($_POST['full_name'] ?? ''); ?>" required>
                                </div>
                                
                                <div class="mb-3">
                                    <label for="email" class="form-label">Email Address</label>
                                    <input type="email" class="form-control" id="email" 
                                           value="<?php echo escape($current_user['email']); ?>" disabled>
                                    <small class="text-muted">Email cannot be changed</small>
                                </div>
                                
                                <div class="mb-3">
                                    <label for="college_name" class="form-label">College Name</label>
                                    <input type="text" class="form-control" id="college_name" name="college_name" 
                                           value="<?php echo escape($_POST['college_name'] ?? ''); ?>">
                                </div>
                                
                                <div class="mb-3">
                                    <label for="course" class="form-label">Course</label>
                                    <input type="text" class="form-control" id="course" name="course" 
                                           value="<?php echo escape($_POST['course'] ?? ''); ?>" 
                                           placeholder="e.g., Computer Science, Engineering">
                                </div>
                                
                                <div class="mb-3">
                                    <label for="branch" class="form-label">Branch</label>
                                    <input type="text" class="form-control" id="branch" name="branch" 
                                           value="<?php echo escape($_POST['branch'] ?? ''); ?>" 
                                           placeholder="e.g., Software Engineering, Electronics">
                                </div>
                                
                                <div class="mb-3">
                                    <label for="semester" class="form-label">Semester</label>
                                    <select class="form-select" id="semester" name="semester">
                                        <option value="">Select Semester</option>
                                        <?php for ($i = 1; $i <= 8; $i++): ?>
                                            <option value="<?php echo $i; ?>" <?php echo (isset($_POST['semester']) && $_POST['semester'] == $i) ? 'selected' : ''; ?>>
                                                Semester <?php echo $i; ?>
                                            </option>
                                        <?php endfor; ?>
                                    </select>
                                </div>
                                
                                <div class="mb-4">
                                    <label for="bio" class="form-label">Bio</label>
                                    <textarea class="form-control" id="bio" name="bio" rows="3" 
                                              maxlength="255" placeholder="Tell us something about yourself..."><?php echo escape($_POST['bio'] ?? ''); ?></textarea>
                                    <small class="text-muted">Maximum 255 characters</small>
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
                
                <div class="col-lg-4">
                    <div class="card dashboard-card">
                        <div class="card-body">
                            <h5 class="card-title">Profile Tips</h5>
                            <ul class="text-muted">
                                <li>Use a clear profile photo</li>
                                <li>Keep your information up to date</li>
                                <li>Add a bio to personalize your profile</li>
                                <li>Complete all fields for better experience</li>
                            </ul>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
// Preview image before upload
document.getElementById('profile_photo').addEventListener('change', function(e) {
    const file = e.target.files[0];
    if (file) {
        const reader = new FileReader();
        reader.onload = function(e) {
            document.getElementById('photoPreview').src = e.target.result;
        }
        reader.readAsDataURL(file);
    }
});
</script>

<?php
$js_path = '../assets/js/script.js';
include '../includes/footer.php';
?>
