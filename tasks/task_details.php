<?php
require_once '../includes/auth_check.php';
require_once '../config/database.php';
require_once '../includes/functions.php';

$current_user = get_logged_in_user($pdo);

// Get task ID
$task_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

// Verify task exists and belongs to user
if (!verify_task_ownership($pdo, $task_id, $_SESSION['user_id'])) {
    set_flash('error', 'Task not found or access denied.');
    redirect('index.php');
}

// Get task details
$stmt = $pdo->prepare("
    SELECT 
        t.*,
        s.subject_name,
        top.topic_name,
        ce.title as event_title,
        ce.id as event_id
    FROM tasks t
    LEFT JOIN subjects s ON t.subject_id = s.id
    LEFT JOIN topics top ON t.topic_id = top.id
    LEFT JOIN calendar_events ce ON t.event_id = ce.id
    WHERE t.id = ? AND t.user_id = ?
");
$stmt->execute([$task_id, $_SESSION['user_id']]);
$task = $stmt->fetch();

if (!$task) {
    set_flash('error', 'Task not found.');
    redirect('index.php');
}

$is_overdue = is_task_overdue($task);

$page_title = 'Task Details';
$css_path = '../assets/css/style.css';
$active_page = 'tasks';
include '../includes/header.php';
?>

<div class="dashboard-layout">
    <?php include '../includes/navbar.php'; ?>
    
    <div class="main-content">
        <div class="container-fluid">
            <?php display_flash(); ?>
            
            <div class="row">
                <div class="col-lg-8">
                    <div class="mb-4">
                        <a href="index.php" class="btn btn-sm btn-outline-secondary mb-3">
                            <i class="bi bi-arrow-left"></i> Back to Tasks
                        </a>
                        <h2><?php echo escape($task['title']); ?></h2>
                    </div>
                    
                    <!-- Task Details Card -->
                    <div class="card mb-4">
                        <div class="card-body">
                            <div class="row mb-3">
                                <div class="col-md-4">
                                    <h6 class="text-muted mb-2">Status</h6>
                                    <span class="badge <?php echo get_task_status_badge($task['status']); ?>" style="font-size: 1rem;">
                                        <?php echo escape($task['status']); ?>
                                    </span>
                                </div>
                                <div class="col-md-4">
                                    <h6 class="text-muted mb-2">Priority</h6>
                                    <span class="badge <?php echo get_priority_badge($task['priority']); ?>" style="font-size: 1rem;">
                                        <?php echo escape($task['priority']); ?>
                                    </span>
                                </div>
                                <?php if ($task['due_date']): ?>
                                    <div class="col-md-4">
                                        <h6 class="text-muted mb-2">Due Date</h6>
                                        <p class="<?php echo $is_overdue ? 'text-danger fw-bold' : ''; ?>">
                                            <?php echo format_datetime($task['due_date']); ?>
                                            <?php if ($is_overdue): ?>
                                                <br><span class="badge bg-danger">OVERDUE</span>
                                            <?php endif; ?>
                                        </p>
                                    </div>
                                <?php endif; ?>
                            </div>
                            
                            <?php if ($task['description']): ?>
                                <div class="mb-3">
                                    <h6 class="text-muted mb-2">Description</h6>
                                    <p><?php echo nl2br(escape($task['description'])); ?></p>
                                </div>
                            <?php endif; ?>
                            
                            <div class="row mb-3">
                                <?php if ($task['subject_name']): ?>
                                    <div class="col-md-6">
                                        <h6 class="text-muted mb-2">Subject</h6>
                                        <p><?php echo escape($task['subject_name']); ?></p>
                                    </div>
                                <?php endif; ?>
                                <?php if ($task['topic_name']): ?>
                                    <div class="col-md-6">
                                        <h6 class="text-muted mb-2">Topic</h6>
                                        <p><?php echo escape($task['topic_name']); ?></p>
                                    </div>
                                <?php endif; ?>
                            </div>
                            
                            <?php if ($task['event_title']): ?>
                                <div class="mb-3">
                                    <h6 class="text-muted mb-2">Associated Event</h6>
                                    <p>
                                        <a href="../calendar/event_details.php?id=<?php echo $task['event_id']; ?>">
                                            <?php echo escape($task['event_title']); ?>
                                        </a>
                                    </p>
                                </div>
                            <?php endif; ?>
                            
                            <?php if ($task['estimated_minutes']): ?>
                                <div class="mb-3">
                                    <h6 class="text-muted mb-2">Estimated Time</h6>
                                    <p><?php echo $task['estimated_minutes']; ?> minutes</p>
                                </div>
                            <?php endif; ?>
                            
                            <?php if ($task['completed_at']): ?>
                                <div class="mb-3">
                                    <h6 class="text-muted mb-2">Completed At</h6>
                                    <p><?php echo format_datetime($task['completed_at']); ?></p>
                                </div>
                            <?php endif; ?>
                            
                            <div class="row">
                                <div class="col-md-6">
                                    <small class="text-muted">Created: <?php echo format_datetime($task['created_at']); ?></small>
                                </div>
                                <div class="col-md-6">
                                    <small class="text-muted">Updated: <?php echo format_datetime($task['updated_at']); ?></small>
                                </div>
                            </div>
                        </div>
                        <div class="card-footer">
                            <div class="d-flex justify-content-between">
                                <div>
                                    <a href="edit_task.php?id=<?php echo $task['id']; ?>" class="btn btn-primary">
                                        <i class="bi bi-pencil"></i> Edit Task
                                    </a>
                                </div>
                                <form method="POST" action="delete_task.php" onsubmit="return confirm('Are you sure you want to delete this task? This action cannot be undone.');">
                                    <input type="hidden" name="csrf_token" value="<?php echo generate_csrf_token(); ?>">
                                    <input type="hidden" name="task_id" value="<?php echo $task['id']; ?>">
                                    <button type="submit" class="btn btn-danger">
                                        <i class="bi bi-trash"></i> Delete Task
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Update Status Section -->
                    <div class="card">
                        <div class="card-header">
                            <h5 class="mb-0">Update Task Status</h5>
                        </div>
                        <div class="card-body">
                            <form method="POST" action="update_status.php">
                                <input type="hidden" name="csrf_token" value="<?php echo generate_csrf_token(); ?>">
                                <input type="hidden" name="task_id" value="<?php echo $task['id']; ?>">
                                <div class="row align-items-center">
                                    <div class="col-md-8">
                                        <select name="status" class="form-select">
                                            <option value="Pending" <?php echo $task['status'] === 'Pending' ? 'selected' : ''; ?>>Pending</option>
                                            <option value="In Progress" <?php echo $task['status'] === 'In Progress' ? 'selected' : ''; ?>>In Progress</option>
                                            <option value="Completed" <?php echo $task['status'] === 'Completed' ? 'selected' : ''; ?>>Completed</option>
                                        </select>
                                    </div>
                                    <div class="col-md-4">
                                        <button type="submit" class="btn btn-primary w-100">
                                            <i class="bi bi-check-circle"></i> Update Status
                                        </button>
                                    </div>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
                
                <!-- Sidebar -->
                <div class="col-lg-4">
                    <!-- Quick Actions -->
                    <div class="card mb-3">
                        <div class="card-body">
                            <h6 class="card-title">Quick Actions</h6>
                            <div class="d-grid gap-2">
                                <a href="edit_task.php?id=<?php echo $task['id']; ?>" class="btn btn-outline-primary">
                                    <i class="bi bi-pencil"></i> Edit Task
                                </a>
                                <?php if ($task['event_id']): ?>
                                    <a href="../calendar/event_details.php?id=<?php echo $task['event_id']; ?>" class="btn btn-outline-secondary">
                                        <i class="bi bi-calendar-event"></i> View Event
                                    </a>
                                <?php endif; ?>
                                <a href="index.php" class="btn btn-outline-secondary">
                                    <i class="bi bi-list-check"></i> All Tasks
                                </a>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Task Summary -->
                    <div class="card">
                        <div class="card-body">
                            <h6 class="card-title">Task Summary</h6>
                            <?php if ($task['due_date']): ?>
                                <div class="mb-2">
                                    <small class="text-muted">Time Until Due</small>
                                    <p class="mb-0 <?php echo $is_overdue ? 'text-danger fw-bold' : ''; ?>">
                                        <?php echo get_relative_time($task['due_date']); ?>
                                    </p>
                                </div>
                            <?php endif; ?>
                            <div class="mb-2">
                                <small class="text-muted">Current Status</small>
                                <p class="mb-0">
                                    <span class="badge <?php echo get_task_status_badge($task['status']); ?>">
                                        <?php echo escape($task['status']); ?>
                                    </span>
                                </p>
                            </div>
                            <div>
                                <small class="text-muted">Priority Level</small>
                                <p class="mb-0">
                                    <span class="badge <?php echo get_priority_badge($task['priority']); ?>">
                                        <?php echo escape($task['priority']); ?>
                                    </span>
                                </p>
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
