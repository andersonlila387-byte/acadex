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
    
    if ($action === 'delete_exam') {
        $id = $_POST['id'] ?? null;
        if ($id) {
            try {
                $stmt = $pdo->prepare("SELECT id FROM exam WHERE publicId = ? AND instructorId = ?");
                $stmt->execute([$id, $_SESSION['instructor_id']]);
                $examInternalId = $stmt->fetchColumn();
                if (!$examInternalId) {
                    echo json_encode(['success' => false, 'error' => 'Exam not found or unauthorized']);
                    exit;
                }
                
                $pdo->prepare("DELETE FROM result WHERE examId = ?")->execute([$examInternalId]);
                $pdo->prepare("DELETE FROM question WHERE examId = ?")->execute([$examInternalId]);
                $pdo->prepare("DELETE FROM exam WHERE id = ?")->execute([$examInternalId]);
                
                echo json_encode(['success' => true]);
            } catch (Exception $e) {
                echo json_encode(['success' => false, 'error' => $e->getMessage()]);
            }
        } else {
            echo json_encode(['success' => false, 'error' => 'Missing ID']);
        }
    }
} else {
    echo json_encode(['success' => false, 'error' => 'Invalid request method']);
}
