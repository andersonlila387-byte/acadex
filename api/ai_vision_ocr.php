<?php
session_start();
require_once '../db.php';

header('Content-Type: application/json');

if (!isset($_SESSION['instructor_id'])) {
    echo json_encode(['success' => false, 'error' => 'Unauthorized']);
    exit;
}

$instructorId = $_SESSION['instructor_id'];

// Get stored API key if not passed directly in POST
$apiKey = trim($_POST['geminiApiKey'] ?? '');
$hfToken = trim($_POST['hfApiKey'] ?? '');

if (!$apiKey) {
    // Check DB
    $stmt = $pdo->prepare("SELECT geminiApiKey FROM instructor WHERE id = ?");
    $stmt->execute([$instructorId]);
    $apiKey = $stmt->fetchColumn() ?: '';
}

// Check environment variables as fallback
if (!$apiKey) {
    $apiKey = getenv('GEMINI_API_KEY') ?: '';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!isset($_FILES['image']) || $_FILES['image']['error'] !== UPLOAD_ERR_OK) {
        echo json_encode(['success' => false, 'error' => 'Please upload a clear image of the handwritten or printed question paper.']);
        exit;
    }

    $fileTmp = $_FILES['image']['tmp_name'];
    $mimeType = mime_content_type($fileTmp) ?: 'image/jpeg';
    $imageData = base64_encode(file_get_contents($fileTmp));

    // If user provided a new key and wants to save it
    if (!empty($_POST['saveKey']) && !empty($_POST['geminiApiKey'])) {
        $stmt = $pdo->prepare("UPDATE instructor SET geminiApiKey = ? WHERE id = ?");
        $stmt->execute([trim($_POST['geminiApiKey']), $instructorId]);
    }

    if (!$apiKey && !$hfToken) {
        echo json_encode([
            'success' => false, 
            'error' => 'Please provide a free Google Gemini API key to enable handwriting & photo scanning. You can get a free key from Google AI Studio (aistudio.google.com).'
        ]);
        exit;
    }

    $systemPrompt = "You are an expert academic test and exam digitization AI. Analyze this image of a handwritten or printed exam question paper.
Transcribe and extract every question clearly and accurately.

For each question:
1. Determine if it is 'Objective' (Multiple choice) or 'Theory' (Essay / descriptive / short answer).
2. If Objective: Extract all options (A, B, C, D, etc.) as an array of strings in 'options', and set 'correctAnswer' to the correct option text or letter indicated in the paper (or first option if not marked).
3. If Theory: Set 'options' to an empty array [], and extract any marking rubric or model answer into 'correctAnswer' (or leave empty if not specified).
4. Extract points/marks for each question into 'marks' (integer, default 1 for objective, default 5 for theory).

