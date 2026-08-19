<?php
$pageTitle = 'View Exam';
require_once 'includes/header.php';

$examId = $_GET['id'] ?? null;
if (!$examId) {
    echo "<script>window.location.href = 'exams.php';</script>";
    exit;
}

// Fetch exam
$stmt = $pdo->prepare("SELECT e.*, c.name as courseName, c.code as courseCode FROM exam e JOIN course c ON e.courseId = c.id WHERE e.publicId = ? AND e.instructorId = ?");
$stmt->execute([$examId, $_SESSION['instructor_id']]);
$exam = $stmt->fetch();
$examInternalId = $exam ? $exam['id'] : null;

if (!$exam) {
    echo "<script>window.location.href = 'exams.php';</script>";
    exit;
}

// Fetch basic stats
$stmt = $pdo->prepare("
    SELECT 
        COUNT(*) as totalSubmissions,
        AVG(score) as avgScore,
        SUM(CASE WHEN score >= ? THEN 1 ELSE 0 END) as passCount
    FROM result 
    WHERE examId = ?
");
$stmt->execute([$exam['passMark'], $examInternalId]);
$stats = $stmt->fetch();
$submissions = (int)($stats['totalSubmissions'] ?? 0);
$avgScore    = round((float)($stats['avgScore'] ?? 0), 1);
$passCount   = (int)($stats['passCount'] ?? 0);

// Fetch results
$stmt = $pdo->prepare("
    SELECT r.*, s.fullName, s.matricNo, s.email, s.level 
    FROM result r 
    JOIN student s ON r.studentId = s.id 
    WHERE r.examId = ? 
    ORDER BY r.createdAt DESC
");
$stmt->execute([$examInternalId]);
$results = $stmt->fetchAll();

// Fetch theory questions for this exam (for the AI Grader panel)
$stmt = $pdo->prepare("SELECT id, text, marks, correctAnswer FROM question WHERE examId = ? AND type = 'Theory' ORDER BY id ASC");
$stmt->execute([$examInternalId]);
$theoryQuestions = $stmt->fetchAll();
$hasTheory = count($theoryQuestions) > 0;

// Fetch saved Gemini key
$stmtKey = $pdo->prepare("SELECT geminiApiKey FROM instructor WHERE id = ?");
$stmtKey->execute([$_SESSION['instructor_id']]);
$savedApiKey = $stmtKey->fetchColumn() ?: '';

// Fetch total marks for the exam
$stmtMarks = $pdo->prepare("SELECT SUM(marks) FROM question WHERE examId = ?");
$stmtMarks->execute([$examInternalId]);
$totalExamMarks = (float)$stmtMarks->fetchColumn();
?>

<div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-6">
    <div class="flex items-center gap-4">
        <a href="exams.php" class="text-gray-400 hover:text-gray-900 dark:hover:text-white transition-colors">
            <i data-lucide="arrow-left" class="h-5 w-5"></i>
        </a>
        <div>
            <div class="flex items-center gap-3">
                <h2 class="text-xl font-bold text-gray-900 dark:text-white transition-colors duration-200">
                    <?= htmlspecialchars($exam['title']) ?>
                </h2>
                <?php if ($exam['status'] === 'Live'): ?>
                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-bold bg-green-100 text-green-700 animate-pulse">
                        <span class="w-2 h-2 rounded-full bg-green-500"></span> Live Now
                    </span>
                <?php elseif (in_array($exam['status'], ['Draft', 'Scheduled', 'Upcoming', 'Pending'])): ?>
                    <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-bold bg-amber-100 text-amber-700"><?= htmlspecialchars($exam['status']) ?></span>
                <?php else: ?>
                    <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-bold bg-blue-100 text-blue-700">Completed</span>
                <?php endif; ?>
                <?php if ($hasTheory): ?>
                    <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded text-[10px] font-bold bg-purple-50 text-purple-700 border border-purple-200 dark:bg-purple-950/40 dark:text-purple-300 dark:border-purple-800">
                        <i data-lucide="brain-circuit" class="h-3 w-3"></i> Has Theory Questions
                    </span>
                <?php endif; ?>
            </div>
            <p class="text-sm text-gray-500 dark:text-gray-400 inter mt-1 transition-colors duration-200">
                <?= htmlspecialchars($exam['courseCode']) ?> - <?= htmlspecialchars($exam['courseName']) ?>
            </p>
        </div>
    </div>
    
    <div class="flex items-center gap-2">
        <a href="exam_builder.php?id=<?= $exam['publicId'] ?>" class="bg-white dark:bg-slate-800 border border-gray-200 dark:border-slate-700 text-gray-700 dark:text-gray-300 hover:bg-gray-50 dark:hover:bg-slate-700 px-4 py-2.5 rounded-[3px] font-bold text-sm flex items-center gap-2 transition-all shadow-sm">
            <i data-lucide="settings" class="h-4 w-4"></i> Edit Exam
        </a>
        <button onclick="copyExamLink('<?= $exam['publicId'] ?>')" class="bg-primary hover:bg-primary-hover text-white px-4 py-2.5 rounded-[3px] font-bold text-sm flex items-center gap-2 transition-all shadow-sm">
            <i data-lucide="share-2" class="h-4 w-4"></i> Share Link
        </button>
    </div>
</div>

<!-- Top Control & Summary Cards -->
<div class="grid grid-cols-1 lg:grid-cols-3 gap-6 mb-8">
    <!-- Exam Controller Card -->
    <div class="lg:col-span-2 bg-white dark:bg-slate-900 rounded-[3px] border border-gray-200 dark:border-slate-700 shadow-sm p-6 transition-colors flex flex-col justify-between">
        <div>
            <div class="flex items-center justify-between mb-3">
                <h3 class="text-base font-bold text-gray-900 dark:text-white flex items-center gap-2">
                    <i data-lucide="shield-check" class="h-5 w-5 text-primary"></i> Live Session Controller
                </h3>
                <?php if ($exam['isLocationRestricted']): ?>
                    <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded text-[11px] font-bold bg-teal-50 dark:bg-teal-950/40 text-teal-700 dark:text-teal-400 border border-teal-200 dark:border-teal-800">
                        <i data-lucide="map-pin" class="h-3 w-3 inline"></i> Geofenced (<?= $exam['allowedRadius'] ?>m)
                    </span>
                <?php endif; ?>
            </div>
            <p class="text-sm text-gray-500 dark:text-gray-400 mb-4 leading-relaxed">
                <?php if (in_array($exam['status'], ['Draft', 'Scheduled', 'Upcoming', 'Pending'])): ?>
                    Starting this exam activates student link access.
                    <?php if ($exam['isLocationRestricted']): ?>
                        Your device's exact GPS coordinates will be captured to establish the physical exam hall perimeter.
                    <?php endif; ?>
                <?php elseif ($exam['status'] === 'Live'): ?>
                    The exam is currently active. Student submissions are tracked live below with geofence and anti-cheat telemetry.
                <?php else: ?>
                    This exam session has concluded. Final grading, proctoring metrics, and geofence logs are available below.
                <?php endif; ?>
            </p>
        </div>
        
        <div class="flex flex-wrap items-center gap-3 pt-2 border-t border-gray-100 dark:border-slate-800">
            <?php if (in_array($exam['status'], ['Draft', 'Scheduled', 'Upcoming', 'Pending'])): ?>
                <button onclick="startExam('<?= $exam['publicId'] ?>', <?= $exam['isLocationRestricted'] ?>)" id="btn-start-exam" class="bg-primary hover:bg-primary-hover text-white px-6 py-2.5 rounded-[3px] font-bold text-sm transition-all shadow-sm flex items-center gap-2">
                    <i data-lucide="play-circle" class="h-5 w-5"></i> START EXAM
                </button>
            <?php elseif ($exam['status'] === 'Live'): ?>
                <button onclick="stopExam('<?= $exam['publicId'] ?>')" id="btn-stop-exam" class="bg-red-500 hover:bg-red-600 text-white px-6 py-2.5 rounded-[3px] font-bold text-sm transition-all shadow-sm flex items-center gap-2">
                    <i data-lucide="stop-circle" class="h-5 w-5"></i> STOP EXAM
                </button>
            <?php else: ?>
                <button onclick="startExam('<?= $exam['publicId'] ?>', <?= $exam['isLocationRestricted'] ?>)" id="btn-reopen-exam" class="bg-white dark:bg-slate-800 border border-gray-200 dark:border-slate-700 text-gray-700 dark:text-gray-300 hover:bg-gray-50 dark:hover:bg-slate-700 px-5 py-2.5 rounded-[3px] font-bold text-sm transition-all shadow-sm flex items-center gap-2">
                    <i data-lucide="rotate-ccw" class="h-4 w-4"></i> Re-open Session
                </button>
            <?php endif; ?>

            <div class="text-xs text-gray-400 dark:text-gray-500 ml-auto flex items-center gap-4">
                <span>Duration: <strong class="text-gray-700 dark:text-gray-300"><?= $exam['duration'] ?> mins</strong></span>
                <span>Pass Mark: <strong class="text-gray-700 dark:text-gray-300"><?= $exam['passMark'] ?>%</strong></span>
            </div>
        </div>
    </div>

    <!-- Quick Stats Card -->
    <div class="bg-white dark:bg-slate-900 rounded-[3px] border border-gray-200 dark:border-slate-700 shadow-sm p-5 transition-colors">
        <div class="flex items-center gap-3 mb-4">
            <div class="w-10 h-10 rounded-full bg-green-50 dark:bg-green-900/30 flex items-center justify-center text-green-600 dark:text-green-400">
                <i data-lucide="check-circle" class="h-5 w-5"></i>
            </div>
            <div>
                <h3 class="font-bold text-gray-900 dark:text-white text-lg">Performance</h3>
                <p class="text-xs text-gray-500 dark:text-gray-400">Overall class metrics</p>
            </div>
        </div>
        
        <div class="grid grid-cols-2 gap-3 mt-4">
            <div class="p-3 bg-gray-50 dark:bg-slate-800/60 rounded-[3px]">
                <span class="text-xs text-gray-500 dark:text-gray-400 block font-medium">Avg Score</span>
                <span class="text-xl font-bold text-primary mt-1 block"><?= $avgScore ?></span>
            </div>
            <div class="p-3 bg-gray-50 dark:bg-slate-800/60 rounded-[3px]">
                <span class="text-xs text-gray-500 dark:text-gray-400 block font-medium">Completed</span>
                <span class="text-xl font-bold text-green-600 mt-1 block">
                    <?php 
                        $completedStmt = $pdo->prepare("SELECT COUNT(*) FROM result WHERE examId = ? AND status = 'Completed'");
                        $completedStmt->execute([$examInternalId]);
                        $completedCount = $completedStmt->fetchColumn();
                        echo $completedCount;
                    ?>
                </span>
            </div>
        </div>

        <div class="text-xs text-gray-400 dark:text-gray-500 mt-4 flex items-center justify-between pt-2 border-t border-gray-100 dark:border-slate-800">
            <span>Total Enrolled: <?= $submissions ?></span>
        </div>
    </div>
</div>

<?php if ($hasTheory && !$savedApiKey): ?>
<!-- AI Grader Key Notice — compact -->
<div class="flex items-center gap-2.5 bg-amber-50 dark:bg-amber-950/30 border border-amber-200 dark:border-amber-800/60 rounded-[3px] px-4 py-2.5 mb-6">
    <i data-lucide="key" class="h-4 w-4 text-amber-500 shrink-0"></i>
    <p class="text-xs text-amber-800 dark:text-amber-300 flex-1">
        AI Theory Grader needs a Gemini API key.
        <a href="settings.php?tab=ai" class="font-bold underline hover:text-amber-600 ml-1">Configure in Settings → AI Integration &rarr;</a>
    </p>
</div>
<?php endif; ?>

<!-- Table Actions & Filter Bar -->
<div class="flex flex-col md:flex-row md:items-center justify-between gap-4 mb-4">
    <div class="flex flex-wrap items-center gap-3 flex-1">
        <div class="relative min-w-[240px] max-w-xs flex-1">
            <i data-lucide="search" class="absolute left-3 top-2.5 h-4 w-4 text-gray-400"></i>
            <input type="text" id="table-search-input" placeholder="Search student or matric no..." class="w-full pl-9 pr-4 py-2 bg-white dark:bg-slate-900 border border-gray-200 dark:border-slate-700 rounded-[3px] text-sm focus:outline-none focus:ring-2 focus:ring-primary/20 text-gray-900 dark:text-white transition-colors" />
        </div>

        <div class="flex items-center gap-2">
            <!-- New Filter Dropdowns -->
            <div class="relative">
                <select id="table-status-filter" class="px-3 py-2 bg-white dark:bg-slate-900 border border-gray-200 dark:border-slate-700 rounded-[3px] text-sm font-medium text-gray-700 dark:text-gray-300 focus:outline-none focus:ring-2 focus:ring-primary/20 cursor-pointer">
                    <option value="all">All Results (<?= $submissions ?>)</option>
                    <option value="completed">Completed</option>
                    <option value="live">In Progress (Live)</option>
                </select>
            </div>
            
            <div class="relative">
                <select id="table-proctor-filter" class="px-3 py-2 bg-white dark:bg-slate-900 border border-gray-200 dark:border-slate-700 rounded-[3px] text-sm font-medium text-gray-700 dark:text-gray-300 focus:outline-none focus:ring-2 focus:ring-primary/20 cursor-pointer">
                    <option value="all">Proctoring: All</option>
                    <option value="clean">Clean Sessions</option>
                    <option value="violations">Tab Violations</option>
                    <?php if ($exam['isLocationRestricted']): ?>
                        <option value="geo-verified">Location: Verified</option>
                        <option value="geo-flagged">Location: Out of Zone</option>
                    <?php endif; ?>
                    <?php if ($hasTheory): ?>
                        <option value="needs-grading">Needs Theory Grading</option>
                    <?php endif; ?>
                </select>
            </div>
        </div>
    </div>

    <div class="flex items-center gap-2">
        <?php if ($hasTheory): ?>
        <button onclick="gradeAllTheory()" class="bg-purple-600 hover:bg-purple-700 text-white px-3.5 py-2 rounded-[3px] font-bold text-xs flex items-center gap-1.5 transition-all shadow-sm">
            <i data-lucide="brain-circuit" class="h-3.5 w-3.5"></i> AI Grade All Theory
        </button>
        <?php endif; ?>
        
        <!-- School Format Export -->
        <button onclick="exportSchoolFormatCSV()" class="bg-blue-600 hover:bg-blue-700 text-white px-3.5 py-2 rounded-[3px] font-bold text-xs flex items-center gap-1.5 transition-all shadow-sm">
            <i data-lucide="file-spreadsheet" class="h-3.5 w-3.5"></i> Export School Format
        </button>

        <!-- Full Analytics Export -->
        <button onclick="exportResultsCSV()" class="bg-white dark:bg-slate-800 border border-gray-200 dark:border-slate-700 text-gray-700 dark:text-gray-300 hover:bg-gray-50 dark:hover:bg-slate-700 px-3.5 py-2 rounded-[3px] font-bold text-xs flex items-center gap-1.5 transition-all shadow-sm" title="Download Full Analytics CSV">
            <i data-lucide="download" class="h-3.5 w-3.5"></i> Full Analytics
        </button>
        
        <button onclick="window.location.reload()" class="bg-white dark:bg-slate-800 border border-gray-200 dark:border-slate-700 text-primary hover:bg-gray-50 dark:hover:bg-slate-700 px-3.5 py-2 rounded-[3px] font-bold text-xs flex items-center gap-1.5 transition-all shadow-sm">
            <i data-lucide="refresh-cw" class="h-3.5 w-3.5"></i> Refresh
        </button>
    </div>
</div>

<!-- Bulk Actions Floating Bar -->
<div id="bulk-actions-bar" class="hidden opacity-0 translate-y-1 transition-all duration-200 bg-gray-900 text-white dark:bg-white dark:text-gray-900 px-4 py-2 rounded-[3px] flex items-center justify-between gap-4 mb-4 shadow-lg">
    <span class="text-xs font-bold inter">
        <span id="bulk-selected-count">0</span> student submission(s) selected
    </span>
    <div class="flex items-center gap-2">
        <button onclick="bulkDeleteResults()" class="bg-red-500 hover:bg-red-600 text-white text-xs px-3 py-1.5 rounded-[3px] font-bold flex items-center gap-1.5 transition-colors">
            <i data-lucide="trash-2" class="h-3.5 w-3.5"></i> Delete Selected
        </button>
    </div>
</div>

<!-- Submissions Data Table -->
<div class="bg-white dark:bg-slate-900 rounded-[3px] border border-gray-200 dark:border-slate-700 shadow-sm overflow-hidden transition-colors duration-200">
    <div class="overflow-x-auto overflow-y-auto max-h-[calc(100vh-260px)] min-h-[300px]">
        <table class="w-full text-left text-sm inter whitespace-nowrap relative" id="results-table">
            <thead class="bg-gray-50 dark:bg-slate-800 text-gray-500 dark:text-gray-400 font-medium border-y border-gray-200 dark:border-slate-700">
                <tr>
                    <th class="px-6 py-4 w-10">
                        <input type="checkbox" id="select-all-results" class="rounded border-gray-300 dark:border-slate-600 text-primary focus:ring-primary/20 cursor-pointer">
                    </th>
                    <th class="px-6 py-4">Student Name</th>
                    <th class="px-6 py-4">Matric / Reg No</th>
                    <?php if ($exam['isLocationRestricted']): ?>
                        <th class="px-6 py-4">Location Check</th>
                    <?php endif; ?>
                    <th class="px-6 py-4">Status & Proctoring</th>
                    <th class="px-6 py-4 text-right sticky right-0 bg-gray-50 dark:bg-slate-800 z-30 shadow-[-4px_0_6px_-2px_rgba(0,0,0,0.05)] border-l border-gray-200 dark:border-slate-700">Action</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100 dark:divide-slate-700/50" id="results-tbody">
                <?php if (empty($results)): ?>
                <tr id="empty-row">
                    <td colspan="<?= 5 + ($exam['isLocationRestricted'] ? 1 : 0) ?>" class="px-6 py-16 text-center text-gray-500 dark:text-gray-400">
                        <div class="flex flex-col items-center justify-center">
                            <div class="w-12 h-12 rounded-full bg-gray-100 dark:bg-slate-800 flex items-center justify-center mb-3 text-gray-400">
                                <i data-lucide="inbox" class="h-6 w-6"></i>
                            </div>
                            <p class="font-bold text-gray-700 dark:text-gray-300">No submissions yet</p>
                            <p class="text-xs text-gray-400 mt-1">When students complete and submit their exams, results will show up here live.</p>
                        </div>
                    </td>
                </tr>
                <?php else: ?>
                    <?php foreach ($results as $res): 
                        $tabSwitches   = (int)($res['tabSwitchCount'] ?? 0);
                        $isGeoVerified = (bool)($res['isLocationVerified'] ?? 1);
                        $dist          = isset($res['distanceMeters']) && $res['distanceMeters'] !== null ? round($res['distanceMeters']) . 'm away' : 'In zone';
                        $answers       = json_decode($res['answers'] ?? '{}', true) ?: [];
                        
                        // Check how many theory questions have been graded
                        $gradedCount = 0;
                        foreach ($theoryQuestions as $tq) {
                            $key = "q_{$tq['id']}";
                            if (isset($answers[$key]['finalScore'])) $gradedCount++;
                        }
                        $theoryTotal   = count($theoryQuestions);
                        $allGraded     = $hasTheory && ($gradedCount === $theoryTotal);
                        $needsGrading  = $hasTheory && $gradedCount === 0;
                    ?>
                    <!-- Main Result Row -->
                    <tr class="hover:bg-gray-50 dark:hover:bg-slate-800/50 transition-colors searchable-row"
                        data-name="<?= strtolower(htmlspecialchars($res['fullName'])) ?>"
                        data-matric="<?= strtolower(htmlspecialchars($res['matricNo'] ?: '')) ?>"
                        data-status="<?= $res['status'] === 'Completed' ? 'completed' : 'live' ?>"
                        data-geo="<?= $isGeoVerified ? 'geo-verified' : 'geo-flagged' ?>"
                        data-tab="<?= $tabSwitches > 0 ? 'violations' : 'clean' ?>"
                        data-grading="<?= $needsGrading ? 'needs-grading' : ($allGraded ? 'graded' : 'partial') ?>"
                        
                        data-export-name="<?= htmlspecialchars($res['fullName']) ?>"
                        data-export-email="<?= htmlspecialchars($res['email']) ?>"
                        data-export-matric="<?= htmlspecialchars($res['matricNo'] ?: 'N/A') ?>"
                        data-export-level="<?= htmlspecialchars($res['level'] ?: 'N/A') ?>"
                        data-export-score="<?= round($res['score'], 1) ?>"
                        data-export-status="<?= $res['status'] === 'Completed' ? 'Completed' : 'In Progress' ?>"
                        data-export-geo="<?= $isGeoVerified ? 'Verified' : 'Flagged' ?>"
                        data-export-tab="<?= $tabSwitches ?>"
                        data-export-date="<?= $res['status'] === 'Completed' ? date('Y-m-d H:i', strtotime($res['createdAt'])) : 'Live' ?>"
                        id="row-<?= $res['id'] ?>">
                        
                        <td class="px-6 py-4">
                            <input type="checkbox" class="result-checkbox rounded border-gray-300 dark:border-slate-600 text-primary focus:ring-primary/20 cursor-pointer" value="<?= $res['id'] ?>">
                        </td>

                        <td class="px-6 py-4">
                            <div class="font-bold text-gray-900 dark:text-white"><?= htmlspecialchars($res['fullName']) ?></div>
                        </td>

                        <td class="px-6 py-4 text-gray-500 dark:text-gray-400">
                            <div class="flex flex-col gap-1.5 items-start">
                                <span><?= htmlspecialchars($res['matricNo'] ?: 'N/A') ?></span>
                                <?php if (!empty($res['level'])): 
                                    $levelColor = 'bg-gray-50 text-gray-700 border-gray-200';
                                    if ($res['level'] === '100L') $levelColor = 'bg-blue-50 text-blue-700 border-blue-200';
                                    elseif ($res['level'] === '200L') $levelColor = 'bg-green-50 text-green-700 border-green-200';
                                    elseif ($res['level'] === '300L') $levelColor = 'bg-purple-50 text-purple-700 border-purple-200';
                                    elseif ($res['level'] === '400L') $levelColor = 'bg-amber-50 text-amber-700 border-amber-200';
                                    elseif ($res['level'] === '500L') $levelColor = 'bg-pink-50 text-pink-700 border-pink-200';
                                    elseif ($res['level'] === 'PG') $levelColor = 'bg-indigo-50 text-indigo-700 border-indigo-200';
                                ?>
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-[3px] text-[10px] font-bold uppercase tracking-wider border <?= $levelColor ?>">
                                        <?= htmlspecialchars($res['level']) ?>
                                    </span>
                                <?php endif; ?>
                            </div>
                        </td>

                        <?php if ($exam['isLocationRestricted']): ?>
                        <td class="px-6 py-4">
                            <?php if ($isGeoVerified): ?>
                                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-semibold bg-green-50 text-green-700 border border-green-200">
                                    <i data-lucide="map-pin-check" class="h-3.5 w-3.5"></i> Verified (<?= $dist ?>)
                                </span>
                            <?php else: ?>
                                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-semibold bg-red-50 text-red-700 border border-red-200">
                                    <i data-lucide="map-pin-off" class="h-3.5 w-3.5"></i> Out of Zone (<?= $dist ?>)
                                </span>
                            <?php endif; ?>
                        </td>
                        <?php endif; ?>
                        
                        <td class="px-6 py-4">
                            <div class="flex items-center gap-2 flex-wrap">
                                <?php if ($res['status'] === 'Completed'): ?>
                                    <span class="inline-flex items-center px-2 py-0.5 rounded text-[10px] font-bold uppercase tracking-wider bg-gray-100 text-gray-700 border border-gray-200">
                                        Completed
                                    </span>
                                <?php else: ?>
                                    <span class="inline-flex items-center gap-1.5 px-2 py-0.5 rounded text-[11px] font-bold uppercase tracking-wider bg-blue-50 text-blue-600 border border-blue-200">
                                        <span class="w-1.5 h-1.5 rounded-full bg-blue-500 animate-pulse"></span> Live
                                    </span>
                                <?php endif; ?>
                                
                                <?php if ($tabSwitches > 0): ?>
                                    <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded text-xs font-bold bg-amber-50 text-amber-700 border border-amber-200" title="<?= $tabSwitches ?> tab switches detected">
                                        <i data-lucide="alert-triangle" class="h-3 w-3 text-amber-500"></i> <?= $tabSwitches ?> Violations
                                    </span>
                                <?php elseif (!$isGeoVerified): ?>
                                    <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded text-xs font-bold bg-red-50 text-red-700 border border-red-200" title="Submitted <?= $dist ?> from center">
                                        <i data-lucide="map-pin-off" class="h-3 w-3"></i> Geo Flag
                                    </span>
                                <?php else: ?>
                                    <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded text-xs font-medium text-gray-500 bg-gray-50 border border-gray-100">
                                        <i data-lucide="shield-check" class="h-3 w-3 text-green-500"></i> Clean
                                    </span>
                                <?php endif; ?>
                            </div>
                        </td>

                        <td class="px-6 py-4 text-right sticky right-0 bg-white dark:bg-slate-900 shadow-[-4px_0_6px_-2px_rgba(0,0,0,0.05)] border-l border-gray-50 dark:border-slate-800 z-10 transition-colors">
                            <div class="flex items-center justify-end gap-2">
                                <button onclick="openStudentDrawer(<?= $res['id'] ?>)" class="text-blue-500 hover:text-blue-700 transition-colors p-1" title="View Student Details">
                                    <i data-lucide="eye" class="h-4 w-4"></i>
                                </button>
                                <?php if ($hasTheory): ?>
                                <button onclick="openStudentDrawer(<?= $res['id'] ?>)" class="text-purple-400 hover:text-purple-600 transition-colors p-1" title="Grade Theory Answers">
                                    <i data-lucide="brain-circuit" class="h-4 w-4"></i>
                                </button>
                                <?php endif; ?>
                                <button onclick="resetExamAttempt(<?= $res['id'] ?>, '<?= addslashes(htmlspecialchars($res['fullName'])) ?>')" class="text-gray-400 hover:text-amber-500 transition-colors p-1" title="Reset Attempt (Allow Retake)">
                                    <i data-lucide="rotate-ccw" class="h-4 w-4"></i>
                                </button>
                                <button onclick="rejectStudent(<?= $res['id'] ?>, '<?= addslashes(htmlspecialchars($res['fullName'])) ?>')" class="text-gray-400 hover:text-red-600 dark:hover:text-red-400 transition-colors p-1" title="Reject / Ban Student">
                                    <i data-lucide="ban" class="h-4 w-4"></i>
                                </button>
                            </div>
                        </td>
                    </tr>


                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <!-- Pagination Footer -->
    <div class="p-4 border-t border-gray-200 dark:border-slate-700 flex flex-col sm:flex-row justify-between items-center gap-3">
        <p class="text-xs text-gray-500 dark:text-gray-400" id="results-table-info">Showing records</p>
        <div class="flex items-center gap-2">
            <button id="btn-prev" class="px-3 py-1.5 border border-gray-200 dark:border-slate-700 rounded-[3px] text-xs font-bold text-gray-600 dark:text-gray-400 hover:bg-gray-50 dark:hover:bg-slate-800 disabled:opacity-40 disabled:cursor-not-allowed transition-colors" onclick="changePage(-1)">Previous</button>
            <span id="page-indicator" class="text-xs font-bold text-gray-700 dark:text-gray-300 px-2">Page 1</span>
            <button id="btn-next" class="px-3 py-1.5 border border-gray-200 dark:border-slate-700 rounded-[3px] text-xs font-bold text-gray-600 dark:text-gray-400 hover:bg-gray-50 dark:hover:bg-slate-800 disabled:opacity-40 disabled:cursor-not-allowed transition-colors" onclick="changePage(1)">Next</button>
        </div>
    </div>
</div>

<script>
// =====================================
// DATA & CONFIG
// =====================================
const PAGE_SIZE    = 10;
let currentPage    = 1;
let filteredRows   = [];
const theoryQuestions = <?= json_encode($theoryQuestions) ?>;
const savedApiKey     = <?= json_encode($savedApiKey) ?>;

// Per-grader session storage for pending AI scores
const pendingAIScores = {}; // key: "resultId-questionId" => { score, feedback }

// =====================================
// TOAST NOTIFICATIONS
// =====================================
function showToast(message, type = 'info') {
    const toast = document.createElement('div');
    const isError = type === 'error' || message.toLowerCase().includes('error') || message.toLowerCase().includes('failed');
    toast.className = `fixed bottom-4 right-4 ${isError ? 'bg-red-600' : 'bg-gray-900'} text-white px-6 py-3 rounded shadow-xl z-[99999] transform transition-all translate-y-10 opacity-0 max-w-sm`;
    toast.innerHTML = `<div class="flex items-start gap-3"><i data-lucide="${isError ? 'alert-triangle' : 'info'}" class="h-5 w-5 shrink-0 mt-0.5"></i><span class="text-sm font-medium leading-relaxed">${message}</span></div>`;
    document.body.appendChild(toast);
    if (typeof lucide !== 'undefined') lucide.createIcons({root: toast});
    
    setTimeout(() => { toast.classList.remove('translate-y-10', 'opacity-0'); }, 10);
    setTimeout(() => { 
        toast.classList.add('translate-y-10', 'opacity-0'); 
        setTimeout(() => toast.remove(), 300);
    }, 4000);
}

// =====================================
// EXAM CONTROLS
// =====================================
function copyExamLink(id) {
    const baseUrl = window.location.origin + window.location.pathname.replace('/app/exam_view.php', '');
    const link    = baseUrl + '/exam/?id=' + id;
    if (navigator.clipboard && window.isSecureContext) {
        navigator.clipboard.writeText(link).then(() => showToast('Exam link copied: ' + link));
    } else {
        let ta = document.createElement("textarea"); ta.value = link;
        ta.style.position = "fixed"; ta.style.left = "-999999px";
        document.body.appendChild(ta); ta.focus(); ta.select();
        try { document.execCommand('copy'); showToast('Exam link copied: ' + link); } catch(e){}
        document.body.removeChild(ta);
    }
}

async function startExam(id, needsLocation) {
    const btn = document.getElementById('btn-start-exam') || document.getElementById('btn-reopen-exam');
    const ogHTML = btn.innerHTML;
    if (needsLocation) {
        btn.innerHTML = '<i data-lucide="loader-2" class="h-5 w-5 animate-spin"></i> Locating...';
        if(typeof lucide !== 'undefined') lucide.createIcons();
        btn.disabled = true;
        if (!navigator.geolocation) {
            showToast("Geolocation is not supported by your browser.");
            btn.innerHTML = ogHTML; btn.disabled = false; return;
        }
        navigator.geolocation.getCurrentPosition(
            async (pos) => await triggerExamStatus(id, 'Live', pos.coords.latitude, pos.coords.longitude, btn, ogHTML),
            (err) => { showToast("Location error: " + err.message); btn.innerHTML = ogHTML; btn.disabled = false; },
            { enableHighAccuracy: true }
        );
    } else {
        btn.innerHTML = '<i data-lucide="loader-2" class="h-5 w-5 animate-spin"></i> Starting...';
        if(typeof lucide !== 'undefined') lucide.createIcons();
        btn.disabled = true;
        await triggerExamStatus(id, 'Live', null, null, btn, ogHTML);
    }
}

async function stopExam(id) {
    if (!confirm("Are you sure you want to stop this exam?")) return;
    const btn = document.getElementById('btn-stop-exam');
    const ogHTML = btn.innerHTML;
    btn.innerHTML = '<i data-lucide="loader-2" class="h-5 w-5 animate-spin"></i> Stopping...';
    if(typeof lucide !== 'undefined') lucide.createIcons();
    btn.disabled = true;
    await triggerExamStatus(id, 'Completed', null, null, btn, ogHTML);
}

async function triggerExamStatus(id, status, lat, lng, btn, ogHTML) {
    const fd = new FormData();
    fd.append('id', id); fd.append('status', status);
    if (lat) fd.append('latitude', lat);
    if (lng) fd.append('longitude', lng);
    try {
        const res  = await fetch('../api/change_exam_status.php', { method: 'POST', body: fd });
        const data = await res.json();
        if (data.success) { window.location.reload(); }
        else { showToast('Error: ' + data.error); btn.innerHTML = ogHTML; btn.disabled = false; if(typeof lucide !== 'undefined') lucide.createIcons(); }
    } catch(e) { showToast('Network Error'); btn.innerHTML = ogHTML; btn.disabled = false; }
}

// =====================================
// TABLE PAGINATION & FILTERS
// =====================================
function applyFiltersAndRender() {
    const allRows = Array.from(document.querySelectorAll('#results-tbody tr.searchable-row'));
    const query   = document.getElementById('table-search-input').value.toLowerCase().trim();
    const statusFilter = document.getElementById('table-status-filter').value;
    const proctorFilter = document.getElementById('table-proctor-filter').value;

    filteredRows = allRows.filter(row => {
        const name    = row.getAttribute('data-name') || '';
        const matric  = row.getAttribute('data-matric') || '';
        const status  = row.getAttribute('data-status') || '';
        const tab     = row.getAttribute('data-tab') || '';
        const geo     = row.getAttribute('data-geo') || '';

        const matchesSearch = query === '' || name.includes(query) || matric.includes(query);
        
        let matchesStatus = true;
        if (statusFilter === 'completed') matchesStatus = status === 'completed';
        else if (statusFilter === 'live') matchesStatus = status === 'live';

        let matchesProctor = true;
        if (proctorFilter === 'clean') matchesProctor = tab === 'clean';
        else if (proctorFilter === 'violations') matchesProctor = tab === 'violations';
        else if (proctorFilter === 'geo-verified') matchesProctor = geo === 'geo-verified';
        else if (proctorFilter === 'geo-flagged') matchesProctor = geo === 'geo-flagged';

        return matchesSearch && matchesStatus && matchesProctor;
    });

    currentPage = 1;
    renderTable();
}

function renderTable() {
    const allRows = Array.from(document.querySelectorAll('#results-tbody tr.searchable-row'));
    allRows.forEach(row => row.style.display = 'none');

    const total      = filteredRows.length;
    const totalPages = Math.ceil(total / PAGE_SIZE) || 1;
    if (currentPage > totalPages) currentPage = totalPages;

    const start = (currentPage - 1) * PAGE_SIZE;
    const end   = start + PAGE_SIZE;
    filteredRows.forEach((row, i) => { if (i >= start && i < end) row.style.display = ''; });

    const info = document.getElementById('results-table-info');
    info.innerText = total === 0 ? 'No matching submissions found' : `Showing ${start + 1} to ${Math.min(end, total)} of ${total} entries`;

    document.getElementById('btn-prev').disabled = currentPage === 1;
    document.getElementById('btn-next').disabled = currentPage >= totalPages;
    document.getElementById('page-indicator').innerText = `Page ${currentPage} of ${totalPages}`;
    updateBulkSelectionState();
}

function changePage(delta) { currentPage += delta; renderTable(); }

// =====================================
// CHECKBOXES & BULK ACTIONS
// =====================================
function updateBulkSelectionState() {
    const checked  = document.querySelectorAll('.result-checkbox:checked');
    const bulkBar  = document.getElementById('bulk-actions-bar');
    const countSpan = document.getElementById('bulk-selected-count');
    if (countSpan) countSpan.innerText = checked.length;
    if (checked.length > 0) {
        bulkBar.classList.remove('hidden');
        setTimeout(() => bulkBar.classList.remove('opacity-0', 'translate-y-1'), 10);
    } else {
        bulkBar.classList.add('opacity-0', 'translate-y-1');
        setTimeout(() => bulkBar.classList.add('hidden'), 200);
    }
}

async function deleteSingleResult(id) {
    if (!confirm('Are you sure you want to delete this student submission?')) return;
    const fd = new FormData();
    fd.append('action', 'delete_result'); fd.append('id', id);
    try {
        const res = await fetch('../api/manage_result.php', { method: 'POST', body: fd });
        const data = await res.json();
        if (data.success) window.location.reload();
        else showToast('Error: ' + data.error);
    } catch(e) { showToast('Network Error'); }
}

async function bulkDeleteResults() {
    const checked = document.querySelectorAll('.result-checkbox:checked');
    if (checked.length === 0) return;
    if (!confirm(`Delete ${checked.length} submission(s)?`)) return;
    const ids = Array.from(checked).map(cb => cb.value);
    try {
        await Promise.all(ids.map(id => {
            const fd = new FormData(); fd.append('action', 'delete_result'); fd.append('id', id);
            return fetch('../api/manage_result.php', { method: 'POST', body: fd });
        }));
        window.location.reload();
    } catch(e) { showToast('Bulk delete error.'); }
}

// =====================================
// CSV EXPORT PREVIEW
// =====================================
let pendingCSVData = "";
let pendingCSVFilename = "";

function exportSchoolFormatCSV() {
    const rows = Array.from(document.querySelectorAll('#results-tbody tr.searchable-row'));
    let validRows = rows.filter(row => row.style.display !== 'none');
    
    if (validRows.length === 0) {
        showToast('No results to export for the current filter.');
        return; 
    }

    let csv = "S/N,MATRIC NO,NAME,TEST\n";
    let sn = 1;
    validRows.forEach(row => {
        const name   = row.getAttribute('data-export-name') || '';
        const matric = row.getAttribute('data-export-matric') || '';
        const score  = row.getAttribute('data-export-score') || '';
        
        csv += `"${sn}","${matric.replace(/"/g,'""')}","${name.replace(/"/g,'""')}","${score}"\n`;
        sn++;
    });

    const title = document.querySelector('h1')?.innerText.replace(/[^a-z0-9]/gi, '_').toLowerCase() || 'exam';
    pendingCSVData = csv;
    pendingCSVFilename = `${title}_school_format.csv`;
    
    // Generate Preview Table for School Format
    let previewHTML = `<table class="w-full text-left text-xs whitespace-nowrap">
        <thead class="bg-gray-50 text-gray-500 font-medium sticky top-0">
            <tr>
                <th class="px-4 py-2">S/N</th>
                <th class="px-4 py-2">Matric</th>
                <th class="px-4 py-2">Name</th>
                <th class="px-4 py-2">TEST</th>
            </tr>
        </thead><tbody class="divide-y divide-gray-100">`;
        
    let pSn = 1;
    validRows.forEach(row => {
        const name   = row.getAttribute('data-export-name') || '';
        const matric = row.getAttribute('data-export-matric') || '';
        const score  = row.getAttribute('data-export-score') || '';
        
        previewHTML += `
            <tr class="hover:bg-gray-50">
                <td class="px-4 py-2 text-gray-500">${pSn}</td>
                <td class="px-4 py-2 font-medium text-gray-900">${matric}</td>
                <td class="px-4 py-2 text-gray-700">${name}</td>
                <td class="px-4 py-2 font-bold text-blue-600">${score}</td>
            </tr>`;
        pSn++;
    });
    previewHTML += `</tbody></table>`;
    
    document.getElementById('csv-preview-count').textContent = `Showing ${validRows.length} rows (School Format)`;
    document.getElementById('csv-preview-table-container').innerHTML = previewHTML;
    document.getElementById('csv-preview-note').style.display = 'none'; // Hide the "additional columns" note
    
    document.getElementById('csv-preview-modal').classList.remove('hidden');
    document.getElementById('csv-preview-modal').classList.add('flex');
}

function exportResultsCSV() {
    const rows = Array.from(document.querySelectorAll('#results-tbody tr.searchable-row'));
    let validRows = rows.filter(row => row.style.display !== 'none');
    
    if (validRows.length === 0) { 
        showToast('No submissions to export in the current view.'); 
        return; 
    }

    let csv = "Student Name,Email,Matric Number,Level,Score,Status,Geofence,Tab Violations,Submitted\n";
    let previewHTML = `<table class="w-full text-left text-xs whitespace-nowrap">
        <thead class="bg-gray-50 text-gray-500 font-medium sticky top-0">
            <tr>
                <th class="px-4 py-2">Name</th>
                <th class="px-4 py-2">Matric</th>
                <th class="px-4 py-2">Level</th>
                <th class="px-4 py-2">Score</th>
                <th class="px-4 py-2">Status</th>
            </tr>
        </thead><tbody class="divide-y divide-gray-100">`;

    validRows.forEach(row => {
        const name   = row.getAttribute('data-export-name') || '';
        const email  = row.getAttribute('data-export-email') || '';
        const matric = row.getAttribute('data-export-matric') || '';
        const level  = row.getAttribute('data-export-level') || 'N/A';
        const score  = row.getAttribute('data-export-score') || '';
        const status = row.getAttribute('data-export-status') || '';
        const geo    = row.getAttribute('data-export-geo') || '';
        const tab    = row.getAttribute('data-export-tab') || '';
        const date   = row.getAttribute('data-export-date') || '';
        
        csv += `"${name.replace(/"/g,'""')}","${email.replace(/"/g,'""')}","${matric.replace(/"/g,'""')}","${level}","${score}","${status}","${geo}","${tab}","${date}"\n`;

        previewHTML += `
            <tr class="hover:bg-gray-50">
                <td class="px-4 py-2 font-medium text-gray-900">${name}</td>
                <td class="px-4 py-2 text-gray-500">${matric}</td>
                <td class="px-4 py-2 text-gray-500">${level}</td>
                <td class="px-4 py-2 font-bold ${status === 'Pass' ? 'text-green-600' : (status === 'Fail' ? 'text-red-500' : 'text-blue-500')}">${score}</td>
                <td class="px-4 py-2 text-gray-500">${status}</td>
            </tr>`;
    });
    
    previewHTML += `</tbody></table>`;
    
    pendingCSVData = "data:text/csv;charset=utf-8," + encodeURIComponent(csv);
    
    document.getElementById('csv-preview-count').textContent = `Showing ${validRows.length} rows to export`;
    document.getElementById('csv-preview-table-container').innerHTML = previewHTML;
    document.getElementById('csv-preview-note').style.display = 'block'; // Show the note
    
    document.getElementById('csv-preview-modal').classList.remove('hidden');
    document.getElementById('csv-preview-modal').classList.add('flex');
}

function confirmExportCSV() {
    const link = document.createElement('a');
    link.setAttribute('href', pendingCSVData);
    link.setAttribute('download', 'exam_results_<?= date('Y-m-d') ?>.csv');
    document.body.appendChild(link); link.click(); document.body.removeChild(link);
    closeCSVPreview();
}

function closeCSVPreview() {
    document.getElementById('csv-preview-modal').classList.add('hidden');
    document.getElementById('csv-preview-modal').classList.remove('flex');
}

// =====================================
// EXAM RETAKE / RESET
// =====================================
async function resetExamAttempt(resultId, studentName) {
    if (!confirm(`Are you sure you want to completely RESET the exam attempt for ${studentName}? This will permanently delete their current submission and allow them to take the exam again from the beginning.`)) {
        return;
    }
    
    try {
        const res = await fetch(`../api/reset_attempt.php`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ resultId })
        });
        const data = await res.json();
        
        if (data.success) {
            document.getElementById(`row-${resultId}`).remove();
            showToast(`${studentName}'s attempt has been reset successfully.`);
        } else {
            showToast(data.error || 'Failed to reset attempt.');
        }
    } catch (e) {
        showToast('An error occurred.');
    }
}

