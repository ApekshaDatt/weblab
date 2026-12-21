<?php
require_once '../includes/auth_check.php';
require_once '../config/database.php';
require_once '../includes/functions.php';

$user_id = $_SESSION['user_id'];
$subject_id = isset($_GET['subject_id']) ? (int)$_GET['subject_id'] : 0;

// Get subject and verify ownership
$stmt = $pdo->prepare("SELECT s.*, sem.semester_number, sem.semester_name FROM subjects s INNER JOIN semesters sem ON s.semester_id = sem.id WHERE s.id = ? AND s.user_id = ?");
$stmt->execute([$subject_id, $user_id]);
$subject = $stmt->fetch();

if (!$subject) {
    set_flash('error', 'Subject not found.');
    redirect('index.php');
}

$subject_stats = get_subject_stats($pdo, $subject_id, $user_id);

// Get all units with their topics
$stmt = $pdo->prepare("SELECT * FROM units WHERE subject_id = ? ORDER BY unit_number ASC");
$stmt->execute([$subject_id]);
$units = $stmt->fetchAll();

// Get topics for each unit
$units_with_topics = [];
foreach ($units as $unit) {
    $stmt = $pdo->prepare("SELECT * FROM topics WHERE unit_id = ? ORDER BY created_at ASC");
    $stmt->execute([$unit['id']]);
    $topics = $stmt->fetchAll();
    
    $unit_stats = get_unit_stats($pdo, $unit['id']);
    $units_with_topics[] = [
        'unit' => $unit,
        'topics' => $topics,
        'stats' => $unit_stats
    ];
}

