<?php
session_start();
require_once '../db.php';

if (!isset($_SESSION['instructor_id'])) {
    http_response_code(401);
    exit('Unauthorized');
}

header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename=student_directory_' . date('Ymd_His') . '.csv');

$output = fopen('php://output', 'w');

fputcsv($output, ['Matric/Reg No', 'Full Name', 'Level', 'Session', 'Total Exams Taken']);

$stmt = $pdo->prepare("
    SELECT DISTINCT s.matricNo, s.fullName, s.level, 
           (SELECT name FROM AcademicSession WHERE id = s.sessionId) as sessionName,
           (SELECT COUNT(*) FROM Result r JOIN Exam e ON r.examId = e.id WHERE r.studentId = s.id AND e.instructorId = ?) as totalExams
    FROM Student s
    JOIN Result res ON res.studentId = s.id
    JOIN Exam ex ON res.examId = ex.id
    WHERE ex.instructorId = ?
    ORDER BY s.fullName ASC
");
$stmt->execute([$_SESSION['instructor_id'], $_SESSION['instructor_id']]);

while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
    fputcsv($output, [
        $row['matricNo'] ?: 'N/A',
        $row['fullName'],
        $row['level'] ?: 'Unknown',
        $row['sessionName'] ?: 'N/A',
        $row['totalExams']
    ]);
}
fclose($output);
?>
