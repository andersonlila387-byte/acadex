<?php
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}
// Require login
if (!isset($_SESSION['instructor_id'])) {
    header('Location: ../login.php');
    exit;
}

$currentPage = basename($_SERVER['PHP_SELF']);
$pageTitle = $pageTitle ?? 'Dashboard';

require_once __DIR__ . '/../../db.php';

try {
    $stmt = $pdo->prepare("SELECT fullName, institution, email FROM instructor WHERE id = ?");
    $stmt->execute([$_SESSION['instructor_id']]);
    $user = $stmt->fetch();
    
    if (!$user) {
        header('Location: ../login.php');
        exit;
    }
    
    $user['title'] = 'Dr.';
    $user['faculty'] = 'General';
    $user['institution'] = !empty($user['institution']) ? $user['institution'] : 'AcadEx University';
} catch (PDOException $e) {
    $user = [
        'fullName'    => $_SESSION['instructor_name'] ?? 'Instructor',
        'email'       => $_SESSION['instructor_email'] ?? '',
        'institution' => 'AcadEx University',
        'title'       => 'Dr.',
        'faculty'     => 'General'
    ];
}

?>
<!DOCTYPE html>
<html lang="en" class="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $pageTitle ?> - AcadEx Instructor</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <script src="https://unpkg.com/lucide@latest"></script>
    <!-- Chart.js for charts -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script>
        tailwind.config = {
            darkMode: 'class',
            theme: {
                extend: {
                    fontFamily: { sans: ['Plus Jakarta Sans', 'sans-serif'], inter: ['Inter', 'sans-serif'] },
                    colors: { primary: 'hsl(168, 60%, 22%)', 'primary-hover': 'hsl(168, 60%, 28%)', 'primary-light': 'hsl(168, 45%, 42%)' }
                }
            }
        }
    </script>
    <style>
        body { font-family: 'Plus Jakarta Sans', sans-serif; }
        .inter { font-family: 'Inter', sans-serif; }
    </style>
