<?php
session_start();
require_once '../db.php';

header('Content-Type: application/json');

if (!isset($_SESSION['instructor_id'])) {
    echo json_encode(['success' => false, 'error' => 'Unauthorized']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    $title = $_POST['title'] ?? '';
    $courseId = $_POST['courseId'] ?? '';
    $duration = $_POST['duration'] ?? 60;
    $passMark = $_POST['passMark'] ?? 50;
    $randomizeQuestions = isset($_POST['randomizeQuestions']) ? 1 : 0;
    $randomizeOptions = isset($_POST['randomizeOptions']) ? 1 : 0;
    $negativeMarking = isset($_POST['negativeMarking']) ? 1 : 0;
    $isLocationRestricted = isset($_POST['isLocationRestricted']) ? 1 : 0;
    $allowedRadius = isset($_POST['allowedRadius']) ? (int)$_POST['allowedRadius'] : 50;

    if (!$title || !$courseId || !$duration) {
        echo json_encode(['success' => false, 'error' => 'Missing required fields']);
        exit;
    }

    if ($action === 'create') {
        try {
            // Generate public ID
            $publicId = substr(str_shuffle("0123456789abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ"), 0, 7);
            
            $stmt = $pdo->prepare("
                INSERT INTO exam (publicId, courseId, instructorId, title, duration, passMark, randomizeQuestions, randomizeOptions, negativeMarking, isLocationRestricted, allowedRadius, status, updatedAt)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'Draft', NOW())
            ");
            $stmt->execute([
                $publicId, $courseId, $_SESSION['instructor_id'], $title, $duration, $passMark, 
                $randomizeQuestions, $randomizeOptions, $negativeMarking, $isLocationRestricted, $allowedRadius
            ]);
            
            echo json_encode(['success' => true, 'id' => $publicId]); // Return publicId
        } catch (Exception $e) {
            echo json_encode(['success' => false, 'error' => $e->getMessage()]);
        }
    } elseif ($action === 'update') {
        $id = $_POST['id'] ?? '';
        if (!$id) {
            echo json_encode(['success' => false, 'error' => 'Missing exam ID']);
            exit;
        }
        
        try {
            $stmt = $pdo->prepare("SELECT id FROM exam WHERE publicId = ? AND instructorId = ?");
            $stmt->execute([$id, $_SESSION['instructor_id']]);
            $examInternalId = $stmt->fetchColumn();
            if (!$examInternalId) {
                echo json_encode(['success' => false, 'error' => 'Exam not found or unauthorized']);
                exit;
            }

            $stmt = $pdo->prepare("
                UPDATE exam SET 
                    courseId = ?, title = ?, duration = ?, passMark = ?, 
                    randomizeQuestions = ?, randomizeOptions = ?, negativeMarking = ?, 
                    isLocationRestricted = ?, allowedRadius = ?, updatedAt = NOW()
                WHERE id = ?
            ");
            $stmt->execute([
                $courseId, $title, $duration, $passMark, 
                $randomizeQuestions, $randomizeOptions, $negativeMarking, 
                $isLocationRestricted, $allowedRadius, $examInternalId
            ]);
            echo json_encode(['success' => true]);
        } catch (Exception $e) {
            echo json_encode(['success' => false, 'error' => $e->getMessage()]);
        }
    } else {
        echo json_encode(['success' => false, 'error' => 'Invalid action']);
    }
} else {
    echo json_encode(['success' => false, 'error' => 'Invalid request method']);
}
