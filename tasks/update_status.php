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

$task_id = isset($_POST['task_id']) ? (int)$_POST['task_id'] : 0;
$new_status = $_POST['status'] ?? '';

// Verify task exists and belongs to user
if (!verify_task_ownership($pdo, $task_id, $_SESSION['user_id'])) {
    set_flash('error', 'Task not found or access denied.');
    redirect('index.php');
}

// Validate status
if (!in_array($new_status, ['Pending', 'In Progress', 'Completed'])) {
    set_flash('error', 'Invalid status.');
    redirect('index.php');
}

try {
    // If marking as completed, set completed_at
    // If reopening, clear completed_at
    if ($new_status === 'Completed') {
        $stmt = $pdo->prepare("
            UPDATE tasks 
            SET status = ?, completed_at = NOW()
            WHERE id = ? AND user_id = ?
        ");
    } else {
        $stmt = $pdo->prepare("
            UPDATE tasks 
            SET status = ?, completed_at = NULL
            WHERE id = ? AND user_id = ?
        ");
    }
    
    $stmt->execute([$new_status, $task_id, $_SESSION['user_id']]);
    
    set_flash('success', 'Task status updated successfully!');
    
} catch (PDOException $e) {
    error_log("Task status update error: " . $e->getMessage());
    set_flash('error', 'Failed to update task status. Please try again.');
}

// Redirect back to referring page or index
$redirect_to = $_SERVER['HTTP_REFERER'] ?? 'index.php';
header('Location: ' . $redirect_to);
exit();
?>
