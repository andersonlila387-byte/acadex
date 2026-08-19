<?php
session_start();
require_once '../db.php';

header('Content-Type: application/json');

if (!isset($_SESSION['instructor_id'])) {
    echo json_encode(['error' => 'Unauthorized']);
    exit;
}

$examId = $_GET['examId'] ?? null;
$currentCount = (int)($_GET['currentCount'] ?? 0);

if (!$examId) {
    echo json_encode(['error' => 'No exam ID']);
    exit;
}

// Count results
$stmt = $pdo->prepare("SELECT COUNT(*) FROM result WHERE examId = ?");
$stmt->execute([$examId]);
$newCount = (int)$stmt->fetchColumn();

echo json_encode([
    'newResults' => $newCount > $currentCount,
    'total' => $newCount,
    'difference' => $newCount - $currentCount
]);
