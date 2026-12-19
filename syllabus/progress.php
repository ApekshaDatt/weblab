<?php
require_once '../includes/auth_check.php';
require_once '../config/database.php';
require_once '../includes/functions.php';

$user_id = $_SESSION['user_id'];
$stats = get_overall_stats($pdo, $user_id);

// Get semester-wise progress
$stmt = $pdo->prepare("SELECT * FROM semesters WHERE user_id = ? ORDER BY semester_number ASC");
$stmt->execute([$user_id]);
$semesters = $stmt->fetchAll();

$semester_data = [];
foreach ($semesters as $semester) {
    $semester_stats = get_semester_stats($pdo, $semester['id'], $user_id);
    $semester_data[] = [
        'name' => !empty($semester['semester_name']) ? $semester['semester_name'] : 'Semester ' . $semester['semester_number'],
        'progress' => $semester_stats['progress']
    ];
}

// Get subject-wise progress
$stmt = $pdo->prepare("SELECT * FROM subjects WHERE user_id = ? ORDER BY subject_name ASC LIMIT 10");
$stmt->execute([$user_id]);
$subjects = $stmt->fetchAll();

$subject_data = [];
foreach ($subjects as $subject) {
    $subject_stats = get_subject_stats($pdo, $subject['id'], $user_id);
    $subject_data[] = [
        'name' => $subject['subject_name'],
        'progress' => $subject_stats['progress']
    ];
}

$page_title = 'Progress Overview';
$css_path = '../assets/css/style.css';
$active_page = 'syllabus';
include '../includes/header.php';
?>

<div class="dashboard-layout">
    <?php include '../includes/navbar.php'; ?>
    
    <div class="main-content">
        <div class="container-fluid">
            <?php display_flash(); ?>
            
            <div class="d-flex justify-content-between align-items-center mb-4">
                <div>
                    <h2><i class="bi bi-graph-up"></i> Progress Overview</h2>
                    <p class="text-muted">Track your academic syllabus completion</p>
                </div>
                <a href="index.php" class="btn btn-secondary">
                    <i class="bi bi-arrow-left"></i> Back to Syllabus
                </a>
            </div>
            
            <!-- Overall Stats -->
            <div class="row mb-4">
                <div class="col-md-3 mb-3">
                    <div class="card dashboard-card stats-card">
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <p class="text-muted mb-1">Overall Progress</p>
                                    <h2 class="mb-0"><?php echo $stats['progress']; ?>%</h2>
                                </div>
                                <div class="stats-icon bg-primary">
                                    <i class="bi bi-graph-up"></i>
                                </div>
                            </div>
                            <div class="progress mt-2" style="height: 6px;">
                                <div class="progress-bar bg-<?php echo get_progress_color($stats['progress']); ?>" 
                                     style="width: <?php echo $stats['progress']; ?>%"></div>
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
                                    <h2 class="mb-0"><?php echo $stats['total_topics']; ?></h2>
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
                                    <p class="text-muted mb-1">Completed</p>
                                    <h2 class="mb-0 text-success"><?php echo $stats['completed_topics']; ?></h2>
                                </div>
                                <div class="stats-icon bg-success">
                                    <i class="bi bi-check-circle"></i>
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
                                    <p class="text-muted mb-1">In Progress</p>
                                    <h2 class="mb-0 text-warning"><?php echo $stats['in_progress_topics']; ?></h2>
                                </div>
                                <div class="stats-icon bg-warning">
                                    <i class="bi bi-hourglass-split"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Detailed Stats -->
            <div class="row mb-4">
                <div class="col-md-4">
                    <div class="card dashboard-card">
                        <div class="card-body">
                            <h5 class="card-title"><i class="bi bi-calendar3"></i> Semesters</h5>
                            <h3 class="mb-0"><?php echo $stats['total_semesters']; ?></h3>
                        </div>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="card dashboard-card">
                        <div class="card-body">
                            <h5 class="card-title"><i class="bi bi-book"></i> Subjects</h5>
                            <h3 class="mb-0"><?php echo $stats['total_subjects']; ?></h3>
                        </div>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="card dashboard-card">
                        <div class="card-body">
                            <h5 class="card-title"><i class="bi bi-bookmark"></i> Units</h5>
                            <h3 class="mb-0"><?php echo $stats['total_units']; ?></h3>
                        </div>
                    </div>
                </div>
            </div>
            
            <?php if ($stats['total_topics'] > 0): ?>
                <!-- Charts -->
                <div class="row">
                    <!-- Topic Status Distribution -->
                    <div class="col-md-6 mb-4">
                        <div class="card dashboard-card">
                            <div class="card-body">
                                <h5 class="card-title">Topic Status Distribution</h5>
                                <canvas id="statusChart"></canvas>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Semester Progress -->
                    <?php if (count($semester_data) > 0): ?>
                        <div class="col-md-6 mb-4">
                            <div class="card dashboard-card">
                                <div class="card-body">
                                    <h5 class="card-title">Semester-wise Progress</h5>
                                    <canvas id="semesterChart"></canvas>
                                </div>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>
                
                <!-- Subject Progress -->
                <?php if (count($subject_data) > 0): ?>
                    <div class="row">
                        <div class="col-12">
                            <div class="card dashboard-card">
                                <div class="card-body">
                                    <h5 class="card-title">Subject-wise Progress (Top 10)</h5>
                                    <canvas id="subjectChart" height="80"></canvas>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endif; ?>
            <?php else: ?>
                <div class="card dashboard-card">
                    <div class="card-body text-center py-5">
                        <div class="empty-state">
                            <i class="bi bi-graph-up"></i>
                            <h4>No Data Available</h4>
                            <p class="text-muted">Start adding topics to see your progress analytics</p>
                            <a href="index.php" class="btn btn-primary mt-3">
                                <i class="bi bi-arrow-left"></i> Go to Syllabus
                            </a>
                        </div>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
