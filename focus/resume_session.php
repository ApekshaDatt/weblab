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
    
    if ($session['status'] !== 'Paused') {
        echo json_encode(['success' => false, 'message' => 'Session is not paused']);
        exit;
    }
    
    $pdo->beginTransaction();
    
    // Find the open pause record
    $stmt = $pdo->prepare("
        SELECT * FROM session_pauses 
        WHERE session_id = ? AND pause_end IS NULL 
        ORDER BY id DESC LIMIT 1
    ");
    $stmt->execute([$session_id]);
    $pause = $stmt->fetch();
    
    if ($pause) {
        // Calculate pause duration
        $pause_start = new DateTime($pause['pause_start']);
        $pause_end = new DateTime();
        $pause_duration = $pause_end->getTimestamp() - $pause_start->getTimestamp();
        
        // Update pause record
        $stmt = $pdo->prepare("UPDATE session_pauses SET pause_end = NOW() WHERE id = ?");
        $stmt->execute([$pause['id']]);
        
        // Update total paused duration
        $stmt = $pdo->prepare("
            UPDATE study_sessions 
            SET paused_duration = paused_duration + ?,
                status = 'Running'
            WHERE id = ?
        ");
        $stmt->execute([$pause_duration, $session_id]);
    } else {
        // Just resume
        $stmt = $pdo->prepare("UPDATE study_sessions SET status = 'Running' WHERE id = ?");
        $stmt->execute([$session_id]);
    }
    
    $pdo->commit();
    
    echo json_encode(['success' => true, 'message' => 'Session resumed']);
    
} catch (Exception $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log("Resume session error: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Failed to resume session']);
}
?>
