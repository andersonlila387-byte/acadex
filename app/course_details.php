<?php
require_once '../db.php';
session_start();

if (!isset($_SESSION['instructor_id'])) {
    header('Location: ../login.php');
    exit;
}

$courseId = $_GET['id'] ?? null;
if (!$courseId) {
    header('Location: courses.php');
    exit;
}

// Fetch Course Info
$stmt = $pdo->prepare("SELECT * FROM course WHERE publicId = ? AND instructorId = ?");
$stmt->execute([$courseId, $_SESSION['instructor_id']]);
$course = $stmt->fetch();

if (!$course) {
    header('Location: courses.php');
    echo "<script>window.location.href = 'courses.php';</script>";
    exit;
}

$courseInternalId = $course['id'];
$pageTitle = htmlspecialchars($course['code']) . ' - Details';
require_once 'includes/header.php';

// Stats
$stmtStats = $pdo->prepare("
    SELECT 
        COUNT(DISTINCT e.id) as totalExams,
        COUNT(DISTINCT r.studentId) as totalStudents,
        AVG(r.score) as avgScore
    FROM exam e
    LEFT JOIN result r ON r.examId = e.id
    WHERE e.courseId = ?
");
$stmtStats->execute([$courseInternalId]);
$stats = $stmtStats->fetch();

// Exams List
$stmtExams = $pdo->prepare("
    SELECT e.*, 
           COUNT(r.id) as submissions,
           AVG(r.score) as avgScore
    FROM exam e
    LEFT JOIN result r ON r.examId = e.id
    WHERE e.courseId = ?
    GROUP BY e.id
    ORDER BY e.createdAt DESC
");
$stmtExams->execute([$courseInternalId]);
$exams = $stmtExams->fetchAll();

// Students List
$stmtStudents = $pdo->prepare("
    SELECT DISTINCT s.id, s.matricNo, s.fullName, s.level,
           COUNT(r.id) as examsTaken,
           AVG(r.score) as avgScore
    FROM Student s
    JOIN Result r ON r.studentId = s.id
    JOIN Exam e ON r.examId = e.id
    WHERE e.courseId = ?
    GROUP BY s.id
    ORDER BY s.fullName ASC
");
$stmtStudents->execute([$courseId]);
$students = $stmtStudents->fetchAll();
?>

<!-- Header -->
<div class="mb-6">
    <a href="courses.php" class="inline-flex items-center text-sm font-bold text-gray-500 hover:text-primary transition-colors mb-4">
        <i data-lucide="arrow-left" class="h-4 w-4 mr-1"></i> Back to Courses
    </a>
    <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4">
        <div>
            <div class="flex items-center gap-3 mb-1">
                <div class="h-10 w-10 bg-primary/10 rounded-[3px] flex items-center justify-center text-primary font-bold">
                    <?= substr(htmlspecialchars($course['code']), 0, 3) ?>
                </div>
                <h2 class="text-2xl font-bold text-gray-900 dark:text-white transition-colors duration-200">
                    <?= htmlspecialchars($course['code']) ?> - <?= htmlspecialchars($course['name']) ?>
                </h2>
            </div>
            <p class="text-sm text-gray-500 dark:text-gray-400 inter font-medium ml-13"><?= htmlspecialchars($course['level'] ?: 'General') ?> Level Module</p>
        </div>
        <div class="flex flex-wrap gap-3">
            <button onclick="openEditModal('<?= $course['publicId'] ?>', '<?= addslashes($course['code']) ?>', '<?= addslashes($course['name']) ?>', '<?= addslashes($course['level']) ?>')" class="bg-white dark:bg-slate-800 border border-gray-200 dark:border-slate-700 text-gray-700 dark:text-gray-300 hover:bg-gray-50 dark:hover:bg-slate-700 px-4 py-2 rounded-[3px] font-bold text-sm flex items-center gap-2 transition-all shadow-sm">
                <i data-lucide="settings" class="h-4 w-4"></i> Edit Course
            </button>
            <a href="exams.php?course_id=<?= $course['publicId'] ?>#new" class="bg-primary hover:bg-primary-hover text-white px-5 py-2 rounded-[3px] font-bold text-sm flex items-center gap-2 transition-all shadow-sm">
                <i data-lucide="plus" class="h-4 w-4"></i> New Exam
            </a>
        </div>
    </div>
</div>

<!-- Modal Overlay for Editing -->
<div id="course-modal" class="fixed inset-0 bg-gray-900/50 backdrop-blur-sm z-50 hidden flex items-center justify-center p-4 opacity-0 transition-opacity duration-200">
    <div class="bg-white dark:bg-slate-900 w-full max-w-md rounded-[3px] border border-gray-200 dark:border-slate-700 shadow-xl transform scale-95 transition-transform duration-200 p-6" id="course-modal-content">
        <div class="flex justify-between items-center mb-5">
            <h3 class="text-lg font-bold text-gray-900 dark:text-white">Edit Course</h3>
            <button onclick="closeModal()" class="text-gray-400 hover:text-gray-600 dark:hover:text-gray-300"><i data-lucide="x" class="h-5 w-5"></i></button>
        </div>
        <form id="course-form" onsubmit="saveCourse(event)">
            <input type="hidden" id="course-id" name="id" value="">
            <input type="hidden" name="action" value="edit">
            
            <div class="space-y-4">
                <div>
                    <label class="block text-sm font-bold text-gray-900 dark:text-white mb-2">Course Code</label>
                    <input type="text" id="course-code" name="code" required class="w-full px-4 py-2 bg-gray-50 dark:bg-slate-800 border border-gray-200 dark:border-slate-700 text-gray-900 dark:text-white rounded-[3px] text-sm focus:outline-none focus:ring-2 focus:ring-primary/20" />
                </div>
                <div>
                    <label class="block text-sm font-bold text-gray-900 dark:text-white mb-2">Course Name</label>
                    <input type="text" id="course-name" name="name" required class="w-full px-4 py-2 bg-gray-50 dark:bg-slate-800 border border-gray-200 dark:border-slate-700 text-gray-900 dark:text-white rounded-[3px] text-sm focus:outline-none focus:ring-2 focus:ring-primary/20" />
                </div>
                <div>
                    <label class="block text-sm font-bold text-gray-900 dark:text-white mb-2">Level</label>
                    <select id="course-level" name="level" class="w-full px-4 py-2 bg-gray-50 dark:bg-slate-800 border border-gray-200 dark:border-slate-700 text-gray-900 dark:text-white rounded-[3px] text-sm focus:outline-none focus:ring-2 focus:ring-primary/20">
                        <option value="100L">100 Level</option>
                        <option value="200L">200 Level</option>
                        <option value="300L">300 Level</option>
                        <option value="400L">400 Level</option>
                        <option value="500L">500 Level</option>
                        <option value="General">General / All</option>
                    </select>
                </div>
            </div>
            
            <div class="mt-6 flex justify-end gap-3">
                <button type="button" onclick="closeModal()" class="px-5 py-2 text-gray-500 font-bold text-sm hover:text-gray-900 dark:hover:text-white transition-colors">Cancel</button>
                <button type="submit" id="save-btn" class="bg-primary hover:bg-primary-hover text-white px-6 py-2 rounded-[3px] font-bold text-sm flex items-center gap-2 transition-colors">
                    Save Changes
                </button>
            </div>
        </form>
    </div>
</div>

<!-- Stats -->
<div class="grid grid-cols-1 sm:grid-cols-3 gap-6 mb-8">
    <div class="bg-white dark:bg-slate-900 rounded-[3px] border border-gray-200 dark:border-slate-700 shadow-sm p-5 transition-colors">
        <p class="text-sm font-medium text-gray-500 dark:text-gray-400 mb-1">Total Exams</p>
        <h4 class="text-3xl font-bold text-gray-900 dark:text-white"><?= $stats['totalExams'] ?></h4>
    </div>
    <div class="bg-white dark:bg-slate-900 rounded-[3px] border border-gray-200 dark:border-slate-700 shadow-sm p-5 transition-colors">
        <p class="text-sm font-medium text-gray-500 dark:text-gray-400 mb-1">Enrolled Students</p>
        <h4 class="text-3xl font-bold text-gray-900 dark:text-white"><?= $stats['totalStudents'] ?></h4>
    </div>
    <div class="bg-white dark:bg-slate-900 rounded-[3px] border border-gray-200 dark:border-slate-700 shadow-sm p-5 transition-colors">
        <p class="text-sm font-medium text-gray-500 dark:text-gray-400 mb-1">Average Score</p>
        <h4 class="text-3xl font-bold text-gray-900 dark:text-white"><?= round((float)$stats['avgScore'], 1) ?>%</h4>
    </div>
</div>

<!-- Tabs -->
<div class="mb-6 border-b border-gray-200 dark:border-slate-800">
    <nav class="-mb-px flex space-x-8" aria-label="Tabs">
        <button id="tab-exams" class="border-primary text-primary whitespace-nowrap py-4 px-1 border-b-2 font-bold text-sm transition-colors" onclick="switchTab('exams')">
            Course Exams
        </button>
        <button id="tab-students" class="border-transparent text-gray-500 dark:text-gray-400 hover:text-gray-700 dark:hover:text-gray-300 whitespace-nowrap py-4 px-1 border-b-2 font-medium text-sm transition-colors" onclick="switchTab('students')">
            Enrolled Students
        </button>
    </nav>
</div>

<!-- Tab Content: Exams -->
<div id="content-exams" class="block space-y-4">
    <?php if (empty($exams)): ?>
        <div class="bg-white dark:bg-slate-900 rounded-[3px] border border-gray-200 dark:border-slate-700 shadow-sm p-12 text-center transition-colors">
            <i data-lucide="file-text" class="h-12 w-12 text-gray-400 mx-auto mb-4"></i>
            <h3 class="text-lg font-bold text-gray-900 dark:text-white mb-2">No exams yet</h3>
            <p class="text-gray-500 dark:text-gray-400 inter text-sm">Create your first exam for this module to start grading.</p>
        </div>
    <?php else: ?>
        <div class="flex justify-between items-center mb-2">
            <div class="relative w-full sm:w-64">
                <i data-lucide="search" class="h-4 w-4 absolute left-3 top-2.5 text-gray-400"></i>
                <input type="text" placeholder="Search exams..." class="table-search w-full pl-9 pr-4 py-2 bg-white dark:bg-slate-900 border border-gray-200 dark:border-slate-700 rounded-[3px] text-sm focus:outline-none focus:ring-2 focus:ring-primary/20" data-target="exams-table">
            </div>
        </div>
        <div class="bg-white dark:bg-slate-900 rounded-[3px] border border-gray-200 dark:border-slate-700 shadow-sm overflow-hidden transition-colors">
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm inter whitespace-nowrap paginate-table" id="exams-table">
                    <thead class="bg-gray-50 dark:bg-slate-800 text-gray-500 dark:text-gray-400 font-medium border-b border-gray-200 dark:border-slate-700">
                        <tr>
                            <th class="px-6 py-4 w-10"><input type="checkbox" class="select-all rounded border-gray-300 text-primary focus:ring-primary/20"></th>
                            <th class="px-6 py-4">Title</th>
                            <th class="px-6 py-4">Status</th>
                            <th class="px-6 py-4">Submissions</th>
                            <th class="px-6 py-4">Avg Score</th>
                            <th class="px-6 py-4">Date</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 dark:divide-slate-700/50">
                        <?php foreach ($exams as $exam): ?>
                        <tr class="hover:bg-gray-50 dark:hover:bg-slate-800/50 transition-colors searchable-row">
                            <td class="px-6 py-4"><input type="checkbox" class="row-checkbox rounded border-gray-300 text-primary focus:ring-primary/20" value="<?= $exam['id'] ?>"></td>
                            <td class="px-6 py-4">
                                <a href="exam_view.php?id=<?= $exam['publicId'] ?>" class="text-gray-900 dark:text-white font-bold hover:text-primary transition-colors">
                                    <?= htmlspecialchars($exam['title']) ?>
                                </a>
                                <?php if ($exam['isLocationRestricted']): ?>
                                    <i data-lucide="map-pin" class="h-3 w-3 inline text-red-500 ml-1"></i>
                                <?php endif; ?>
                            </td>
                            <td class="px-6 py-4">
                                <?php 
                                $statusColors = [
                                    'Draft' => 'bg-gray-100 text-gray-700 dark:bg-slate-700 dark:text-gray-300',
                                    'Scheduled' => 'bg-amber-100 text-amber-700 dark:bg-amber-900/30 dark:text-amber-400',
                                    'Upcoming' => 'bg-amber-100 text-amber-700 dark:bg-amber-900/30 dark:text-amber-400',
                                    'Live' => 'bg-green-100 text-green-700 dark:bg-green-900/30 dark:text-green-400',
                                    'Completed' => 'bg-blue-100 text-blue-700 dark:bg-blue-900/30 dark:text-blue-400'
                                ];
                                $color = $statusColors[$exam['status']] ?? 'bg-gray-100 text-gray-700';
                                ?>
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[10px] font-bold uppercase tracking-wider <?= $color ?>">
                                    <?= htmlspecialchars($exam['status']) ?>
                                </span>
                            </td>
                            <td class="px-6 py-4 text-gray-500 dark:text-gray-400"><?= $exam['submissions'] ?></td>
                            <td class="px-6 py-4 font-medium text-gray-900 dark:text-white"><?= round((float)$exam['avgScore'], 1) ?>%</td>
                            <td class="px-6 py-4 text-gray-500 dark:text-gray-400"><?= date('M d, Y', strtotime($exam['createdAt'])) ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <div class="p-4 border-t border-gray-200 dark:border-slate-700 flex justify-between items-center pagination-controls" data-target="exams-table">
                <p class="text-sm text-gray-500 dark:text-gray-400" id="exams-table-info">Showing rows</p>
                <div class="flex gap-2">
                    <button class="px-3 py-1 border border-gray-200 dark:border-slate-700 rounded text-sm text-gray-600 dark:text-gray-400 hover:bg-gray-50 dark:hover:bg-slate-800 disabled:opacity-50 transition-colors" onclick="prevPage('exams-table')">Previous</button>
                    <button class="px-3 py-1 border border-gray-200 dark:border-slate-700 rounded text-sm text-gray-600 dark:text-gray-400 hover:bg-gray-50 dark:hover:bg-slate-800 disabled:opacity-50 transition-colors" onclick="nextPage('exams-table')">Next</button>
                </div>
            </div>
        </div>
    <?php endif; ?>
</div>

<!-- Tab Content: Students -->
<div id="content-students" class="hidden space-y-4">
    <?php if (empty($students)): ?>
        <div class="bg-white dark:bg-slate-900 rounded-[3px] border border-gray-200 dark:border-slate-700 shadow-sm p-12 text-center transition-colors">
            <i data-lucide="users" class="h-12 w-12 text-gray-400 mx-auto mb-4"></i>
            <h3 class="text-lg font-bold text-gray-900 dark:text-white mb-2">No students enrolled</h3>
            <p class="text-gray-500 dark:text-gray-400 inter text-sm">Students will appear here once they take an exam or you upload scores.</p>
        </div>
    <?php else: ?>
        <div class="flex justify-between items-center mb-2">
            <div class="relative w-full sm:w-64">
                <i data-lucide="search" class="h-4 w-4 absolute left-3 top-2.5 text-gray-400"></i>
                <input type="text" placeholder="Search students..." class="table-search w-full pl-9 pr-4 py-2 bg-white dark:bg-slate-900 border border-gray-200 dark:border-slate-700 rounded-[3px] text-sm focus:outline-none focus:ring-2 focus:ring-primary/20" data-target="students-table">
            </div>
            <button onclick="exportToCSV('students-table', '<?= addslashes($course['code']) ?>_students.csv')" class="bg-white dark:bg-slate-800 border border-gray-200 dark:border-slate-700 text-gray-700 dark:text-gray-300 hover:bg-gray-50 dark:hover:bg-slate-700 px-4 py-2 rounded-[3px] font-bold text-sm flex items-center gap-2 transition-all shadow-sm">
                <i data-lucide="download" class="h-4 w-4"></i> Export CSV
            </button>
        </div>
        <div class="bg-white dark:bg-slate-900 rounded-[3px] border border-gray-200 dark:border-slate-700 shadow-sm overflow-hidden transition-colors">
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm inter whitespace-nowrap paginate-table" id="students-table">
                    <thead class="bg-gray-50 dark:bg-slate-800 text-gray-500 dark:text-gray-400 font-medium border-b border-gray-200 dark:border-slate-700">
                        <tr>
                            <th class="px-6 py-4 w-10"><input type="checkbox" class="select-all rounded border-gray-300 text-primary focus:ring-primary/20"></th>
                            <th class="px-6 py-4">Matric / Reg No</th>
                            <th class="px-6 py-4">Full Name</th>
                            <th class="px-6 py-4">Level</th>
                            <th class="px-6 py-4">Exams Taken</th>
                            <th class="px-6 py-4">Avg Score</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 dark:divide-slate-700/50">
                        <?php foreach ($students as $stu): ?>
                        <tr class="hover:bg-gray-50 dark:hover:bg-slate-800/50 transition-colors searchable-row">
                            <td class="px-6 py-4"><input type="checkbox" class="row-checkbox rounded border-gray-300 text-primary focus:ring-primary/20" value="<?= $stu['id'] ?>"></td>
                            <td class="px-6 py-4 font-bold text-gray-900 dark:text-white"><?= htmlspecialchars($stu['matricNo'] ?: 'N/A') ?></td>
                            <td class="px-6 py-4 text-gray-500 dark:text-gray-400"><?= htmlspecialchars($stu['fullName']) ?></td>
                            <td class="px-6 py-4 text-gray-500 dark:text-gray-400"><?= htmlspecialchars($stu['level'] ?: 'Unknown') ?></td>
                            <td class="px-6 py-4 text-gray-500 dark:text-gray-400"><?= $stu['examsTaken'] ?></td>
                            <td class="px-6 py-4 font-medium text-gray-900 dark:text-white"><?= round((float)$stu['avgScore'], 1) ?>%</td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <div class="p-4 border-t border-gray-200 dark:border-slate-700 flex justify-between items-center pagination-controls" data-target="students-table">
                <p class="text-sm text-gray-500 dark:text-gray-400" id="students-table-info">Showing rows</p>
                <div class="flex gap-2">
                    <button class="px-3 py-1 border border-gray-200 dark:border-slate-700 rounded text-sm text-gray-600 dark:text-gray-400 hover:bg-gray-50 dark:hover:bg-slate-800 disabled:opacity-50 transition-colors" onclick="prevPage('students-table')">Previous</button>
                    <button class="px-3 py-1 border border-gray-200 dark:border-slate-700 rounded text-sm text-gray-600 dark:text-gray-400 hover:bg-gray-50 dark:hover:bg-slate-800 disabled:opacity-50 transition-colors" onclick="nextPage('students-table')">Next</button>
                </div>
            </div>
        </div>
    <?php endif; ?>
</div>

<script>
    // --- Tabs ---
    function switchTab(tab) {
        const examsTab = document.getElementById('tab-exams');
        const studentsTab = document.getElementById('tab-students');
        const examsContent = document.getElementById('content-exams');
        const studentsContent = document.getElementById('content-students');

        if (tab === 'exams') {
            examsTab.className = 'border-primary text-primary whitespace-nowrap py-4 px-1 border-b-2 font-bold text-sm transition-colors';
            studentsTab.className = 'border-transparent text-gray-500 dark:text-gray-400 hover:text-gray-700 dark:hover:text-gray-300 whitespace-nowrap py-4 px-1 border-b-2 font-medium text-sm transition-colors';
            examsContent.classList.remove('hidden');
            examsContent.classList.add('block');
            studentsContent.classList.add('hidden');
            studentsContent.classList.remove('block');
        } else {
            studentsTab.className = 'border-primary text-primary whitespace-nowrap py-4 px-1 border-b-2 font-bold text-sm transition-colors';
            examsTab.className = 'border-transparent text-gray-500 dark:text-gray-400 hover:text-gray-700 dark:hover:text-gray-300 whitespace-nowrap py-4 px-1 border-b-2 font-medium text-sm transition-colors';
            studentsContent.classList.remove('hidden');
            studentsContent.classList.add('block');
            examsContent.classList.add('hidden');
            examsContent.classList.remove('block');
        }
    }

    // --- Modal Logic ---
    const modal = document.getElementById('course-modal');
    const modalContent = document.getElementById('course-modal-content');
    const form = document.getElementById('course-form');

    function openEditModal(id, code, name, level) {
        document.getElementById('course-id').value = id;
        document.getElementById('course-code').value = code;
        document.getElementById('course-name').value = name;
        document.getElementById('course-level').value = level;
        modal.classList.remove('hidden');
        void modal.offsetWidth;
        modal.classList.remove('opacity-0');
        modalContent.classList.remove('scale-95');
    }

    function closeModal() {
        modal.classList.add('opacity-0');
        modalContent.classList.add('scale-95');
        setTimeout(() => modal.classList.add('hidden'), 200);
    }

    async function saveCourse(e) {
        e.preventDefault();
        const btn = document.getElementById('save-btn');
        const ogText = btn.innerHTML;
        btn.innerHTML = '<i data-lucide="loader-2" class="h-4 w-4 animate-spin"></i> Saving...';
        btn.disabled = true;
        lucide.createIcons();

        try {
            const res = await fetch('../api/manage_course.php', { method: 'POST', body: new FormData(form) });
            const data = await res.json();
            if (data.success) location.reload();
            else alert('Error: ' + data.error);
        } catch (err) {
            alert('Failed to save course.');
        } finally {
            btn.innerHTML = ogText;
            btn.disabled = false;
        }
    }

    // --- Table Multi-Select & Pagination ---
    const PAGE_SIZE = 10;
    const tableState = {};

    document.querySelectorAll('.paginate-table').forEach(table => {
        const id = table.id;
        const rows = Array.from(table.querySelectorAll('tbody tr'));
        tableState[id] = { page: 1, rows: rows, total: rows.length, query: '' };
        
        // Setup select-all
        const selectAll = table.querySelector('.select-all');
        const rowChecks = table.querySelectorAll('.row-checkbox');
        if (selectAll) {
            selectAll.addEventListener('change', (e) => {
                rowChecks.forEach(cb => {
                    if (cb.closest('tr').style.display !== 'none') cb.checked = e.target.checked;
                });
            });
            rowChecks.forEach(cb => {
                cb.addEventListener('change', () => {
                    if(!cb.checked) selectAll.checked = false;
                });
            });
        }
        
        renderTable(id);
    });

    // Setup search inputs
    document.querySelectorAll('.table-search').forEach(input => {
        input.addEventListener('input', (e) => {
            const targetId = e.target.getAttribute('data-target');
            if (tableState[targetId]) {
                tableState[targetId].query = e.target.value.toLowerCase();
                tableState[targetId].page = 1;
                renderTable(targetId);
            }
        });
    });

    function renderTable(id) {
        const state = tableState[id];
        
        const filteredRows = state.query === '' ? state.rows : state.rows.filter(row => {
            return row.innerText.toLowerCase().includes(state.query);
        });
        state.total = filteredRows.length;
        
        const start = (state.page - 1) * PAGE_SIZE;
        const end = start + PAGE_SIZE;
        
        state.rows.forEach(row => row.style.display = 'none');
        
        filteredRows.forEach((row, index) => {
            if (index >= start && index < end) row.style.display = '';
        });
        
        // Update controls
        const info = document.getElementById(id + '-info');
        if (info) {
            if (state.total === 0) info.innerText = 'No matching records found';
            else info.innerText = `Showing ${start + 1} to ${Math.min(end, state.total)} of ${state.total} entries`;
        }
        
        // Update buttons disabled state
        const controls = document.querySelector(`.pagination-controls[data-target="${id}"]`);
        if (controls) {
            const btns = controls.querySelectorAll('button');
            btns[0].disabled = state.page === 1;
            btns[1].disabled = state.page === Math.ceil(state.total / PAGE_SIZE) || state.total === 0;
        }
    }

    function prevPage(id) {
        if (tableState[id].page > 1) {
            tableState[id].page--;
            renderTable(id);
        }
    }

    function nextPage(id) {
        if (tableState[id].page < Math.ceil(tableState[id].total / PAGE_SIZE)) {
            tableState[id].page++;
            renderTable(id);
        }
    }

    function exportToCSV(tableId, filename) {
        const table = document.getElementById(tableId);
        let csv = [];
        // Only get headers, excluding the checkbox column
        const headers = Array.from(table.querySelectorAll('thead th')).slice(1).map(th => '"' + th.innerText.replace(/"/g, '""') + '"');
        csv.push(headers.join(','));
        
        // Only export rows that are visible (or you could export all filtered rows)
        // Let's export all rows that match current search query
        const state = tableState[tableId];
        const rowsToExport = state.query === '' ? state.rows : state.rows.filter(row => row.innerText.toLowerCase().includes(state.query));
        
        rowsToExport.forEach(row => {
            const cols = Array.from(row.querySelectorAll('td')).slice(1).map(td => '"' + td.innerText.replace(/"/g, '""') + '"');
            csv.push(cols.join(','));
        });
        
        const csvFile = new Blob([csv.join('\n')], {type: 'text/csv;charset=utf-8;'});
        const dl = document.createElement('a');
        dl.download = filename;
        dl.href = window.URL.createObjectURL(csvFile);
        dl.style.display = 'none';
        document.body.appendChild(dl);
        dl.click();
        document.body.removeChild(dl);
    }
</script>

<?php require_once 'includes/footer.php'; ?>
