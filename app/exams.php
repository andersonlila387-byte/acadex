<?php
session_start();
require_once '../db.php';
$isAjax = isset($_GET['ajax']);

if (!$isAjax) {
    $pageTitle = 'Manage Exams';
    require_once 'includes/header.php';
?>

<div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4 mb-6">
    <div>
        <h2 class="text-xl font-bold text-gray-900 dark:text-white transition-colors duration-200">Advanced Exam Builder</h2>
        <p class="text-sm text-gray-500 dark:text-gray-400 inter mt-1 transition-colors duration-200">Create tests with geofencing, randomization, and strict tab-locking.</p>
    </div>
    <a href="exam_builder.php" class="bg-primary hover:bg-primary-hover text-white px-5 py-2.5 rounded-[3px] font-bold flex items-center gap-2 transition-all shadow-sm">
        <i data-lucide="plus-circle" class="h-5 w-5"></i> Create New Exam
    </a>
</div>

<div id="exams-grid-container">
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            reloadGrid();
        });
    </script>
</div>

<?php
}

$isAjax = isset($_GET['ajax']);

$stmt = $pdo->prepare("
    SELECT e.*, c.code as courseCode, c.name as courseName,
           (SELECT COUNT(*) FROM result WHERE examId = e.id) as submissions
    FROM exam e 
    JOIN course c ON e.courseId = c.id 
    WHERE e.instructorId = ? 
    ORDER BY e.createdAt DESC
");
$stmt->execute([$_SESSION['instructor_id']]);
$exams = $stmt->fetchAll();

if ($isAjax) {
    if (empty($exams)) {
        echo '<div class="bg-white dark:bg-slate-900 rounded-[3px] border border-gray-200 dark:border-slate-700 shadow-sm p-12 text-center transition-colors duration-200">
                <i data-lucide="file-text" class="h-12 w-12 text-gray-400 mx-auto mb-4"></i>
                <h3 class="text-lg font-bold text-gray-900 dark:text-white mb-2">Build your first exam</h3>
                <p class="text-gray-500 dark:text-gray-400 inter text-sm max-w-md mx-auto">Set up your questions, define the geofence radius, and generate the secure PWA link for students.</p>
              </div>';
    } else {
        echo '<div class="flex justify-between items-center mb-4">
                <div class="relative w-full sm:w-64">
                    <i data-lucide="search" class="h-4 w-4 absolute left-3 top-2.5 text-gray-400"></i>
                    <input type="text" placeholder="Search exams..." class="table-search w-full pl-9 pr-4 py-2 bg-white dark:bg-slate-900 border border-gray-200 dark:border-slate-700 rounded-[3px] text-sm focus:outline-none focus:ring-2 focus:ring-primary/20" data-target="exams-table">
                </div>
                <div id="bulk-actions-exams-table" class="hidden transition-all duration-200 opacity-0 transform translate-y-1">
                    <button onclick="bulkDeleteExams()" class="bg-red-50 text-red-600 border border-red-100 hover:bg-red-100 px-4 py-2 rounded-[3px] text-sm font-bold transition-colors flex items-center gap-2">
                        <i data-lucide="trash-2" class="h-4 w-4"></i> Delete Selected (<span id="bulk-count-exams-table">0</span>)
                    </button>
                </div>
              </div>
              <div class="bg-white dark:bg-slate-900 rounded-[3px] border border-gray-200 dark:border-slate-700 shadow-sm overflow-hidden transition-colors duration-200">
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm inter whitespace-nowrap paginate-table" id="exams-table">
                        <thead class="bg-gray-50 dark:bg-slate-800 text-gray-500 dark:text-gray-400 font-medium border-b border-gray-200 dark:border-slate-700 transition-colors">
                            <tr>
                                <th class="px-6 py-4 w-10"><input type="checkbox" class="select-all rounded border-gray-300 text-primary focus:ring-primary/20"></th>
                                <th class="px-6 py-4">Exam Title</th>
                                <th class="px-6 py-4">Course</th>
                                <th class="px-6 py-4">Status</th>
                                <th class="px-6 py-4">Submissions</th>
                                <th class="px-6 py-4">Created Date</th>
                                <th class="px-6 py-4 text-right">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100 dark:divide-slate-700/50">';
        foreach ($exams as $exam) {
            $id = $exam['publicId'];
            $internalId = $exam['id'];
            $title = htmlspecialchars($exam['title']);
            $courseCode = htmlspecialchars($exam['courseCode']);
            $status = htmlspecialchars($exam['status']);
            $statusColors = [
                'Draft' => 'bg-gray-100 text-gray-700 dark:bg-slate-700 dark:text-gray-300',
                'Scheduled' => 'bg-amber-100 text-amber-700 dark:bg-amber-900/30 dark:text-amber-400',
                'Upcoming' => 'bg-amber-100 text-amber-700 dark:bg-amber-900/30 dark:text-amber-400',
                'Live' => 'bg-green-100 text-green-700 dark:bg-green-900/30 dark:text-green-400',
                'Completed' => 'bg-blue-100 text-blue-700 dark:bg-blue-900/30 dark:text-blue-400'
            ];
            $color = $statusColors[$status] ?? $statusColors['Draft'];
            
            echo '<tr class="hover:bg-gray-50 dark:hover:bg-slate-800/50 transition-colors group searchable-row">
                    <td class="px-6 py-4"><input type="checkbox" class="row-checkbox rounded border-gray-300 text-primary focus:ring-primary/20" value="' . $id . '" onchange="updateBulkActions(\'exams-table\')"></td>
                    <td class="px-6 py-4 font-bold text-gray-900 dark:text-white">' . $title;
            if ($exam['isLocationRestricted']) {
                echo ' <i data-lucide="map-pin" class="h-3 w-3 inline text-red-500 ml-1" title="Geofenced"></i>';
            }
            echo '  </td>
                    <td class="px-6 py-4 text-gray-500 dark:text-gray-400">' . $courseCode . '</td>
                    <td class="px-6 py-4">
                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[10px] font-bold uppercase tracking-wider ' . $color . ' transition-colors">
                            ' . $status . '
                        </span>
                    </td>
                    <td class="px-6 py-4 font-medium text-gray-900 dark:text-white">' . $exam['submissions'] . '</td>
                    <td class="px-6 py-4 text-gray-500 dark:text-gray-400">' . date('M d, Y', strtotime($exam['createdAt'])) . '</td>
                    <td class="px-6 py-4 text-right relative">
                        <a href="exam_view.php?id=' . $id . '" class="text-green-600 hover:text-green-700 font-bold transition-colors mr-3">View</a>
                        <button onclick="toggleMenu(\'' . $id . '\', this)" class="text-gray-400 hover:text-gray-900 dark:hover:text-white focus:outline-none transition-colors"><i data-lucide="more-horizontal" class="h-4 w-4"></i></button>
                        
                        <!-- Dropdown -->
                        <div id="menu-' . $id . '" class="hidden mt-1 w-44 bg-white dark:bg-slate-800 border border-gray-200 dark:border-slate-700 rounded-[3px] shadow-lg z-[100] overflow-hidden text-left">
                            <a href="exam_view.php?id=' . $id . '" class="block w-full text-left px-4 py-2.5 text-sm text-gray-700 dark:text-gray-300 hover:bg-gray-50 dark:hover:bg-slate-700 transition-colors border-b border-gray-100 dark:border-slate-700">
                                <i data-lucide="eye" class="h-4 w-4 inline mr-2 text-green-500"></i> View Exam
                            </a>
                            <button onclick="copyExamLink(\'' . $id . '\')" class="w-full text-left px-4 py-2.5 text-sm text-gray-700 dark:text-gray-300 hover:bg-gray-50 dark:hover:bg-slate-700 transition-colors">
                                <i data-lucide="share-2" class="h-4 w-4 inline mr-2 text-blue-500"></i> Share Link
                            </button>
                            <a href="exam_builder.php?id=' . $id . '" class="block w-full text-left px-4 py-2.5 text-sm text-gray-700 dark:text-gray-300 hover:bg-gray-50 dark:hover:bg-slate-700 transition-colors">
                                <i data-lucide="settings" class="h-4 w-4 inline mr-2 text-gray-500"></i> Edit Settings
                            </a>
                            <button onclick="deleteExam(\'' . $id . '\')" class="w-full text-left px-4 py-2.5 text-sm text-red-600 dark:text-red-400 hover:bg-red-50 dark:hover:bg-red-900/20 transition-colors border-t border-gray-100 dark:border-slate-700">
                                <i data-lucide="trash-2" class="h-4 w-4 inline mr-2"></i> Delete Exam
                            </button>
                        </div>
                    </td>
                  </tr>';
        }
        echo '          </tbody>
                    </table>
                </div>
                <div class="p-4 border-t border-gray-200 dark:border-slate-700 flex justify-between items-center pagination-controls" data-target="exams-table">
                    <p class="text-sm text-gray-500 dark:text-gray-400" id="exams-table-info">Showing rows</p>
                    <div class="flex gap-2">
                        <button class="px-3 py-1 border border-gray-200 dark:border-slate-700 rounded text-sm text-gray-600 dark:text-gray-400 hover:bg-gray-50 dark:hover:bg-slate-800 disabled:opacity-50 transition-colors" onclick="prevPage(\'exams-table\')">Previous</button>
                        <button class="px-3 py-1 border border-gray-200 dark:border-slate-700 rounded text-sm text-gray-600 dark:text-gray-400 hover:bg-gray-50 dark:hover:bg-slate-800 disabled:opacity-50 transition-colors" onclick="nextPage(\'exams-table\')">Next</button>
                    </div>
                </div>
              </div>';
    }
    exit;
}
?>

<script>
    const PAGE_SIZE = 10;
    const tableState = {};

    function initTables() {
        document.querySelectorAll('.paginate-table').forEach(table => {
            const id = table.id;
            const rows = Array.from(table.querySelectorAll('tbody tr'));
            tableState[id] = { page: 1, rows: rows, total: rows.length, query: '' };
            
            const selectAll = table.querySelector('.select-all');
            const rowChecks = table.querySelectorAll('.row-checkbox');
            if (selectAll) {
                selectAll.addEventListener('change', (e) => {
                    rowChecks.forEach(cb => {
                        if(cb.closest('tr').style.display !== 'none') cb.checked = e.target.checked;
                    });
                    updateBulkActions(id);
                });
                rowChecks.forEach(cb => {
                    cb.addEventListener('change', () => {
                        if(!cb.checked) selectAll.checked = false;
                        updateBulkActions(id);
                    });
                });
            }
            renderTable(id);
        });

        document.querySelectorAll('.table-search').forEach(input => {
            const clone = input.cloneNode(true);
            input.parentNode.replaceChild(clone, input);
            clone.addEventListener('input', (e) => {
                const targetId = e.target.getAttribute('data-target');
                if (tableState[targetId]) {
                    tableState[targetId].query = e.target.value.toLowerCase();
                    tableState[targetId].page = 1;
                    renderTable(targetId);
                }
            });
        });
    }

    function updateBulkActions(tableId) {
        const table = document.getElementById(tableId);
        if(!table) return;
        const checked = table.querySelectorAll('.row-checkbox:checked');
        const countSpan = document.getElementById(`bulk-count-${tableId}`);
        const actionsDiv = document.getElementById(`bulk-actions-${tableId}`);
        
        if (countSpan) countSpan.innerText = checked.length;
        if (actionsDiv) {
            if (checked.length > 0) {
                actionsDiv.classList.remove('hidden');
                setTimeout(() => actionsDiv.classList.remove('opacity-0', 'translate-y-1'), 10);
            } else {
                actionsDiv.classList.add('opacity-0', 'translate-y-1');
                setTimeout(() => actionsDiv.classList.add('hidden'), 200);
            }
        }
    }

    let activeMenu = null;
    function toggleMenu(id, btnElement) {
        const menu = document.getElementById('menu-' + id);
        if (activeMenu && activeMenu !== menu) activeMenu.classList.add('hidden');

        if (menu.classList.contains('hidden')) {
            menu.classList.remove('hidden');
            activeMenu = menu;
            document.body.appendChild(menu);
            const rect = btnElement.getBoundingClientRect();
            menu.style.position = 'fixed';
            menu.style.top = (rect.bottom + 5) + 'px';
            menu.style.left = (rect.right - menu.offsetWidth) + 'px';
        } else {
            menu.classList.add('hidden');
            activeMenu = null;
        }
    }

    document.addEventListener('click', (e) => {
        if (activeMenu && !e.target.closest('button[onclick^="toggleMenu"]') && !e.target.closest('.z-\\[100\\]')) {
            activeMenu.classList.add('hidden');
            activeMenu = null;
        }
    });
    
    document.addEventListener('scroll', () => {
        if (activeMenu) {
            activeMenu.classList.add('hidden');
            activeMenu = null;
        }
    }, true);

    async function reloadGrid() {
        const container = document.getElementById('exams-grid-container');
        try {
            const res = await fetch('exams.php?ajax=1');
            container.innerHTML = await res.text();
            if (typeof lucide !== 'undefined') lucide.createIcons();
            initTables();
        } catch(e) {
            console.error("Failed to load exams");
        }
    }

    async function deleteExam(id) {
        if (!confirm('Are you sure you want to delete this exam? All questions and student results will be lost forever.')) return;
        const fd = new FormData();
        fd.append('action', 'delete_exam');
        fd.append('id', id);
        try {
            const res = await fetch('../api/manage_exam.php', { method: 'POST', body: fd });
            const data = await res.json();
            if (data.success) reloadGrid();
            else alert('Error: ' + data.error);
        } catch (err) {
            alert('Failed to delete exam.');
        }
    }

    async function bulkDeleteExams() {
        const checked = document.querySelectorAll('#exams-table .row-checkbox:checked');
        if (checked.length === 0) return;
        if (!confirm(`Are you sure you want to delete ${checked.length} exams? This action cannot be undone.`)) return;
        
        const ids = Array.from(checked).map(cb => cb.value);
        const btn = document.querySelector('#bulk-actions-exams-table button');
        const ogText = btn.innerHTML;
        btn.innerHTML = '<i data-lucide="loader-2" class="h-4 w-4 animate-spin"></i> Deleting...';
        btn.disabled = true;
        
        try {
            await Promise.all(ids.map(id => {
                const fd = new FormData();
                fd.append('action', 'delete_exam');
                fd.append('id', id);
                return fetch('../api/manage_exam.php', { method: 'POST', body: fd });
            }));
            const actionsDiv = document.getElementById(`bulk-actions-exams-table`);
            actionsDiv.classList.add('hidden');
            reloadGrid();
        } catch(e) {
            alert('An error occurred during bulk deletion.');
        } finally {
            btn.innerHTML = ogText;
            btn.disabled = false;
        }
    }

    function renderTable(id) {
        const state = tableState[id];
        if(!state) return;
        
        const filteredRows = state.query === '' ? state.rows : state.rows.filter(row => row.innerText.toLowerCase().includes(state.query));
        state.total = filteredRows.length;
        
        const start = (state.page - 1) * PAGE_SIZE;
        const end = start + PAGE_SIZE;
        
        state.rows.forEach(row => row.style.display = 'none');
        filteredRows.forEach((row, index) => {
            if (index >= start && index < end) row.style.display = '';
        });
        
        const info = document.getElementById(id + '-info');
        if (info) {
            if (state.total === 0) info.innerText = 'No matching records found';
            else info.innerText = `Showing ${start + 1} to ${Math.min(end, state.total)} of ${state.total} entries`;
        }
        
        const controls = document.querySelector(`.pagination-controls[data-target="${id}"]`);
        if (controls) {
            const btns = controls.querySelectorAll('button');
            btns[0].disabled = state.page === 1;
            btns[1].disabled = state.page === Math.ceil(state.total / PAGE_SIZE) || state.total === 0;
        }
        updateBulkActions(id);
    }
    
    function prevPage(id) { if (tableState[id].page > 1) { tableState[id].page--; renderTable(id); } }
    function nextPage(id) { if (tableState[id].page < Math.ceil(tableState[id].total / PAGE_SIZE)) { tableState[id].page++; renderTable(id); } }
    
    function copyExamLink(id) {
        // Construct the exam portal link (assuming it will be at /exam/index.php?id=...)
        const baseUrl = window.location.origin + window.location.pathname.replace('/app/exams.php', '');
        const link = baseUrl + '/exam/?id=' + id;
        
        if (navigator.clipboard && window.isSecureContext) {
            navigator.clipboard.writeText(link).then(() => {
                alert('Success! The secure exam link has been copied to your clipboard.');
            }).catch(err => {
                alert('Failed to copy link: ' + err);
            });
        } else {
            // Fallback for older browsers or non-HTTPS
            let textArea = document.createElement("textarea");
            textArea.value = link;
            textArea.style.position = "fixed";
            textArea.style.left = "-999999px";
            document.body.appendChild(textArea);
            textArea.focus();
            textArea.select();
            try {
                document.execCommand('copy');
                alert('Success! The secure exam link has been copied to your clipboard.');
            } catch (err) {
                alert('Failed to copy link.');
            }
            document.body.removeChild(textArea);
        }
    }
</script>

<?php if (!$isAjax) require_once 'includes/footer.php'; ?>
