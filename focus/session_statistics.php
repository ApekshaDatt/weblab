<?php
require_once '../includes/auth_check.php';
require_once '../config/database.php';
require_once '../includes/functions.php';

$user_id = $_SESSION['user_id'];

// Get statistics
$stats = get_study_statistics($pdo, $user_id);
$subject_time = get_study_time_by_subject($pdo, $user_id);
$topic_time = get_study_time_by_topic($pdo, $user_id, 10);

// Get daily study time for last 7 days
$daily_stats = [];
for ($i = 6; $i >= 0; $i--) {
    $date = date('Y-m-d', strtotime("-$i days"));
    $time = get_total_study_time($pdo, $user_id, $date, $date);
    $daily_stats[] = [
        'date' => date('D, M j', strtotime($date)),
        'time' => round($time / 3600, 1) // Convert to hours
    ];
}

$page_title = 'Study Statistics';
$css_path = '../assets/css/style.css';
$active_page = 'study_insights';
include '../includes/header.php';
?>

<div class="dashboard-layout">
    <?php include '../includes/navbar.php'; ?>
    
    <div class="main-content">
        <div class="container-fluid">
            <?php display_flash(); ?>
            
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h2><i class="bi bi-graph-up"></i> Study Statistics</h2>
                <div>
                    <a href="session_history.php" class="btn btn-secondary">
                        <i class="bi bi-clock-history"></i> View History
                    </a>
                    <a href="index.php" class="btn btn-primary">
                        <i class="bi bi-play-fill"></i> Start Session
                    </a>
                </div>
            </div>
            
            <!-- Overview Stats -->
            <div class="row mb-4">
                <div class="col-md-3 mb-3">
                    <div class="card dashboard-card stats-card">
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <p class="text-muted mb-1">Total Study Time</p>
                                    <h3 class="mb-0"><?php echo format_time_hms($stats['total_time']); ?></h3>
                                </div>
                                <div class="stats-icon bg-primary">
                                    <i class="bi bi-clock"></i>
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
                                    <p class="text-muted mb-1">Total Sessions</p>
                                    <h3 class="mb-0"><?php echo $stats['total_sessions']; ?></h3>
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
                                    <p class="text-muted mb-1">Average Session</p>
                                    <h3 class="mb-0"><?php echo format_time_hms($stats['avg_duration']); ?></h3>
                                </div>
                                <div class="stats-icon bg-info">
                                    <i class="bi bi-clock-history"></i>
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
                                    <p class="text-muted mb-1">Today</p>
                                    <h3 class="mb-0"><?php echo format_time_hms($stats['today_time']); ?></h3>
                                </div>
                                <div class="stats-icon bg-warning">
                                    <i class="bi bi-calendar-day"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Time Period Stats -->
            <div class="row mb-4">
                <div class="col-md-6">
                    <div class="card dashboard-card">
                        <div class="card-body">
                            <h5 class="card-title">Study Time by Period</h5>
                            <div class="period-stats">
                                <div class="period-item">
                                    <span class="period-label">Last 7 Days</span>
                                    <span class="period-value"><?php echo format_time_hms($stats['week_time']); ?></span>
                                </div>
                                <div class="period-item">
                                    <span class="period-label">Last 30 Days</span>
                                    <span class="period-value"><?php echo format_time_hms($stats['month_time']); ?></span>
                                </div>
                                <div class="period-item">
                                    <span class="period-label">All Time</span>
                                    <span class="period-value"><?php echo format_time_hms($stats['total_time']); ?></span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="col-md-6">
                    <div class="card dashboard-card">
                        <div class="card-body">
                            <h5 class="card-title">Session Insights</h5>
                            <div class="insight-stats">
                                <div class="insight-item">
                                    <i class="bi bi-check-circle text-success"></i>
                                    <div>
                                        <strong><?php echo $stats['total_sessions']; ?></strong>
                                        <span class="text-muted">Completed Sessions</span>
                                    </div>
                                </div>
                                <div class="insight-item">
                                    <i class="bi bi-clock text-info"></i>
                                    <div>
                                        <strong><?php echo format_time_hms($stats['avg_duration']); ?></strong>
                                        <span class="text-muted">Average Duration</span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            
            <?php if ($stats['total_sessions'] > 0): ?>
                <!-- Charts -->
                <div class="row">
                    <!-- Daily Study Time -->
                    <div class="col-lg-6 mb-4">
                        <div class="card dashboard-card">
                            <div class="card-body">
                                <h5 class="card-title">Daily Study Time (Last 7 Days)</h5>
                                <canvas id="dailyChart"></canvas>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Subject Distribution -->
                    <?php if (count($subject_time) > 0): ?>
                    <div class="col-lg-6 mb-4">
                        <div class="card dashboard-card">
                            <div class="card-body">
                                <h5 class="card-title">Study Time by Subject</h5>
                                <canvas id="subjectChart"></canvas>
                            </div>
                        </div>
                    </div>
                    <?php endif; ?>
                </div>
                
                <!-- Top Topics -->
                <?php if (count($topic_time) > 0): ?>
                <div class="row">
                    <div class="col-12">
                        <div class="card dashboard-card">
                            <div class="card-body">
                                <h5 class="card-title">Top 10 Topics by Study Time</h5>
                                <div class="table-responsive">
                                    <table class="table table-hover">
                                        <thead>
                                            <tr>
                                                <th>Topic</th>
                                                <th>Subject</th>
                                                <th>Sessions</th>
                                                <th>Total Time</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($topic_time as $topic): ?>
                                            <tr>
                                                <td><?php echo escape($topic['topic_name']); ?></td>
                                                <td><?php echo escape($topic['subject_name']); ?></td>
                                                <td><?php echo $topic['session_count']; ?></td>
                                                <td><strong><?php echo format_time_hms($topic['total_seconds']); ?></strong></td>
                                            </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <?php endif; ?>
            <?php else: ?>
                <!-- Empty State -->
                <div class="card dashboard-card">
                    <div class="card-body text-center py-5">
                        <div class="empty-state">
                            <i class="bi bi-graph-up"></i>
                            <h4>No Statistics Available</h4>
                            <p class="text-muted">Start studying to see your progress analytics</p>
                            <a href="index.php" class="btn btn-primary mt-3">
                                <i class="bi bi-play-fill"></i> Start Your First Session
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
<?php if ($stats['total_sessions'] > 0): ?>
    // Daily Study Time Chart
    const dailyCtx = document.getElementById('dailyChart');
    new Chart(dailyCtx, {
        type: 'bar',
        data: {
            labels: <?php echo json_encode(array_column($daily_stats, 'date')); ?>,
            datasets: [{
                label: 'Study Hours',
                data: <?php echo json_encode(array_column($daily_stats, 'time')); ?>,
                backgroundColor: '#4f46e5',
                borderRadius: 5
            }]
        },
        options: {
            responsive: true,
            scales: {
                y: {
                    beginAtZero: true,
                    title: {
                        display: true,
                        text: 'Hours'
                    }
                }
            },
            plugins: {
                legend: {
                    display: false
                }
            }
        }
    });
    
    <?php if (count($subject_time) > 0): ?>
        // Subject Distribution Chart
        const subjectCtx = document.getElementById('subjectChart');
        new Chart(subjectCtx, {
            type: 'doughnut',
            data: {
                labels: <?php echo json_encode(array_column($subject_time, 'subject_name')); ?>,
                datasets: [{
                    data: <?php echo json_encode(array_map(function($s) {
                        return round($s['total_seconds'] / 3600, 1);
                    }, $subject_time)); ?>,
                    backgroundColor: [
                        '#4f46e5', '#10b981', '#f59e0b', '#ef4444', '#8b5cf6',
                        '#14b8a6', '#f97316', '#06b6d4', '#ec4899', '#84cc16'
                    ],
                    borderWidth: 0
                }]
            },
            options: {
                responsive: true,
                plugins: {
                    legend: {
                        position: 'bottom'
                    },
                    tooltip: {
                        callbacks: {
                            label: function(context) {
                                return context.label + ': ' + context.parsed + ' hours';
                            }
                        }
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
