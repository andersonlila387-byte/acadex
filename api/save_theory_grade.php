<?php
session_start();
require_once '../db.php';

header('Content-Type: application/json');

if (!isset($_SESSION['instructor_id'])) {
    echo json_encode(['success' => false, 'error' => 'Unauthorized']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'error' => 'Invalid request']);
    exit;
}

$resultId   = (int)($_POST['resultId'] ?? 0);
$questionId = (int)($_POST['questionId'] ?? 0);
$score      = (float)($_POST['score'] ?? 0);
$feedback   = trim($_POST['feedback'] ?? '');
$source     = ($_POST['source'] === 'manual') ? 'manual' : 'ai';

if (!$resultId || !$questionId) {
    echo json_encode(['success' => false, 'error' => 'Missing resultId or questionId']);
    exit;
}

// Verify the result belongs to an exam owned by this instructor
$stmt = $pdo->prepare("
    SELECT r.id, r.answers, r.examId
    FROM result r
    JOIN exam e ON r.examId = e.id
    WHERE r.id = ? AND e.instructorId = ?
");
$stmt->execute([$resultId, $_SESSION['instructor_id']]);
$result = $stmt->fetch();

if (!$result) {
    echo json_encode(['success' => false, 'error' => 'Result not found or access denied.']);
    exit;
}

// Parse existing answers JSON
$answers = json_decode($result['answers'] ?? '{}', true) ?: [];

// Update the grade for this question key
$key = "q_{$questionId}";
if (!isset($answers[$key])) {
    $answers[$key] = [];
}

$answers[$key]['finalScore']  = $score;
$answers[$key]['aiFeedback']  = $feedback;
$answers[$key]['gradeSource'] = $source;
$answers[$key]['gradedAt']    = date('Y-m-d H:i:s');

// Save back
$stmt = $pdo->prepare("UPDATE result SET answers = ? WHERE id = ?");
$stmt->execute([json_encode($answers), $resultId]);

echo json_encode([
    'success'    => true,
    'resultId'   => $resultId,
    'questionId' => $questionId,
    'finalScore' => $score,
    'source'     => $source
]);