<?php if ($stats['total_topics'] > 0): ?>
    // Status Distribution Chart
    const statusCtx = document.getElementById('statusChart');
    new Chart(statusCtx, {
        type: 'doughnut',
        data: {
            labels: ['Completed', 'In Progress', 'Not Started'],
            datasets: [{
                data: [
                    <?php echo $stats['completed_topics']; ?>,
                    <?php echo $stats['in_progress_topics']; ?>,
                    <?php echo $stats['not_started_topics']; ?>
                ],
                backgroundColor: ['#10b981', '#f59e0b', '#6b7280'],
                borderWidth: 0
            }]
        },
        options: {
            responsive: true,
            plugins: {
                legend: {
                    position: 'bottom'
                }
            }
        }
    });
    
    <?php if (count($semester_data) > 0): ?>
        // Semester Progress Chart
        const semesterCtx = document.getElementById('semesterChart');
        new Chart(semesterCtx, {
            type: 'bar',
            data: {
                labels: <?php echo json_encode(array_column($semester_data, 'name')); ?>,
                datasets: [{
                    label: 'Progress (%)',
                    data: <?php echo json_encode(array_column($semester_data, 'progress')); ?>,
                    backgroundColor: '#4f46e5',
                    borderRadius: 5
                }]
            },
            options: {
                responsive: true,
                scales: {
                    y: {
                        beginAtZero: true,
                        max: 100
                    }
                },
                plugins: {
                    legend: {
                        display: false
                    }
                }
            }
        });
    <?php endif; ?>
    
    <?php if (count($subject_data) > 0): ?>
        // Subject Progress Chart
        const subjectCtx = document.getElementById('subjectChart');
        new Chart(subjectCtx, {
            type: 'bar',
            data: {
                labels: <?php echo json_encode(array_column($subject_data, 'name')); ?>,
                datasets: [{
                    label: 'Progress (%)',
                    data: <?php echo json_encode(array_column($subject_data, 'progress')); ?>,
                    backgroundColor: '#14b8a6',
                    borderRadius: 5
                }]
            },
            options: {
                indexAxis: 'y',
                responsive: true,
                scales: {
                    x: {
                        beginAtZero: true,
                        max: 100
                    }
                },
                plugins: {
                    legend: {
                        display: false
                    }
                }
            }
        });
    <?php endif; ?>
<?php endif; ?>
</script>

<?php
$js_path = '../assets/js/script.js';
include '../includes/footer.php';
?>
