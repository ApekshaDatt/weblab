<?php
require_once '../includes/auth_check.php';
require_once '../config/database.php';
require_once '../includes/functions.php';

$user_id = $_SESSION['user_id'];
$semester_id = isset($_GET['semester_id']) ? (int)$_GET['semester_id'] : 0;

// Get semester and verify ownership
$stmt = $pdo->prepare("SELECT * FROM semesters WHERE id = ? AND user_id = ?");
$stmt->execute([$semester_id, $user_id]);
$semester = $stmt->fetch();

if (!$semester) {
    set_flash('error', 'Semester not found.');
    redirect('index.php');
}

// Get semester stats
$semester_stats = get_semester_stats($pdo, $semester_id, $user_id);

// Get all subjects for this semester
$stmt = $pdo->prepare("SELECT * FROM subjects WHERE semester_id = ? ORDER BY subject_name ASC");
$stmt->execute([$semester_id]);
$subjects = $stmt->fetchAll();

$page_title = 'Subjects';
$css_path = '../assets/css/style.css';
$active_page = 'syllabus';
include '../includes/header.php';
?>

<div class="dashboard-layout">
    <?php include '../includes/navbar.php'; ?>
    
    <div class="main-content">
        <div class="container-fluid">
            <?php display_flash(); ?>
            
            <!-- Breadcrumb -->
            <nav aria-label="breadcrumb" class="mb-3">
                <ol class="breadcrumb">
                    <li class="breadcrumb-item"><a href="index.php">My Syllabus</a></li>
                    <li class="breadcrumb-item active">
                        <?php if (!empty($semester['semester_name'])): ?>
                            <?php echo escape($semester['semester_name']); ?>
                        <?php else: ?>
                            Semester <?php echo $semester['semester_number']; ?>
                        <?php endif; ?>
                    </li>
                </ol>
            </nav>
            
            <!-- Semester Header -->
            <div class="card dashboard-card mb-4">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-start">
                        <div>
                            <h3>
                                <?php if (!empty($semester['semester_name'])): ?>
                                    <?php echo escape($semester['semester_name']); ?>
                                <?php else: ?>
                                    Semester <?php echo $semester['semester_number']; ?>
                                <?php endif; ?>
                            </h3>
                            <?php if (!empty($semester['academic_year'])): ?>
                                <p class="text-muted mb-0"><?php echo escape($semester['academic_year']); ?></p>
                            <?php endif; ?>
                        </div>
                        <a href="add_subject.php?semester_id=<?php echo $semester_id; ?>" class="btn btn-primary">
                            <i class="bi bi-plus-circle"></i> Add Subject
                        </a>
                    </div>
                    
                    <div class="row mt-4">
                        <div class="col-md-4">
                            <div class="stat-box">
                                <i class="bi bi-book text-primary"></i>
                                <div>
                                    <h4><?php echo $semester_stats['total_subjects']; ?></h4>
                                    <p class="text-muted mb-0">Subjects</p>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="stat-box">
                                <i class="bi bi-list-check text-success"></i>
                                <div>
                                    <h4><?php echo $semester_stats['completed_topics']; ?> / <?php echo $semester_stats['total_topics']; ?></h4>
                                    <p class="text-muted mb-0">Topics Completed</p>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="stat-box">
                                <i class="bi bi-graph-up text-info"></i>
                                <div>
                                    <h4><?php echo $semester_stats['progress']; ?>%</h4>
                                    <p class="text-muted mb-0">Progress</p>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="mt-3">
                        <div class="progress">
                            <div class="progress-bar bg-<?php echo get_progress_color($semester_stats['progress']); ?>" 
                                 role="progressbar" 
                                 style="width: <?php echo $semester_stats['progress']; ?>%">
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            
            <?php if (count($subjects) > 0): ?>
                <!-- Subjects Grid -->
                <div class="row">
                    <?php foreach ($subjects as $subject): ?>
                        <?php
                        $subject_stats = get_subject_stats($pdo, $subject['id'], $user_id);
                        $progress_color = get_progress_color($subject_stats['progress']);
                        ?>
                        <div class="col-md-6 col-lg-4 mb-4">
                            <div class="card dashboard-card subject-card">
                                <div class="card-body">
                                    <div class="d-flex justify-content-between align-items-start mb-3">
                                        <div class="flex-grow-1">
                                            <h5 class="card-title mb-1"><?php echo escape($subject['subject_name']); ?></h5>
                                            <?php if (!empty($subject['subject_code'])): ?>
                                                <p class="text-muted mb-0"><?php echo escape($subject['subject_code']); ?></p>
                                            <?php endif; ?>
                                            <?php if (!empty($subject['credits'])): ?>
                                                <span class="badge bg-primary mt-2"><?php echo $subject['credits']; ?> Credits</span>
                                            <?php endif; ?>
                                        </div>
                                        <div class="dropdown">
                                            <button class="btn btn-sm btn-link" data-bs-toggle="dropdown">
                                                <i class="bi bi-three-dots-vertical"></i>
                                            </button>
                                            <ul class="dropdown-menu">
                                                <li><a class="dropdown-item" href="subject_details.php?subject_id=<?php echo $subject['id']; ?>">
                                                    <i class="bi bi-eye"></i> View Details
                                                </a></li>
                                                <li><a class="dropdown-item" href="edit_subject.php?id=<?php echo $subject['id']; ?>">
                                                    <i class="bi bi-pencil"></i> Edit
                                                </a></li>
                                                <li><hr class="dropdown-divider"></li>
                                                <li><a class="dropdown-item text-danger" href="delete_subject.php?id=<?php echo $subject['id']; ?>">
                                                    <i class="bi bi-trash"></i> Delete
                                                </a></li>
                                            </ul>
                                        </div>
                                    </div>
                                    
                                    <?php if (!empty($subject['description'])): ?>
                                        <p class="text-muted small"><?php echo escape(substr($subject['description'], 0, 100)); ?><?php echo strlen($subject['description']) > 100 ? '...' : ''; ?></p>
                                    <?php endif; ?>
                                    
                                    <div class="subject-stats mt-3">
                                        <div class="stat-item">
                                            <i class="bi bi-bookmark text-primary"></i>
                                            <span><?php echo $subject_stats['total_units']; ?> Units</span>
                                        </div>
                                        <div class="stat-item">
                                            <i class="bi bi-check-circle text-success"></i>
                                            <span><?php echo $subject_stats['completed_topics']; ?> / <?php echo $subject_stats['total_topics']; ?> Topics</span>
                                        </div>
                                    </div>
                                    
                                    <div class="mt-3">
                                        <div class="d-flex justify-content-between mb-1">
                                            <small class="text-muted">Progress</small>
                                            <small class="fw-bold"><?php echo $subject_stats['progress']; ?>%</small>
                                        </div>
                                        <div class="progress">
                                            <div class="progress-bar bg-<?php echo $progress_color; ?>" 
                                                 role="progressbar" 
                                                 style="width: <?php echo $subject_stats['progress']; ?>%">
                                            </div>
                                        </div>
                                    </div>
                                    
                                    <div class="mt-3">
                                        <a href="subject_details.php?subject_id=<?php echo $subject['id']; ?>" class="btn btn-sm btn-primary w-100">
                                            <i class="bi bi-arrow-right-circle"></i> View Units & Topics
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
                            <i class="bi bi-book"></i>
                            <h4>No Subjects Yet</h4>
                            <p class="text-muted">Add subjects to this semester to start organizing your syllabus</p>
                            <a href="add_subject.php?semester_id=<?php echo $semester_id; ?>" class="btn btn-primary mt-3">
                                <i class="bi bi-plus-circle"></i> Add Your First Subject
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