async function rejectStudent(resultId, studentName) {
    if (!confirm(`Are you sure you want to REJECT and BAN ${studentName} from this exam? They will be immediately locked out and unable to submit or retake.`)) {
        return;
    }
    
    try {
        const res = await fetch(`../api/reject_student.php`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ resultId })
        });
        const data = await res.json();
        
        if (data.success) {
            // Update the UI row to show rejected visually
            const row = document.getElementById(`row-${resultId}`);
            if (row) {
                const statusCell = row.querySelector('td:nth-child(' + (row.cells.length - 1) + ')');
                if (statusCell) {
                    statusCell.innerHTML = `<span class="inline-flex items-center px-2 py-0.5 rounded text-[10px] font-bold uppercase tracking-wider bg-red-100 text-red-700 border border-red-200">Rejected</span>`;
                }
            }
            showToast(`${studentName} has been successfully rejected from the exam.`);
        } else {
            showToast(data.error || 'Failed to reject student.');
        }
    } catch (e) {
        showToast('An error occurred.');
    }
}

// =====================================
// AI THEORY GRADER
// =====================================
function toggleGraderPanel(resultId) {
    const panel = document.getElementById('grader-panel-' + resultId);
    if (!panel) return;
    const isHidden = panel.classList.contains('hidden');
    // Close all open panels first
    document.querySelectorAll('[id^="grader-panel-"]').forEach(p => p.classList.add('hidden'));
    if (isHidden) {
        panel.classList.remove('hidden');
        panel.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
    }
    if(typeof lucide !== 'undefined') lucide.createIcons();
}