$page_title = escape($subject['subject_name']);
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
                    <li class="breadcrumb-item"><a href="subjects.php?semester_id=<?php echo $subject['semester_id']; ?>">
                        <?php if (!empty($subject['semester_name'])): ?>
                            <?php echo escape($subject['semester_name']); ?>
                        <?php else: ?>
                            Semester <?php echo $subject['semester_number']; ?>
                        <?php endif; ?>
                    </a></li>
                    <li class="breadcrumb-item active"><?php echo escape($subject['subject_name']); ?></li>
                </ol>
            </nav>
            
            <!-- Subject Header -->
            <div class="card dashboard-card mb-4">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-start">
                        <div>
                            <h3><?php echo escape($subject['subject_name']); ?></h3>
                            <?php if (!empty($subject['subject_code'])): ?>
                                <p class="text-muted mb-0"><?php echo escape($subject['subject_code']); ?></p>
                            <?php endif; ?>
                            <?php if (!empty($subject['credits'])): ?>
                                <span class="badge bg-primary mt-2"><?php echo $subject['credits']; ?> Credits</span>
                            <?php endif; ?>
                        </div>
                        <a href="add_unit.php?subject_id=<?php echo $subject_id; ?>" class="btn btn-primary">
                            <i class="bi bi-plus-circle"></i> Add Unit
                        </a>
                    </div>
                    
                    <?php if (!empty($subject['description'])): ?>
                        <div class="mt-3 pt-3 border-top">
                            <p class="mb-0"><?php echo escape($subject['description']); ?></p>
                        </div>
                    <?php endif; ?>
                    
                    <div class="row mt-4">
                        <div class="col-md-4">
                            <div class="stat-box">
                                <i class="bi bi-bookmark text-primary"></i>
                                <div>
                                    <h4><?php echo $subject_stats['total_units']; ?></h4>
                                    <p class="text-muted mb-0">Units</p>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="stat-box">
                                <i class="bi bi-check-circle text-success"></i>
                                <div>
                                    <h4><?php echo $subject_stats['completed_topics']; ?> / <?php echo $subject_stats['total_topics']; ?></h4>
                                    <p class="text-muted mb-0">Topics Completed</p>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="stat-box">
                                <i class="bi bi-graph-up text-info"></i>
                                <div>
                                    <h4><?php echo $subject_stats['progress']; ?>%</h4>
                                    <p class="text-muted mb-0">Progress</p>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="mt-3">
                        <div class="progress">
                            <div class="progress-bar bg-<?php echo get_progress_color($subject_stats['progress']); ?>" 
                                 role="progressbar" 
                                 style="width: <?php echo $subject_stats['progress']; ?>%">
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            
            <?php if (count($units_with_topics) > 0): ?>
                <!-- Units and Topics -->
                <div class="accordion" id="unitsAccordion">
                    <?php foreach ($units_with_topics as $index => $data): ?>
                        <?php
                        $unit = $data['unit'];
                        $topics = $data['topics'];
                        $unit_stats = $data['stats'];
                        $progress_color = get_progress_color($unit_stats['progress']);
                        ?>
                        <div class="card dashboard-card mb-3">
                            <div class="card-header" id="heading<?php echo $unit['id']; ?>">
                                <div class="d-flex justify-content-between align-items-center">
                                    <button class="btn btn-link text-start flex-grow-1" type="button" data-bs-toggle="collapse" 
                                            data-bs-target="#collapse<?php echo $unit['id']; ?>" aria-expanded="<?php echo $index === 0 ? 'true' : 'false'; ?>">
                                        <h5 class="mb-1">
                                            <i class="bi bi-bookmark"></i>
                                            Unit <?php echo $unit['unit_number']; ?>: <?php echo escape($unit['unit_name']); ?>
                                        </h5>
                                        <small class="text-muted">
                                            <?php echo $unit_stats['completed_topics']; ?> / <?php echo $unit_stats['total_topics']; ?> topics completed 
                                            (<?php echo $unit_stats['progress']; ?>%)
                                        </small>
                                    </button>
                                    <div class="dropdown">
                                        <button class="btn btn-sm btn-link" data-bs-toggle="dropdown">
                                            <i class="bi bi-three-dots-vertical"></i>
                                        </button>
                                        <ul class="dropdown-menu">
                                            <li><a class="dropdown-item" href="add_topic.php?unit_id=<?php echo $unit['id']; ?>">
                                                <i class="bi bi-plus"></i> Add Topic
                                            </a></li>
                                            <li><a class="dropdown-item" href="edit_unit.php?id=<?php echo $unit['id']; ?>">
                                                <i class="bi bi-pencil"></i> Edit Unit
                                            </a></li>
                                            <li><hr class="dropdown-divider"></li>
                                            <li><a class="dropdown-item text-danger" href="delete_unit.php?id=<?php echo $unit['id']; ?>">
                                                <i class="bi bi-trash"></i> Delete Unit
                                            </a></li>
                                        </ul>
                                    </div>
                                </div>
                                <div class="progress mt-2" style="height: 6px;">
                                    <div class="progress-bar bg-<?php echo $progress_color; ?>" 
                                         role="progressbar" 
                                         style="width: <?php echo $unit_stats['progress']; ?>%">
                                    </div>
                                </div>
                            </div>
                            
                            <div id="collapse<?php echo $unit['id']; ?>" class="accordion-collapse collapse <?php echo $index === 0 ? 'show' : ''; ?>" 
                                 data-bs-parent="#unitsAccordion">
                                <div class="card-body">
                                    <?php if (!empty($unit['description'])): ?>
                                        <p class="text-muted"><?php echo escape($unit['description']); ?></p>
                                    <?php endif; ?>
                                    
                                    <?php if (count($topics) > 0): ?>
                                        <div class="topics-list">
                                            <?php foreach ($topics as $topic): ?>
                                                <div class="topic-item">
                                                    <div class="topic-info">
                                                        <h6 class="mb-1"><?php echo escape($topic['topic_name']); ?></h6>
                                                        <?php if (!empty($topic['description'])): ?>
                                                            <small class="text-muted"><?php echo escape($topic['description']); ?></small>
                                                        <?php endif; ?>
                                                    </div>
                                                    <div class="topic-actions">
                                                        <select class="form-select form-select-sm topic-status-select" 
                                                                data-topic-id="<?php echo $topic['id']; ?>"
                                                                style="min-width: 150px;">
                                                            <option value="Not Started" <?php echo $topic['status'] == 'Not Started' ? 'selected' : ''; ?>>Not Started</option>
                                                            <option value="In Progress" <?php echo $topic['status'] == 'In Progress' ? 'selected' : ''; ?>>In Progress</option>
                                                            <option value="Completed" <?php echo $topic['status'] == 'Completed' ? 'selected' : ''; ?>>Completed</option>
                                                        </select>
                                                        <span class="badge <?php echo get_status_badge($topic['status']); ?> ms-2">
                                                            <?php echo $topic['status']; ?>
                                                        </span>
                                                        <div class="dropdown d-inline">
                                                            <button class="btn btn-sm btn-link" data-bs-toggle="dropdown">
                                                                <i class="bi bi-three-dots-vertical"></i>
                                                            </button>
                                                            <ul class="dropdown-menu">
                                                                <li><a class="dropdown-item" href="edit_topic.php?id=<?php echo $topic['id']; ?>">
                                                                    <i class="bi bi-pencil"></i> Edit
                                                                </a></li>
                                                                <li><a class="dropdown-item text-danger" href="delete_topic.php?id=<?php echo $topic['id']; ?>">
                                                                    <i class="bi bi-trash"></i> Delete
                                                                </a></li>
                                                            </ul>
                                                        </div>
                                                    </div>
                                                </div>
                                            <?php endforeach; ?>
                                        </div>
                                    <?php else: ?>
                                        <div class="text-center py-3">
                                            <p class="text-muted mb-3">No topics yet in this unit</p>
                                            <a href="add_topic.php?unit_id=<?php echo $unit['id']; ?>" class="btn btn-sm btn-primary">
                                                <i class="bi bi-plus-circle"></i> Add First Topic
                                            </a>
                                        </div>
                                    <?php endif; ?>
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
                            <i class="bi bi-bookmark"></i>
                            <h4>No Units Yet</h4>
                            <p class="text-muted">Add units to organize your subject topics</p>
                            <a href="add_unit.php?subject_id=<?php echo $subject_id; ?>" class="btn btn-primary mt-3">
                                <i class="bi bi-plus-circle"></i> Add Your First Unit
                            </a>
                        </div>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<script>
