<?php
require 'db.php';
$pdo->exec("INSERT INTO AcademicSession (name, isActive) VALUES ('2022/2023', false), ('2023/2024', true)");
echo "Seeded!";
?>
