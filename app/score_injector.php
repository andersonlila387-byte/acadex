<?php
session_start();
require_once "../db.php";
$pageTitle = "Score Injector";
require_once "includes/header.php";

// Fetch courses and exams for the dropdown
$stmt = $pdo->prepare("
    SELECT e.id, e.title, c.code as courseCode 
    FROM exam e 
    JOIN course c ON e.courseId = c.id 
    WHERE e.instructorId = ? 
    ORDER BY e.createdAt DESC
");
$stmt->execute([$_SESSION["instructor_id"]]);
$exams = $stmt->fetchAll();
?>

<div class="mb-6">
    <h2 class="text-xl font-bold text-gray-900 dark:text-white">Smart Score Injector</h2>
    <p class="text-sm text-gray-500 dark:text-gray-400 inter mt-1">Automatically merge student test scores directly into your school's existing CSV template.</p>
</div>

<div class="bg-white dark:bg-slate-900 border border-gray-200 dark:border-slate-800 rounded-xl p-6 md:p-8 max-w-4xl mx-auto shadow-sm">
    
    <!-- Step 1: Select Exam -->
    <div class="mb-8">
        <h3 class="text-lg font-bold text-gray-900 dark:text-white mb-4 flex items-center gap-2">
            <span class="flex items-center justify-center bg-primary text-white w-6 h-6 rounded-full text-xs">1</span> 
            Select Source Exam
        </h3>
        <select id="exam-select" class="w-full bg-gray-50 dark:bg-slate-800 border border-gray-300 dark:border-slate-600 rounded px-4 py-3 focus:outline-none focus:ring-2 focus:ring-primary dark:text-white">
            <option value="" disabled selected>Choose the exam to pull scores from...</option>
            <?php foreach ($exams as $ex): ?>
                <option value="<?= $ex["id"] ?>"><?= htmlspecialchars($ex["courseCode"] . " - " . $ex["title"]) ?></option>
            <?php endforeach; ?>
        </select>
    </div>

    <!-- Step 2: Upload CSV -->
    <div class="mb-8 opacity-50 pointer-events-none transition-opacity" id="step-2">
        <h3 class="text-lg font-bold text-gray-900 dark:text-white mb-4 flex items-center gap-2">
            <span class="flex items-center justify-center bg-primary text-white w-6 h-6 rounded-full text-xs">2</span> 
            Upload Your Template (CSV)
        </h3>
        <div class="border-2 border-dashed border-gray-300 dark:border-slate-600 rounded-xl p-8 text-center hover:border-primary transition-colors cursor-pointer" id="file-drop-area">
            <input type="file" id="csv-file" accept=".csv" class="hidden">
            <i data-lucide="file-spreadsheet" class="h-10 w-10 text-gray-400 mx-auto mb-3"></i>
            <p class="font-bold text-gray-700 dark:text-gray-300">Click to upload or drag and drop</p>
            <p class="text-xs text-gray-500 mt-1">.csv files only. Convert Excel files to CSV first.</p>
        </div>
        <p id="file-name-display" class="text-sm font-bold text-primary mt-2 hidden text-center"></p>
    </div>

    <!-- Step 3: Column Mapping -->
    <div class="mb-8 opacity-50 pointer-events-none transition-opacity hidden" id="step-3">
        <h3 class="text-lg font-bold text-gray-900 dark:text-white mb-4 flex items-center gap-2">
            <span class="flex items-center justify-center bg-primary text-white w-6 h-6 rounded-full text-xs">3</span> 
            Map Columns
        </h3>
        
        <div class="grid grid-cols-1 md:grid-cols-2 gap-6 bg-gray-50 dark:bg-slate-800 p-6 rounded-lg border border-gray-200 dark:border-slate-700">
            <div>
                <label class="block text-sm font-bold text-gray-700 dark:text-gray-300 mb-2">Matric Number Column</label>
                <p class="text-xs text-gray-500 mb-2">Which column in your CSV contains the student Matric numbers to match against></p>
                <select id="matric-col" class="w-full bg-white dark:bg-slate-900 border border-gray-300 dark:border-slate-600 rounded px-3 py-2 focus:outline-none focus:ring-2 focus:ring-primary dark:text-white">
                </select>
            </div>
            <div>
                <label class="block text-sm font-bold text-gray-700 dark:text-gray-300 mb-2">Target Score Column</label>
                <p class="text-xs text-gray-500 mb-2">Which column should AcadEx inject the Test Scores into?</p>
                <select id="score-col" class="w-full bg-white dark:bg-slate-900 border border-gray-300 dark:border-slate-600 rounded px-3 py-2 focus:outline-none focus:ring-2 focus:ring-primary dark:text-white">
                </select>
            </div>
        </div>

        <div class="mt-8 text-center">
            8button id="process-btn" class="bg-primary hover:bg-primary-hover text-white px-8 py-3 rounded-[3px] font-bold shadow-lg transition-all flex items-center gap-2 mx-auto">
                <i data-lucide="wand-2" class="h-5 w-5"></i> Process & Download
            </button>
        </div>
    </div>
</div>

<script src="https://cdnjs.cloudflare.com/ajax/libs/PapaParse/5.4.1/papaparse.min.js"></script>
<script>
    const examSelect = document.getElementById("exam-select");
    const step2 = document.getElementById("step-2");
    const step3 = document.getElementById("step-3");
    const fileDropArea = document.getElementById("file-drop-area");
    const fileInput = document.getElementById("csv-file");
    const fileNameDisplay = document.getElementById("file-name-display");
    
    let parsedData = [];
    let csvHeaders = [];
    let examScores = {};

    examSelect.addEventListener("change", async (e) => {
        const val = e.target.value;
        if (val) {
            step2.classList.remove("opacity-50", "pointer-events-none");
            
            // Prefetch scores in background
            try {
                const res = await fetch(`../api/get_exam_scores.php?examId=${val}`);
                const data = await res.json();
                if (data.success) {
                    examScores = data.scores;
                } else {
                    showToast("Failed to load exam scores.");
                }
            } catch (err) {
                showToast("Network error fetching scores.");
            }
        }
    });

    fileDropArea.addEventListener("click", () => fileInput.click());

    fileInput.addEventListener("change", (e) => {
        if (e.target.files.length > 0) {
            handleFile(e.target.files[0]);
        }
    });

    fileDropArea.addEventListener("dragover", (e) => { e.preventDefault(); fileDropArea.classList.add("border-primary"); });
    fileDropArea.addEventListener("dragleave", () => { fileDropArea.classList.remove("border-primary"); });
    fileDropArea.addEventListener("drop", (e) => {
        e.preventDefault();
        fileDropArea.classList.remove("border-primary");
        if (e.dataTransfer.files.length > 0) {
            handleFile(e.dataTransfer.files[0]);
        }
    });

    function handleFile(file) {
        if (!file.name.toLowerCase().endsWith(".csv")) {
            showToast("Please upload a valid .csv file.");
            return;
        }
        fileNameDisplay.textContent = file.name;
        fileNameDisplay.classList.remove("hidden");
        
        Papa.parse(file, {
            complete: function(results) {
                parsedData = results.data;
                // Assuming first row is headers
                csvHeaders = parsedData[0];
                populateDropdowns();
                
                step3.classList.remove("hidden", "opacity-50", "pointer-events-none");
                step3.scrollIntoView({ behavior: "smooth" });
            },
            error: function(err) {
                showToast("Error parsing CSV: " + err.message);
            }
        });
    }

    function populateDropdowns() {
        const matricCol = document.getElementById("matric-col");
        const scoreCol = document.getElementById("score-col");
        
        matricCol.innerHTML = "";
        scoreCol.innerHTML = "";
        
        csvHeaders.forEach((header, index) => {
            const hText = header ? header.trim() : `Column ${index + 1}`;
            matricCol.innerHTML += `<option value="${index}">${hText}</option>`;
            scoreCol.innerHTML += `<option value="${index}">${hText}</option>`;
            
            const hLower = hText.toLowerCase();
            if (hLower.includes("matric") || hLower.includes("reg")) matricCol.value = index;
            if (hLower.includes("test") || hLower.includes("score")) scoreCol.value = index;
        });
    }

    document.getElementById("process-btn").addEventListener("click", () => {
        const matricIdx = document.getElementById("matric-col").value;
        const scoreIdx = document.getElementById("score-col").value;
        
        if (matricIdx === "" || scoreIdx === "") {
            showToast("Please map the columns first.");
            return;
        }

        let injectedCount = 0;
        
        for (let i = 1; i < parsedData.length; i++) {
            const row = parsedData[i];
            if (row.length <= matricIdx) continue;
            
            const matric = row[matricIdx] ? row[matricIdx].trim().toUpperCase() : "";
            if (matric && examScores[matric] !== undefined) {
                while (row.length <= scoreIdx) {
                    row.push("");
                }
                row[scoreIdx] = examScores[matric];
                injectedCount++;
            }
        }

        const newCsv = Papa.unparse(parsedData);
        const blob = new Blob([newCsv], { type: "text/csv;charset=utf-8;" });
        const url = URL.createObjectURL(blob);
        const a = document.createElement("a");
        a.href = url;
        a.download = fileNameDisplay.textContent.replace(".csv", "_Injected.csv");
        a.click();
        
        showToast(`Success! Auto-filled scores for ${injectedCount} students. Your new file is downloading.`);
    });
</script>

<?php require_once "includes/footer.php"; ?>
