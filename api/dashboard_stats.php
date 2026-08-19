<?php
ob_start();
error_reporting(0);
ini_set('display_errors', '0');

if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

header('Content-Type: application/json');
require_once '../db.php';

if (!isset($_SESSION['instructor_id'])) {
    ob_end_clean();
    http_response_code(401);
    echo json_encode(['error' => 'Unauthorized']);
    exit;
}

$instructorId = $_SESSION['instructor_id'];

try {
    // 1. Stats
    $stmtActive = $pdo->prepare("SELECT COUNT(*) FROM exam WHERE instructorId = ? AND status = 'Live'");
    $stmtActive->execute([$instructorId]);
    $activeExams = $stmtActive->fetchColumn();

    $stmtTotal = $pdo->prepare("SELECT COUNT(*) FROM exam WHERE instructorId = ?");
    $stmtTotal->execute([$instructorId]);
    $totalExams = $stmtTotal->fetchColumn();

    $stmtStudents = $pdo->prepare("
        SELECT COUNT(DISTINCT r.studentId) 
        FROM result r 
        JOIN exam e ON r.examId = e.id 
        WHERE e.instructorId = ?
    ");
    $stmtStudents->execute([$instructorId]);
    $totalStudents = $stmtStudents->fetchColumn();

    $stmtAvg = $pdo->prepare("
        SELECT AVG(r.score) 
        FROM result r 
        JOIN exam e ON r.examId = e.id 
        WHERE e.instructorId = ?
    ");
    $stmtAvg->execute([$instructorId]);
    $rawAvg = $stmtAvg->fetchColumn();
    $avgScore = $rawAvg ? round((float)$rawAvg, 1) : 0;

    // 2. Enrollment Data (Donut Chart)
    $stmtEnrollment = $pdo->prepare("
        SELECT c.name, COUNT(DISTINCT r.studentId) as value
        FROM course c
        LEFT JOIN exam e ON e.courseId = c.id
        LEFT JOIN result r ON r.examId = e.id
        WHERE c.instructorId = ?
        GROUP BY c.id
        HAVING value > 0
        LIMIT 5
    ");
    $stmtEnrollment->execute([$instructorId]);
    $enrollmentRaw = $stmtEnrollment->fetchAll();
    
    $colors = ['#0b6050', '#3b82f6', '#f59e0b', '#8b5cf6', '#ec4899'];
    $enrollmentData = [];
    foreach ($enrollmentRaw as $index => $row) {
        $enrollmentData[] = [
            'name'  => $row['name'],
            'value' => (int)$row['value'],
            'color' => $colors[$index % count($colors)]
        ];
    }
    
    if (empty($enrollmentData)) {
        $enrollmentData = [
            ['name' => 'No Enrollments Yet', 'value' => 0, 'color' => '#d1d5db']
        ];
    }

    // 3. Assessment Data (Bar Chart)
    $stmtAssessment = $pdo->prepare("
        SELECT e.title as name, COALESCE(AVG(r.score), 0) as score
        FROM exam e
        LEFT JOIN result r ON r.examId = e.id
        WHERE e.instructorId = ?
        GROUP BY e.id
        ORDER BY e.createdAt DESC
        LIMIT 4
    ");
    $stmtAssessment->execute([$instructorId]);
    $assessmentRaw = array_reverse($stmtAssessment->fetchAll());
    
    $assessmentData = [];
    foreach ($assessmentRaw as $row) {
        $assessmentData[] = [
            'name'  => $row['name'],
            'score' => round((float)$row['score'], 1)
        ];
    }
    if (empty($assessmentData)) {
        $assessmentData = [
            ['name' => 'No Assessments', 'score' => 0]
        ];
    }

    // 4. Recent Exams (Table)
    $stmtRecentExams = $pdo->prepare("
        SELECT 
            e.id, 
            e.title, 
            c.name as courseName, 
            c.code as level, 
            DATE_FORMAT(e.createdAt, '%b %d, %Y') as date,
            COUNT(r.id) as submissions,
            COALESCE(AVG(r.score), 0) as avgScore
        FROM exam e
        JOIN course c ON e.courseId = c.id
        LEFT JOIN result r ON r.examId = e.id
        WHERE e.instructorId = ?
        GROUP BY e.id
        ORDER BY e.createdAt DESC
        LIMIT 5
    ");
    $stmtRecentExams->execute([$instructorId]);
    $recentRaw = $stmtRecentExams->fetchAll();
    
    $recentExams = [];
    foreach ($recentRaw as $row) {
        $recentExams[] = [
            'id'          => (int)$row['id'],
            'title'       => $row['title'],
            'courseName'  => $row['courseName'],
            'level'       => $row['level'] ?: 'N/A',
            'date'        => $row['date'],
            'submissions' => (int)$row['submissions'],
            'avgScore'    => round((float)$row['avgScore'], 1)
        ];
    }

    ob_end_clean();
    echo json_encode([
        'stats' => [
            'activeExams'   => (int)$activeExams,
            'totalExams'    => (int)$totalExams,
            'totalStudents' => (int)$totalStudents,
            'averageScore'  => $avgScore
        ],
        'enrollmentData' => $enrollmentData,
        'assessmentData' => $assessmentData,
        'recentExams'    => $recentExams
    ]);

} catch (PDOException $e) {
    ob_end_clean();
    echo json_encode([
        'stats' => [
            'activeExams'   => 0,
            'totalExams'    => 0,
            'totalStudents' => 0,
            'averageScore'  => 0
        ],
        'enrollmentData' => [['name' => 'No Enrollments Yet', 'value' => 0, 'color' => '#d1d5db']],
        'assessmentData' => [['name' => 'No Assessments', 'score' => 0]],
        'recentExams'    => []
    ]);
}
?>
