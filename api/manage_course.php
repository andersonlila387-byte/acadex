<?php
session_start();
header('Content-Type: application/json');
require_once '../db.php';

if (!isset($_SESSION['instructor_id']) || $_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(401);
    echo json_encode(['error' => 'Unauthorized']);
    exit;
}

$instructorId = $_SESSION['instructor_id'];
$action = $_POST['action'] ?? '';

try {
    if ($action === 'create') {
        $code = trim($_POST['code'] ?? '');
        $name = trim($_POST['name'] ?? '');
        $description = trim($_POST['description'] ?? '');
        
        if (!$code || !$name) throw new Exception("Course Code and Name are required.");
        
        $publicId = substr(str_shuffle("0123456789abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ"), 0, 7);
        $stmt = $pdo->prepare("INSERT INTO Course (publicId, code, name, description, instructorId, updatedAt) VALUES (?, ?, ?, ?, ?, NOW())");
        $stmt->execute([$publicId, $code, $name, $description, $instructorId]);
        echo json_encode(['success' => true, 'publicId' => $publicId]);
        
    } elseif ($action === 'edit') {
        $id = $_POST['id'] ?? null;
        $code = trim($_POST['code'] ?? '');
        $name = trim($_POST['name'] ?? '');
        $description = trim($_POST['description'] ?? '');
        
        if (!$id || !$code || !$name) throw new Exception("Invalid data provided.");
        
        $stmt = $pdo->prepare("UPDATE Course SET code = ?, name = ?, description = ?, updatedAt = NOW() WHERE publicId = ? AND instructorId = ?");
        $stmt->execute([$code, $name, $description, $id, $instructorId]);
        echo json_encode(['success' => true]);
        
    } elseif ($action === 'delete') {
        $id = $_POST['id'] ?? null;
        if (!$id) throw new Exception("Invalid course ID.");
        
        $pdo->beginTransaction();
        
        $stmt = $pdo->prepare("SELECT id FROM Course WHERE publicId = ? AND instructorId = ?");
        $stmt->execute([$id, $instructorId]);
        $courseInternalId = $stmt->fetchColumn();
        
        if ($courseInternalId) {
            $stmtExams = $pdo->prepare("SELECT id FROM Exam WHERE courseId = ?");
            $stmtExams->execute([$courseInternalId]);
            $exams = $stmtExams->fetchAll(PDO::FETCH_COLUMN);
            
            if (!empty($exams)) {
                $in = str_repeat('?,', count($exams) - 1) . '?';
                $pdo->prepare("DELETE FROM Result WHERE examId IN ($in)")->execute($exams);
                $pdo->prepare("DELETE FROM Exam WHERE courseId = ?")->execute([$courseInternalId]);
            }
            
            $pdo->prepare("DELETE FROM Course WHERE id = ?")->execute([$courseInternalId]);
            $pdo->commit();
            echo json_encode(['success' => true]);
        } else {
            throw new Exception("Course not found or unauthorized.");
        }
        
    } else {
        throw new Exception("Invalid action.");
    }
} catch (Exception $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    echo json_encode(['error' => $e->getMessage()]);
}
?>
