<?php
session_start();
require_once '../config/database.php';
require_once '../includes/functions.php';

header('Content-Type: application/json');

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Not authenticated']);
    exit;
}

$user_id = $_SESSION['user_id'];

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
    exit;
}

$topic_id = isset($_POST['topic_id']) ? (int)$_POST['topic_id'] : 0;
$status = $_POST['status'] ?? '';

// Validate status
$valid_statuses = ['Not Started', 'In Progress', 'Completed'];
if (!in_array($status, $valid_statuses)) {
    echo json_encode(['success' => false, 'message' => 'Invalid status']);
    exit;
}

// Verify topic ownership through the relationship chain
$stmt = $pdo->prepare("
    SELECT t.id 
    FROM topics t
    INNER JOIN units u ON t.unit_id = u.id
    INNER JOIN subjects s ON u.subject_id = s.id
    WHERE t.id = ? AND s.user_id = ?
");
$stmt->execute([$topic_id, $user_id]);

if (!$stmt->fetch()) {
    echo json_encode(['success' => false, 'message' => 'Topic not found']);
    exit;
}

// Update status
$stmt = $pdo->prepare("UPDATE topics SET status = ? WHERE id = ?");
if ($stmt->execute([$status, $topic_id])) {
    echo json_encode([
        'success' => true,
        'message' => 'Status updated successfully',
        'badge_class' => get_status_badge($status)
    ]);
} else {
    echo json_encode(['success' => false, 'message' => 'Failed to update status']);
}
?>