function getApiKey() {
    const inlineKeyEl = document.getElementById('inline-api-key');
    if (inlineKeyEl && inlineKeyEl.value.trim()) return inlineKeyEl.value.trim();
    return savedApiKey || '';
}


async function aiGradeAnswer(resultId, questionId, maxMarks) {
    const btn       = document.getElementById(`btn-ai-grade-${resultId}-${questionId}`);
    const resultEl  = document.getElementById(`ai-result-${resultId}-${questionId}`);
    const scoreEl   = document.getElementById(`ai-score-display-${resultId}-${questionId}`);
    const feedbackEl = document.getElementById(`ai-feedback-display-${resultId}-${questionId}`);
    const acceptBtn  = document.getElementById(`btn-accept-${resultId}-${questionId}`);

    // Get student's answer from the DOM
    const cardEl    = document.getElementById(`grader-card-${resultId}-${questionId}`);
    const answerEl  = cardEl?.querySelector('.bg-gray-50 p.text-sm');
    const studentAns = answerEl?.innerText?.trim() || '';

    if (!studentAns || studentAns === 'No answer submitted') {
        showToast('No student answer to grade.');
        return;
    }

    // Get question details from theoryQuestions array
    const question = theoryQuestions.find(q => q.id == questionId);
    if (!question) { showToast('Question not found.'); return; }

    const apiKey = getApiKey();
    if (!apiKey) {
        showToast('Please enter your Gemini API key in the notice box above.');
        return;
    }

    const ogHTML = btn.innerHTML;
    btn.innerHTML = '<i data-lucide="loader-2" class="h-3.5 w-3.5 animate-spin"></i> Gemini is reading...';
    btn.disabled  = true;
    if(typeof lucide !== 'undefined') lucide.createIcons();

    const fd = new FormData();
    fd.append('questionText',  question.text);
    fd.append('rubric',        question.correctAnswer || '');
    fd.append('studentAnswer', studentAns);
    fd.append('maxMarks',      maxMarks);
    fd.append('resultId',      resultId);
    fd.append('questionId',    questionId);
    fd.append('geminiApiKey',  apiKey);

    try {
        const res  = await fetch('../api/ai_grade_theory.php', { method: 'POST', body: fd });
        const data = await res.json();

        if (data.success) {
            // Store pending grade
            pendingAIScores[`${resultId}-${questionId}`] = { score: data.score, feedback: data.feedback };

            // Update display
            scoreEl.innerText   = `${data.score}/${maxMarks}`;
            feedbackEl.innerText = `"${data.feedback}"`;
            resultEl.classList.remove('hidden');

            // Also pre-fill manual input
            const manualInput = document.getElementById(`manual-score-${resultId}-${questionId}`);
            if (manualInput) manualInput.value = data.score;

            btn.innerHTML = '<i data-lucide="brain-circuit" class="h-3.5 w-3.5"></i> Re-Grade with AI';
        } else {
            showToast('AI Grading Error: ' + data.error);
            btn.innerHTML = ogHTML;
        }
    } catch(e) {
        showToast('Network error during AI grading.');
        btn.innerHTML = ogHTML;
    }
    
    btn.disabled = false;
    if(typeof lucide !== 'undefined') lucide.createIcons();
}