// AJAX status update
document.addEventListener('DOMContentLoaded', function() {
    const statusSelects = document.querySelectorAll('.topic-status-select');
    
    statusSelects.forEach(select => {
        select.addEventListener('change', function() {
            const topicId = this.dataset.topicId;
            const newStatus = this.value;
            const originalValue = this.querySelector('option[selected]')?.value || 'Not Started';
            
            // Disable select during update
            this.disabled = true;
            
            fetch('update_topic_status.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: 'topic_id=' + topicId + '&status=' + encodeURIComponent(newStatus)
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    // Update badge
                    const badge = this.nextElementSibling;
                    badge.textContent = newStatus;
                    badge.className = 'badge ms-2 ' + data.badge_class;
                    
                    // Show success message
                    showAlert('Topic status updated successfully!', 'success');
                    
                    // Reload page to update progress bars
                    setTimeout(() => {
                        location.reload();
                    }, 1000);
                } else {
                    showAlert(data.message || 'Failed to update status', 'error');
                    this.value = originalValue;
                }
                this.disabled = false;
            })
            .catch(error => {
                console.error('Error:', error);
                showAlert('An error occurred. Please try again.', 'error');
                this.value = originalValue;
                this.disabled = false;
            });
        });
    });
    
    function showAlert(message, type) {
        const alertDiv = document.createElement('div');
        alertDiv.className = `alert alert-${type === 'success' ? 'success' : 'danger'} alert-dismissible fade show`;
        alertDiv.innerHTML = message + '<button type="button" class="btn-close" data-bs-dismiss="alert"></button>';
        document.querySelector('.main-content .container-fluid').insertBefore(alertDiv, document.querySelector('.main-content .container-fluid').firstChild);
        
        setTimeout(() => {
            alertDiv.remove();
        }, 3000);
    }
});
</script>

<?php
$js_path = '../assets/js/script.js';
include '../includes/footer.php';
?>
