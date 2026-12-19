<?php
session_start();
require_once '../config/database.php';

header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['error' => 'Not authenticated']);
    exit;
}

$user_id = $_SESSION['user_id'];
$type = $_GET['type'] ?? '';

try {
    if ($type === 'subjects' && isset($_GET['semester_id'])) {
        $semester_id = (int)$_GET['semester_id'];
        
        // Verify semester ownership
        $stmt = $pdo->prepare("SELECT id FROM semesters WHERE id = ? AND user_id = ?");
        $stmt->execute([$semester_id, $user_id]);
        if (!$stmt->fetch()) {
            echo json_encode([]);
            exit;
        }
        
        $stmt = $pdo->prepare("SELECT id, subject_name FROM subjects WHERE semester_id = ? ORDER BY subject_name ASC");
        $stmt->execute([$semester_id]);
        echo json_encode($stmt->fetchAll());
        
    } elseif ($type === 'units' && isset($_GET['subject_id'])) {
        $subject_id = (int)$_GET['subject_id'];
        
        // Verify subject ownership
        $stmt = $pdo->prepare("SELECT id FROM subjects WHERE id = ? AND user_id = ?");
        $stmt->execute([$subject_id, $user_id]);
        if (!$stmt->fetch()) {
            echo json_encode([]);
            exit;
        }
        
        $stmt = $pdo->prepare("SELECT id, unit_number, unit_name FROM units WHERE subject_id = ? ORDER BY unit_number ASC");
        $stmt->execute([$subject_id]);
        echo json_encode($stmt->fetchAll());
        
    } elseif ($type === 'topics' && isset($_GET['unit_id'])) {
        $unit_id = (int)$_GET['unit_id'];
        
        // Verify unit ownership through subject
        $stmt = $pdo->prepare("
            SELECT u.id FROM units u
            INNER JOIN subjects s ON u.subject_id = s.id
            WHERE u.id = ? AND s.user_id = ?
        ");
        $stmt->execute([$unit_id, $user_id]);
        if (!$stmt->fetch()) {
            echo json_encode([]);
            exit;
        }
        
        $stmt = $pdo->prepare("SELECT id, topic_name FROM topics WHERE unit_id = ? ORDER BY created_at ASC");
        $stmt->execute([$unit_id]);
        echo json_encode($stmt->fetchAll());
        
    } else {
        echo json_encode([]);
    }
} catch (Exception $e) {
    error_log("Get syllabus data error: " . $e->getMessage());
    echo json_encode(['error' => 'Failed to load data']);
}
?>
