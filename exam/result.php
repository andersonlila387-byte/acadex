<?php
session_start();
require_once '../db.php';

$publicId = $_GET['id'] ?? '';
if (!$publicId) {
    header("Location: index.php");
    exit;
}

// Fetch exam details to show the title
$stmt = $pdo->prepare("SELECT title FROM exam WHERE publicId = ?");
$stmt->execute([$publicId]);
$exam = $stmt->fetch();

if (!$exam) {
    header("Location: index.php");
    exit;
}

// Clear the exam session so they can't just press 'back' easily to re-enter
// (Though take.php also checks if they already have a result)
$studentName = $_SESSION['exam_student_name'] ?? 'Student';
$matricNo = $_SESSION['exam_student_matric'] ?? '';

// We intentionally do NOT destroy the whole session in case they are taking multiple exams,
// but we could unset the specific exam session vars if needed.

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Assessment Completed</title>
    
    <!-- PWA Settings -->
    <link rel="manifest" href="manifest.json">
    <meta name="theme-color" content="#ffffff">
    <link rel="apple-touch-icon" href="../assets/img/icon-192x192.png">
    
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@500;600;700;800&display=swap" rel="stylesheet">
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://unpkg.com/lucide@latest"></script>
    <style>
        body { font-family: 'Plus Jakarta Sans', sans-serif; }
        .success-circle {
            animation: popIn 0.5s cubic-bezier(0.175, 0.885, 0.32, 1.275) forwards;
            transform: scale(0);
        }
        @keyframes popIn {
            0% { transform: scale(0); opacity: 0; }
            100% { transform: scale(1); opacity: 1; }
        }
    </style>
</head>
<body class="bg-gray-50 min-h-screen flex flex-col relative overflow-hidden font-sans">
    
    <!-- Background Decor -->
    <div class="absolute inset-0 z-0 pointer-events-none overflow-hidden flex justify-center items-center">
        <div class="absolute w-[800px] h-[800px] bg-green-400/10 rounded-full blur-[100px] animate-pulse"></div>
        <div class="absolute top-[-10%] right-[-10%] w-[400px] h-[400px] bg-[hsl(168,60%,40%)]/10 rounded-full blur-[80px]"></div>
    </div>

    <!-- Main Content -->
    <main class="flex-1 flex flex-col items-center justify-center p-6 relative z-10 w-full text-center">
        
        <!-- Checkmark Animation -->
        <div class="success-circle w-20 h-20 bg-green-50 rounded-full flex items-center justify-center mx-auto mb-6 shadow-inner border-[6px] border-white ring-2 ring-green-50/50">
            <i data-lucide="check" class="h-10 w-10 text-green-500"></i>
        </div>
        
        <h1 class="text-2xl sm:text-3xl font-black text-gray-900 mb-2">Assessment Submitted!</h1>
        
        <div class="inline-flex items-center gap-2 bg-blue-50 text-blue-700 px-3 py-1 rounded-full text-xs font-bold mb-6">
            <i data-lucide="cloud-check" class="h-3.5 w-3.5"></i> Uploaded Securely
        </div>

        <p class="text-gray-500 font-medium mb-8 text-sm sm:text-base leading-relaxed max-w-sm mx-auto">
            You have successfully completed and uploaded<br>
            <strong class="text-gray-900"><?= htmlspecialchars($exam['title']) ?></strong>
        </p>

        <button onclick="window.location.href='index.php?id=<?= urlencode($publicId) ?>'" class="px-8 py-3 bg-[hsl(168,60%,22%)] hover:bg-[hsl(168,60%,15%)] text-white font-bold rounded-full transition-all shadow-md active:scale-95 text-sm">
            Return to Portal
        </button>
        
    </main>

    <script>
        lucide.createIcons();
        history.pushState(null, null, location.href);
        window.onpopstate = function () { history.go(1); };
    </script>

    <!-- PWA Service Worker Registration -->
    <script>
    if ('serviceWorker' in navigator) {
        window.addEventListener('load', () => {
            navigator.serviceWorker.register('sw.js');
        });
    }
    </script>
</body>
</html>
