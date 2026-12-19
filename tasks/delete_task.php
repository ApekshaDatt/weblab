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

// Verify task exists and belongs to user
if (!verify_task_ownership($pdo, $task_id, $_SESSION['user_id'])) {
    set_flash('error', 'Task not found or access denied.');
    redirect('index.php');
}

try {
    $stmt = $pdo->prepare("DELETE FROM tasks WHERE id = ? AND user_id = ?");
    $stmt->execute([$task_id, $_SESSION['user_id']]);
    
    set_flash('success', 'Task deleted successfully!');
    
} catch (PDOException $e) {
    error_log("Task deletion error: " . $e->getMessage());
    set_flash('error', 'Failed to delete task. Please try again.');
}

redirect('index.php');
?>
