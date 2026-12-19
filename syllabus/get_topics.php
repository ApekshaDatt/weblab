<?php
require_once '../includes/auth_check.php';
require_once '../config/database.php';

header('Content-Type: application/json');

$subject_id = isset($_GET['subject_id']) ? (int)$_GET['subject_id'] : 0;

// Verify subject belongs to user
$stmt = $pdo->prepare("SELECT id FROM subjects WHERE id = ? AND user_id = ?");
$stmt->execute([$subject_id, $_SESSION['user_id']]);

if (!$stmt->fetch()) {
    echo json_encode(['success' => false, 'message' => 'Invalid subject']);
    exit();
}

// Get topics for this subject
$stmt = $pdo->prepare("
    SELECT t.id, t.topic_name, u.unit_name
    FROM topics t
    INNER JOIN units u ON t.unit_id = u.id
    WHERE u.subject_id = ?
    ORDER BY u.unit_number ASC, t.topic_number ASC
");
$stmt->execute([$subject_id]);
$topics = $stmt->fetchAll();

echo json_encode(['success' => true, 'topics' => $topics]);
?>
