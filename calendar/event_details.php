<?php
require_once '../includes/auth_check.php';
require_once '../config/database.php';
require_once '../includes/functions.php';

$current_user = get_logged_in_user($pdo);

// Get event ID
$event_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

// Verify event exists and belongs to user
if (!verify_event_ownership($pdo, $event_id, $_SESSION['user_id'])) {
    set_flash('error', 'Event not found or access denied.');
    redirect('index.php');
}

// Get event details
$stmt = $pdo->prepare("
    SELECT 
        ce.*,
        s.subject_name
    FROM calendar_events ce
    LEFT JOIN subjects s ON ce.subject_id = s.id
    WHERE ce.id = ? AND ce.user_id = ?
");
$stmt->execute([$event_id, $_SESSION['user_id']]);
$event = $stmt->fetch();

if (!$event) {
    set_flash('error', 'Event not found.');
    redirect('index.php');
}

// Get associated tasks
$event_tasks = get_event_tasks($pdo, $event_id, $_SESSION['user_id']);

$page_title = 'Event Details';
$css_path = '../assets/css/style.css';
$active_page = 'calendar';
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
                            <i class="bi bi-arrow-left"></i> Back to Calendar
                        </a>
                        <h2>
                            <i class="bi <?php echo get_event_icon($event['event_type']); ?>" 
                               style="color: <?php echo escape(get_event_color($event['event_type'])); ?>;"></i>
                            <?php echo escape($event['title']); ?>
                        </h2>
                    </div>
                    
                    <!-- Event Details Card -->
                    <div class="card mb-4">
                        <div class="card-body">
                            <div class="row mb-3">
                                <div class="col-md-6">
                                    <h6 class="text-muted mb-2">Event Type</h6>
                                    <span class="badge" style="background-color: <?php echo escape(get_event_color($event['event_type'])); ?>; font-size: 1rem;">
                                        <?php echo escape($event['event_type']); ?>
                                    </span>
                                </div>
                                <?php if ($event['subject_name']): ?>
                                    <div class="col-md-6">
                                        <h6 class="text-muted mb-2">Subject</h6>
                                        <p><strong><?php echo escape($event['subject_name']); ?></strong></p>
                                    </div>
                                <?php endif; ?>
                            </div>
                            
                            <div class="row mb-3">
                                <div class="col-md-6">
                                    <h6 class="text-muted mb-2">
                                        <i class="bi bi-calendar"></i> Date
                                    </h6>
                                    <p><?php echo format_date_only($event['start_datetime']); ?></p>
                                </div>
                                <div class="col-md-6">
                                    <h6 class="text-muted mb-2">
                                        <i class="bi bi-clock"></i> Time
                                    </h6>
                                    <p>
                                        <?php if ($event['is_all_day']): ?>
                                            All Day Event
                                        <?php else: ?>
                                            <?php echo format_time_only($event['start_datetime']); ?>
                                            <?php if ($event['end_datetime']): ?>
                                                - <?php echo format_time_only($event['end_datetime']); ?>
                                            <?php endif; ?>
                                        <?php endif; ?>
                                    </p>
                                </div>
                            </div>
                            
                            <?php if ($event['location']): ?>
                                <div class="mb-3">
                                    <h6 class="text-muted mb-2">
                                        <i class="bi bi-geo-alt"></i> Location
                                    </h6>
                                    <p><?php echo escape($event['location']); ?></p>
                                </div>
                            <?php endif; ?>
                            
                            <?php if ($event['description']): ?>
                                <div class="mb-3">
                                    <h6 class="text-muted mb-2">Description</h6>
                                    <p><?php echo nl2br(escape($event['description'])); ?></p>
                                </div>
                            <?php endif; ?>
                            
                            <div class="row">
                                <div class="col-md-6">
                                    <small class="text-muted">Created: <?php echo format_datetime($event['created_at']); ?></small>
                                </div>
                                <div class="col-md-6">
                                    <small class="text-muted">Updated: <?php echo format_datetime($event['updated_at']); ?></small>
                                </div>
                            </div>
                        </div>
                        <div class="card-footer">
                            <div class="d-flex justify-content-between">
                                <div>
                                    <a href="edit_event.php?id=<?php echo $event['id']; ?>" class="btn btn-primary">
                                        <i class="bi bi-pencil"></i> Edit Event
                                    </a>
                                </div>
                                <form method="POST" action="delete_event.php" onsubmit="return confirm('Are you sure you want to delete this event? This action cannot be undone.');">
                                    <input type="hidden" name="csrf_token" value="<?php echo generate_csrf_token(); ?>">
                                    <input type="hidden" name="event_id" value="<?php echo $event['id']; ?>">
                                    <button type="submit" class="btn btn-danger">
                                        <i class="bi bi-trash"></i> Delete Event
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Associated Tasks -->
                    <div class="card">
                        <div class="card-header d-flex justify-content-between align-items-center">
                            <h5 class="mb-0">Associated Tasks</h5>
                            <a href="../tasks/add_task.php?event_id=<?php echo $event['id']; ?>" class="btn btn-sm btn-primary">
                                <i class="bi bi-plus-circle"></i> Add Task
                            </a>
                        </div>
                        <div class="card-body">
                            <?php if (count($event_tasks) > 0): ?>
                                <div class="list-group">
                                    <?php foreach ($event_tasks as $task): ?>
                                        <a href="../tasks/task_details.php?id=<?php echo $task['id']; ?>" 
                                           class="list-group-item list-group-item-action">
                                            <div class="d-flex justify-content-between align-items-start">
                                                <div class="flex-grow-1">
                                                    <h6 class="mb-1">
                                                        <?php echo escape($task['title']); ?>
                                                        <span class="badge <?php echo get_task_status_badge($task['status']); ?> ms-2">
                                                            <?php echo escape($task['status']); ?>
                                                        </span>
                                                    </h6>
                                                    <small class="text-muted">
                                                        <span class="badge <?php echo get_priority_badge($task['priority']); ?>">
                                                            <?php echo escape($task['priority']); ?>
                                                        </span>
                                                        <?php if ($task['due_date']): ?>
                                                            • Due: <?php echo format_datetime($task['due_date']); ?>
                                                        <?php endif; ?>
                                                        <?php if ($task['subject_name']): ?>
                                                            • <?php echo escape($task['subject_name']); ?>
                                                        <?php endif; ?>
                                                    </small>
                                                </div>
                                            </div>
                                        </a>
                                    <?php endforeach; ?>
                                </div>
                            <?php else: ?>
                                <div class="text-center py-4">
                                    <i class="bi bi-list-check" style="font-size: 3rem; color: var(--text-muted);"></i>
                                    <p class="text-muted mt-3">No tasks associated with this event yet</p>
                                    <a href="../tasks/add_task.php?event_id=<?php echo $event['id']; ?>" class="btn btn-primary mt-2">
                                        <i class="bi bi-plus-circle"></i> Create First Task
                                    </a>
                                </div>
                            <?php endif; ?>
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
                                <a href="../tasks/add_task.php?event_id=<?php echo $event['id']; ?>" class="btn btn-outline-primary">
                                    <i class="bi bi-plus-circle"></i> Add Task
                                </a>
                                <a href="edit_event.php?id=<?php echo $event['id']; ?>" class="btn btn-outline-secondary">
                                    <i class="bi bi-pencil"></i> Edit Event
                                </a>
                                <a href="index.php" class="btn btn-outline-secondary">
                                    <i class="bi bi-calendar"></i> View Calendar
                                </a>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Event Summary -->
                    <div class="card">
                        <div class="card-body">
                            <h6 class="card-title">Event Summary</h6>
                            <div class="mb-2">
                                <small class="text-muted">Status</small>
                                <p class="mb-0">
                                    <?php
                                    $event_datetime = strtotime($event['start_datetime']);
                                    $now = time();
                                    if ($event_datetime < $now) {
                                        echo '<span class="badge bg-secondary">Past Event</span>';
                                    } elseif (date('Y-m-d', $event_datetime) === date('Y-m-d')) {
                                        echo '<span class="badge bg-success">Today</span>';
                                    } else {
                                        echo '<span class="badge bg-primary">Upcoming</span>';
                                    }
                                    ?>
                                </p>
                            </div>
                            <div class="mb-2">
                                <small class="text-muted">Time Until Event</small>
                                <p class="mb-0"><?php echo get_relative_time($event['start_datetime']); ?></p>
                            </div>
                            <?php if (count($event_tasks) > 0): ?>
                                <div class="mb-2">
                                    <small class="text-muted">Associated Tasks</small>
                                    <p class="mb-0"><?php echo count($event_tasks); ?> task(s)</p>
                                </div>
                                <div>
                                    <small class="text-muted">Completed Tasks</small>
                                    <p class="mb-0">
                                        <?php
                                        $completed_count = count(array_filter($event_tasks, function($t) {
                                            return $t['status'] === 'Completed';
                                        }));
                                        echo $completed_count . ' / ' . count($event_tasks);
                                        ?>
                                    </p>
                                </div>
                            <?php endif; ?>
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