async function acceptAIGrade(resultId, questionId, maxMarks) {
    const pending = pendingAIScores[`${resultId}-${questionId}`];
    if (!pending) { showToast('No AI grade pending. Please grade first.'); return; }

    const acceptBtn = document.getElementById(`btn-accept-${resultId}-${questionId}`);
    const ogHTML    = acceptBtn.innerHTML;
    acceptBtn.innerHTML = '<i data-lucide="loader-2" class="h-3 w-3 animate-spin"></i>';
    acceptBtn.disabled  = true;
    if(typeof lucide !== 'undefined') lucide.createIcons();

    const fd = new FormData();
    fd.append('resultId',   resultId);
    fd.append('questionId', questionId);
    fd.append('score',      pending.score);
    fd.append('feedback',   pending.feedback);
    fd.append('source',     'ai');

    try {
        const res  = await fetch('../api/save_theory_grade.php', { method: 'POST', body: fd });
        const data = await res.json();

        if (data.success) {
            showGradeSuccessUI(resultId, questionId, pending.score, maxMarks, pending.feedback, 'ai');
        } else {
            showToast('Error saving grade: ' + data.error);
            acceptBtn.innerHTML = ogHTML; acceptBtn.disabled = false;
        }
    } catch(e) {
        showToast('Network error saving grade.');
        acceptBtn.innerHTML = ogHTML; acceptBtn.disabled = false;
    }
}

