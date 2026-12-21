<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/functions.php';

$current_user = get_logged_in_user($pdo);
$profile_photo = get_profile_photo($current_user['profile_photo'] ?? '');
?>

<!-- Sidebar -->
<div class="sidebar" id="sidebar">
    <div class="sidebar-header">
        <h4><i class="bi bi-book"></i> StudySpace</h4>
    </div>
    
    <nav class="sidebar-nav">
        <a href="../dashboard/index.php" class="sidebar-link <?php echo $active_page == 'dashboard' ? 'active' : ''; ?>">
            <i class="bi bi-speedometer2"></i> Dashboard
        </a>
        <a href="../syllabus/index.php" class="sidebar-link <?php echo $active_page == 'syllabus' ? 'active' : ''; ?>">
            <i class="bi bi-journal-text"></i> My Syllabus
        </a>
        <a href="../focus/index.php" class="sidebar-link <?php echo $active_page == 'focus' ? 'active' : ''; ?>">
            <i class="bi bi-clock-history"></i> Focus Room
        </a>
        <a href="../calendar/index.php" class="sidebar-link <?php echo $active_page == 'calendar' ? 'active' : ''; ?>">
            <i class="bi bi-calendar-event"></i> Academic Calendar
        </a>
        <a href="../focus/session_statistics.php" class="sidebar-link <?php echo $active_page == 'study_insights' ? 'active' : ''; ?>">
            <i class="bi bi-graph-up"></i> Study Insights
        </a>
        <a href="../profile/index.php" class="sidebar-link <?php echo $active_page == 'profile' ? 'active' : ''; ?>">
            <i class="bi bi-person"></i> My Profile
        </a>
    </nav>
    
    <div class="sidebar-footer">
        <form method="POST" action="../auth/logout.php">
            <input type="hidden" name="csrf_token" value="<?php echo generate_csrf_token(); ?>">
            <button type="submit" class="sidebar-link logout-link">
                <i class="bi bi-box-arrow-right"></i> Logout
            </button>
        </form>
    </div>
</div>

<!-- Top Navbar -->
<nav class="top-navbar">
    <button class="btn btn-link sidebar-toggle" id="sidebarToggle">
        <i class="bi bi-list"></i>
    </button>
    
    <div class="navbar-user">
        <div class="dropdown">
            <a href="#" class="d-flex align-items-center text-decoration-none dropdown-toggle" data-bs-toggle="dropdown">
                <img src="<?php echo escape($profile_photo); ?>" alt="Profile" class="navbar-avatar">
                <span class="ms-2"><?php echo escape($current_user['full_name']); ?></span>
            </a>
            <ul class="dropdown-menu dropdown-menu-end">
                <li><a class="dropdown-item" href="../profile/index.php"><i class="bi bi-person"></i> My Profile</a></li>
                <li><a class="dropdown-item" href="../profile/edit.php"><i class="bi bi-pencil"></i> Edit Profile</a></li>
                <li><a class="dropdown-item" href="../profile/change_password.php"><i class="bi bi-key"></i> Change Password</a></li>
                <li><hr class="dropdown-divider"></li>
                <li>
                    <form method="POST" action="../auth/logout.php" class="d-inline">
                        <input type="hidden" name="csrf_token" value="<?php echo generate_csrf_token(); ?>">
                        <button type="submit" class="dropdown-item"><i class="bi bi-box-arrow-right"></i> Logout</button>
                    </form>
                </li>
            </ul>
        </div>
    </div>
</nav>
