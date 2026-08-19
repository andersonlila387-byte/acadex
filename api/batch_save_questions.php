<?php
session_start();
require_once '../db.php';

header('Content-Type: application/json');

if (!isset($_SESSION['instructor_id'])) {
    echo json_encode(['success' => false, 'error' => 'Unauthorized']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $examId = $_POST['examId'] ?? null;
    $questionsJson = $_POST['questions'] ?? '';

    if (!$examId || !$questionsJson) {
        echo json_encode(['success' => false, 'error' => 'Missing exam ID or questions data']);
        exit;
    }

    $questions = json_decode($questionsJson, true);
    if (!is_array($questions) || empty($questions)) {
        echo json_encode(['success' => false, 'error' => 'Invalid questions payload']);
        exit;
    }

    try {
        // Verify instructor owns exam
        $stmt = $pdo->prepare("SELECT id FROM exam WHERE id = ? AND instructorId = ?");
        $stmt->execute([$examId, $_SESSION['instructor_id']]);
        if (!$stmt->fetch()) {
            echo json_encode(['success' => false, 'error' => 'Exam not found or unauthorized']);
            exit;
        }

        $pdo->beginTransaction();

        $insertStmt = $pdo->prepare("
            INSERT INTO question (examId, type, text, marks, options, correctAnswer) 
            VALUES (?, ?, ?, ?, ?, ?)
        ");

        $insertedCount = 0;
        foreach ($questions as $q) {
            $text = trim($q['text'] ?? '');
            if (!$text) continue;

            $type = ($q['type'] === 'Theory') ? 'Theory' : 'Objective';
            $marks = max(1, (int)($q['marks'] ?? 1));
            
            if ($type === 'Objective') {
                $opts = is_array($q['options']) ? $q['options'] : [];
                $optionsJson = json_encode(array_values($opts));
                $correct = trim($q['correctAnswer'] ?? '');
                if (!$correct && count($opts) > 0) $correct = $opts[0];
            } else {
                $optionsJson = null;
                $correct = trim($q['correctAnswer'] ?? '');
            }

            $insertStmt->execute([$examId, $type, $text, $marks, $optionsJson, $correct]);
            $insertedCount++;
        }

        $pdo->commit();

        echo json_encode([
            'success' => true, 
            'count' => $insertedCount
        ]);
    } catch (Exception $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        echo json_encode(['success' => false, 'error' => $e->getMessage()]);
    }
} else {
    echo json_encode(['success' => false, 'error' => 'Invalid request method']);
}