async function saveManualGrade(resultId, questionId, maxMarks) {
    const input = document.getElementById(`manual-score-${resultId}-${questionId}`);
    const score = parseFloat(input?.value ?? '');

    if (isNaN(score) || score < 0 || score > maxMarks) {
        showToast(`Please enter a score between 0 and ${maxMarks}.`);
        return;
    }

    const saveBtn = input.parentElement.querySelector('button[onclick^="saveManualGrade"]');
    const ogHTML  = saveBtn ? saveBtn.innerHTML : '';
    if (saveBtn) { saveBtn.innerHTML = '<i data-lucide="loader-2" class="h-3 w-3 animate-spin"></i>'; saveBtn.disabled = true; }
    if(typeof lucide !== 'undefined') lucide.createIcons();

    const fd = new FormData();
    fd.append('resultId',   resultId);
    fd.append('questionId', questionId);
    fd.append('score',      score);
    fd.append('feedback',   '');
    fd.append('source',     'manual');

    try {
        const res  = await fetch('../api/save_theory_grade.php', { method: 'POST', body: fd });
        const data = await res.json();

        if (data.success) {
            showGradeSuccessUI(resultId, questionId, score, maxMarks, 'Manually graded by instructor.', 'manual');
        } else {
            showToast('Error saving grade: ' + data.error);
            if (saveBtn) { saveBtn.innerHTML = ogHTML; saveBtn.disabled = false; }
        }
    } catch(e) {
        showToast('Network error saving grade.');
        if (saveBtn) { saveBtn.innerHTML = ogHTML; saveBtn.disabled = false; }
    }
}

