<?php
session_start();
require_once '../db.php';

header('Content-Type: application/json');

if (!isset($_SESSION['instructor_id'])) {
    echo json_encode(['success' => false, 'error' => 'Unauthorized']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    if ($action === 'delete_question') {
        $id = $_POST['id'] ?? '';
        if (!$id) {
            echo json_encode(['success' => false, 'error' => 'Missing Question ID']);
            exit;
        }
        
        try {
            $stmt = $pdo->prepare("SELECT e.instructorId FROM question q JOIN exam e ON q.examId = e.id WHERE q.id = ?");
            $stmt->execute([$id]);
            $owner = $stmt->fetchColumn();
            if ($owner != $_SESSION['instructor_id']) {
                echo json_encode(['success' => false, 'error' => 'Unauthorized']);
                exit;
            }
            
            $pdo->prepare("DELETE FROM question WHERE id = ?")->execute([$id]);
            echo json_encode(['success' => true]);
        } catch (Exception $e) {
            echo json_encode(['success' => false, 'error' => $e->getMessage()]);
        }
    } 
    elseif ($action === 'save_question') {
        $examId = $_POST['examId'] ?? '';
        $qId = $_POST['questionId'] ?? '';
        $type = $_POST['type'] ?? 'Objective';
        $text = trim($_POST['text'] ?? '');
        $marks = isset($_POST['marks']) ? max(1, (int)$_POST['marks']) : 1;
        $correctLetter = $_POST['correctOption'] ?? 'A';
        $modelAnswer = trim($_POST['modelAnswer'] ?? '');
        
        if (!$examId || !$text) {
            echo json_encode(['success' => false, 'error' => 'Missing exam ID or question text']);
            exit;
        }

        try {
            $stmt = $pdo->prepare("SELECT id FROM exam WHERE id = ? AND instructorId = ?");
            $stmt->execute([$examId, $_SESSION['instructor_id']]);
            if (!$stmt->fetch()) {
                echo json_encode(['success' => false, 'error' => 'Exam not found or unauthorized']);
                exit;
            }

            $optionsJson = null;
            $correctText = null;

            if ($type === 'Objective') {
                $optionsArr = [];
                $letters = ['A', 'B', 'C', 'D'];
                foreach ($letters as $l) {
                    $optText = trim($_POST["option_$l"] ?? '');
                    if ($optText !== '') {
                        $optionsArr[] = $optText;
                        if ($correctLetter === $l) {
                            $correctText = $optText;
                        }
                    }
                }

                if (count($optionsArr) < 2) {
                    echo json_encode(['success' => false, 'error' => 'Objective questions must have at least 2 options']);
                    exit;
                }

                $optionsJson = json_encode($optionsArr);
            } else {
                $type = 'Theory';
                $optionsJson = null;
                $correctText = $modelAnswer; // Model answer / rubric for grading
            }

            if ($qId) {
                $stmt = $pdo->prepare("UPDATE question SET type = ?, text = ?, marks = ?, options = ?, correctAnswer = ? WHERE id = ?");
                $stmt->execute([$type, $text, $marks, $optionsJson, $correctText, $qId]);
                $questionIdToUse = $qId;
            } else {
                $stmt = $pdo->prepare("INSERT INTO question (examId, type, text, marks, options, correctAnswer) VALUES (?, ?, ?, ?, ?, ?)");
                $stmt->execute([$examId, $type, $text, $marks, $optionsJson, $correctText]);
                $questionIdToUse = $pdo->lastInsertId();
            }

            echo json_encode(['success' => true, 'questionId' => $questionIdToUse]);
        } catch (Exception $e) {
            echo json_encode(['success' => false, 'error' => $e->getMessage()]);
        }
    } else {
        echo json_encode(['success' => false, 'error' => 'Invalid action']);
    }
} else {
    echo json_encode(['success' => false, 'error' => 'Invalid request method']);
}
