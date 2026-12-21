<?php
require_once '../includes/auth_check.php';
require_once '../config/database.php';
require_once '../includes/functions.php';

$current_user = get_logged_in_user($pdo);

// Get filter parameters
$status_filter = isset($_GET['status']) ? $_GET['status'] : 'all';
$sort_by = isset($_GET['sort']) ? $_GET['sort'] : 'due_date';
$search = isset($_GET['search']) ? trim($_GET['search']) : '';

// Build query based on filters
$query = "
    SELECT 
        t.*,
        s.subject_name,
        top.topic_name,
        ce.title as event_title
    FROM tasks t
    LEFT JOIN subjects s ON t.subject_id = s.id
    LEFT JOIN topics top ON t.topic_id = top.id
    LEFT JOIN calendar_events ce ON t.event_id = ce.id
    WHERE t.user_id = ?
";

$params = [$_SESSION['user_id']];

// Apply status filter
if ($status_filter !== 'all' && in_array($status_filter, ['Pending', 'In Progress', 'Completed', 'overdue'])) {
    if ($status_filter === 'overdue') {
        $query .= " AND t.due_date < NOW() AND t.status != 'Completed'";
    } else {
        $query .= " AND t.status = ?";
        $params[] = $status_filter;
    }
}

// Apply search
if (!empty($search)) {
    $query .= " AND (t.title LIKE ? OR t.description LIKE ?)";
    $search_param = '%' . $search . '%';
    $params[] = $search_param;
    $params[] = $search_param;
}

// Apply sorting
switch ($sort_by) {
    case 'priority':
        $query .= " ORDER BY FIELD(t.priority, 'High', 'Medium', 'Low'), t.due_date ASC";
        break;
    case 'created':
        $query .= " ORDER BY t.created_at DESC";
        break;
    case 'updated':
        $query .= " ORDER BY t.updated_at DESC";
        break;
    default: // due_date
        $query .= " ORDER BY CASE WHEN t.due_date IS NULL THEN 1 ELSE 0 END, t.due_date ASC";
}

$stmt = $pdo->prepare($query);
$stmt->execute($params);
$tasks = $stmt->fetchAll();

// Get statistics
$task_stats = get_task_statistics($pdo, $_SESSION['user_id']);
$today_tasks = get_today_tasks($pdo, $_SESSION['user_id']);
$overdue_tasks = get_overdue_tasks($pdo, $_SESSION['user_id']);

