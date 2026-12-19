<?php
session_start();
require_once '../config/database.php';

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
$session_id = (int)($_POST['session_id'] ?? 0);

try {
    // Get session and verify ownership
    $stmt = $pdo->prepare("SELECT * FROM study_sessions WHERE id = ? AND user_id = ?");
    $stmt->execute([$session_id, $user_id]);
    $session = $stmt->fetch();
    
    if (!$session) {
        echo json_encode(['success' => false, 'message' => 'Session not found']);
        exit;
    }
    
    if ($session['status'] !== 'Running') {
        echo json_encode(['success' => false, 'message' => 'Session is not running']);
        exit;
    }
    
    $pdo->beginTransaction();
    
    // Create pause record
    $stmt = $pdo->prepare("INSERT INTO session_pauses (session_id, pause_start) VALUES (?, NOW())");
    $stmt->execute([$session_id]);
    
    // Update session status
    $stmt = $pdo->prepare("UPDATE study_sessions SET status = 'Paused' WHERE id = ?");
    $stmt->execute([$session_id]);
    
    $pdo->commit();
    
    echo json_encode(['success' => true, 'message' => 'Session paused']);
    
} catch (Exception $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log("Pause session error: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Failed to pause session']);
}
?>
