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

$instructorId = $_SESSION['instructor_id'];

// Input
$questionText  = trim($_POST['questionText'] ?? '');
$rubric        = trim($_POST['rubric'] ?? '');
$studentAnswer = trim($_POST['studentAnswer'] ?? '');
$maxMarks      = (int)($_POST['maxMarks'] ?? 10);
$resultId      = (int)($_POST['resultId'] ?? 0);
$questionId    = (int)($_POST['questionId'] ?? 0);

if (!$questionText || !$studentAnswer || !$maxMarks) {
    echo json_encode(['success' => false, 'error' => 'Missing required fields.']);
    exit;
}

// Get saved Gemini API key
$stmt = $pdo->prepare("SELECT geminiApiKey FROM instructor WHERE id = ?");
$stmt->execute([$instructorId]);
$apiKey = trim($stmt->fetchColumn() ?: '');

// Allow key in POST too (e.g. if instructor enters it inline)
if (!$apiKey && !empty($_POST['geminiApiKey'])) {
    $apiKey = trim($_POST['geminiApiKey']);
}

if (!$apiKey) {
    echo json_encode([
        'success' => false,
        'error'   => 'No Gemini API key found. Please add your API key in Account Settings or the Exam Builder Vision OCR tab.',
        'needsKey' => true
    ]);
    exit;
}

// Build the grading prompt
$rubricSection = $rubric ? "\n\nModel Answer / Rubric:\n{$rubric}" : "\n\n(No model answer provided — grade on academic merit.)";

$gradingPrompt = "You are a strict but fair academic examiner grading a student's theory/essay answer.

Question:
{$questionText}{$rubricSection}

Student's Answer:
{$studentAnswer}

Maximum Marks Available: {$maxMarks}

Instructions:
1. Award a score between 0 and {$maxMarks} (integers only, no decimals).
2. Write ONE concise sentence of feedback (max 25 words) that explains the score.
3. Be fair: award full marks for complete, correct answers. Deduct proportionally for missing points, incorrect facts, or vague explanations.
4. Respond ONLY with valid JSON in exactly this format (no markdown, no extra text):
{\"score\": <integer>, \"feedback\": \"<feedback sentence>\"}";

// Call Gemini
$url = "https://generativelanguage.googleapis.com/v1beta/models/gemini-2.5-flash:generateContent?key=" . urlencode($apiKey);

$payload = [
    'contents' => [
        ['parts' => [['text' => $gradingPrompt]]]
    ],
    'generationConfig' => [
        'response_mime_type' => 'application/json',
        'temperature'        => 0.2,
        'maxOutputTokens'    => 200
    ]
];

$ch = curl_init($url);
curl_setopt_array($ch, [
    CURLOPT_POST          => true,
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_HTTPHEADER    => ['Content-Type: application/json'],
    CURLOPT_POSTFIELDS    => json_encode($payload),
    CURLOPT_TIMEOUT       => 30,
    CURLOPT_SSL_VERIFYPEER => false
]);

$response = curl_exec($ch);
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
$curlErr  = curl_error($ch);
curl_close($ch);

if ($httpCode !== 200 || !$response) {
    // Try fallback model gemini-1.5-flash
    $urlFallback = "https://generativelanguage.googleapis.com/v1beta/models/gemini-1.5-flash:generateContent?key=" . urlencode($apiKey);
    $ch2 = curl_init($urlFallback);
    curl_setopt_array($ch2, [
        CURLOPT_POST          => true,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HTTPHEADER    => ['Content-Type: application/json'],
        CURLOPT_POSTFIELDS    => json_encode($payload),
        CURLOPT_TIMEOUT       => 30,
        CURLOPT_SSL_VERIFYPEER => false
    ]);
    $response = curl_exec($ch2);
    $httpCode = curl_getinfo($ch2, CURLINFO_HTTP_CODE);
    curl_close($ch2);

    if ($httpCode !== 200 || !$response) {
        $errData = json_decode($response, true);
        $errMsg  = $errData['error']['message'] ?? $curlErr ?: "Gemini API error (HTTP {$httpCode})";
        echo json_encode(['success' => false, 'error' => "AI grading failed: {$errMsg}"]);
        exit;
    }
}

$resData    = json_decode($response, true);
$rawContent = $resData['candidates'][0]['content']['parts'][0]['text'] ?? '';

// Strip potential markdown
$rawContent = trim(preg_replace('/^```(?:json)?|```$/m', '', $rawContent));
$gradeData  = json_decode($rawContent, true);

if (!is_array($gradeData) || !isset($gradeData['score']) || !isset($gradeData['feedback'])) {
    echo json_encode(['success' => false, 'error' => 'AI returned an unexpected format. Please try again.']);
    exit;
}

$score    = max(0, min($maxMarks, (int)$gradeData['score']));
$feedback = substr(trim($gradeData['feedback']), 0, 500);

echo json_encode([
    'success'   => true,
    'score'     => $score,
    'maxMarks'  => $maxMarks,
    'feedback'  => $feedback,
    'resultId'  => $resultId,
    'questionId' => $questionId
]);
