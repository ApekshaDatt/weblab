<?php
require_once '../includes/auth_check.php';
require_once '../config/database.php';
require_once '../includes/functions.php';

$current_user = get_logged_in_user($pdo);
$profile_photo = get_profile_photo($current_user['profile_photo']);

$page_title = 'My Profile';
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
                <h2><i class="bi bi-person"></i> My Profile</h2>
                <a href="edit.php" class="btn btn-primary">
                    <i class="bi bi-pencil"></i> Edit Profile
                </a>
            </div>
            
            <div class="row">
                <div class="col-lg-4">
                    <div class="card dashboard-card">
                        <div class="card-body text-center">
                            <img src="<?php echo escape($profile_photo); ?>" alt="Profile Photo" class="profile-photo-display mb-3">
                            <h4><?php echo escape($current_user['full_name']); ?></h4>
                            <p class="text-muted"><?php echo escape($current_user['email']); ?></p>
                            
                            <?php if (!empty($current_user['bio'])): ?>
                                <div class="mt-3 pt-3 border-top text-start">
                                    <h6 class="text-muted mb-2">About Me</h6>
                                    <p><?php echo escape($current_user['bio']); ?></p>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
                
                <div class="col-lg-8">
                    <div class="card dashboard-card">
                        <div class="card-body">
                            <h5 class="card-title mb-4">Personal Information</h5>
                            
                            <div class="profile-info-grid">
                                <div class="profile-info-item">
                                    <label>Full Name</label>
                                    <p><?php echo escape($current_user['full_name']); ?></p>
                                </div>
                                
                                <div class="profile-info-item">
                                    <label>Email Address</label>
                                    <p><?php echo escape($current_user['email']); ?></p>
                                </div>
                                
                                <div class="profile-info-item">
                                    <label>College Name</label>
                                    <p><?php echo !empty($current_user['college_name']) ? escape($current_user['college_name']) : '<span class="text-muted">Not specified</span>'; ?></p>
                                </div>
                                
                                <div class="profile-info-item">
                                    <label>Course</label>
                                    <p><?php echo !empty($current_user['course']) ? escape($current_user['course']) : '<span class="text-muted">Not specified</span>'; ?></p>
                                </div>
                                
                                <div class="profile-info-item">
                                    <label>Branch</label>
                                    <p><?php echo !empty($current_user['branch']) ? escape($current_user['branch']) : '<span class="text-muted">Not specified</span>'; ?></p>
                                </div>
                                
                                <div class="profile-info-item">
                                    <label>Semester</label>
                                    <p><?php echo !empty($current_user['semester']) ? 'Semester ' . escape($current_user['semester']) : '<span class="text-muted">Not specified</span>'; ?></p>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="card dashboard-card mt-3">
                        <div class="card-body">
                            <h5 class="card-title mb-4">Account Information</h5>
                            
                            <div class="profile-info-grid">
                                <div class="profile-info-item">
                                    <label>Account Created</label>
                                    <p><?php echo format_date($current_user['created_at']); ?></p>
                                </div>
                                
                                <div class="profile-info-item">
                                    <label>Last Updated</label>
                                    <p><?php echo format_date($current_user['updated_at']); ?></p>
                                </div>
                            </div>
                            
                            <div class="mt-4">
                                <a href="change_password.php" class="btn btn-outline-secondary">
                                    <i class="bi bi-key"></i> Change Password
                                </a>
                            </div>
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
