<?php
$pageTitle = 'Results & Analytics';
require_once 'includes/header.php';
?>

<div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4 mb-6">
    <div>
        <h2 class="text-xl font-bold text-gray-900 dark:text-white transition-colors duration-200">Results Analytics</h2>
        <p class="text-sm text-gray-500 dark:text-gray-400 inter mt-1 transition-colors duration-200">View detailed score breakdowns and anti-cheat infraction logs.</p>
    </div>
</div>

<?php
$stmt = $pdo->prepare("
    SELECT r.*, s.fullName, s.matricNo, e.title as examTitle, e.publicId as examPublicId, e.passMark
    FROM result r
    JOIN student s ON r.studentId = s.id
    JOIN exam e ON r.examId = e.id
    WHERE e.instructorId = ?
    ORDER BY r.createdAt DESC
");
$stmt->execute([$_SESSION['instructor_id']]);
$allResults = $stmt->fetchAll();
?>

<?php if (empty($allResults)): ?>
<div class="bg-white dark:bg-slate-900 rounded-[3px] border border-gray-200 dark:border-slate-700 shadow-sm p-12 text-center transition-colors duration-200">
    <i data-lucide="file-spreadsheet" class="h-12 w-12 text-gray-400 mx-auto mb-4"></i>
    <h3 class="text-lg font-bold text-gray-900 dark:text-white mb-2">No results to display</h3>
    <p class="text-gray-500 dark:text-gray-400 inter text-sm max-w-md mx-auto">Once students complete their exams via the PWA, their results and geofence/tab-lock logs will appear here.</p>
</div>
<?php else: ?>
<div class="bg-white dark:bg-slate-900 rounded-[3px] border border-gray-200 dark:border-slate-700 shadow-sm overflow-hidden transition-colors duration-200">
    <div class="overflow-x-auto">
        <table class="w-full text-left text-sm inter whitespace-nowrap">
            <thead class="bg-gray-50 dark:bg-slate-800 text-gray-500 dark:text-gray-400 font-medium border-b border-gray-200 dark:border-slate-700">
                <tr>
                    <th class="px-6 py-4">Student Name</th>
                    <th class="px-6 py-4">Matric / Reg No</th>
                    <th class="px-6 py-4">Exam</th>
                    <th class="px-6 py-4">Status</th>
                    <th class="px-6 py-4">Proctoring</th>
                    <th class="px-6 py-4 text-right">Action</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100 dark:divide-slate-700/50">
                <?php foreach ($allResults as $res): 
                    $isPass = $res['score'] >= $res['passMark'];
                    $tabSwitches = (int)($res['tabSwitchCount'] ?? 0);
                    $isGeoVerified = (bool)($res['isLocationVerified'] ?? 1);
                ?>
                <tr class="hover:bg-gray-50 dark:hover:bg-slate-800/50 transition-colors">
                    <td class="px-6 py-4 font-bold text-gray-900 dark:text-white">
                        <?= htmlspecialchars($res['fullName']) ?>
                    </td>
                    <td class="px-6 py-4 text-gray-500 dark:text-gray-400">
                        <?= htmlspecialchars($res['matricNo'] ?: 'N/A') ?>
                    </td>
                    <td class="px-6 py-4 text-gray-700 dark:text-gray-300 font-medium">
                        <?= htmlspecialchars($res['examTitle']) ?>
                    </td>
                    <td class="px-6 py-4">
                        <?php if ($res['status'] === 'Completed'): ?>
                            <span class="inline-flex items-center px-2 py-0.5 rounded text-[10px] font-bold uppercase tracking-wider <?= $isPass ? 'bg-green-50 text-green-700 border border-green-200' : 'bg-red-50 text-red-700 border border-red-200' ?>">
                                <?= $isPass ? 'Pass' : 'Fail' ?>
                            </span>
                        <?php else: ?>
                            <span class="inline-flex items-center gap-1.5 px-2 py-0.5 rounded text-[11px] font-bold uppercase tracking-wider bg-blue-50 text-blue-600 border border-blue-200">
                                <span class="w-1.5 h-1.5 rounded-full bg-blue-500 animate-pulse"></span> Live
                            </span>
                        <?php endif; ?>
                    </td>
                    <td class="px-6 py-4">
                        <?php if ($tabSwitches > 0): ?>
                            <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded text-xs font-bold bg-amber-50 text-amber-700 border border-amber-200">
                                <i data-lucide="alert-triangle" class="h-3.5 w-3.5 text-amber-500"></i> <?= $tabSwitches ?> Violations
                            </span>
                        <?php elseif (!$isGeoVerified): ?>
                            <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded text-xs font-bold bg-red-50 text-red-700 border border-red-200">
                                <i data-lucide="map-pin-off" class="h-3.5 w-3.5"></i> Geo Flag
                            </span>
                        <?php else: ?>
                            <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded text-xs font-medium text-gray-500 bg-gray-50 border border-gray-100">
                                <i data-lucide="check" class="h-3 w-3 text-green-500"></i> Clean
                            </span>
                        <?php endif; ?>
                    </td>
                    <td class="px-6 py-4 text-right">
                        <a href="exam_view.php?id=<?= urlencode($res['examPublicId']) ?>" class="text-[hsl(168,60%,22%)] hover:text-[hsl(168,60%,15%)] font-bold text-xs inline-flex items-center gap-1">
                            View Exam <i data-lucide="arrow-right" class="h-3 w-3"></i>
                        </a>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
<?php endif; ?>

<?php require_once 'includes/footer.php'; ?>
