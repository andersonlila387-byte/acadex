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
    
    if ($action === 'delete_result') {
        $id = $_POST['id'] ?? null;
        if (!$id) {
            echo json_encode(['success' => false, 'error' => 'Missing ID']);
            exit;
        }

        try {
            // Verify instructor owns the exam for this result
            $stmt = $pdo->prepare("
                SELECT r.id 
                FROM result r 
                JOIN exam e ON r.examId = e.id 
                WHERE r.id = ? AND e.instructorId = ?
            ");
            $stmt->execute([$id, $_SESSION['instructor_id']]);
            if (!$stmt->fetch()) {
                echo json_encode(['success' => false, 'error' => 'Result not found or unauthorized']);
                exit;
            }

            $pdo->prepare("DELETE FROM result WHERE id = ?")->execute([$id]);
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
