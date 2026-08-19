<?php
require_once 'db.php';

try {
    // 1. Create AcademicSession table
    $pdo->exec("CREATE TABLE IF NOT EXISTS AcademicSession (
        id INT AUTO_INCREMENT PRIMARY KEY,
        name VARCHAR(255) NOT NULL,
        isActive BOOLEAN DEFAULT FALSE,
        createdAt DATETIME DEFAULT CURRENT_TIMESTAMP,
        updatedAt DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    )");

    // 2. Update Student table (make email and passwordHash nullable since students don't log in anymore)
    $pdo->exec("ALTER TABLE Student MODIFY COLUMN email VARCHAR(191) NULL");
    $pdo->exec("ALTER TABLE Student MODIFY COLUMN passwordHash VARCHAR(191) NULL");
    
    // Add sessionId to Student if not exists
    $cols = $pdo->query("SHOW COLUMNS FROM Student LIKE 'sessionId'")->fetchAll();
    if (empty($cols)) {
        $pdo->exec("ALTER TABLE Student ADD COLUMN sessionId INT NULL");
    }

    // 3. Update Exam table with advanced controls
    $examCols = [
        'sessionId' => 'INT NULL',
        'passMark' => 'FLOAT DEFAULT 50.0',
        'negativeMarking' => 'BOOLEAN DEFAULT FALSE',
        'randomizeQuestions' => 'BOOLEAN DEFAULT FALSE',
        'randomizeOptions' => 'BOOLEAN DEFAULT FALSE',
        'maxAttempts' => 'INT DEFAULT 1'
    ];
    foreach ($examCols as $col => $type) {
        $cols = $pdo->query("SHOW COLUMNS FROM Exam LIKE '$col'")->fetchAll();
        if (empty($cols)) {
            $pdo->exec("ALTER TABLE Exam ADD COLUMN $col $type");
        }
    }

    echo "Database migration successful!\n";

} catch (PDOException $e) {
    echo "Migration failed: " . $e->getMessage() . "\n";
}
?>
