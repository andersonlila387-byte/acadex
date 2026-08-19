<?php
require 'db.php';
$matricNo = "jaytech101d@gmail.com";
$fullName = "Famakinwa Emmanuel";

$stmt = $pdo->prepare("
    SELECT * FROM student
    WHERE LOWER(matricNo) = LOWER(?)
       OR LOWER(email)    = LOWER(?)
    LIMIT 1
");
$stmt->execute([$matricNo, $matricNo]);
$student = $stmt->fetch();

echo "Step 1 (Matric/Email Match):\n";
if ($student) {
    echo "Found student: " . print_r($student, true) . "\n";
} else {
    echo "Not found by matric/email.\n";
    
    $stmt = $pdo->prepare("SELECT * FROM student WHERE LOWER(fullName) = LOWER(?) LIMIT 1");
    $stmt->execute([$fullName]);
    $student = $stmt->fetch();
    echo "Step 2 (Name Match):\n";
    if ($student) {
        echo "Found student: " . print_r($student, true) . "\n";
    } else {
        echo "Not found by name either.\n";
    }
}