$page_title = 'Task Manager';
$css_path = '../assets/css/style.css';
$active_page = 'tasks';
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
                    <h2><i class="bi bi-list-check"></i> Task Manager</h2>
                    <p class="text-muted">Organize and track your academic tasks</p>
                </div>
                <div>
                    <a href="add_task.php" class="btn btn-primary">
                        <i class="bi bi-plus-circle"></i> Add Task
                    </a>
                    <a href="../calendar/index.php" class="btn btn-outline-primary">
                        <i class="bi bi-calendar-event"></i> Calendar
                    </a>
                </div>
            </div>
            
            <!-- Task Statistics -->
            <div class="row mb-4">
                <div class="col-md-3">
                    <div class="card stat-card">
                        <div class="card-body">
                            <div class="d-flex align-items-center">
                                <div class="stat-icon bg-primary">
                                    <i class="bi bi-list-task"></i>
                                </div>
                                <div class="ms-3">
                                    <h3 class="mb-0"><?php echo $task_stats['total_tasks']; ?></h3>
                                    <small class="text-muted">Total Tasks</small>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="card stat-card">
                        <div class="card-body">
                            <div class="d-flex align-items-center">
                                <div class="stat-icon bg-warning">
                                    <i class="bi bi-clock-history"></i>
                                </div>
                                <div class="ms-3">
                                    <h3 class="mb-0"><?php echo $task_stats['pending_tasks']; ?></h3>
                                    <small class="text-muted">Pending</small>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="card stat-card">
                        <div class="card-body">
                            <div class="d-flex align-items-center">
                                <div class="stat-icon bg-danger">
                                    <i class="bi bi-exclamation-triangle"></i>
                                </div>
                                <div class="ms-3">
                                    <h3 class="mb-0"><?php echo $task_stats['overdue_tasks']; ?></h3>
                                    <small class="text-muted">Overdue</small>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="card stat-card">
                        <div class="card-body">
                            <div class="d-flex align-items-center">
                                <div class="stat-icon bg-success">
                                    <i class="bi bi-check-circle"></i>
                                </div>
                                <div class="ms-3">
                                    <h3 class="mb-0"><?php echo $task_stats['completed_tasks']; ?></h3>
                                    <small class="text-muted">Completed</small>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Today's Tasks Alert -->
            <?php if (count($today_tasks) > 0): ?>
                <div class="alert alert-info alert-dismissible fade show">
                    <i class="bi bi-calendar-check"></i>
                    <strong>Today's Tasks:</strong> You have <?php echo count($today_tasks); ?> task(s) due today!
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>
            
            <!-- Overdue Tasks Alert -->
            <?php if (count($overdue_tasks) > 0): ?>
                <div class="alert alert-danger alert-dismissible fade show">
                    <i class="bi bi-exclamation-triangle"></i>
                    <strong>Overdue:</strong> You have <?php echo count($overdue_tasks); ?> overdue task(s)!
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>
            
            <!-- Filters and Search -->
            <div class="card mb-4">
                <div class="card-body">
                    <form method="GET" action="">
                        <div class="row g-3">
                            <div class="col-md-4">
                                <label for="status" class="form-label">Filter by Status</label>
                                <select name="status" id="status" class="form-select" onchange="this.form.submit()">
                                    <option value="all" <?php echo $status_filter === 'all' ? 'selected' : ''; ?>>All Tasks</option>
                                    <option value="Pending" <?php echo $status_filter === 'Pending' ? 'selected' : ''; ?>>Pending</option>
                                    <option value="In Progress" <?php echo $status_filter === 'In Progress' ? 'selected' : ''; ?>>In Progress</option>
                                    <option value="Completed" <?php echo $status_filter === 'Completed' ? 'selected' : ''; ?>>Completed</option>
                                    <option value="overdue" <?php echo $status_filter === 'overdue' ? 'selected' : ''; ?>>Overdue</option>
                                </select>
                            </div>
                            <div class="col-md-4">
                                <label for="sort" class="form-label">Sort by</label>
                                <select name="sort" id="sort" class="form-select" onchange="this.form.submit()">
                                    <option value="due_date" <?php echo $sort_by === 'due_date' ? 'selected' : ''; ?>>Due Date</option>
                                    <option value="priority" <?php echo $sort_by === 'priority' ? 'selected' : ''; ?>>Priority</option>
                                    <option value="created" <?php echo $sort_by === 'created' ? 'selected' : ''; ?>>Recently Created</option>
                                    <option value="updated" <?php echo $sort_by === 'updated' ? 'selected' : ''; ?>>Recently Updated</option>
                                </select>
                            </div>
                            <div class="col-md-4">
                                <label for="search" class="form-label">Search Tasks</label>
                                <div class="input-group">
                                    <input type="text" name="search" id="search" class="form-control" 
                                           placeholder="Search tasks..." value="<?php echo escape($search); ?>">
                                    <button type="submit" class="btn btn-primary">
                                        <i class="bi bi-search"></i>
                                    </button>
                                </div>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
            
            <!-- Tasks List -->
            <?php if (count($tasks) > 0): ?>
                <div class="row">
                    <?php foreach ($tasks as $task): ?>
                        <?php $is_overdue = is_task_overdue($task); ?>
                        <div class="col-md-6 col-lg-4 mb-3">
                            <div class="card task-card <?php echo $is_overdue ? 'border-danger' : ''; ?>">
                                <div class="card-body">
                                    <div class="d-flex justify-content-between align-items-start mb-2">
                                        <span class="badge <?php echo get_priority_badge($task['priority']); ?>">
                                            <?php echo escape($task['priority']); ?>
                                        </span>
                                        <span class="badge <?php echo get_task_status_badge($task['status']); ?>">
                                            <?php echo escape($task['status']); ?>
                                        </span>
                                    </div>
                                    
                                    <h5 class="card-title">
                                        <a href="task_details.php?id=<?php echo $task['id']; ?>" class="text-decoration-none">
                                            <?php echo escape($task['title']); ?>
                                        </a>
                                    </h5>
                                    
                                    <?php if ($task['description']): ?>
                                        <p class="card-text text-muted small">
                                            <?php echo escape(substr($task['description'], 0, 80)); ?>
                                            <?php echo strlen($task['description']) > 80 ? '...' : ''; ?>
                                        </p>
                                    <?php endif; ?>
                                    
                                    <div class="task-meta">
                                        <?php if ($task['subject_name']): ?>
                                            <small class="text-muted">
                                                <i class="bi bi-journal-text"></i> <?php echo escape($task['subject_name']); ?>
                                            </small>
                                            <br>
                                        <?php endif; ?>
                                        
                                        <?php if ($task['due_date']): ?>
                                            <small class="<?php echo $is_overdue ? 'text-danger fw-bold' : 'text-muted'; ?>">
                                                <i class="bi bi-calendar"></i> Due: <?php echo format_datetime($task['due_date']); ?>
                                            </small>
                                        <?php endif; ?>
                                    </div>
                                    
                                    <div class="mt-3">
                                        <form method="POST" action="update_status.php" class="d-inline">
                                            <input type="hidden" name="csrf_token" value="<?php echo generate_csrf_token(); ?>">
                                            <input type="hidden" name="task_id" value="<?php echo $task['id']; ?>">
                                            <select name="status" class="form-select form-select-sm" onchange="this.form.submit()">
                                                <option value="Pending" <?php echo $task['status'] === 'Pending' ? 'selected' : ''; ?>>Pending</option>
                                                <option value="In Progress" <?php echo $task['status'] === 'In Progress' ? 'selected' : ''; ?>>In Progress</option>
                                                <option value="Completed" <?php echo $task['status'] === 'Completed' ? 'selected' : ''; ?>>Completed</option>
                                            </select>
                                        </form>
                                    </div>
                                </div>
                                <div class="card-footer">
                                    <div class="d-flex justify-content-between">
                                        <a href="task_details.php?id=<?php echo $task['id']; ?>" class="btn btn-sm btn-outline-primary">
                                            View Details
                                        </a>
                                        <a href="edit_task.php?id=<?php echo $task['id']; ?>" class="btn btn-sm btn-outline-secondary">
                                            <i class="bi bi-pencil"></i>
                                        </a>
                                    </div>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <div class="card">
                    <div class="card-body text-center py-5">
                        <i class="bi bi-list-check" style="font-size: 4rem; color: var(--text-muted);"></i>
                        <h4 class="mt-3">No tasks found</h4>
                        <p class="text-muted">
                            <?php if (!empty($search) || $status_filter !== 'all'): ?>
                                Try adjusting your filters or search criteria
                            <?php else: ?>
                                Start by creating your first task to stay organized
                            <?php endif; ?>
                        </p>
                        <?php if (empty($search) && $status_filter === 'all'): ?>
                            <a href="add_task.php" class="btn btn-primary mt-3">
                                <i class="bi bi-plus-circle"></i> Create First Task
                            </a>
                        <?php else: ?>
                            <a href="index.php" class="btn btn-outline-primary mt-3">
                                Clear Filters
                            </a>
                        <?php endif; ?>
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
