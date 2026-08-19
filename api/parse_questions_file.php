<?php
session_start();
header('Content-Type: application/json');

if (!isset($_SESSION['instructor_id'])) {
    echo json_encode(['success' => false, 'error' => 'Unauthorized']);
    exit;
}

function extractTextFromDocx($filePath) {
    $zip = new ZipArchive();
    if ($zip->open($filePath) === true) {
        if (($index = $zip->locateName('word/document.xml')) !== false) {
            $data = $zip->getFromIndex($index);
            $zip->close();
            $data = str_replace(['</w:p>', '</w:tr>'], "\n", $data);
            $data = str_replace('<w:tab/>', "\t", $data);
            return strip_tags($data);
        }
        $zip->close();
    }
    return '';
}

function extractTextFromPdf($filePath) {
    $content = file_get_contents($filePath);
    if (!$content) return '';

    $text = '';
    if (preg_match_all('/stream[\r\n]+(.*?)[\r\n]+endstream/is', $content, $matches)) {
        foreach ($matches[1] as $stream) {
            $uncompressed = @gzuncompress($stream);
            $data = $uncompressed !== false ? $uncompressed : $stream;
            
            if (preg_match_all('/\((.*?)\)\s*Tj/is', $data, $tjMatches)) {
                $text .= implode(' ', $tjMatches[1]) . "\n";
            } elseif (preg_match_all('/\[(.*?)\]\s*TJ/is', $data, $arrayMatches)) {
                foreach ($arrayMatches[1] as $arr) {
                    if (preg_match_all('/\((.*?)\)/is', $arr, $inner)) {
                        $text .= implode('', $inner[1]);
                    }
                }
                $text .= "\n";
            }
        }
    }
    
    if (empty(trim($text))) {
        if (preg_match_all('/\((.*?)\)/s', $content, $matches)) {
            $filtered = array_filter($matches[1], function($t) {
                return strlen(trim($t)) > 2 && preg_match('/[a-zA-Z]/', $t);
            });
            $text = implode("\n", $filtered);
        }
    }
    return $text;
}

function parseQuestionsText($rawText) {
    $lines = preg_split('/\r\n|\r|\n/', $rawText);
    $questions = [];
    $currentQ = null;

    foreach ($lines as $line) {
        $trimmed = trim($line);
        if ($trimmed === '') continue;

        // Check if new Question header: e.g. "1.", "1)", "Q1:", "Question 1.", "[1]"
        if (preg_match('/^(?:question\s*\d+[\.:\)]?|\(?q\d+\)?[\.:\)]?|\d+[\.\)\]])\s*(.+)$/i', $trimmed, $m)) {
            if ($currentQ) {
                $questions[] = finalizeQuestion($currentQ);
            }
            $currentQ = [
                'text' => $m[1],
                'options' => [],
                'correctAnswer' => '',
                'marks' => 1,
                'type' => 'Objective',
                'rawLines' => []
            ];
            // Extract inline marks if present, e.g. "(5 marks)" or "[2 pts]"
            if (preg_match('/[\(\[](\d+)\s*(?:marks?|pts?|points?)[\)\]]/i', $m[1], $ptMatch)) {
                $currentQ['marks'] = (int)$ptMatch[1];
                $currentQ['text'] = trim(str_replace($ptMatch[0], '', $currentQ['text']));
            }
            continue;
        }

        // Check if Answer line: e.g. "Answer: B", "Ans: Paris", "Correct: A"
        if ($currentQ && preg_match('/^(?:answer|ans|correct(?:\s*answer)?|key):\s*(.+)$/i', $trimmed, $m)) {
            $currentQ['correctAnswer'] = trim($m[1]);
            continue;
        }

        // Check if Option line: e.g. "A. Option Text", "A) Option Text", "(A) Option Text"
        if ($currentQ && preg_match('/^[\(\[]?([A-Ea-e])[\.\)\]]\s*(.+)$/', $trimmed, $m)) {
            $letter = strtoupper($m[1]);
            $currentQ['options'][$letter] = trim($m[2]);
            continue;
        }

        // Check for explicit marks line: e.g. "Marks: 5", "Points: 10"
        if ($currentQ && preg_match('/^(?:marks?|points?):\s*(\d+)$/i', $trimmed, $m)) {
            $currentQ['marks'] = (int)$m[1];
            continue;
        }

        // Otherwise, append to existing text or option
        if ($currentQ) {
            if (empty($currentQ['options'])) {
                $currentQ['text'] .= ' ' . $trimmed;
            } else {
                $lastLetter = array_key_last($currentQ['options']);
                if ($lastLetter) {
                    $currentQ['options'][$lastLetter] .= ' ' . $trimmed;
                }
            }
        }
    }

    if ($currentQ) {
        $questions[] = finalizeQuestion($currentQ);
    }

    return $questions;
}

