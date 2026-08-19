<?php
session_start();
header('Content-Type: application/json');
require_once '../db.php';

if (!isset($_SESSION['instructor_id']) || $_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(401);
    echo json_encode(['error' => 'Unauthorized or invalid request']);
    exit;
}

$instructorId = $_SESSION['instructor_id'];

// Receive POST data
$courseId = $_POST['courseId'] ?? null;
$mappingStr = $_POST['mapping'] ?? '{}';
$csvDataStr = $_POST['csvData'] ?? '[]';

if (!$courseId) {
    echo json_encode(['error' => 'No course specified']);
    exit;
}

$mapping = json_decode($mappingStr, true);
$csvData = json_decode($csvDataStr, true);

if (!is_array($csvData) || empty($csvData)) {
    echo json_encode(['error' => 'CSV data is empty']);
    exit;
}

// Check if course belongs to instructor
$stmt = $pdo->prepare("SELECT id FROM Course WHERE id = ? AND instructorId = ?");
$stmt->execute([$courseId, $instructorId]);
if (!$stmt->fetch()) {
    echo json_encode(['error' => 'Invalid course access']);
    exit;
}

try {
    $pdo->beginTransaction();

    // Find or create dummy Exams for Test/Exam imports if they map them
    $testExamId = null;
    $examExamId = null;

    if (isset($mapping['testScore'])) {
        $stmt = $pdo->prepare("SELECT id FROM Exam WHERE courseId = ? AND title = 'Offline Test (Imported)'");
        $stmt->execute([$courseId]);
        $testExamId = $stmt->fetchColumn();
        if (!$testExamId) {
            $pdo->prepare("INSERT INTO Exam (title, duration, type, status, courseId, instructorId) VALUES ('Offline Test (Imported)', 0, 'Theory', 'Completed', ?, ?)")->execute([$courseId, $instructorId]);
            $testExamId = $pdo->lastInsertId();
        }
    }

    if (isset($mapping['examScore'])) {
        $stmt = $pdo->prepare("SELECT id FROM Exam WHERE courseId = ? AND title = 'Offline Exam (Imported)'");
        $stmt->execute([$courseId]);
        $examExamId = $stmt->fetchColumn();
        if (!$examExamId) {
            $pdo->prepare("INSERT INTO Exam (title, duration, type, status, courseId, instructorId) VALUES ('Offline Exam (Imported)', 0, 'Theory', 'Completed', ?, ?)")->execute([$courseId, $instructorId]);
            $examExamId = $pdo->lastInsertId();
        }
    }

    $updatedCount = 0;
    
    foreach ($csvData as $row) {
        if (!is_string($row)) continue;
        $cols = explode(',', $row);
        
        $matricNo = isset($mapping['matricNo']) && isset($cols[$mapping['matricNo']]) ? trim(trim($cols[$mapping['matricNo']]), '"') : null;
        $name = isset($mapping['name']) && isset($cols[$mapping['name']]) ? trim(trim($cols[$mapping['name']]), '"') : 'Unknown Student';
        
        if (empty($matricNo) && $name === 'Unknown Student') continue;

        // 1. Find or create student
        $studentId = null;
        if (!empty($matricNo)) {
            $stmt = $pdo->prepare("SELECT id FROM Student WHERE matricNo = ?");
            $stmt->execute([$matricNo]);
            $studentId = $stmt->fetchColumn();
        }
        
        if (!$studentId && !empty($name) && empty($matricNo)) {
            // Fallback to name match (risky, but user requested fallback)
            $stmt = $pdo->prepare("SELECT id FROM Student WHERE fullName = ? LIMIT 1");
            $stmt->execute([$name]);
            $studentId = $stmt->fetchColumn();
        }

        if (!$studentId) {
            // Create student
            $stmt = $pdo->prepare("INSERT INTO Student (fullName, matricNo, institution, passwordHash) VALUES (?, ?, 'Imported', '')");
            $stmt->execute([$name, $matricNo]);
            $studentId = $pdo->lastInsertId();
        } else {
            // Update name if we have one and they didn't
            if (!empty($name) && $name !== 'Unknown Student') {
                $pdo->prepare("UPDATE Student SET fullName = ? WHERE id = ?")->execute([$name, $studentId]);
            }
        }

        // 2. Inject Test Score
        if ($testExamId && isset($mapping['testScore']) && isset($cols[$mapping['testScore']])) {
            $score = (float)trim(trim($cols[$mapping['testScore']]), '"');
            if ($score >= 0) {
                // Upsert result
                $stmt = $pdo->prepare("SELECT id FROM Result WHERE studentId = ? AND examId = ?");
                $stmt->execute([$studentId, $testExamId]);
                $resId = $stmt->fetchColumn();
                
                if ($resId) {
                    $pdo->prepare("UPDATE Result SET score = ? WHERE id = ?")->execute([$score, $resId]);
                } else {
                    $pdo->prepare("INSERT INTO Result (score, status, studentId, examId) VALUES (?, 'Graded', ?, ?)")->execute([$score, $studentId, $testExamId]);
                }
            }
        }

        // 3. Inject Exam Score
        if ($examExamId && isset($mapping['examScore']) && isset($cols[$mapping['examScore']])) {
            $score = (float)trim(trim($cols[$mapping['examScore']]), '"');
            if ($score >= 0) {
                $stmt = $pdo->prepare("SELECT id FROM Result WHERE studentId = ? AND examId = ?");
                $stmt->execute([$studentId, $examExamId]);
                $resId = $stmt->fetchColumn();
                
                if ($resId) {
                    $pdo->prepare("UPDATE Result SET score = ? WHERE id = ?")->execute([$score, $resId]);
                } else {
                    $pdo->prepare("INSERT INTO Result (score, status, studentId, examId) VALUES (?, 'Graded', ?, ?)")->execute([$score, $studentId, $examExamId]);
                }
            }
        }
        
        $updatedCount++;
    }

    $pdo->commit();
    echo json_encode(['success' => true, 'updated' => $updatedCount]);

} catch (Exception $e) {
    $pdo->rollBack();
    http_response_code(500);
    echo json_encode(['error' => 'Database error: ' . $e->getMessage()]);
}
?>
