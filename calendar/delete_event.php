<?php
require_once '../includes/auth_check.php';
require_once '../config/database.php';
require_once '../includes/functions.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('index.php');
}

// Verify CSRF token
if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
    set_flash('error', 'Invalid request. Please try again.');
    redirect('index.php');
}

$event_id = isset($_POST['event_id']) ? (int)$_POST['event_id'] : 0;

// Verify event exists and belongs to user
if (!verify_event_ownership($pdo, $event_id, $_SESSION['user_id'])) {
    set_flash('error', 'Event not found or access denied.');
    redirect('index.php');
}

try {
    // Check if there are associated tasks
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM tasks WHERE event_id = ? AND user_id = ?");
    $stmt->execute([$event_id, $_SESSION['user_id']]);
    $task_count = $stmt->fetchColumn();
    
    // Delete the event (associated tasks will have event_id set to NULL due to ON DELETE SET NULL)
    $stmt = $pdo->prepare("DELETE FROM calendar_events WHERE id = ? AND user_id = ?");
    $stmt->execute([$event_id, $_SESSION['user_id']]);
    
    if ($task_count > 0) {
        set_flash('success', "Event deleted successfully. $task_count associated task(s) have been unlinked.");
    } else {
        set_flash('success', 'Event deleted successfully!');
    }
    
} catch (PDOException $e) {
    error_log("Event deletion error: " . $e->getMessage());
    set_flash('error', 'Failed to delete event. Please try again.');
}

redirect('index.php');
?>
