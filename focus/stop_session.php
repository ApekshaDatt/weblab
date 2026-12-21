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
    $timezone = new DateTimeZone('Asia/Kolkata');
    $start_time = new DateTime($session['start_time'], $timezone);
    $end_time = new DateTime('now', $timezone);
    $total_elapsed = $end_time->getTimestamp() - $start_time->getTimestamp();
    $duration_seconds = max(0, $total_elapsed - (int)$session['paused_duration']);
    
    // Debug logging
    error_log("Debug stop_session - session_id: $session_id");
    error_log("Debug start_time string: " . $session['start_time']);
    error_log("Debug start_time object: " . $start_time->format('Y-m-d H:i:s'));
    error_log("Debug end_time: " . $end_time->format('Y-m-d H:i:s'));
    error_log("Debug start timestamp: " . $start_time->getTimestamp());
    error_log("Debug end timestamp: " . $end_time->getTimestamp());
    error_log("Debug total_elapsed: $total_elapsed");
    error_log("Debug paused_duration: " . $session['paused_duration']);
    error_log("Debug duration_seconds: $duration_seconds");
    error_log("Debug duration_seconds type: " . gettype($duration_seconds));
    
    // Update session - explicit int casting
    $stmt = $pdo->prepare("
        UPDATE study_sessions 
        SET status = 'Completed',
            end_time = NOW(),
            duration_seconds = ?
        WHERE id = ?
    ");
    $result = $stmt->execute([(int)$duration_seconds, $session_id]);
    error_log("Debug execute result: " . ($result ? 'true' : 'false'));
    error_log("Debug rowCount: " . $stmt->rowCount());
    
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
