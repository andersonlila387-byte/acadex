<?php
session_start();
require_once '../db.php';

header('Content-Type: application/json');

if (!isset($_SESSION['instructor_id'])) {
    echo json_encode(['success' => false, 'error' => 'Unauthorized']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = $_POST['id'] ?? null;
    $status = $_POST['status'] ?? null;
    
    if (!$id || !$status) {
        echo json_encode(['success' => false, 'error' => 'Missing parameters']);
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
        
        if ($status === 'Live') {
            $lat = $_POST['latitude'] ?? null;
            $lng = $_POST['longitude'] ?? null;
            
            $stmt = $pdo->prepare("
                UPDATE exam 
                SET status = 'Live', startTime = NOW(), allowedLatitude = ?, allowedLongitude = ?, updatedAt = NOW()
                WHERE id = ?
            ");
            $stmt->execute([$lat, $lng, $examInternalId]);
        } elseif ($status === 'Completed') {
            $stmt = $pdo->prepare("
                UPDATE exam 
                SET status = 'Completed', endTime = NOW(), updatedAt = NOW()
                WHERE id = ?
            ");
            $stmt->execute([$examInternalId]);
        }
        
        echo json_encode(['success' => true]);
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'error' => $e->getMessage()]);
    }
} else {
    echo json_encode(['success' => false, 'error' => 'Invalid request method']);
}
