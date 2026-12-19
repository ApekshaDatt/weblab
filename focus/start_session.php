<?php
session_start();
require_once '../config/database.php';
require_once '../includes/functions.php';

header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Not authenticated']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
    exit;
}

$user_id = $_SESSION['user_id'];

try {
    // Check for active session
    $active_session = get_active_session($pdo, $user_id);
    if ($active_session) {
        echo json_encode(['success' => false, 'message' => 'You already have an active session. Please complete it first.']);
        exit;
    }
    
    $session_type = $_POST['session_type'] ?? 'Stopwatch';
    $subject_id = !empty($_POST['subject_id']) ? (int)$_POST['subject_id'] : null;
    $unit_id = !empty($_POST['unit_id']) ? (int)$_POST['unit_id'] : null;
    $topic_id = !empty($_POST['topic_id']) ? (int)$_POST['topic_id'] : null;
    
    // Validate session type
    if (!in_array($session_type, ['Stopwatch', 'Pomodoro'])) {
        echo json_encode(['success' => false, 'message' => 'Invalid session type']);
        exit;
    }
    
    // Verify ownership of selected items
    if ($subject_id) {
        $stmt = $pdo->prepare("SELECT id FROM subjects WHERE id = ? AND user_id = ?");
        $stmt->execute([$subject_id, $user_id]);
        if (!$stmt->fetch()) {
            echo json_encode(['success' => false, 'message' => 'Invalid subject']);
            exit;
        }
    }
    
    if ($unit_id) {
        $stmt = $pdo->prepare("
            SELECT u.id FROM units u
            INNER JOIN subjects s ON u.subject_id = s.id
            WHERE u.id = ? AND s.user_id = ?
        ");
        $stmt->execute([$unit_id, $user_id]);
        if (!$stmt->fetch()) {
            echo json_encode(['success' => false, 'message' => 'Invalid unit']);
            exit;
        }
    }
    
    if ($topic_id) {
        $stmt = $pdo->prepare("
            SELECT t.id FROM topics t
            INNER JOIN units u ON t.unit_id = u.id
            INNER JOIN subjects s ON u.subject_id = s.id
            WHERE t.id = ? AND s.user_id = ?
        ");
        $stmt->execute([$topic_id, $user_id]);
        if (!$stmt->fetch()) {
            echo json_encode(['success' => false, 'message' => 'Invalid topic']);
            exit;
        }
    }
    
    // Create session
    $pdo->beginTransaction();
    
    $stmt = $pdo->prepare("
        INSERT INTO study_sessions (user_id, subject_id, unit_id, topic_id, session_type, status, start_time)
        VALUES (?, ?, ?, ?, ?, 'Running', NOW())
    ");
    
    $stmt->execute([$user_id, $subject_id, $unit_id, $topic_id, $session_type]);
    $session_id = $pdo->lastInsertId();
    
    $pdo->commit();
    
    echo json_encode([
        'success' => true,
        'session_id' => $session_id,
        'message' => 'Session started successfully'
    ]);
    
} catch (Exception $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log("Start session error: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Failed to start session']);
}
?>
