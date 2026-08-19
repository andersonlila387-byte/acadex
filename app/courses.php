<?php
session_start();
require_once '../db.php';
$isAjax = isset($_GET['ajax']);

if (!$isAjax) {
    $pageTitle = 'My Courses';
    require_once 'includes/header.php';
?>

<div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4 mb-6">
    <div>
        <h2 class="text-xl font-bold text-gray-900 dark:text-white transition-colors duration-200">My Courses</h2>
        <p class="text-sm text-gray-500 dark:text-gray-400 inter mt-1 transition-colors duration-200">Manage your course modules and enrollments.</p>
    </div>
    <button onclick="openCreateModal()" class="bg-primary hover:bg-primary-hover text-white px-5 py-2.5 rounded-[3px] font-bold flex items-center gap-2 transition-all shadow-sm">
        <i data-lucide="plus-circle" class="h-5 w-5"></i> Create Course
    </button>
</div>

<?php
}

$isAjax = isset($_GET['ajax']);

$stmt = $pdo->prepare("
    SELECT c.*, 
           COUNT(DISTINCT e.id) as totalExams,
           COUNT(DISTINCT r.studentId) as totalStudents
    FROM course c 
    LEFT JOIN exam e ON e.courseId = c.id 
    LEFT JOIN result r ON r.examId = e.id
    WHERE c.instructorId = ? 
    GROUP BY c.id 
    ORDER BY c.createdAt DESC
");
$stmt->execute([$_SESSION['instructor_id']]);
$courses = $stmt->fetchAll();

// If this is an AJAX request, only output the grid HTML and exit
if ($isAjax) {
    // Calculate totals for stats
    $totalCourses = count($courses);
    $totalExams = 0;
    $totalStudents = 0;
    foreach ($courses as $c) {
        $totalExams += $c['totalExams'];
        $totalStudents += $c['totalStudents']; // Approximation, distinct per course
    }

    echo '
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-6 mb-8">
        <div class="bg-white dark:bg-slate-900 rounded-[3px] border border-gray-200 dark:border-slate-700 shadow-sm p-5 transition-colors">
            <div class="flex items-center gap-4">
                <div class="h-12 w-12 bg-primary/10 rounded-full flex items-center justify-center text-primary"><i data-lucide="book-open" class="h-6 w-6"></i></div>
                <div><p class="text-sm font-medium text-gray-500 dark:text-gray-400">Total Modules</p><h4 class="text-2xl font-bold text-gray-900 dark:text-white">' . $totalCourses . '</h4></div>
            </div>
        </div>
        <div class="bg-white dark:bg-slate-900 rounded-[3px] border border-gray-200 dark:border-slate-700 shadow-sm p-5 transition-colors">
            <div class="flex items-center gap-4">
                <div class="h-12 w-12 bg-blue-500/10 rounded-full flex items-center justify-center text-blue-500"><i data-lucide="file-text" class="h-6 w-6"></i></div>
                <div><p class="text-sm font-medium text-gray-500 dark:text-gray-400">Total Exams</p><h4 class="text-2xl font-bold text-gray-900 dark:text-white">' . $totalExams . '</h4></div>
            </div>
        </div>
        <div class="bg-white dark:bg-slate-900 rounded-[3px] border border-gray-200 dark:border-slate-700 shadow-sm p-5 transition-colors">
            <div class="flex items-center gap-4">
                <div class="h-12 w-12 bg-green-500/10 rounded-full flex items-center justify-center text-green-500"><i data-lucide="users" class="h-6 w-6"></i></div>
                <div><p class="text-sm font-medium text-gray-500 dark:text-gray-400">Enrolled Students</p><h4 class="text-2xl font-bold text-gray-900 dark:text-white">' . $totalStudents . '</h4></div>
            </div>
        </div>
    </div>';

    if (empty($courses)) {
        echo '<div class="bg-white dark:bg-slate-900 rounded-[3px] border border-gray-200 dark:border-slate-700 shadow-sm p-12 text-center transition-colors duration-200">
                <i data-lucide="book-open" class="h-12 w-12 text-gray-400 mx-auto mb-4"></i>
                <h3 class="text-lg font-bold text-gray-900 dark:text-white mb-2">No courses yet</h3>
                <p class="text-gray-500 dark:text-gray-400 inter text-sm max-w-md mx-auto">You haven\'t created any courses. Click the button above to set up your first module.</p>
              </div>';
    } else {
        echo '<div class="flex justify-between items-center mb-4">
                <div class="relative w-full sm:w-64">
                    <i data-lucide="search" class="h-4 w-4 absolute left-3 top-2.5 text-gray-400"></i>
                    <input type="text" placeholder="Search courses..." class="table-search w-full pl-9 pr-4 py-2 bg-white dark:bg-slate-900 border border-gray-200 dark:border-slate-700 rounded-[3px] text-sm focus:outline-none focus:ring-2 focus:ring-primary/20" data-target="main-courses-table">
                </div>
                <div id="bulk-actions-main-courses-table" class="hidden transition-all duration-200 opacity-0 transform translate-y-1">
                    <button onclick="bulkDeleteCourses()" class="bg-red-50 text-red-600 border border-red-100 hover:bg-red-100 px-4 py-2 rounded-[3px] text-sm font-bold transition-colors flex items-center gap-2">
                        <i data-lucide="trash-2" class="h-4 w-4"></i> Delete Selected (<span id="bulk-count-main-courses-table">0</span>)
                    </button>
                </div>
              </div>
              <div class="bg-white dark:bg-slate-900 rounded-[3px] border border-gray-200 dark:border-slate-700 shadow-sm overflow-hidden transition-colors duration-200">
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm inter whitespace-nowrap paginate-table" id="main-courses-table">
                        <thead class="bg-gray-50 dark:bg-slate-800 text-gray-500 dark:text-gray-400 font-medium border-b border-gray-200 dark:border-slate-700 transition-colors">
                            <tr>
                                <th class="px-6 py-4 w-10"><input type="checkbox" class="select-all rounded border-gray-300 text-primary focus:ring-primary/20"></th>
                                <th class="px-6 py-4">Course Code</th>
                                <th class="px-6 py-4">Course Name</th>
                                <th class="px-6 py-4">Level</th>
                                <th class="px-6 py-4">Exams</th>
                                <th class="px-6 py-4">Students</th>
                                <th class="px-6 py-4 text-right">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100 dark:divide-slate-700/50">';
        foreach ($courses as $course) {
            $id = $course['publicId'];
            $internalId = $course['id'];
            $code = htmlspecialchars($course['code']);
            $name = htmlspecialchars($course['name']);
            $level = htmlspecialchars($course['level'] ?: 'General');
            
            echo '<tr class="hover:bg-gray-50 dark:hover:bg-slate-800/50 transition-colors group searchable-row">
                    <td class="px-6 py-4"><input type="checkbox" class="row-checkbox rounded border-gray-300 text-primary focus:ring-primary/20" value="' . $id . '" onchange="updateBulkActions(\'main-courses-table\')"></td>
                    <td class="px-6 py-4 font-bold text-gray-900 dark:text-white">' . $code . '</td>
                    <td class="px-6 py-4 text-gray-500 dark:text-gray-400">' . $name . '</td>
                    <td class="px-6 py-4 text-gray-500 dark:text-gray-400">' . $level . '</td>
                    <td class="px-6 py-4 font-medium text-gray-900 dark:text-white">' . $course['totalExams'] . '</td>
                    <td class="px-6 py-4 font-medium text-gray-900 dark:text-white">' . $course['totalStudents'] . '</td>
                    <td class="px-6 py-4 text-right relative">
                        <a href="course_details.php?id=' . $course['publicId'] . '" class="text-primary hover:text-primary-hover font-bold transition-colors mr-3">Manage</a>
                        <button onclick="toggleMenu(' . $id . ', this)" class="text-gray-400 hover:text-gray-900 dark:hover:text-white focus:outline-none transition-colors"><i data-lucide="more-horizontal" class="h-4 w-4"></i></button>
                        
                        <!-- Dropdown -->
                        <div id="menu-' . $id . '" class="hidden mt-1 w-32 bg-white dark:bg-slate-800 border border-gray-200 dark:border-slate-700 rounded-[3px] shadow-lg z-[100] overflow-hidden text-left">
                            <button onclick="openEditModal(\'' . $id . '\', \'' . addslashes($code) . '\', \'' . addslashes($name) . '\', \'' . addslashes($level) . '\')" class="w-full text-left px-4 py-2 text-sm text-gray-700 dark:text-gray-300 hover:bg-gray-50 dark:hover:bg-slate-700 transition-colors">Edit</button>
                            <button onclick="deleteCourse(\'' . $id . '\')" class="w-full text-left px-4 py-2 text-sm text-red-600 dark:text-red-400 hover:bg-red-50 dark:hover:bg-red-900/20 transition-colors">Delete</button>
                        </div>
                    </td>
                  </tr>';
        }
        echo '          </tbody>
                    </table>
                </div>
                <div class="p-4 border-t border-gray-200 dark:border-slate-700 flex justify-between items-center pagination-controls" data-target="main-courses-table">
                    <p class="text-sm text-gray-500 dark:text-gray-400" id="main-courses-table-info">Showing rows</p>
                    <div class="flex gap-2">
                        <button class="px-3 py-1 border border-gray-200 dark:border-slate-700 rounded text-sm text-gray-600 dark:text-gray-400 hover:bg-gray-50 dark:hover:bg-slate-800 disabled:opacity-50 transition-colors" onclick="prevPage(\'main-courses-table\')">Previous</button>
                        <button class="px-3 py-1 border border-gray-200 dark:border-slate-700 rounded text-sm text-gray-600 dark:text-gray-400 hover:bg-gray-50 dark:hover:bg-slate-800 disabled:opacity-50 transition-colors" onclick="nextPage(\'main-courses-table\')">Next</button>
                    </div>
                </div>
              </div>';
    }
    exit;
}
?>



<!-- Grid Container for AJAX rendering -->
<div id="courses-grid-container">
    <script>
        // Initial load using AJAX so we don't duplicate code
        document.addEventListener('DOMContentLoaded', () => {
            reloadGrid();
        });
    </script>
</div>

<!-- Modal Overlay -->
<div id="course-modal" class="fixed inset-0 bg-gray-900/50 backdrop-blur-sm z-50 hidden flex items-center justify-center p-4 opacity-0 transition-opacity duration-200">
    <div class="bg-white dark:bg-slate-900 w-full max-w-md rounded-[3px] border border-gray-200 dark:border-slate-700 shadow-xl transform scale-95 transition-transform duration-200 p-6" id="course-modal-content">
        <div class="flex justify-between items-center mb-5">
            <h3 id="modal-title" class="text-lg font-bold text-gray-900 dark:text-white">Create New Course</h3>
            <button onclick="closeModal()" class="text-gray-400 hover:text-gray-600 dark:hover:text-gray-300"><i data-lucide="x" class="h-5 w-5"></i></button>
        </div>
        <form id="course-form" onsubmit="saveCourse(event)">
            <input type="hidden" id="course-id" name="id" value="">
            
            <div class="space-y-4">
                <div>
                    <label class="block text-sm font-bold text-gray-900 dark:text-white mb-2">Course Code</label>
                    <input type="text" id="course-code" name="code" required placeholder="e.g. CSC 201" class="w-full px-4 py-2 bg-gray-50 dark:bg-slate-800 border border-gray-200 dark:border-slate-700 text-gray-900 dark:text-white rounded-[3px] text-sm focus:outline-none focus:ring-2 focus:ring-primary/20" />
                </div>
                <div>
                    <label class="block text-sm font-bold text-gray-900 dark:text-white mb-2">Course Name</label>
                    <input type="text" id="course-name" name="name" required placeholder="Introduction to Programming" class="w-full px-4 py-2 bg-gray-50 dark:bg-slate-800 border border-gray-200 dark:border-slate-700 text-gray-900 dark:text-white rounded-[3px] text-sm focus:outline-none focus:ring-2 focus:ring-primary/20" />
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
                    Save Course
                </button>
            </div>
        </form>
    </div>
</div>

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
                        // Only check visible ones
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

        // Setup search inputs
        document.querySelectorAll('.table-search').forEach(input => {
            // Remove old listeners if re-initing to avoid duplicates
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
                setTimeout(() => {
                    actionsDiv.classList.remove('opacity-0', 'translate-y-1');
                }, 10);
            } else {
                actionsDiv.classList.add('opacity-0', 'translate-y-1');
                setTimeout(() => {
                    actionsDiv.classList.add('hidden');
                }, 200);
            }
        }
    }

    async function bulkDeleteCourses() {
        const checked = document.querySelectorAll('#main-courses-table .row-checkbox:checked');
        if (checked.length === 0) return;
        if (!confirm(`Are you sure you want to delete ${checked.length} courses? This action cannot be undone.`)) return;
        
        const ids = Array.from(checked).map(cb => cb.value);
        const btn = document.querySelector('#bulk-actions-main-courses-table button');
        const ogText = btn.innerHTML;
        btn.innerHTML = '<i data-lucide="loader-2" class="h-4 w-4 animate-spin"></i> Deleting...';
        btn.disabled = true;
        lucide.createIcons();
        
        try {
            await Promise.all(ids.map(id => {
                const fd = new FormData();
                fd.append('action', 'delete');
                fd.append('id', id);
                return fetch('../api/manage_course.php', { method: 'POST', body: fd });
            }));
            
            // Hide bulk actions and reload
            const actionsDiv = document.getElementById(`bulk-actions-main-courses-table`);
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
        
        // Filter rows by query
        const filteredRows = state.query === '' ? state.rows : state.rows.filter(row => {
            return row.innerText.toLowerCase().includes(state.query);
        });
        state.total = filteredRows.length;
        
        const start = (state.page - 1) * PAGE_SIZE;
        const end = start + PAGE_SIZE;
        
        // Hide all rows first
        state.rows.forEach(row => row.style.display = 'none');
        
        // Show only the paginated filtered rows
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
        
        updateBulkActions(id); // reset if needed
    }

    function prevPage(id) {
        if (tableState[id] && tableState[id].page > 1) {
            tableState[id].page--;
            renderTable(id);
        }
    }

    function nextPage(id) {
        if (tableState[id] && tableState[id].page < Math.ceil(tableState[id].total / PAGE_SIZE)) {
            tableState[id].page++;
            renderTable(id);
        }
    }

    // Grid AJAX
    async function reloadGrid() {
        const container = document.getElementById('courses-grid-container');
        try {
            const res = await fetch('courses.php?ajax=1');
            const html = await res.text();
            container.innerHTML = html;
            
            // Re-initialize icons since innerHTML doesn't execute injected script tags
            if (typeof lucide !== 'undefined') {
                lucide.createIcons();
            }
            // Re-initialize table pagination
            initTables();
        } catch(e) {
            console.error("Failed to load courses");
        }
    }

    // Modal Logic
    const modal = document.getElementById('course-modal');
    const modalContent = document.getElementById('course-modal-content');
    const form = document.getElementById('course-form');

    function openCreateModal() {
        document.getElementById('modal-title').innerText = 'Create New Course';
        form.reset();
        document.getElementById('course-id').value = '';
        showModal();
    }

    function openEditModal(id, code, name, level) {
        document.getElementById('modal-title').innerText = 'Edit Course';
        document.getElementById('course-id').value = id;
        document.getElementById('course-code').value = code;
        document.getElementById('course-name').value = name;
        document.getElementById('course-level').value = level;
        showModal();
    }

    function showModal() {
        modal.classList.remove('hidden');
        // Trigger reflow
        void modal.offsetWidth;
        modal.classList.remove('opacity-0');
        modalContent.classList.remove('scale-95');
    }

    function closeModal() {
        modal.classList.add('opacity-0');
        modalContent.classList.add('scale-95');
        setTimeout(() => {
            modal.classList.add('hidden');
        }, 200);
    }

    // Menu logic
    let activeMenu = null;
    function toggleMenu(id, btnElement) {
        const menu = document.getElementById('menu-' + id);
        
        if (activeMenu && activeMenu !== menu) {
            activeMenu.classList.add('hidden');
        }

        if (menu.classList.contains('hidden')) {
            // Show menu
            menu.classList.remove('hidden');
            activeMenu = menu;
            
            // Move to body to escape overflow-hidden containers
            document.body.appendChild(menu);
            
            // Calculate position
            const rect = btnElement.getBoundingClientRect();
            menu.style.position = 'fixed';
            menu.style.top = (rect.bottom + 5) + 'px';
            menu.style.left = (rect.right - menu.offsetWidth) + 'px';
        } else {
            // Hide menu
            menu.classList.add('hidden');
            activeMenu = null;
        }
    }

    // Close menu when clicking outside, or on scroll
    document.addEventListener('click', (e) => {
        if (activeMenu && !e.target.closest('button[onclick^="toggleMenu"]') && !e.target.closest('.z-20')) {
            activeMenu.classList.add('hidden');
            activeMenu = null;
        }
    });
    
    // Also hide if they scroll (since position is fixed)
    document.addEventListener('scroll', () => {
        if (activeMenu) {
            activeMenu.classList.add('hidden');
            activeMenu = null;
        }
    }, true);

    // AJAX Form Submit
    async function saveCourse(e) {
        e.preventDefault();
        const btn = document.getElementById('save-btn');
        const ogText = btn.innerHTML;
        btn.innerHTML = '<i data-lucide="loader-2" class="h-4 w-4 animate-spin"></i> Saving...';
        btn.disabled = true;
        lucide.createIcons();

        const formData = new FormData(form);
        const action = formData.get('id') ? 'edit' : 'create';
        formData.append('action', action);

        try {
            const res = await fetch('../api/manage_course.php', { method: 'POST', body: formData });
            const data = await res.json();
            if (data.success) {
                closeModal();
                reloadGrid();
            } else {
                alert('Error: ' + data.error);
            }
        } catch (err) {
            alert('Failed to save course.');
        } finally {
            btn.innerHTML = ogText;
            btn.disabled = false;
        }
    }

    async function deleteCourse(id) {
        if (!confirm('Are you sure you want to delete this course? All associated exams and results will also be deleted.')) return;
        
        const formData = new FormData();
        formData.append('action', 'delete');
        formData.append('id', id);

        try {
            const res = await fetch('../api/manage_course.php', { method: 'POST', body: formData });
            const data = await res.json();
            if (data.success) {
                reloadGrid();
            } else {
                alert('Error: ' + data.error);
            }
        } catch (err) {
            alert('Failed to delete course.');
        }
    }
</script>

<?php require_once 'includes/footer.php'; ?>