function finalizeQuestion($q) {
    // If options are found (at least 2), it is Objective
    if (count($q['options']) >= 2) {
        $q['type'] = 'Objective';
        $optValues = [];
        $letters = ['A', 'B', 'C', 'D', 'E'];
        $correctText = '';
        
        $correctKey = strtoupper(trim($q['correctAnswer']));
        // If correct answer was given as letter "B"
        if (isset($q['options'][$correctKey])) {
            $correctText = $q['options'][$correctKey];
        } else {
            // If correct answer was given as full text
            foreach ($q['options'] as $l => $t) {
                if (strcasecmp($t, $q['correctAnswer']) === 0) {
                    $correctText = $t;
                    break;
                }
            }
            if (!$correctText && count($q['options']) > 0) {
                // Default first option
                $correctText = reset($q['options']);
            }
        }

        foreach ($letters as $l) {
            if (isset($q['options'][$l])) {
                $optValues[] = $q['options'][$l];
            }
        }

        return [
            'type' => 'Objective',
            'text' => trim($q['text']),
            'marks' => $q['marks'],
            'options' => $optValues,
            'correctAnswer' => $correctText
        ];
    } else {
        // Theory question
        return [
            'type' => 'Theory',
            'text' => trim($q['text']),
            'marks' => $q['marks'] > 1 ? $q['marks'] : 5, // default 5 marks for theory if 1
            'options' => [],
            'correctAnswer' => trim($q['correctAnswer']) // Model answer / rubric
        ];
    }
}

// Handle Upload / Paste Request
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $rawText = '';

    if (isset($_FILES['file']) && $_FILES['file']['error'] === UPLOAD_ERR_OK) {
        $fileName = $_FILES['file']['name'];
        $tmpPath = $_FILES['file']['tmp_name'];
        $ext = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));

        if ($ext === 'docx') {
            $rawText = extractTextFromDocx($tmpPath);
        } elseif ($ext === 'pdf') {
            $rawText = extractTextFromPdf($tmpPath);
        } elseif (in_array($ext, ['txt', 'csv'])) {
            $rawText = file_get_contents($tmpPath);
        } else {
            echo json_encode(['success' => false, 'error' => 'Unsupported file format. Please upload a .docx, .pdf, .csv, or .txt file.']);
            exit;
        }
    } elseif (!empty($_POST['text'])) {
        $rawText = $_POST['text'];
    } else {
        echo json_encode(['success' => false, 'error' => 'Please upload a file or paste question text.']);
        exit;
    }

    if (empty(trim($rawText))) {
        echo json_encode(['success' => false, 'error' => 'No readable text could be extracted from the file. You can paste the questions directly into the text box.']);
        exit;
    }

    $parsed = parseQuestionsText($rawText);

    if (empty($parsed)) {
        echo json_encode([
            'success' => false, 
            'error' => 'No structured questions were detected. Please ensure questions are numbered (e.g., 1. What is...) with options (A., B., C., D.) or theory prompts.'
        ]);
        exit;
    }

    echo json_encode([
        'success' => true,
        'count' => count($parsed),
        'questions' => $parsed
    ]);
} else {
    echo json_encode(['success' => false, 'error' => 'Invalid request']);
}
