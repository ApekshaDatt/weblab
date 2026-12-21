<?php
require_once '../includes/auth_check.php';
require_once '../config/database.php';
require_once '../includes/functions.php';

$current_user = get_logged_in_user($pdo);
$errors = [];

// Get event ID
$event_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

// Verify event exists and belongs to user
if (!verify_event_ownership($pdo, $event_id, $_SESSION['user_id'])) {
    set_flash('error', 'Event not found or access denied.');
    redirect('index.php');
}

// Get event details
$stmt = $pdo->prepare("SELECT * FROM calendar_events WHERE id = ? AND user_id = ?");
$stmt->execute([$event_id, $_SESSION['user_id']]);
$event = $stmt->fetch();

if (!$event) {
    set_flash('error', 'Event not found.');
    redirect('index.php');
}

// Get user's subjects for the dropdown
$stmt = $pdo->prepare("SELECT id, subject_name FROM subjects WHERE user_id = ? ORDER BY subject_name ASC");
$stmt->execute([$_SESSION['user_id']]);
$subjects = $stmt->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Verify CSRF token
    if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
        $errors[] = 'Invalid request. Please try again.';
    }
    
    // Validate inputs
    $title = trim($_POST['title'] ?? '');
    $event_type = $_POST['event_type'] ?? '';
    $description = trim($_POST['description'] ?? '');
    $start_date = trim($_POST['start_date'] ?? '');
    $start_time = trim($_POST['start_time'] ?? '');
    $end_time = trim($_POST['end_time'] ?? '');
    $is_all_day = isset($_POST['is_all_day']) ? 1 : 0;
    $subject_id = !empty($_POST['subject_id']) ? (int)$_POST['subject_id'] : null;
    $location = trim($_POST['location'] ?? '');
    
    if (empty($title)) {
        $errors[] = 'Event title is required.';
    }
    
    if (!in_array($event_type, ['Exam', 'Assignment', 'Submission', 'Lecture', 'Personal', 'Other'])) {
        $errors[] = 'Invalid event type.';
    }
    
    if (empty($start_date)) {
        $errors[] = 'Event date is required.';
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
    
    if (empty($errors)) {
        // Build datetime strings
        if ($is_all_day) {
            $start_datetime = $start_date . ' 00:00:00';
            $end_datetime = $start_date . ' 23:59:59';
        } else {
            if (empty($start_time)) {
                $errors[] = 'Start time is required for timed events.';
            } else {
                $start_datetime = $start_date . ' ' . $start_time . ':00';
                $end_datetime = !empty($end_time) ? $start_date . ' ' . $end_time . ':00' : null;
                
                // Validate end time is after start time
                if ($end_datetime && strtotime($end_datetime) <= strtotime($start_datetime)) {
                    $errors[] = 'End time must be after start time.';
                }
            }
        }
        
        if (empty($errors)) {
            try {
                $color = get_event_color($event_type);
                
                $stmt = $pdo->prepare("
                    UPDATE calendar_events SET
                        subject_id = ?,
                        title = ?,
                        description = ?,
                        event_type = ?,
                        start_datetime = ?,
                        end_datetime = ?,
                        is_all_day = ?,
                        location = ?,
                        color = ?
                    WHERE id = ? AND user_id = ?
                ");
                
                $stmt->execute([
                    $subject_id,
                    $title,
                    $description,
                    $event_type,
                    $start_datetime,
                    $end_datetime,
                    $is_all_day,
                    $location,
                    $color,
                    $event_id,
                    $_SESSION['user_id']
                ]);
                
                set_flash('success', 'Event updated successfully!');
                redirect('event_details.php?id=' . $event_id);
                
            } catch (PDOException $e) {
                error_log("Event update error: " . $e->getMessage());
                $errors[] = 'Failed to update event. Please try again.';
            }
        }
    }
}

// Extract date and time from event for form pre-fill
$start_date_value = date('Y-m-d', strtotime($event['start_datetime']));
$start_time_value = date('H:i', strtotime($event['start_datetime']));
$end_time_value = $event['end_datetime'] ? date('H:i', strtotime($event['end_datetime'])) : '';

$page_title = 'Edit Event';
$css_path = '../assets/css/style.css';
$active_page = 'calendar';
include '../includes/header.php';
?>

<div class="dashboard-layout">
    <?php include '../includes/navbar.php'; ?>
    
    <div class="main-content">
        <div class="container-fluid">
            <div class="row">
                <div class="col-lg-8 mx-auto">
                    <div class="mb-4">
                        <a href="event_details.php?id=<?php echo $event_id; ?>" class="btn btn-sm btn-outline-secondary mb-3">
                            <i class="bi bi-arrow-left"></i> Back to Event
                        </a>
                        <h2><i class="bi bi-pencil"></i> Edit Event</h2>
                        <p class="text-muted">Update event details</p>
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
                                
                                <!-- Event Title -->
                                <div class="mb-3">
                                    <label for="title" class="form-label">Event Title <span class="text-danger">*</span></label>
                                    <input type="text" class="form-control" id="title" name="title" 
                                           value="<?php echo escape($_POST['title'] ?? $event['title']); ?>" required>
                                </div>
                                
                                <!-- Event Type -->
                                <div class="mb-3">
                                    <label for="event_type" class="form-label">Event Type <span class="text-danger">*</span></label>
                                    <select class="form-select" id="event_type" name="event_type" required>
                                        <?php
                                        $selected_type = $_POST['event_type'] ?? $event['event_type'];
                                        $types = ['Exam', 'Assignment', 'Submission', 'Lecture', 'Personal', 'Other'];
                                        foreach ($types as $type):
                                        ?>
                                            <option value="<?php echo $type; ?>" <?php echo $selected_type === $type ? 'selected' : ''; ?>>
                                                <?php echo $type; ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                
                                <!-- Subject (optional) -->
                                <div class="mb-3">
                                    <label for="subject_id" class="form-label">Related Subject (Optional)</label>
                                    <select class="form-select" id="subject_id" name="subject_id">
                                        <option value="">None</option>
                                        <?php foreach ($subjects as $subject): ?>
                                            <option value="<?php echo $subject['id']; ?>" 
                                                    <?php echo (($_POST['subject_id'] ?? $event['subject_id']) == $subject['id']) ? 'selected' : ''; ?>>
                                                <?php echo escape($subject['subject_name']); ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                
                                <!-- Description -->
                                <div class="mb-3">
                                    <label for="description" class="form-label">Description</label>
                                    <textarea class="form-control" id="description" name="description" rows="3"><?php echo escape($_POST['description'] ?? $event['description']); ?></textarea>
                                </div>
                                
                                <!-- Date -->
                                <div class="mb-3">
                                    <label for="start_date" class="form-label">Event Date <span class="text-danger">*</span></label>
                                    <input type="date" class="form-control" id="start_date" name="start_date" 
                                           value="<?php echo escape($_POST['start_date'] ?? $start_date_value); ?>" required>
                                </div>
                                
                                <!-- All Day Checkbox -->
                                <div class="mb-3">
                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox" id="is_all_day" name="is_all_day" 
                                               <?php echo isset($_POST['is_all_day']) || $event['is_all_day'] ? 'checked' : ''; ?>>
                                        <label class="form-check-label" for="is_all_day">
                                            All-day event
                                        </label>
                                    </div>
                                </div>
                                
                                <!-- Time Fields -->
                                <div id="time_fields" <?php echo (isset($_POST['is_all_day']) || $event['is_all_day']) ? 'style="display:none;"' : ''; ?>>
                                    <div class="row">
                                        <div class="col-md-6 mb-3">
                                            <label for="start_time" class="form-label">Start Time</label>
                                            <input type="time" class="form-control" id="start_time" name="start_time" 
                                                   value="<?php echo escape($_POST['start_time'] ?? $start_time_value); ?>">
                                        </div>
                                        <div class="col-md-6 mb-3">
                                            <label for="end_time" class="form-label">End Time (Optional)</label>
                                            <input type="time" class="form-control" id="end_time" name="end_time" 
                                                   value="<?php echo escape($_POST['end_time'] ?? $end_time_value); ?>">
                                        </div>
                                    </div>
                                </div>
                                
                                <!-- Location -->
                                <div class="mb-3">
                                    <label for="location" class="form-label">Location (Optional)</label>
                                    <input type="text" class="form-control" id="location" name="location" 
                                           value="<?php echo escape($_POST['location'] ?? $event['location']); ?>" 
                                           placeholder="e.g., Room 101, Online, Library">
                                </div>
                                
                                <!-- Submit Buttons -->
                                <div class="d-flex justify-content-between">
                                    <a href="event_details.php?id=<?php echo $event_id; ?>" class="btn btn-secondary">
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
// Toggle time fields based on all-day checkbox
document.getElementById('is_all_day').addEventListener('change', function() {
    const timeFields = document.getElementById('time_fields');
    if (this.checked) {
        timeFields.style.display = 'none';
        document.getElementById('start_time').removeAttribute('required');
    } else {
        timeFields.style.display = 'block';
        document.getElementById('start_time').setAttribute('required', 'required');
    }
});
</script>
