<?php
require_once '../includes/auth_check.php';
require_once '../config/database.php';
require_once '../includes/functions.php';

$current_user = get_current_user($pdo);
$profile_photo = get_profile_photo($current_user['profile_photo']);

// Get syllabus overview stats
$syllabus_stats = get_overall_stats($pdo, $_SESSION['user_id']);

// Get study statistics
$study_stats = get_study_statistics($pdo, $_SESSION['user_id']);
$recent_session = get_recent_sessions($pdo, $_SESSION['user_id'], 1);

// Get calendar and task statistics
$upcoming_events = get_upcoming_events($pdo, $_SESSION['user_id'], 3);
$task_stats = get_task_statistics($pdo, $_SESSION['user_id']);
$today_tasks = get_today_tasks($pdo, $_SESSION['user_id']);

$page_title = 'Dashboard';
$css_path = '../assets/css/style.css';
$active_page = 'dashboard';
include '../includes/header.php';
?>

<div class="dashboard-layout">
    <?php include '../includes/navbar.php'; ?>
    
    <div class="main-content">
        <div class="container-fluid">
            <?php display_flash(); ?>
            
            <!-- Welcome Header -->
            <div class="welcome-header">
                <div>
                    <h1>Welcome back, <?php echo escape($current_user['full_name']); ?>! 👋</h1>
                    <p class="text-muted">Ready to make today productive? Let's achieve your academic goals together.</p>
                </div>
            </div>
            
            <!-- Profile Summary Card -->
            <div class="row mt-4">
                <div class="col-lg-8">
                    <div class="card dashboard-card">
                        <div class="card-body">
                            <div class="d-flex align-items-center mb-4">
                                <img src="<?php echo escape($profile_photo); ?>" alt="Profile" class="profile-avatar-large">
                                <div class="ms-3">
                                    <h3 class="mb-1"><?php echo escape($current_user['full_name']); ?></h3>
                                    <p class="text-muted mb-1"><?php echo escape($current_user['email']); ?></p>
                                    <?php if (!empty($current_user['college_name'])): ?>
                                        <p class="text-muted mb-0">
                                            <i class="bi bi-building"></i> <?php echo escape($current_user['college_name']); ?>
                                        </p>
                                    <?php endif; ?>
                                </div>
                            </div>
                            
                            <div class="row">
                                <?php if (!empty($current_user['course'])): ?>
                                <div class="col-md-4 mb-3">
                                    <div class="info-item">
                                        <i class="bi bi-journal-code text-primary"></i>
                                        <div>
                                            <small class="text-muted">Course</small>
                                            <p class="mb-0"><?php echo escape($current_user['course']); ?></p>
                                        </div>
                                    </div>
                                </div>
                                <?php endif; ?>
                                
                                <?php if (!empty($current_user['branch'])): ?>
                                <div class="col-md-4 mb-3">
                                    <div class="info-item">
                                        <i class="bi bi-diagram-3 text-success"></i>
                                        <div>
                                            <small class="text-muted">Branch</small>
                                            <p class="mb-0"><?php echo escape($current_user['branch']); ?></p>
                                        </div>
                                    </div>
                                </div>
                                <?php endif; ?>
                                
                                <?php if (!empty($current_user['semester'])): ?>
                                <div class="col-md-4 mb-3">
                                    <div class="info-item">
                                        <i class="bi bi-calendar3 text-info"></i>
                                        <div>
                                            <small class="text-muted">Semester</small>
                                            <p class="mb-0">Semester <?php echo escape($current_user['semester']); ?></p>
                                        </div>
                                    </div>
                                </div>
                                <?php endif; ?>
                            </div>
                            
                            <?php if (!empty($current_user['bio'])): ?>
                            <div class="mt-3 pt-3 border-top">
                                <small class="text-muted">About Me</small>
                                <p class="mb-0"><?php echo escape($current_user['bio']); ?></p>
                            </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
                
                <div class="col-lg-4">
                    <!-- Study Focus Widget -->
                    <?php if ($study_stats['total_sessions'] > 0): ?>
                        <div class="card dashboard-card mb-3">
                            <div class="card-body">
                                <h5 class="card-title"><i class="bi bi-clock-history"></i> Study Progress</h5>
                                <div class="text-center my-3">
                                    <div class="stat-large" style="font-size: 2.5rem;">
                                        <?php echo format_time_hms($study_stats['today_time']); ?>
                                    </div>
                                    <p class="text-muted">Study Time Today</p>
                                </div>
                                <div class="d-flex justify-content-between text-center mb-3">
                                    <div>
                                        <h5 class="mb-0"><?php echo $study_stats['total_sessions']; ?></h5>
                                        <small class="text-muted">Total Sessions</small>
                                    </div>
                                    <div>
                                        <h5 class="mb-0"><?php echo format_time_hms($study_stats['week_time']); ?></h5>
                                        <small class="text-muted">This Week</small>
                                    </div>
                                </div>
                                <?php if (!empty($recent_session)): ?>
                                    <div class="alert alert-info mb-3">
                                        <small><strong>Last Session:</strong><br>
                                        <?php 
                                        $rs = $recent_session[0];
                                        echo $rs['topic_name'] ? escape($rs['topic_name']) : 'General Study';
                                        ?><br>
                                        <?php echo format_time_hms($rs['duration_seconds']); ?> • <?php echo date('M j', strtotime($rs['start_time'])); ?>
                                        </small>
                                    </div>
                                <?php endif; ?>
                                <a href="../focus/index.php" class="btn btn-primary w-100">
                                    <i class="bi bi-play-fill"></i> Start Studying
                                </a>
                            </div>
                        </div>
                    <?php else: ?>
                        <div class="card dashboard-card mb-3">
                            <div class="card-body text-center">
                                <i class="bi bi-clock-history" style="font-size: 3rem; color: var(--primary-color);"></i>
                                <h5 class="mt-3">Focus Room</h5>
                                <p class="text-muted">Track your study time and stay focused on your academic goals</p>
                                <a href="../focus/index.php" class="btn btn-primary mt-2">
                                    <i class="bi bi-play-fill"></i> Start Your First Session
                                </a>
                            </div>
                        </div>
                    <?php endif; ?>
                    
                    <!-- Syllabus Overview Widget -->
                    <?php if ($syllabus_stats['total_topics'] > 0): ?>
                        <div class="card dashboard-card mb-3">
                            <div class="card-body">
                                <h5 class="card-title"><i class="bi bi-journal-text"></i> Syllabus Progress</h5>
                                <div class="text-center my-3">
                                    <h2 class="mb-0"><?php echo $syllabus_stats['progress']; ?>%</h2>
                                    <p class="text-muted">Overall Completion</p>
                                </div>
                                <div class="progress mb-3">
                                    <div class="progress-bar bg-<?php echo get_progress_color($syllabus_stats['progress']); ?>" 
                                         style="width: <?php echo $syllabus_stats['progress']; ?>%"></div>
                                </div>
                                <div class="d-flex justify-content-between text-center">
                                    <div>
                                        <h5 class="mb-0"><?php echo $syllabus_stats['total_subjects']; ?></h5>
                                        <small class="text-muted">Subjects</small>
                                    </div>
                                    <div>
                                        <h5 class="mb-0"><?php echo $syllabus_stats['completed_topics']; ?></h5>
                                        <small class="text-muted">Completed</small>
                                    </div>
                                    <div>
                                        <h5 class="mb-0"><?php echo $syllabus_stats['total_topics']; ?></h5>
                                        <small class="text-muted">Total Topics</small>
                                    </div>
                                </div>
                                <a href="../syllabus/index.php" class="btn btn-sm btn-primary w-100 mt-3">
                                    <i class="bi bi-arrow-right-circle"></i> View Full Syllabus
                                </a>
                            </div>
                        </div>
                    <?php else: ?>
                        <div class="card dashboard-card mb-3">
                            <div class="card-body text-center">
                                <i class="bi bi-journal-text" style="font-size: 3rem; color: var(--primary-color);"></i>
                                <h5 class="mt-3">Start Your Syllabus</h5>
                                <p class="text-muted">Organize your academic structure and track your learning progress</p>
                                <a href="../syllabus/index.php" class="btn btn-primary mt-2">
                                    <i class="bi bi-plus-circle"></i> Get Started
                                </a>
                            </div>
                        </div>
                    <?php endif; ?>
                    
                    <!-- Upcoming Events Widget -->
                    <div class="card dashboard-card mb-3">
                        <div class="card-header d-flex justify-content-between align-items-center">
                            <h6 class="mb-0"><i class="bi bi-calendar-event"></i> Upcoming Events</h6>
                            <a href="../calendar/index.php" class="btn btn-sm btn-outline-primary">View All</a>
                        </div>
                        <div class="card-body">
                            <?php if (count($upcoming_events) > 0): ?>
                                <?php foreach ($upcoming_events as $event): ?>
                                    <div class="mb-2 pb-2 border-bottom">
                                        <a href="../calendar/event_details.php?id=<?php echo $event['id']; ?>" class="text-decoration-none">
                                            <small class="d-flex align-items-center">
                                                <span class="badge me-2" style="background-color: <?php echo escape(get_event_color($event['event_type'])); ?>;">
                                                    <?php echo escape($event['event_type']); ?>
                                                </span>
                                                <strong><?php echo escape($event['title']); ?></strong>
                                            </small>
                                            <small class="text-muted d-block mt-1">
                                                <i class="bi bi-calendar"></i> <?php echo format_date_only($event['start_datetime']); ?>
                                            </small>
                                        </a>
                                    </div>
                                <?php endforeach; ?>
                                <a href="../calendar/add_event.php" class="btn btn-sm btn-primary w-100 mt-2">
                                    <i class="bi bi-plus-circle"></i> Add Event
                                </a>
                            <?php else: ?>
                                <p class="text-muted text-center mb-3">No upcoming events</p>
                                <a href="../calendar/add_event.php" class="btn btn-sm btn-primary w-100">
                                    <i class="bi bi-plus-circle"></i> Add First Event
                                </a>
                            <?php endif; ?>
                        </div>
                    </div>
                    
                    <!-- Tasks Widget -->
                    <div class="card dashboard-card mb-3">
                        <div class="card-header d-flex justify-content-between align-items-center">
                            <h6 class="mb-0"><i class="bi bi-list-check"></i> Tasks</h6>
                            <a href="../tasks/index.php" class="btn btn-sm btn-outline-primary">View All</a>
                        </div>
                        <div class="card-body">
                            <div class="row text-center mb-3">
                                <div class="col-4">
                                    <h4 class="mb-0 text-warning"><?php echo $task_stats['pending_tasks']; ?></h4>
                                    <small class="text-muted">Pending</small>
                                </div>
                                <div class="col-4">
                                    <h4 class="mb-0 text-danger"><?php echo $task_stats['overdue_tasks']; ?></h4>
                                    <small class="text-muted">Overdue</small>
                                </div>
                                <div class="col-4">
                                    <h4 class="mb-0 text-success"><?php echo $task_stats['completed_tasks']; ?></h4>
                                    <small class="text-muted">Done</small>
                                </div>
                            </div>
                            <?php if (count($today_tasks) > 0): ?>
                                <div class="alert alert-info mb-3">
                                    <small><strong><?php echo count($today_tasks); ?> task(s) due today!</strong></small>
                                </div>
                            <?php endif; ?>
                            <a href="../tasks/add_task.php" class="btn btn-sm btn-primary w-100">
                                <i class="bi bi-plus-circle"></i> Add Task
                            </a>
                        </div>
                    </div>
                    
                    <div class="card dashboard-card">
                        <div class="card-body">
                            <h5 class="card-title mb-3">Quick Actions</h5>
                            <div class="d-grid gap-2">
                                <a href="../focus/index.php" class="btn btn-outline-primary">
                                    <i class="bi bi-clock-history"></i> Focus Room
                                </a>
                                <a href="../syllabus/index.php" class="btn btn-outline-primary">
                                    <i class="bi bi-journal-text"></i> My Syllabus
                                </a>
                                <a href="../profile/edit.php" class="btn btn-outline-primary">
                                    <i class="bi bi-pencil"></i> Edit Profile
                                </a>
                                <a href="../profile/change_password.php" class="btn btn-outline-secondary">
                                    <i class="bi bi-key"></i> Change Password
                                </a>
                            </div>
                        </div>
                    </div>
                    
                    <div class="card dashboard-card mt-3">
                        <div class="card-body">
                            <h5 class="card-title mb-3">Account Info</h5>
                            <p class="mb-2">
                                <small class="text-muted">Member since</small><br>
                                <strong><?php echo format_date($current_user['created_at']); ?></strong>
                            </p>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Coming Soon Features -->
            <div class="row mt-4">
                <div class="col-12">
                    <h4 class="mb-3">Coming Soon to StudySpace</h4>
                </div>
                
                <div class="col-md-6 col-lg-3 mb-3">
                    <div class="card feature-card">
                        <div class="card-body text-center">
                            <div class="feature-icon">
                                <i class="bi bi-journal-text"></i>
                            </div>
                            <h5>My Syllabus</h5>
                            <p class="text-muted">Track your subjects, topics, and academic progress throughout the semester.</p>
                        </div>
                    </div>
                </div>
                
                <div class="col-md-6 col-lg-3 mb-3">
                    <div class="card feature-card">
                        <div class="card-body text-center">
                            <div class="feature-icon">
                                <i class="bi bi-clock-history"></i>
                            </div>
                            <h5>Focus Room</h5>
                            <p class="text-muted">Use Pomodoro timers and track your focused study sessions with detailed analytics.</p>
                        </div>
                    </div>
                </div>
                
                <div class="col-md-6 col-lg-3 mb-3">
                    <div class="card feature-card">
                        <div class="card-body text-center">
                            <div class="feature-icon">
                                <i class="bi bi-calendar-event"></i>
                            </div>
                            <h5>Academic Calendar</h5>
                            <p class="text-muted">Organize assignments, exams, and important academic dates in one place.</p>
                        </div>
                    </div>
                </div>
                
                <div class="col-md-6 col-lg-3 mb-3">
                    <div class="card feature-card">
                        <div class="card-body text-center">
                            <div class="feature-icon">
                                <i class="bi bi-graph-up"></i>
                            </div>
                            <h5>Study Insights</h5>
                            <p class="text-muted">View comprehensive analytics about your study patterns and academic performance.</p>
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