Output ONLY a JSON array adhering to this schema with NO markdown codeblock delimiters:
[
  {
    \"type\": \"Objective\" | \"Theory\",
    \"text\": \"Question text here\",
    \"marks\": 1,
    \"options\": [\"Option A text\", \"Option B text\", \"Option C text\", \"Option D text\"],
    \"correctAnswer\": \"Option B text\"
  }
]";

    $resultQuestions = null;
    $errorMessage = '';

    // 1. Try Gemini 2.5 Flash / 1.5 Flash Vision
    if ($apiKey) {
        $geminiModels = ['gemini-2.5-flash', 'gemini-1.5-flash'];
        
        foreach ($geminiModels as $model) {
            $url = "https://generativelanguage.googleapis.com/v1beta/models/{$model}:generateContent?key=" . urlencode($apiKey);

            $payload = [
                'contents' => [
                    [
                        'parts' => [
                            ['text' => $systemPrompt],
                            [
                                'inline_data' => [
                                    'mime_type' => $mimeType,
                                    'data' => $imageData
                                ]
                            ]
                        ]
                    ]
                ],
                'generationConfig' => [
                    'response_mime_type' => 'application/json',
                    'temperature' => 0.1
                ]
            ];

            $ch = curl_init($url);
            curl_setopt_array($ch, [
                CURLOPT_POST => true,
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_HTTPHEADER => ['Content-Type: application/json'],
                CURLOPT_POSTFIELDS => json_encode($payload),
                CURLOPT_TIMEOUT => 45,
                CURLOPT_SSL_VERIFYPEER => false
            ]);

            $response = curl_exec($ch);
            $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            $curlErr = curl_error($ch);
            curl_close($ch);

            if ($httpCode === 200 && $response) {
                $resData = json_decode($response, true);
                $rawContent = $resData['candidates'][0]['content']['parts'][0]['text'] ?? '';
                
                // Clean potential markdown wrapper
                $rawContent = trim(preg_replace('/^```(?:json)?|```$/m', '', $rawContent));
                $parsed = json_decode($rawContent, true);

                if (is_array($parsed) && !empty($parsed)) {
                    $resultQuestions = $parsed;
                    break;
                }
            } else {
                $errData = json_decode($response, true);
                $errorMessage = $errData['error']['message'] ?? $curlErr ?: "Gemini HTTP $httpCode";
            }
        }
    }

    // 2. Fallback to Hugging Face Vision if Gemini failed or HF key provided
    if (!$resultQuestions && $hfToken) {
        $hfModel = "Qwen/Qwen2-VL-7B-Instruct";
        $hfUrl = "https://api-inference.huggingface.co/models/{$hfModel}/v1/chat/completions";

        $hfPayload = [
            'model' => $hfModel,
            'messages' => [
                [
                    'role' => 'user',
                    'content' => [
                        ['type' => 'text', 'text' => $systemPrompt . "\nReturn raw JSON only."],
                        ['type' => 'image_url', 'image_url' => ['url' => "data:{$mimeType};base64,{$imageData}"]]
                    ]
                ]
            ],
            'max_tokens' => 2000,
            'temperature' => 0.1
        ];

        $ch = curl_init($hfUrl);
        curl_setopt_array($ch, [
            CURLOPT_POST => true,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HTTPHEADER => [
                'Content-Type: application/json',
                "Authorization: Bearer {$hfToken}"
            ],
            CURLOPT_POSTFIELDS => json_encode($hfPayload),
            CURLOPT_TIMEOUT => 45,
            CURLOPT_SSL_VERIFYPEER => false
        ]);

        $hfRes = curl_exec($ch);
        $hfCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($hfCode === 200 && $hfRes) {
            $hfData = json_decode($hfRes, true);
            $content = $hfData['choices'][0]['message']['content'] ?? '';
            $content = trim(preg_replace('/^```(?:json)?|```$/m', '', $content));
            $parsed = json_decode($content, true);
            if (is_array($parsed) && !empty($parsed)) {
                $resultQuestions = $parsed;
            }
        }
    }

    if ($resultQuestions) {
        // Validate and sanitize structure
        $cleanList = [];
        foreach ($resultQuestions as $q) {
            $text = trim($q['text'] ?? '');
            if (!$text) continue;

            $type = ($q['type'] === 'Theory') ? 'Theory' : 'Objective';
            $marks = max(1, (int)($q['marks'] ?? ($type === 'Theory' ? 5 : 1)));
            $opts = [];
            $correct = trim($q['correctAnswer'] ?? '');

            if ($type === 'Objective') {
                if (isset($q['options']) && is_array($q['options'])) {
                    $opts = array_values(array_filter($q['options'], function($v) {
                        return trim($v) !== '';
                    }));
                }
                if (count($opts) < 2) {
                    $type = 'Theory';
                    $opts = [];
                } else if (!$correct && count($opts) > 0) {
                    $correct = $opts[0];
                }
            }

            $cleanList[] = [
                'type' => $type,
                'text' => $text,
                'marks' => $marks,
                'options' => $opts,
                'correctAnswer' => $correct
            ];
        }

        echo json_encode([
            'success' => true,
            'count' => count($cleanList),
            'questions' => $cleanList,
            'source' => 'Vision AI (Gemini 2.5 Flash)'
        ]);
    } else {
        echo json_encode([
            'success' => false,
            'error' => "AI Vision extraction failed: " . ($errorMessage ?: "Could not detect valid questions from the image. Please ensure the handwriting is clear and well-lit.")
        ]);
    }
} else {
    echo json_encode(['success' => false, 'error' => 'Invalid request method']);
}
