<?php
session_start();
require_once '../db.php';

header('Content-Type: application/json');

if (!isset($_SESSION['instructor_id'])) {
    echo json_encode(['error' => 'Unauthorized']);
    exit;
}

$resultId = $_GET['resultId'] ?? null;
if (!$resultId) {
    echo json_encode(['error' => 'No result ID provided']);
    exit;
}

// Fetch the result and join with student table
$stmt = $pdo->prepare("
    SELECT r.*, s.fullName, s.matricNo, s.email, e.title as examTitle
    FROM result r
    JOIN student s ON r.studentId = s.id
    JOIN exam e ON r.examId = e.id
    WHERE r.id = ?
");
$stmt->execute([$resultId]);
$result = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$result) {
    echo json_encode(['error' => 'Result not found']);
    exit;
}

// Ensure the exam belongs to this instructor
$stmtCheck = $pdo->prepare("SELECT id FROM exam WHERE id = ? AND instructorId = ?");
$stmtCheck->execute([$result['examId'], $_SESSION['instructor_id']]);
if (!$stmtCheck->fetch()) {
    echo json_encode(['error' => 'Unauthorized access to this exam']);
    exit;
}

$answers = json_decode($result['answers'], true) ?: [];

// Fetch all questions for this exam to map the text/options to the answers
$stmtQ = $pdo->prepare("SELECT id, type, text, options, correctAnswer, marks FROM question WHERE examId = ?");
$stmtQ->execute([$result['examId']]);
$questions = $stmtQ->fetchAll(PDO::FETCH_ASSOC);

$mappedAnswers = [];
foreach ($questions as $q) {
    $qId = $q['id'];
    $ansKey = "q_{$qId}";
    $studentAns = $answers[$ansKey] ?? null;
    
    $mappedAnswers[] = [
        'question' => $q,
        'studentAnswer' => $studentAns
    ];
}

echo json_encode([
    'success' => true,
    'student' => [
        'name' => $result['fullName'],
        'matric' => $result['matricNo'],
        'email' => $result['email']
    ],
    'result' => [
        'score' => $result['score'],
        'status' => $result['status'],
        'tabSwitches' => $result['tabSwitchCount'],
        'createdAt' => $result['createdAt']
    ],
    'answers' => $mappedAnswers
]);
