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
    
    if ($session['status'] === 'Completed') {
        echo json_encode(['success' => false, 'message' => 'Session already completed']);
        exit;
    }
    
    $pdo->beginTransaction();
    
    // If currently paused, close the pause record
    if ($session['status'] === 'Paused') {
        $stmt = $pdo->prepare("
            SELECT * FROM session_pauses 
            WHERE session_id = ? AND pause_end IS NULL 
            ORDER BY id DESC LIMIT 1
        ");
        $stmt->execute([$session_id]);
        $pause = $stmt->fetch();
        
        if ($pause) {
            $pause_start = new DateTime($pause['pause_start']);
            $pause_end = new DateTime();
            $pause_duration = $pause_end->getTimestamp() - $pause_start->getTimestamp();
            
            $stmt = $pdo->prepare("UPDATE session_pauses SET pause_end = NOW() WHERE id = ?");
            $stmt->execute([$pause['id']]);
            
            $stmt = $pdo->prepare("
                UPDATE study_sessions 
                SET paused_duration = paused_duration + ?
                WHERE id = ?
            ");
            $stmt->execute([$pause_duration, $session_id]);
            
            // Refresh session data
            $stmt = $pdo->prepare("SELECT * FROM study_sessions WHERE id = ?");
            $stmt->execute([$session_id]);
            $session = $stmt->fetch();
        }
    }
    
    // Calculate final duration
    $start_time = new DateTime($session['start_time']);
    $end_time = new DateTime();
    $total_elapsed = $end_time->getTimestamp() - $start_time->getTimestamp();
    $duration_seconds = max(0, $total_elapsed - $session['paused_duration']);
    
    // Update session
    $stmt = $pdo->prepare("
        UPDATE study_sessions 
        SET status = 'Completed',
            end_time = NOW(),
            duration_seconds = ?
        WHERE id = ?
    ");
    $stmt->execute([$duration_seconds, $session_id]);
    
    $pdo->commit();
    
    echo json_encode([
        'success' => true,
        'message' => 'Session completed',
        'duration' => $duration_seconds
    ]);
    
} catch (Exception $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log("Stop session error: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Failed to stop session']);
}
?>
