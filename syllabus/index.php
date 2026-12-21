<?php
require_once '../includes/auth_check.php';
require_once '../config/database.php';
require_once '../includes/functions.php';

$user_id = $_SESSION['user_id'];
$current_user = get_logged_in_user($pdo);

// Get overall statistics
$stats = get_overall_stats($pdo, $user_id);

// Get all semesters
$stmt = $pdo->prepare("
    SELECT * FROM semesters 
    WHERE user_id = ? 
    ORDER BY semester_number ASC
");
$stmt->execute([$user_id]);
$semesters = $stmt->fetchAll();

$page_title = 'My Syllabus';
$css_path = '../assets/css/style.css';
$active_page = 'syllabus';
include '../includes/header.php';
?>

<div class="dashboard-layout">
    <?php include '../includes/navbar.php'; ?>
    
    <div class="main-content">
        <div class="container-fluid">
            <?php display_flash(); ?>
            
            <!-- Page Header -->
            <div class="d-flex justify-content-between align-items-center mb-4">
                <div>
                    <h2><i class="bi bi-journal-text"></i> My Syllabus</h2>
                    <p class="text-muted">Organize your academic structure and track your learning progress</p>
                </div>
                <a href="add_semester.php" class="btn btn-primary">
                    <i class="bi bi-plus-circle"></i> Add Semester
                </a>
            </div>
            
            <!-- Statistics Overview -->
            <div class="row mb-4">
                <div class="col-md-3 mb-3">
                    <div class="card dashboard-card stats-card">
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <p class="text-muted mb-1">Total Semesters</p>
                                    <h3 class="mb-0"><?php echo $stats['total_semesters']; ?></h3>
                                </div>
                                <div class="stats-icon bg-primary">
                                    <i class="bi bi-calendar3"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="col-md-3 mb-3">
                    <div class="card dashboard-card stats-card">
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <p class="text-muted mb-1">Total Subjects</p>
                                    <h3 class="mb-0"><?php echo $stats['total_subjects']; ?></h3>
                                </div>
                                <div class="stats-icon bg-success">
                                    <i class="bi bi-book"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="col-md-3 mb-3">
                    <div class="card dashboard-card stats-card">
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <p class="text-muted mb-1">Total Topics</p>
                                    <h3 class="mb-0"><?php echo $stats['total_topics']; ?></h3>
                                </div>
                                <div class="stats-icon bg-info">
                                    <i class="bi bi-list-check"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="col-md-3 mb-3">
                    <div class="card dashboard-card stats-card">
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <p class="text-muted mb-1">Overall Progress</p>
                                    <h3 class="mb-0"><?php echo $stats['progress']; ?>%</h3>
                                </div>
                                <div class="stats-icon bg-warning">
                                    <i class="bi bi-graph-up"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            
            <?php if (count($semesters) > 0): ?>
                <!-- Semesters Grid -->
                <div class="row">
                    <?php foreach ($semesters as $semester): ?>
                        <?php
                        $semester_stats = get_semester_stats($pdo, $semester['id'], $user_id);
                        $progress_color = get_progress_color($semester_stats['progress']);
                        ?>
                        <div class="col-md-6 col-lg-4 mb-4">
                            <div class="card dashboard-card semester-card">
                                <div class="card-body">
                                    <div class="d-flex justify-content-between align-items-start mb-3">
                                        <div>
                                            <h5 class="card-title mb-1">
                                                <?php if (!empty($semester['semester_name'])): ?>
                                                    <?php echo escape($semester['semester_name']); ?>
                                                <?php else: ?>
                                                    Semester <?php echo $semester['semester_number']; ?>
                                                <?php endif; ?>
                                            </h5>
                                            <?php if (!empty($semester['academic_year'])): ?>
                                                <p class="text-muted mb-0"><?php echo escape($semester['academic_year']); ?></p>
                                            <?php endif; ?>
                                        </div>
                                        <div class="dropdown">
                                            <button class="btn btn-sm btn-link" data-bs-toggle="dropdown">
                                                <i class="bi bi-three-dots-vertical"></i>
                                            </button>
                                            <ul class="dropdown-menu">
                                                <li><a class="dropdown-item" href="subjects.php?semester_id=<?php echo $semester['id']; ?>">
                                                    <i class="bi bi-eye"></i> View Details
                                                </a></li>
                                                <li><a class="dropdown-item" href="edit_semester.php?id=<?php echo $semester['id']; ?>">
                                                    <i class="bi bi-pencil"></i> Edit
                                                </a></li>
                                                <li><hr class="dropdown-divider"></li>
                                                <li><a class="dropdown-item text-danger" href="delete_semester.php?id=<?php echo $semester['id']; ?>">
                                                    <i class="bi bi-trash"></i> Delete
                                                </a></li>
                                            </ul>
                                        </div>
                                    </div>
                                    
                                    <div class="semester-stats">
                                        <div class="stat-item">
                                            <i class="bi bi-book text-primary"></i>
                                            <span><?php echo $semester_stats['total_subjects']; ?> Subjects</span>
                                        </div>
                                        <div class="stat-item">
                                            <i class="bi bi-list-check text-info"></i>
                                            <span><?php echo $semester_stats['completed_topics']; ?> / <?php echo $semester_stats['total_topics']; ?> Topics</span>
                                        </div>
                                    </div>
                                    
                                    <div class="mt-3">
                                        <div class="d-flex justify-content-between mb-1">
                                            <small class="text-muted">Progress</small>
                                            <small class="fw-bold"><?php echo $semester_stats['progress']; ?>%</small>
                                        </div>
                                        <div class="progress">
                                            <div class="progress-bar bg-<?php echo $progress_color; ?>" 
                                                 role="progressbar" 
                                                 style="width: <?php echo $semester_stats['progress']; ?>%">
                                            </div>
                                        </div>
                                    </div>
                                    
                                    <div class="mt-3">
                                        <a href="subjects.php?semester_id=<?php echo $semester['id']; ?>" class="btn btn-sm btn-primary w-100">
                                            <i class="bi bi-arrow-right-circle"></i> View Subjects
                                        </a>
                                    </div>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <!-- Empty State -->
                <div class="card dashboard-card">
                    <div class="card-body text-center py-5">
                        <div class="empty-state">
                            <i class="bi bi-journal-text"></i>
                            <h4>No Semesters Yet</h4>
                            <p class="text-muted">Start organizing your academic syllabus by adding your first semester</p>
                            <a href="add_semester.php" class="btn btn-primary mt-3">
                                <i class="bi bi-plus-circle"></i> Add Your First Semester
                            </a>
                        </div>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php
$js_path = '../assets/js/script.js';
include '../includes/footer.php';
?>