</head>
<body class="bg-gray-50 dark:bg-slate-900 font-sans overflow-hidden transition-colors duration-200">
    <div class="flex h-screen">

        <!-- Fixed Sidebar -->
        <div class="w-56 bg-white dark:bg-slate-900 border-r border-gray-200 dark:border-slate-800 hidden md:flex flex-col flex-shrink-0 transition-colors duration-200">
            <div class="p-6">
                <a href="../index.php" class="flex items-center gap-2 text-primary font-bold text-2xl tracking-tight">
                    <i data-lucide="graduation-cap" class="text-primary h-7 w-7"></i>
                    AcadEx
                </a>
            </div>

            <nav class="flex-1 px-4 space-y-2 mt-4 overflow-y-auto">
                <a href="index.php" class="flex items-center gap-3 px-4 py-3 rounded-[3px] font-medium transition-colors <?= $currentPage == 'index.php' ? 'bg-primary/10 dark:bg-primary/20 text-primary font-bold' : 'text-gray-500 dark:text-gray-400 hover:text-gray-900 dark:hover:text-white hover:bg-gray-50 dark:hover:bg-slate-800' ?>">
                    <i data-lucide="home" class="h-5 w-5"></i> Dashboard
                </a>
                <a href="courses.php" class="flex items-center gap-3 px-4 py-3 rounded-[3px] font-medium transition-colors <?= $currentPage == 'courses.php' ? 'bg-primary/10 dark:bg-primary/20 text-primary font-bold' : 'text-gray-500 dark:text-gray-400 hover:text-gray-900 dark:hover:text-white hover:bg-gray-50 dark:hover:bg-slate-800' ?>">
                    <i data-lucide="book-open" class="h-5 w-5"></i> My Courses
                </a>
                <a href="exams.php" class="flex items-center gap-3 px-4 py-3 rounded-[3px] font-medium transition-colors <?= $currentPage == 'exams.php' ? 'bg-primary/10 dark:bg-primary/20 text-primary font-bold' : 'text-gray-500 dark:text-gray-400 hover:text-gray-900 dark:hover:text-white hover:bg-gray-50 dark:hover:bg-slate-800' ?>">
                    <i data-lucide="file-text" class="h-5 w-5"></i> Manage Exams
                </a>
                <a href="score_injector.php" class="flex items-center gap-3 px-4 py-3 rounded-[3px] font-medium transition-colors <?= $currentPage == 'score_injector.php' ? 'bg-primary/10 dark:bg-primary/20 text-primary font-bold' : 'text-gray-500 dark:text-gray-400 hover:text-gray-900 dark:hover:text-white hover:bg-gray-50 dark:hover:bg-slate-800' ?>">
                    <i data-lucide="wand-2" class="h-5 w-5"></i> Score Injector
                </a>
                <a href="settings.php" class="flex items-center gap-3 px-4 py-3 rounded-[3px] font-medium transition-colors <?= $currentPage == 'settings.php' ? 'bg-primary/10 dark:bg-primary/20 text-primary font-bold' : 'text-gray-500 dark:text-gray-400 hover:text-gray-900 dark:hover:text-white hover:bg-gray-50 dark:hover:bg-slate-800' ?>">
                    <i data-lucide="settings" class="h-5 w-5"></i> Settings
                </a>
            </nav>

            <div class="p-4 border-t border-gray-200 dark:border-slate-800">
                <a href="logout.php" class="flex items-center gap-3 px-4 py-3 w-full text-red-600 dark:text-red-400 hover:bg-red-50 dark:hover:bg-red-900/20 rounded-[3px] font-bold transition-colors">
                    <i data-lucide="log-out" class="h-5 w-5"></i> Sign Out
                </a>
            </div>
        </div>

        <!-- Main Column -->
        <div class="flex-1 flex flex-col min-w-0">
            
            <!-- Fixed Header -->
            <header class="bg-white dark:bg-slate-900 border-b border-gray-200 dark:border-slate-800 py-3 px-4 md:px-6 flex justify-between items-center flex-shrink-0 z-10 transition-colors duration-200">
                <div class="flex flex-col min-w-0 max-w-xs sm:max-w-sm md:max-w-md lg:max-w-lg">
                    <h1 class="text-base sm:text-lg font-bold text-gray-900 dark:text-white leading-tight truncate" title="<?= htmlspecialchars($user['institution']) ?>">
                        <?= htmlspecialchars($user['institution']) ?>
                    </h1>
                    <div class="hidden sm:flex text-gray-500 dark:text-gray-400 text-xs sm:text-[13px] inter items-center gap-2 truncate">
                        <span>Welcome back, <?= htmlspecialchars($user['title'] . ' ' . $user['fullName']) ?></span>
                        <span class="w-1 h-1 rounded-full bg-gray-300 dark:bg-slate-700"></span>
                        <span><?= htmlspecialchars($user['faculty']) ?></span>
                    </div>
                </div>
                
                <div class="flex items-center gap-6">
                    <div class="hidden md:flex relative">
                        <input type="text" placeholder="Search..." class="pl-9 pr-4 py-1.5 bg-gray-50 dark:bg-slate-800 border border-gray-200 dark:border-slate-700 text-gray-900 dark:text-white rounded-full text-sm focus:outline-none focus:ring-2 focus:ring-primary/20 focus:border-primary transition-all w-64" />
                        <i data-lucide="search" class="absolute left-3 top-2 h-4 w-4 text-gray-400 dark:text-gray-500"></i>
                    </div>
                    
                    <button id="themeToggleBtn" class="text-gray-400 dark:text-gray-500 hover:text-primary dark:hover:text-primary-light transition-colors">
                        <i data-lucide="moon" id="themeIcon" class="h-5 w-5"></i>
                    </button>
                    
                    <button class="relative text-gray-400 dark:text-gray-500 hover:text-gray-600 dark:hover:text-gray-300 transition-colors">
                        <i data-lucide="bell" class="h-5 w-5"></i>
                        <span class="absolute top-0 right-0 h-2 w-2 bg-red-500 rounded-full border-2 border-white dark:border-slate-900"></span>
                    </button>
                    
                    <a href="profile.php" class="h-9 w-9 bg-primary/10 dark:bg-primary/20 rounded-full flex items-center justify-center text-primary font-bold shadow-sm border border-primary/20 dark:border-primary/30 hover:bg-primary/20 dark:hover:bg-primary/30 transition-colors">
                        <?= substr($user['fullName'], 0, 1) ?>
                    </a>
                </div>
            </header>

            <!-- Scrollable Main Content -->
            <div class="flex-1 overflow-y-auto p-4 md:p-6 pb-24 md:pb-6 bg-gray-50 dark:bg-slate-900 transition-colors duration-200">
                <div class="max-w-6xl mx-auto space-y-4 md:space-y-6">
