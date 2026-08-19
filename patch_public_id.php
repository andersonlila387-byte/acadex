<?php
require_once 'db.php';

function generatePublicId($length = 7) {
    return substr(str_shuffle("0123456789abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ"), 0, $length);
}

try {
    // Add to Course table
    $stmt = $pdo->query("SHOW COLUMNS FROM course LIKE 'publicId'");
    if (!$stmt->fetch()) {
        $pdo->exec("ALTER TABLE course ADD COLUMN publicId VARCHAR(10) UNIQUE AFTER id");
        echo "Column publicId added to course.\n";
    }

    $stmt = $pdo->query("SELECT id FROM course WHERE publicId IS NULL");
    $courses = $stmt->fetchAll();
    
    $updateStmt = $pdo->prepare("UPDATE course SET publicId = ? WHERE id = ?");
    foreach ($courses as $c) {
        $updateStmt->execute([generatePublicId(), $c['id']]);
    }
    echo "Backfilled " . count($courses) . " courses.\n";
    
} catch (Exception $e) {
    echo "Error: " . $e->getMessage();
}
