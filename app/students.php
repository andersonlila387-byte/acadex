<?php
$pageTitle = 'Student Management';
require_once 'includes/header.php';
?>

<div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4 mb-6">
    <div>
        <h2 class="text-xl font-bold text-gray-900 dark:text-white transition-colors duration-200">Student Management</h2>
        <p class="text-sm text-gray-500 dark:text-gray-400 inter mt-1 transition-colors duration-200">Manage student records, filter by level, and bulk upload offline scores.</p>
    </div>
</div>

<!-- Tabs -->
<div class="mb-6 border-b border-gray-200 dark:border-slate-800">
    <nav class="-mb-px flex space-x-8" aria-label="Tabs">
        <button id="tab-directory" class="border-primary text-primary whitespace-nowrap py-4 px-1 border-b-2 font-bold text-sm transition-colors" onclick="switchTab('directory')">
            Student Directory
        </button>
        <button id="tab-import" class="border-transparent text-gray-500 dark:text-gray-400 hover:text-gray-700 dark:hover:text-gray-300 whitespace-nowrap py-4 px-1 border-b-2 font-medium text-sm transition-colors" onclick="switchTab('import')">
            Bulk CSV Score Upload
        </button>
    </nav>
</div>

<!-- Tab Content: Directory -->
<div id="content-directory" class="space-y-4">
    <!-- Filters & Actions -->
    <div class="bg-white dark:bg-slate-900 p-4 rounded-[3px] border border-gray-200 dark:border-slate-700 shadow-sm flex flex-col md:flex-row justify-between gap-4 transition-colors duration-200">
        <div class="flex flex-col sm:flex-row gap-4 w-full md:w-auto">
            <div class="relative min-w-[150px]">
                <i data-lucide="filter" class="absolute left-3 top-1/2 -translate-y-1/2 h-4 w-4 text-gray-400"></i>
                <select class="w-full pl-9 pr-4 py-2 bg-gray-50 dark:bg-slate-800 border border-gray-200 dark:border-slate-700 text-gray-900 dark:text-white rounded-[3px] text-sm focus:outline-none focus:ring-2 focus:ring-primary/20 transition-all appearance-none">
                    <option value="">All Levels</option>
                    <option value="100L">100 Level</option>
                    <option value="200L">200 Level</option>
                    <option value="300L">300 Level</option>
                    <option value="400L">400 Level</option>
                </select>
                <i data-lucide="chevron-down" class="absolute right-3 top-1/2 -translate-y-1/2 h-4 w-4 text-gray-400 pointer-events-none"></i>
            </div>
            <div class="relative min-w-[150px]">
                <i data-lucide="calendar" class="absolute left-3 top-1/2 -translate-y-1/2 h-4 w-4 text-gray-400"></i>
                <select class="w-full pl-9 pr-4 py-2 bg-gray-50 dark:bg-slate-800 border border-gray-200 dark:border-slate-700 text-gray-900 dark:text-white rounded-[3px] text-sm focus:outline-none focus:ring-2 focus:ring-primary/20 transition-all appearance-none">
                    <option value="">All Sessions</option>
                    <?php
                    $stmtSess = $pdo->query("SELECT id, name FROM AcademicSession ORDER BY id DESC");
                    while ($sess = $stmtSess->fetch()) {
                        echo '<option value="' . $sess['id'] . '">' . htmlspecialchars($sess['name']) . '</option>';
                    }
                    ?>
                </select>
                <i data-lucide="chevron-down" class="absolute right-3 top-1/2 -translate-y-1/2 h-4 w-4 text-gray-400 pointer-events-none"></i>
            </div>
        </div>
        <a href="../api/export_students.php" class="bg-gray-900 dark:bg-white text-white dark:text-gray-900 hover:bg-gray-800 dark:hover:bg-gray-100 px-4 py-2 rounded-[3px] font-bold text-sm flex items-center justify-center gap-2 transition-colors">
            <i data-lucide="download" class="h-4 w-4"></i> Export CSV
        </a>
    </div>

    <!-- Table -->
    <div class="bg-white dark:bg-slate-900 rounded-[3px] border border-gray-200 dark:border-slate-700 shadow-sm overflow-hidden transition-colors duration-200">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm inter whitespace-nowrap">
                <thead class="bg-gray-50 dark:bg-slate-800 text-gray-500 dark:text-gray-400 font-medium border-b border-gray-200 dark:border-slate-700 transition-colors duration-200">
                    <tr>
                        <th class="px-6 py-4">Matric / Reg No</th>
                        <th class="px-6 py-4">Full Name</th>
                        <th class="px-6 py-4">Level</th>
                        <th class="px-6 py-4">Session</th>
                        <th class="px-6 py-4">Total Exams</th>
                        <th class="px-6 py-4 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 dark:divide-slate-700/50">
                    <?php
                    // Fetch real students connected to this instructor
                    $stmt = $pdo->prepare("
                        SELECT DISTINCT s.id, s.matricNo, s.fullName, s.level, s.sessionId, 
                               (SELECT name FROM AcademicSession WHERE id = s.sessionId) as sessionName,
                               (SELECT COUNT(*) FROM Result r JOIN Exam e ON r.examId = e.id WHERE r.studentId = s.id AND e.instructorId = ?) as totalExams
                        FROM Student s
                        JOIN Result res ON res.studentId = s.id
                        JOIN Exam ex ON res.examId = ex.id
                        WHERE ex.instructorId = ?
                        ORDER BY s.fullName ASC
                    ");
                    $stmt->execute([$_SESSION['instructor_id'], $_SESSION['instructor_id']]);
                    $students = $stmt->fetchAll();

                    if (empty($students)) {
                        echo '<tr><td colspan="6" class="px-6 py-8 text-center text-gray-500 dark:text-gray-400">No students found. Run an exam or upload a CSV to populate.</td></tr>';
                    }

                    foreach ($students as $stu):
                    ?>
                    <tr class="hover:bg-gray-50 dark:hover:bg-slate-800/50 transition-colors">
                        <td class="px-6 py-4 font-bold text-gray-900 dark:text-white transition-colors"><?= htmlspecialchars($stu['matricNo'] ?: 'N/A') ?></td>
                        <td class="px-6 py-4 text-gray-500 dark:text-gray-400 transition-colors"><?= htmlspecialchars($stu['fullName']) ?></td>
                        <td class="px-6 py-4 text-gray-500 dark:text-gray-400 transition-colors"><?= htmlspecialchars($stu['level'] ?: 'Unknown') ?></td>
                        <td class="px-6 py-4 text-gray-500 dark:text-gray-400 transition-colors"><?= htmlspecialchars($stu['sessionName'] ?: 'N/A') ?></td>
                        <td class="px-6 py-4 font-medium text-gray-900 dark:text-white transition-colors"><?= $stu['totalExams'] ?></td>
                        <td class="px-6 py-4 text-right">
                            <button class="text-primary hover:text-primary-hover font-bold transition-colors">View Profile</button>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Tab Content: Import (Hidden by default) -->
<div id="content-import" class="hidden space-y-6">
    <div class="bg-white dark:bg-slate-900 p-6 sm:p-8 rounded-[3px] border border-gray-200 dark:border-slate-700 shadow-sm transition-colors duration-200">
        <div class="max-w-2xl mx-auto text-center mb-8">
            <h3 class="text-lg font-bold text-gray-900 dark:text-white mb-2">Intelligent CSV Score Injection</h3>
            <p class="text-sm text-gray-500 dark:text-gray-400 inter">Upload an offline spreadsheet (CSV) containing student marks. AcadEx will read the headers and allow you to map the columns to dynamically inject the scores into the database for the correct course.</p>
        </div>

        <!-- Drag & Drop Zone -->
        <div id="drop-zone" class="border-2 border-dashed border-gray-300 dark:border-slate-600 rounded-[3px] p-12 text-center hover:bg-gray-50 dark:hover:bg-slate-800/50 transition-colors cursor-pointer group">
            <i data-lucide="upload-cloud" class="h-12 w-12 text-gray-400 group-hover:text-primary mx-auto mb-4 transition-colors"></i>
            <p class="text-sm font-bold text-gray-900 dark:text-white mb-1">Click to upload or drag and drop</p>
            <p class="text-xs text-gray-500 dark:text-gray-400 inter">CSV, XLS, XLSX (Max 10MB)</p>
            <input type="file" id="csv-file" class="hidden" accept=".csv" />
        </div>

        <!-- Dynamic Mapping UI (Reveals after upload) -->
        <div id="mapping-ui" class="hidden mt-8 border-t border-gray-200 dark:border-slate-700 pt-8">
            <div class="mb-6 bg-gray-50 dark:bg-slate-800 p-4 rounded-[3px] border border-gray-200 dark:border-slate-700">
                <label class="block text-sm font-bold text-gray-900 dark:text-white mb-2">Target Course / Module</label>
                <select id="inject-course" class="w-full px-4 py-2 bg-white dark:bg-slate-900 border border-gray-200 dark:border-slate-700 text-gray-900 dark:text-white rounded-[3px] text-sm focus:outline-none focus:ring-2 focus:ring-primary/20">
                    <option value="">Select a Course...</option>
                    <?php
                    $stmt = $pdo->prepare("SELECT id, code, name FROM Course WHERE instructorId = ?");
                    $stmt->execute([$_SESSION['instructor_id']]);
                    while ($row = $stmt->fetch()) {
                        echo '<option value="' . $row['id'] . '">' . htmlspecialchars($row['code'] . ' - ' . $row['name']) . '</option>';
                    }
                    ?>
                </select>
            </div>

            <div class="mb-4 flex items-center justify-between">
                <h4 class="font-bold text-gray-900 dark:text-white">Map CSV Columns</h4>
                <span id="row-count" class="text-xs font-bold text-primary bg-primary/10 px-2 py-1 rounded">Found 0 Rows</span>
            </div>
            
            <div id="mapping-container" class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <!-- Injected via JS -->
            </div>

            <div class="mt-6 flex justify-end gap-3">
                <button class="px-5 py-2 text-gray-500 dark:text-gray-400 font-bold text-sm hover:text-gray-900 dark:hover:text-white transition-colors" onclick="resetUpload()">Cancel</button>
                <button id="inject-btn" onclick="runInjection()" class="bg-primary hover:bg-primary-hover text-white px-6 py-2 rounded-[3px] font-bold text-sm flex items-center gap-2 transition-colors">
                    <i data-lucide="check-circle" class="h-4 w-4"></i> Run Injection
                </button>
            </div>
        </div>
    </div>
</div>

<script>
    function switchTab(tab) {
        const dirTab = document.getElementById('tab-directory');
        const impTab = document.getElementById('tab-import');
        const dirContent = document.getElementById('content-directory');
        const impContent = document.getElementById('content-import');

        if (tab === 'directory') {
            dirTab.className = 'border-primary text-primary whitespace-nowrap py-4 px-1 border-b-2 font-bold text-sm transition-colors';
            impTab.className = 'border-transparent text-gray-500 dark:text-gray-400 hover:text-gray-700 dark:hover:text-gray-300 whitespace-nowrap py-4 px-1 border-b-2 font-medium text-sm transition-colors';
            dirContent.classList.remove('hidden');
            impContent.classList.add('hidden');
        } else {
            impTab.className = 'border-primary text-primary whitespace-nowrap py-4 px-1 border-b-2 font-bold text-sm transition-colors';
            dirTab.className = 'border-transparent text-gray-500 dark:text-gray-400 hover:text-gray-700 dark:hover:text-gray-300 whitespace-nowrap py-4 px-1 border-b-2 font-medium text-sm transition-colors';
            impContent.classList.remove('hidden');
            dirContent.classList.add('hidden');
        }
    }

    // Real CSV Upload & Mapping Logic
    const dropZone = document.getElementById('drop-zone');
    const fileInput = document.getElementById('csv-file');
    const mappingUI = document.getElementById('mapping-ui');
    let csvData = [];
    let csvHeaders = [];

    dropZone.addEventListener('click', () => fileInput.click());
    
    fileInput.addEventListener('change', (e) => {
        const file = e.target.files[0];
        if (file) {
            const reader = new FileReader();
            reader.onload = function(event) {
                const text = event.target.result;
                const lines = text.split('\n').filter(line => line.trim().length > 0);
                if (lines.length > 0) {
                    csvHeaders = lines[0].split(',').map(h => h.trim().replace(/^"|"$/g, ''));
                    csvData = lines.slice(1);
                    
                    document.getElementById('row-count').innerText = `Found ${csvData.length} Rows`;
                    buildMappingUI(csvHeaders);
                    
                    dropZone.classList.add('hidden');
                    mappingUI.classList.remove('hidden');
                }
            };
            reader.readAsText(file);
        }
    });

    function buildMappingUI(headers) {
        const container = document.getElementById('mapping-container');
        container.innerHTML = ''; // Clear mock
        
        headers.forEach((header, index) => {
            // Auto-guess mapping based on header name
            let defaultSelect = 'ignore';
            const lowerHeader = header.toLowerCase();
            if (lowerHeader.includes('matric') || lowerHeader.includes('reg') || lowerHeader.includes('id')) defaultSelect = 'matricNo';
            else if (lowerHeader.includes('name')) defaultSelect = 'name';
            else if (lowerHeader.includes('test') || lowerHeader.includes('midterm') || lowerHeader.includes('ca')) defaultSelect = 'testScore';
            else if (lowerHeader.includes('exam') || lowerHeader.includes('final')) defaultSelect = 'examScore';

            const div = document.createElement('div');
            div.className = 'bg-gray-50 dark:bg-slate-800 p-4 rounded-[3px] border border-gray-200 dark:border-slate-700';
            div.innerHTML = `
                <label class="block text-xs font-bold text-gray-500 dark:text-gray-400 mb-2 uppercase tracking-wider">CSV Column: ${header}</label>
                <select id="map-${index}" class="w-full px-3 py-2 bg-white dark:bg-slate-900 border border-gray-200 dark:border-slate-700 text-gray-900 dark:text-white rounded-[3px] text-sm focus:outline-none focus:ring-2 focus:ring-primary/20">
                    <option value="ignore" ${defaultSelect === 'ignore' ? 'selected' : ''}>Ignore</option>
                    <option value="matricNo" ${defaultSelect === 'matricNo' ? 'selected' : ''}>Map to: Matric / Reg Number</option>
                    <option value="name" ${defaultSelect === 'name' ? 'selected' : ''}>Map to: Full Name</option>
                    <option value="testScore" ${defaultSelect === 'testScore' ? 'selected' : ''}>Map to: Test Score</option>
                    <option value="examScore" ${defaultSelect === 'examScore' ? 'selected' : ''}>Map to: Exam Score</option>
                </select>
            `;
            container.appendChild(div);
        });
    }

    async function runInjection() {
        const courseId = document.getElementById('inject-course').value;
        if (!courseId) {
            alert('Please select a course to inject scores into.');
            return;
        }

        const mapping = {};
        csvHeaders.forEach((header, index) => {
            const val = document.getElementById(`map-${index}`).value;
            if (val !== 'ignore') mapping[val] = index;
        });

        if (mapping.matricNo === undefined && mapping.name === undefined) {
            alert('You must map at least the Matric Number or Name to identify the students.');
            return;
        }

        const btn = document.getElementById('inject-btn');
        const originalText = btn.innerHTML;
        btn.innerHTML = '<i data-lucide="loader-2" class="h-4 w-4 animate-spin"></i> Injecting...';
        btn.disabled = true;
        lucide.createIcons();

        try {
            const formData = new FormData();
            formData.append('csvData', JSON.stringify(csvData));
            formData.append('mapping', JSON.stringify(mapping));
            formData.append('courseId', courseId);
            
            const response = await fetch('../api/upload_scores.php', {
                method: 'POST',
                body: formData
            });
            const result = await response.json();
            
            if (response.ok) {
                alert(`Success! Injected scores for ${result.updated} students.`);
                resetUpload();
            } else {
                alert('Error: ' + result.error);
            }
        } catch (e) {
            alert('Failed to upload scores.');
        } finally {
            btn.innerHTML = originalText;
            btn.disabled = false;
            lucide.createIcons();
        }
    }

    function resetUpload() {
        fileInput.value = '';
        csvData = [];
        csvHeaders = [];
        mappingUI.classList.add('hidden');
        dropZone.classList.remove('hidden');
    }
</script>

<?php require_once 'includes/footer.php'; ?>