function showGradeSuccessUI(resultId, questionId, score, maxMarks, feedback, source) {
    const card = document.getElementById(`grader-card-${resultId}-${questionId}`);
    if (!card) return;

    // Update the score display in card header
    let headerRight = card.querySelector('.shrink-0');
    if (!headerRight) {
        headerRight = document.createElement('div');
        headerRight.className = 'shrink-0 text-right';
        card.querySelector('.flex.items-start').appendChild(headerRight);
    }
    headerRight.innerHTML = `
        <span class="text-lg font-bold text-green-600 dark:text-green-400 block">${score}/${maxMarks}</span>
        <span class="text-[10px] font-bold uppercase ${source === 'ai' ? 'text-purple-500' : 'text-blue-500'}">${source === 'ai' ? '🤖 AI Graded' : '✏️ Manual'}</span>
    `;

    // Update feedback area
    let feedbackArea = card.querySelector('.bg-purple-50');
    if (!feedbackArea && feedback) {
        const rubricArea = card.querySelector('.bg-blue-50');
        const feedbackDiv = document.createElement('div');
        feedbackDiv.className = 'bg-purple-50 dark:bg-purple-950/30 rounded-[3px] p-3 mb-3 border border-purple-100 dark:border-purple-900/40';
        feedbackDiv.innerHTML = `<span class="block text-[10px] font-bold uppercase text-purple-400 mb-1">AI Feedback</span><p class="text-xs text-purple-800 dark:text-purple-300">${feedback}</p>`;
        if (rubricArea) rubricArea.insertAdjacentElement('afterend', feedbackDiv);
    }

    // Flash success state on action area
    const actionsArea = document.getElementById(`grader-actions-${resultId}-${questionId}`);
    if (actionsArea) {
        actionsArea.innerHTML = `
            <span class="inline-flex items-center gap-1.5 text-xs text-green-700 dark:text-green-300 font-bold bg-green-50 dark:bg-green-950/30 border border-green-200 dark:border-green-800 px-3 py-1.5 rounded-[3px]">
                <i data-lucide="check-circle-2" class="h-3.5 w-3.5"></i> Saved — Score: ${score}/${maxMarks}
            </span>
            <button onclick="aiGradeAnswer('${resultId}', '${questionId}', ${maxMarks})"
                    id="btn-ai-grade-${resultId}-${questionId}"
                    class="text-purple-600 hover:text-purple-800 text-xs font-bold underline transition-colors">
                Re-Grade with AI
            </button>
        `;
        if(typeof lucide !== 'undefined') lucide.createIcons();
    }
}

