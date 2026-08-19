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

$key = trim($_POST['geminiApiKey'] ?? '');
if (!$key) {
    echo json_encode(['success' => false, 'error' => 'API key cannot be empty']);
    exit;
}

$stmt = $pdo->prepare("UPDATE instructor SET geminiApiKey = ? WHERE id = ?");
$stmt->execute([$key, $_SESSION['instructor_id']]);

echo json_encode(['success' => true]);
