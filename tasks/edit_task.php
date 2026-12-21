<?php
require_once '../includes/auth_check.php';
require_once '../config/database.php';
require_once '../includes/functions.php';

$current_user = get_logged_in_user($pdo);
$errors = [];

// Get task ID
$task_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

// Verify task exists and belongs to user
if (!verify_task_ownership($pdo, $task_id, $_SESSION['user_id'])) {
    set_flash('error', 'Task not found or access denied.');
    redirect('index.php');
}

// Get task details
$stmt = $pdo->prepare("SELECT * FROM tasks WHERE id = ? AND user_id = ?");
$stmt->execute([$task_id, $_SESSION['user_id']]);
$task = $stmt->fetch();

if (!$task) {
    set_flash('error', 'Task not found.');
    redirect('index.php');
}

// Get user's subjects and events
$stmt = $pdo->prepare("SELECT id, subject_name FROM subjects WHERE user_id = ? ORDER BY subject_name ASC");
$stmt->execute([$_SESSION['user_id']]);
$subjects = $stmt->fetchAll();

$stmt = $pdo->prepare("SELECT id, title FROM calendar_events WHERE user_id = ? ORDER BY start_datetime DESC");
$stmt->execute([$_SESSION['user_id']]);
$events = $stmt->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Verify CSRF token
    if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
        $errors[] = 'Invalid request. Please try again.';
    }
    
    // Validate inputs
    $title = trim($_POST['title'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $priority = $_POST['priority'] ?? 'Medium';
    $status = $_POST['status'] ?? 'Pending';
    $due_date = trim($_POST['due_date'] ?? '');
    $due_time = trim($_POST['due_time'] ?? '');
    $subject_id = !empty($_POST['subject_id']) ? (int)$_POST['subject_id'] : null;
    $topic_id = !empty($_POST['topic_id']) ? (int)$_POST['topic_id'] : null;
    $event_id = !empty($_POST['event_id']) ? (int)$_POST['event_id'] : null;
    $estimated_minutes = !empty($_POST['estimated_minutes']) ? (int)$_POST['estimated_minutes'] : null;
    
    if (empty($title)) {
        $errors[] = 'Task title is required.';
    }
    
    if (!in_array($priority, ['Low', 'Medium', 'High'])) {
        $errors[] = 'Invalid priority selected.';
    }
    
    if (!in_array($status, ['Pending', 'In Progress', 'Completed'])) {
        $errors[] = 'Invalid status selected.';
    }
    
    // Build due datetime
    $due_datetime = null;
    if (!empty($due_date)) {
        if (!empty($due_time)) {
            $due_datetime = $due_date . ' ' . $due_time . ':00';
        } else {
            $due_datetime = $due_date . ' 23:59:59';
        }
    }
    
    // Validate subject ownership if provided
    if ($subject_id) {
        $stmt = $pdo->prepare("SELECT id FROM subjects WHERE id = ? AND user_id = ?");
        $stmt->execute([$subject_id, $_SESSION['user_id']]);
        if (!$stmt->fetch()) {
            $errors[] = 'Invalid subject selected.';
            $subject_id = null;
        }
    }
    
    // Validate topic ownership if provided
    if ($topic_id) {
        $stmt = $pdo->prepare("
            SELECT t.id FROM topics t
            INNER JOIN units u ON t.unit_id = u.id
            INNER JOIN subjects s ON u.subject_id = s.id
            WHERE t.id = ? AND s.user_id = ?
        ");
        $stmt->execute([$topic_id, $_SESSION['user_id']]);
        if (!$stmt->fetch()) {
            $errors[] = 'Invalid topic selected.';
            $topic_id = null;
        }
    }
    
    // Validate event ownership if provided
    if ($event_id && !verify_event_ownership($pdo, $event_id, $_SESSION['user_id'])) {
        $errors[] = 'Invalid event selected.';
        $event_id = null;
    }
    
    if (empty($errors)) {
        try {
            // Set completed_at based on status
            $completed_at = ($status === 'Completed') ? 'NOW()' : 'NULL';
            
            $stmt = $pdo->prepare("
                UPDATE tasks SET
                    event_id = ?,
                    subject_id = ?,
                    topic_id = ?,
                    title = ?,
                    description = ?,
                    priority = ?,
                    status = ?,
                    due_date = ?,
                    estimated_minutes = ?,
                    completed_at = " . $completed_at . "
                WHERE id = ? AND user_id = ?
            ");
            
            $stmt->execute([
                $event_id,
                $subject_id,
                $topic_id,
                $title,
                $description,
                $priority,
                $status,
                $due_datetime,
                $estimated_minutes,
                $task_id,
                $_SESSION['user_id']
            ]);
            
            set_flash('success', 'Task updated successfully!');
            redirect('task_details.php?id=' . $task_id);
            
        } catch (PDOException $e) {
            error_log("Task update error: " . $e->getMessage());
            $errors[] = 'Failed to update task. Please try again.';
        }
    }
}

// Extract date and time from task for form pre-fill
$due_date_value = $task['due_date'] ? date('Y-m-d', strtotime($task['due_date'])) : '';
$due_time_value = $task['due_date'] ? date('H:i', strtotime($task['due_date'])) : '';

$page_title = 'Edit Task';
$css_path = '../assets/css/style.css';
$active_page = 'tasks';
include '../includes/header.php';
?>

<div class="dashboard-layout">
    <?php include '../includes/navbar.php'; ?>
    
    <div class="main-content">
        <div class="container-fluid">
            <div class="row">
                <div class="col-lg-8 mx-auto">
                    <div class="mb-4">
                        <a href="task_details.php?id=<?php echo $task_id; ?>" class="btn btn-sm btn-outline-secondary mb-3">
                            <i class="bi bi-arrow-left"></i> Back to Task
                        </a>
                        <h2><i class="bi bi-pencil"></i> Edit Task</h2>
                        <p class="text-muted">Update task details</p>
                    </div>
                    
                    <?php if (!empty($errors)): ?>
                        <div class="alert alert-danger alert-dismissible fade show">
                            <ul class="mb-0">
                                <?php foreach ($errors as $error): ?>
                                    <li><?php echo escape($error); ?></li>
                                <?php endforeach; ?>
                            </ul>
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                    <?php endif; ?>
                    
                    <div class="card">
                        <div class="card-body">
                            <form method="POST" action="">
                                <input type="hidden" name="csrf_token" value="<?php echo generate_csrf_token(); ?>">
                                
                                <!-- Task Title -->
                                <div class="mb-3">
                                    <label for="title" class="form-label">Task Title <span class="text-danger">*</span></label>
                                    <input type="text" class="form-control" id="title" name="title" 
                                           value="<?php echo escape($_POST['title'] ?? $task['title']); ?>" required>
                                </div>
                                
                                <!-- Description -->
                                <div class="mb-3">
                                    <label for="description" class="form-label">Description</label>
                                    <textarea class="form-control" id="description" name="description" rows="3"><?php echo escape($_POST['description'] ?? $task['description']); ?></textarea>
                                </div>
                                
                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <!-- Priority -->
                                        <label for="priority" class="form-label">Priority</label>
                                        <select class="form-select" id="priority" name="priority">
                                            <?php
                                            $selected_priority = $_POST['priority'] ?? $task['priority'];
                                            foreach (['Low', 'Medium', 'High'] as $priority):
                                            ?>
                                                <option value="<?php echo $priority; ?>" <?php echo $selected_priority === $priority ? 'selected' : ''; ?>>
                                                    <?php echo $priority; ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <!-- Status -->
                                        <label for="status" class="form-label">Status</label>
                                        <select class="form-select" id="status" name="status">
                                            <?php
                                            $selected_status = $_POST['status'] ?? $task['status'];
                                            foreach (['Pending', 'In Progress', 'Completed'] as $status):
                                            ?>
                                                <option value="<?php echo $status; ?>" <?php echo $selected_status === $status ? 'selected' : ''; ?>>
                                                    <?php echo $status; ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                </div>
                                
                                <!-- Due Date and Time -->
                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label for="due_date" class="form-label">Due Date (Optional)</label>
                                        <input type="date" class="form-control" id="due_date" name="due_date" 
                                               value="<?php echo escape($_POST['due_date'] ?? $due_date_value); ?>">
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label for="due_time" class="form-label">Due Time (Optional)</label>
                                        <input type="time" class="form-control" id="due_time" name="due_time" 
                                               value="<?php echo escape($_POST['due_time'] ?? $due_time_value); ?>">
                                    </div>
                                </div>
                                
                                <!-- Subject -->
                                <div class="mb-3">
                                    <label for="subject_id" class="form-label">Related Subject (Optional)</label>
                                    <select class="form-select" id="subject_id" name="subject_id">
                                        <option value="">None</option>
                                        <?php foreach ($subjects as $subject): ?>
                                            <option value="<?php echo $subject['id']; ?>" 
                                                    <?php echo (($_POST['subject_id'] ?? $task['subject_id']) == $subject['id']) ? 'selected' : ''; ?>>
                                                <?php echo escape($subject['subject_name']); ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                
                                <!-- Topic -->
                                <div class="mb-3">
                                    <label for="topic_id" class="form-label">Related Topic (Optional)</label>
                                    <select class="form-select" id="topic_id" name="topic_id">
                                        <option value="">Select subject first</option>
                                    </select>
                                </div>
                                
                                <!-- Event -->
                                <div class="mb-3">
                                    <label for="event_id" class="form-label">Related Event (Optional)</label>
                                    <select class="form-select" id="event_id" name="event_id">
                                        <option value="">None</option>
                                        <?php foreach ($events as $event): ?>
                                            <option value="<?php echo $event['id']; ?>" 
                                                    <?php echo (($_POST['event_id'] ?? $task['event_id']) == $event['id']) ? 'selected' : ''; ?>>
                                                <?php echo escape($event['title']); ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                
                                <!-- Estimated Time -->
                                <div class="mb-3">
                                    <label for="estimated_minutes" class="form-label">Estimated Time (Minutes)</label>
                                    <input type="number" class="form-control" id="estimated_minutes" name="estimated_minutes" 
                                           value="<?php echo escape($_POST['estimated_minutes'] ?? $task['estimated_minutes']); ?>" min="1">
                                </div>
                                
                                <!-- Submit Buttons -->
                                <div class="d-flex justify-content-between">
                                    <a href="task_details.php?id=<?php echo $task_id; ?>" class="btn btn-secondary">
                                        <i class="bi bi-x-circle"></i> Cancel
                                    </a>
                                    <button type="submit" class="btn btn-primary">
                                        <i class="bi bi-check-circle"></i> Save Changes
                                    </button>
                                </div>
                            </form>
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

<script>
// Load topics when subject is selected
document.getElementById('subject_id').addEventListener('change', function() {
    const subjectId = this.value;
    const topicSelect = document.getElementById('topic_id');
    
    topicSelect.innerHTML = '<option value="">Loading...</option>';
    
    if (!subjectId) {
        topicSelect.innerHTML = '<option value="">Select subject first</option>';
        return;
    }
    
    fetch('../syllabus/get_topics.php?subject_id=' + subjectId)
        .then(response => response.json())
        .then(data => {
            if (data.success && data.topics.length > 0) {
                topicSelect.innerHTML = '<option value="">None</option>';
                data.topics.forEach(topic => {
                    const option = document.createElement('option');
                    option.value = topic.id;
                    option.textContent = topic.topic_name;
                    <?php if ($task['topic_id']): ?>
                        if (topic.id == <?php echo $task['topic_id']; ?>) {
                            option.selected = true;
                        }
                    <?php endif; ?>
                    topicSelect.appendChild(option);
                });
            } else {
                topicSelect.innerHTML = '<option value="">No topics available</option>';
            }
        })
        .catch(error => {
            console.error('Error:', error);
            topicSelect.innerHTML = '<option value="">Error loading topics</option>';
        });
});

// Trigger load on page load if subject is selected
window.addEventListener('DOMContentLoaded', function() {
    const subjectSelect = document.getElementById('subject_id');
    if (subjectSelect.value) {
        subjectSelect.dispatchEvent(new Event('change'));
    }
});
</script>