async function gradeAllTheory() {
    const panels = document.querySelectorAll('[id^="grader-panel-"]');
    if (panels.length === 0) { showToast('No submissions with theory questions found.'); return; }
    showToast('Opening AI Grader for all submissions. Please grade each one individually — click "Grade Theory" on each row.');
}
// =====================================
// INIT
// =====================================
document.addEventListener('DOMContentLoaded', () => {
    const selectAll = document.getElementById('select-all-results');
    if (selectAll) {
        selectAll.addEventListener('change', (e) => {
            document.querySelectorAll('.result-checkbox').forEach(cb => {
                if (cb.closest('tr').style.display !== 'none') cb.checked = e.target.checked;
            });
            updateBulkSelectionState();
        });
    }
    document.querySelectorAll('.result-checkbox').forEach(cb => {
        cb.addEventListener('change', () => {
            updateBulkSelectionState();
            if (!cb.checked && selectAll) selectAll.checked = false;
        });
    });
    document.getElementById('table-search-input')?.addEventListener('input', applyFiltersAndRender);
    document.getElementById('table-status-filter')?.addEventListener('change', applyFiltersAndRender);
    document.getElementById('table-proctor-filter')?.addEventListener('change', applyFiltersAndRender);
    applyFiltersAndRender();
    if(typeof lucide !== 'undefined') lucide.createIcons();

    // =====================================
    // LIVE RESULTS POLLING
    // =====================================
    <?php if ($exam['status'] === 'Live'): ?>
    const currentResultCount = <?= count($results) ?>;
    const examInternalId = <?= (int)$exam['id'] ?>;
    
    setInterval(async () => {
        try {
            const res = await fetch(`../api/check_new_results.php?examId=${examInternalId}&currentCount=${currentResultCount}`);
            if (!res.ok) return;
            const data = await res.json();
            
            if (data.newResults) {
                // Check if the lecturer is currently grading someone (a panel is open) or selecting checkboxes
                const openPanels = document.querySelectorAll('tr[id^="grader-panel-"]:not(.hidden)');
                const checkedBoxes = document.querySelectorAll('.result-checkbox:checked');
                const isSearching = document.getElementById('table-search-input')?.value.trim().length > 0;

                if (openPanels.length === 0 && checkedBoxes.length === 0 && !isSearching) {
                    // Safe to auto-refresh!
                    location.reload();
                } else if (!document.getElementById('live-refresh-toast')) {
                    // They are busy grading/searching. Show a polite toast instead so we don't interrupt them.
                    const toast = document.createElement('button');
                    toast.id = 'live-refresh-toast';
                    toast.onclick = () => location.reload();
                    toast.className = 'fixed top-20 left-1/2 -translate-x-1/2 bg-blue-600 hover:bg-blue-700 text-white px-6 py-2.5 rounded-full font-bold shadow-lg shadow-blue-600/30 flex items-center gap-2 z-50 animate-bounce transition-colors text-sm';
                    toast.innerHTML = `<svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M21.5 2v6h-6M21.34 15.57a10 10 0 1 1-.59-8.36l5.67-5.67"/></svg>
                                       ${data.difference} New Submission(s) — Click to Refresh`;
                    document.body.appendChild(toast);
                }
            }
        } catch (err) {
            console.error('Polling error:', err);
        }
    }, 5000); // Check every 5 seconds for faster updates
    <?php endif; ?>
});
</script>
<!-- ── Student Details Drawer ── -->
<div id="student-drawer-backdrop" class="fixed inset-0 bg-gray-900/50 backdrop-blur-sm z-50 hidden opacity-0 transition-opacity duration-300" onclick="closeStudentDrawer()"></div>
<div id="student-drawer" class="fixed top-0 right-0 h-full w-full md:w-[600px] bg-white dark:bg-slate-900 shadow-2xl z-50 translate-x-full transition-transform duration-300 flex flex-col border-l border-gray-200 dark:border-slate-800">
    <div class="px-6 py-4 border-b border-gray-200 dark:border-slate-800 flex items-center justify-between bg-gray-50 dark:bg-slate-800/50">
        <div>
            <h3 class="font-bold text-gray-900 dark:text-white text-lg flex items-center gap-2">
                <i data-lucide="user-search" class="h-5 w-5 text-primary"></i> Student Result Details
            </h3>
            <p id="drawer-student-name" class="text-sm text-gray-500 dark:text-gray-400 mt-1">Loading...</p>
        </div>
        <button onclick="closeStudentDrawer()" class="p-2 hover:bg-gray-200 dark:hover:bg-slate-700 rounded-full transition-colors text-gray-500">
            <i data-lucide="x" class="h-5 w-5"></i>
        </button>
    </div>
    
    <div class="flex-1 overflow-y-auto p-6" id="drawer-content">
        <div class="flex items-center justify-center h-full text-gray-400 flex-col gap-3">
            <div class="spinner !border-gray-300 !border-t-primary"></div>
            <span>Fetching exam data...</span>
        </div>
    </div>
</div>

<script>
// =====================================
// DRAWER LOGIC
// =====================================
const drawer = document.getElementById('student-drawer');
const drawerBackdrop = document.getElementById('student-drawer-backdrop');
const drawerContent = document.getElementById('drawer-content');
const drawerName = document.getElementById('drawer-student-name');

function closeStudentDrawer() {
    drawer.classList.add('translate-x-full');
    drawerBackdrop.classList.remove('opacity-100');
    setTimeout(() => drawerBackdrop.classList.add('hidden'), 300);
}

async function openStudentDrawer(resultId) {
    drawerBackdrop.classList.remove('hidden');
    setTimeout(() => drawerBackdrop.classList.add('opacity-100'), 10);
    drawer.classList.remove('translate-x-full');
    
    drawerName.textContent = 'Loading...';
    drawerContent.innerHTML = `
        <div class="flex items-center justify-center h-32 text-gray-400 flex-col gap-3">
            <div class="spinner !border-gray-300 !border-t-primary"></div>
            <span>Fetching exam data...</span>
        </div>
    `;

    try {
        const res = await fetch(`../api/get_student_result.php?resultId=${resultId}`);
        const data = await res.json();
        
        if (data.error) {
            drawerContent.innerHTML = `<div class="p-4 bg-red-50 text-red-600 rounded-[3px] border border-red-200"><i data-lucide="alert-triangle" class="inline h-4 w-4 mr-2"></i>${data.error}</div>`;
            lucide.createIcons();
            return;
        }

        drawerName.textContent = `${data.student.name} (${data.student.matric})`;
        
        let html = `
            <div class="grid grid-cols-2 gap-4 mb-8">
                <div class="bg-gray-50 dark:bg-slate-800/50 p-4 rounded-[4px] border border-gray-100 dark:border-slate-800">
                    <p class="text-[10px] uppercase font-bold text-gray-400 tracking-wider mb-1">Final Score</p>
                    <p class="text-2xl font-black ${data.result.score >= <?= $exam['passMark'] ?> ? 'text-green-600' : 'text-red-500'}">
                        ${data.result.score} <span class="text-sm text-gray-400 font-bold">/ <?= $totalExamMarks ?></span>
                    </p>
                </div>
                <div class="bg-gray-50 dark:bg-slate-800/50 p-4 rounded-[4px] border border-gray-100 dark:border-slate-800">
                    <p class="text-[10px] uppercase font-bold text-gray-400 tracking-wider mb-1">Status</p>
                    <p class="text-lg font-bold text-gray-900 dark:text-white">${data.result.status}</p>
                </div>
                <div class="bg-amber-50/50 dark:bg-amber-950/20 p-4 rounded-[4px] border border-amber-100 dark:border-amber-900/30">
                    <p class="text-[10px] uppercase font-bold text-amber-500 tracking-wider mb-1">Tab Switches</p>
                    <p class="text-lg font-bold text-amber-700 dark:text-amber-400">${data.result.tabSwitches}</p>
                </div>
                <div class="bg-gray-50 dark:bg-slate-800/50 p-4 rounded-[4px] border border-gray-100 dark:border-slate-800">
                    <p class="text-[10px] uppercase font-bold text-gray-400 tracking-wider mb-1">Submitted At</p>
                    <p class="text-sm font-bold text-gray-900 dark:text-white mt-1">${new Date(data.result.createdAt).toLocaleString()}</p>
                </div>
            </div>
            
            <h4 class="font-bold text-gray-900 dark:text-white mb-4 border-b border-gray-200 dark:border-slate-800 pb-2">Question Breakdown</h4>
            <div class="space-y-6 pb-20">
        `;

        data.answers.forEach((item, index) => {
            const q = item.question;
            const ans = item.studentAnswer;
            
            html += `<div class="border border-gray-200 dark:border-slate-700 rounded-[4px] overflow-hidden">
                        <div class="bg-gray-50 dark:bg-slate-800 px-4 py-2.5 border-b border-gray-200 dark:border-slate-700 flex justify-between items-center">
                            <span class="font-bold text-xs text-gray-600 dark:text-gray-300">Question ${index + 1} <span class="uppercase text-[10px] ml-2 text-primary bg-primary/10 px-1.5 py-0.5 rounded">${q.type}</span></span>
                            <span class="text-xs font-bold text-gray-500">${ans?.finalScore !== null && ans?.finalScore !== undefined ? ans.finalScore : '?'} / ${q.marks} Marks</span>
                        </div>
                        <div class="p-4 bg-white dark:bg-slate-900">
                            <p class="text-sm font-medium text-gray-800 dark:text-gray-200 mb-4">${q.text}</p>`;

            if (q.type === 'Objective') {
                const isCorrect = ans && q.correctAnswer.toLowerCase() === ans.answer.toLowerCase();
                html += `
                    <div class="grid gap-2 text-sm">
                        <div class="flex items-start gap-2">
                            <span class="text-gray-400 w-16 shrink-0 text-xs mt-0.5">Selected:</span>
                            <span class="font-semibold ${isCorrect ? 'text-green-600' : 'text-red-600'}">${ans?.answer || '<em>No Answer</em>'}</span>
                        </div>
                        ${!isCorrect ? `
                        <div class="flex items-start gap-2">
                            <span class="text-gray-400 w-16 shrink-0 text-xs mt-0.5">Correct:</span>
                            <span class="font-semibold text-green-600">${q.correctAnswer}</span>
                        </div>` : ''}
                    </div>
                `;
            } else {
                const isGraded = ans?.finalScore !== null && ans?.finalScore !== undefined;
                html += `
                    <div id="grader-card-${resultId}-${q.id}">
                        <div class="bg-gray-50 dark:bg-slate-800 p-3 rounded-[3px] text-sm text-gray-700 dark:text-gray-300 mb-3 border border-gray-200 dark:border-slate-700">
                            <span class="block text-[10px] font-bold uppercase text-gray-400 mb-1">Student's Answer</span>
                            <p class="text-sm">${ans?.answer ? ans.answer.replace(/\n/g, '<br>') : '<em>No Answer Provided</em>'}</p>
                        </div>
                `;
                
                if (q.correctAnswer) {
                    html += `
                        <div class="bg-blue-50 dark:bg-blue-950/30 rounded-[3px] p-3 mb-3 border border-blue-100 dark:border-blue-900/40">
                            <span class="block text-[10px] font-bold uppercase text-blue-400 mb-1">Model Answer / Rubric</span>
                            <p class="text-xs text-blue-800 dark:text-blue-300 leading-relaxed italic">${q.correctAnswer.replace(/\n/g, '<br>')}</p>
                        </div>
                    `;
                }

                if (ans?.aiFeedback) {
                    html += `
                        <div class="bg-purple-50 dark:bg-purple-950/30 p-3 rounded-[3px] border border-purple-100 dark:border-purple-900/50">
                            <span class="block text-[10px] uppercase font-bold text-purple-500 mb-1 flex items-center gap-1"><i data-lucide="sparkles" class="h-3 w-3"></i> AI Feedback</span>
                            <p class="text-xs text-purple-800 dark:text-purple-300 leading-relaxed">${ans.aiFeedback}</p>
                        </div>
                    `;
                }
                
                // Grading Action Area
                html += `<div class="flex flex-wrap items-center gap-3 pt-3 border-t border-gray-100 dark:border-slate-700 mt-2" id="grader-actions-${resultId}-${q.id}">`;
                if (ans?.answer) {
                    html += `
                        <button onclick="aiGradeAnswer('${resultId}', '${q.id}', ${q.marks})"
                                id="btn-ai-grade-${resultId}-${q.id}"
                                class="bg-purple-600 hover:bg-purple-700 text-white text-xs font-bold px-4 py-2 rounded-[3px] transition-colors flex items-center gap-1.5">
                            <i data-lucide="brain-circuit" class="h-3.5 w-3.5"></i>
                            ${isGraded ? 'Re-Grade with AI' : 'AI Grade This'}
                        </button>

                        <div id="ai-result-${resultId}-${q.id}" class="hidden flex items-center gap-3 flex-wrap">
                            <div class="bg-purple-50 dark:bg-purple-900/30 border border-purple-200 dark:border-purple-800 rounded-[3px] px-3 py-2 flex items-center gap-2">
                                <span class="text-xs text-purple-600 dark:text-purple-300 font-medium">AI Suggests:</span>
                                <span id="ai-score-display-${resultId}-${q.id}" class="font-bold text-purple-800 dark:text-purple-200 text-sm">–/${q.marks}</span>
                            </div>
                            <span id="ai-feedback-display-${resultId}-${q.id}" class="text-xs text-gray-600 dark:text-gray-400 italic max-w-xs"></span>
                            
                            <button onclick="acceptAIGrade('${resultId}', '${q.id}', ${q.marks})"
                                    id="btn-accept-${resultId}-${q.id}"
                                    class="bg-green-600 hover:bg-green-700 text-white text-xs font-bold px-3 py-1.5 rounded-[3px] transition-colors flex items-center gap-1">
                                <i data-lucide="check" class="h-3 w-3"></i> Accept
                            </button>
                        </div>

                        <div class="flex items-center gap-2">
                            <span class="text-xs text-gray-500">Manual:</span>
                            <input type="number" id="manual-score-${resultId}-${q.id}"
                                   min="0" max="${q.marks}" 
                                   value="${isGraded ? ans.finalScore : ''}"
                                   placeholder="0–${q.marks}"
                                   class="w-16 px-2 py-1.5 border border-gray-200 dark:border-slate-700 bg-white dark:bg-slate-800 rounded-[3px] text-xs text-center focus:outline-none focus:ring-2 focus:ring-primary/20">
                            <span class="text-xs text-gray-400">/ ${q.marks}</span>
                            <button onclick="saveManualGrade('${resultId}', '${q.id}', ${q.marks})"
                                    class="bg-blue-600 hover:bg-blue-700 text-white text-xs font-bold px-3 py-1.5 rounded-[3px] transition-colors flex items-center gap-1">
                                <i data-lucide="save" class="h-3 w-3"></i> Save
                            </button>
                        </div>
                    `;
                } else {
                    html += `<span class="text-xs text-gray-400 italic">No answer submitted — this question cannot be graded.</span>`;
                }
                html += `</div></div>`;
            }
            html += `</div></div>`;
        });

        html += `</div>`;
        drawerContent.innerHTML = html;
        lucide.createIcons();

    } catch (e) {
        drawerContent.innerHTML = `<div class="p-4 bg-red-50 text-red-600 rounded-[3px]">Error loading details.</div>`;
    }
}
</script>

<!-- 📊 CSV Preview Modal 📊 -->
<div id="csv-preview-modal" class="fixed inset-0 bg-gray-900/60 backdrop-blur-sm z-[100] hidden items-center justify-center p-4 opacity-100 transition-opacity">
    <div class="bg-white dark:bg-slate-900 rounded-xl shadow-2xl max-w-3xl w-full flex flex-col border border-gray-200 dark:border-slate-800 max-h-[85vh]">
        <div class="px-6 py-4 border-b border-gray-200 dark:border-slate-800 flex justify-between items-center bg-gray-50 dark:bg-slate-800/50 rounded-t-xl">
            <h3 class="font-bold text-gray-900 dark:text-white flex items-center gap-2">
                <i data-lucide="file-spreadsheet" class="h-5 w-5 text-green-600"></i> Export Preview
            </h3>
            <button onclick="closeCSVPreview()" class="text-gray-400 hover:text-gray-600 dark:hover:text-gray-200 transition-colors">
                <i data-lucide="x" class="h-5 w-5"></i>
            </button>
        </div>
        
        <div class="p-6 overflow-hidden flex flex-col flex-1">
            <p class="text-sm text-gray-500 dark:text-gray-400 mb-4 font-medium flex items-center gap-2">
                <i data-lucide="info" class="h-4 w-4"></i>
                <span id="csv-preview-count">Showing rows to export</span>
            </p>
            
            <div class="border border-gray-200 dark:border-slate-700 rounded-[3px] overflow-auto flex-1 bg-white dark:bg-slate-900 shadow-inner" id="csv-preview-table-container">
                <!-- Injected via JS -->
            </div>
            
            <p id="csv-preview-note" class="text-xs text-gray-400 mt-4 italic">
                Note: The actual downloaded CSV will contain additional detailed columns (Email, Tab Violations, Geofence Status, Timestamp) not shown in this quick preview.
            </p>
        </div>
        
        <div class="px-6 py-4 border-t border-gray-200 dark:border-slate-800 bg-gray-50 dark:bg-slate-800/50 rounded-b-xl flex justify-end gap-3">
            <button onclick="closeCSVPreview()" class="px-4 py-2 rounded-[3px] font-bold text-sm text-gray-600 dark:text-gray-300 hover:bg-gray-200 dark:hover:bg-slate-700 transition-colors">
                Cancel
            </button>
            <button onclick="confirmExportCSV()" class="px-4 py-2 rounded-[3px] font-bold text-sm bg-green-600 hover:bg-green-700 text-white shadow-md flex items-center gap-2 transition-colors">
                <i data-lucide="download" class="h-4 w-4"></i> Download Final CSV
            </button>
        </div>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>
