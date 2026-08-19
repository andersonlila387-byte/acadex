<?php
$pageTitle = 'Exam Builder';
require_once 'includes/header.php';

$examId = $_GET['id'] ?? null;
$exam = null;
$questions = [];

// Fetch courses for dropdown
$stmt = $pdo->prepare("SELECT id, code, name FROM course WHERE instructorId = ? ORDER BY code ASC");
$stmt->execute([$_SESSION['instructor_id']]);
$courses = $stmt->fetchAll();

// Fetch saved Gemini API key if available
$stmtInst = $pdo->prepare("SELECT geminiApiKey FROM instructor WHERE id = ?");
$stmtInst->execute([$_SESSION['instructor_id']]);
$savedGeminiApiKey = $stmtInst->fetchColumn() ?: '';

if ($examId) {
    // Fetch exam details
    $stmt = $pdo->prepare("SELECT * FROM exam WHERE publicId = ? AND instructorId = ?");
    $stmt->execute([$examId, $_SESSION['instructor_id']]);
    $exam = $stmt->fetch();
    $examInternalId = $exam ? $exam['id'] : null;
    
    if (!$exam) {
        echo "<script>window.location.href = 'exams.php';</script>";
        exit;
    }
    
    // Fetch questions
    $stmt = $pdo->prepare("SELECT * FROM question WHERE examId = ? ORDER BY id ASC");
    $stmt->execute([$examInternalId]);
    $questionsRaw = $stmt->fetchAll();
    
    foreach ($questionsRaw as $q) {
        $opts = json_decode($q['options'], true) ?: [];
        $q['parsedOptions'] = [];
        foreach ($opts as $optText) {
            $q['parsedOptions'][] = [
                'optionText' => $optText,
                'isCorrect' => ($optText === $q['correctAnswer'])
            ];
        }
        $questions[] = $q;
    }
}
?>

<div class="flex items-center gap-4 mb-6">
    <a href="exams.php" class="text-gray-400 hover:text-gray-900 dark:hover:text-white transition-colors">
        <i data-lucide="arrow-left" class="h-5 w-5"></i>
    </a>
    <div>
        <h2 class="text-xl font-bold text-gray-900 dark:text-white transition-colors duration-200">
            <?= $exam ? 'Edit Exam: ' . htmlspecialchars($exam['title']) : 'Create New Exam' ?>
        </h2>
        <p class="text-sm text-gray-500 dark:text-gray-400 inter mt-1 transition-colors duration-200">
            <?= $exam ? 'Configure settings and build your question bank.' : 'Set up the initial rules for this assessment.' ?>
        </p>
    </div>
</div>

<div class="bg-white dark:bg-slate-900 rounded-[3px] border border-gray-200 dark:border-slate-700 shadow-sm overflow-hidden transition-colors duration-200">
    <!-- Tab Navigation -->
    <div class="flex border-b border-gray-200 dark:border-slate-700">
        <button id="tab-btn-settings" onclick="switchTab('settings')" class="px-6 py-3 text-sm font-bold border-b-2 border-primary text-primary transition-colors">
            1. Exam Settings
        </button>
        <?php if ($exam): ?>
        <button id="tab-btn-questions" onclick="switchTab('questions')" class="px-6 py-3 text-sm font-bold border-b-2 border-transparent text-gray-500 hover:text-gray-700 dark:hover:text-gray-300 transition-colors">
            2. Questions Bank (<span id="tab-questions-count"><?= count($questions) ?></span>)
        </button>
        <?php else: ?>
        <span class="px-6 py-3 text-sm font-medium text-gray-400 cursor-not-allowed">
            2. Questions Bank (Save settings first)
        </span>
        <?php endif; ?>
    </div>

    <!-- Settings Tab -->
    <div id="tab-settings" class="p-6 block">
        <form id="exam-settings-form" onsubmit="saveExamSettings(event)">
            <input type="hidden" name="action" value="<?= $exam ? 'update' : 'create' ?>">
            <?php if ($exam): ?>
                <input type="hidden" name="id" value="<?= $exam['publicId'] ?>">
            <?php endif; ?>
            
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-8">
                <!-- Left Column: Basic Information -->
                <div class="space-y-6">
                    <h3 class="text-base font-bold text-gray-900 dark:text-white border-b border-gray-100 dark:border-slate-800 pb-2">Basic Information</h3>
                    
                    <div>
                        <label class="block text-sm font-bold text-gray-700 dark:text-gray-300 mb-1">Exam Title</label>
                        <input type="text" name="title" required value="<?= $exam ? htmlspecialchars($exam['title']) : '' ?>" placeholder="e.g. Midterm Assessment 2026" class="w-full px-4 py-2 bg-white dark:bg-slate-800 border border-gray-200 dark:border-slate-700 rounded-[3px] text-sm focus:outline-none focus:ring-2 focus:ring-primary/20 text-gray-900 dark:text-white transition-colors">
                    </div>

                    <div>
                        <label class="block text-sm font-bold text-gray-700 dark:text-gray-300 mb-1">Course Module</label>
                        <select name="courseId" required class="w-full px-4 py-2 bg-white dark:bg-slate-800 border border-gray-200 dark:border-slate-700 rounded-[3px] text-sm focus:outline-none focus:ring-2 focus:ring-primary/20 text-gray-900 dark:text-white transition-colors">
                            <option value="">Select a Course</option>
                            <?php foreach ($courses as $c): ?>
                                <option value="<?= $c['id'] ?>" <?= ($exam && $exam['courseId'] == $c['id']) ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($c['code']) ?> - <?= htmlspecialchars($c['name']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="grid grid-cols-2 gap-4">
                        <div>
                            <label class="block text-sm font-bold text-gray-700 dark:text-gray-300 mb-1">Duration (Minutes)</label>
                            <input type="number" name="duration" required min="1" max="600" value="<?= $exam ? $exam['duration'] : '60' ?>" class="w-full px-4 py-2 bg-white dark:bg-slate-800 border border-gray-200 dark:border-slate-700 rounded-[3px] text-sm focus:outline-none focus:ring-2 focus:ring-primary/20 text-gray-900 dark:text-white transition-colors">
                        </div>
                        <div class="hidden">
                            <label class="block text-sm font-bold text-gray-700 dark:text-gray-300 mb-1">Pass Mark (%)</label>
                            <input type="number" name="passMark" min="1" max="100" value="<?= $exam ? $exam['passMark'] : '50' ?>" class="w-full px-4 py-2 bg-white dark:bg-slate-800 border border-gray-200 dark:border-slate-700 rounded-[3px] text-sm focus:outline-none focus:ring-2 focus:ring-primary/20 text-gray-900 dark:text-white transition-colors">
                        </div>
                    </div>
                </div>

                <!-- Right Column: Anti-Cheat & Access Controls -->
                <div class="space-y-6">
                    <h3 class="text-base font-bold text-gray-900 dark:text-white border-b border-gray-100 dark:border-slate-800 pb-2">Anti-Cheat & Geofencing</h3>
                    
                    <div class="space-y-4">
                        <label class="flex items-center justify-between cursor-pointer group">
                            <div>
                                <span class="block text-sm font-bold text-gray-900 dark:text-white">Randomize Questions</span>
                                <span class="block text-xs text-gray-500 dark:text-gray-400">Shuffle question order for each student</span>
                            </div>
                            <div class="relative">
                                <input type="checkbox" name="randomizeQuestions" value="1" class="sr-only peer" <?= ($exam && $exam['randomizeQuestions']) ? 'checked' : '' ?>>
                                <div class="w-11 h-6 bg-gray-200 peer-focus:outline-none rounded-full peer dark:bg-slate-700 peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-gray-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all dark:border-gray-600 peer-checked:bg-primary transition-colors"></div>
                            </div>
                        </label>

                        <label class="flex items-center justify-between cursor-pointer group">
                            <div>
                                <span class="block text-sm font-bold text-gray-900 dark:text-white">Randomize Options</span>
                                <span class="block text-xs text-gray-500 dark:text-gray-400">Shuffle multiple-choice answer choices</span>
                            </div>
                            <div class="relative">
                                <input type="checkbox" name="randomizeOptions" value="1" class="sr-only peer" <?= ($exam && $exam['randomizeOptions']) ? 'checked' : '' ?>>
                                <div class="w-11 h-6 bg-gray-200 peer-focus:outline-none rounded-full peer dark:bg-slate-700 peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-gray-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all dark:border-gray-600 peer-checked:bg-primary transition-colors"></div>
                            </div>
                        </label>

                        <label class="flex items-center justify-between cursor-pointer group">
                            <div>
                                <span class="block text-sm font-bold text-gray-900 dark:text-white">Negative Marking</span>
                                <span class="block text-xs text-gray-500 dark:text-gray-400">Deduct marks for wrong answers</span>
                            </div>
                            <div class="relative">
                                <input type="checkbox" name="negativeMarking" value="1" class="sr-only peer" <?= ($exam && $exam['negativeMarking']) ? 'checked' : '' ?>>
                                <div class="w-11 h-6 bg-gray-200 peer-focus:outline-none rounded-full peer dark:bg-slate-700 peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-gray-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all dark:border-gray-600 peer-checked:bg-primary transition-colors"></div>
                            </div>
                        </label>

                        <label class="flex items-center justify-between cursor-pointer group pt-4 border-t border-gray-100 dark:border-slate-800">
                            <div>
                                <span class="block text-sm font-bold text-gray-900 dark:text-white flex items-center gap-2">
                                    <i data-lucide="map-pin" class="h-4 w-4 text-red-500"></i> Location Restricted (Geofenced)
                                </span>
                                <span class="block text-xs text-gray-500 dark:text-gray-400 mt-0.5">Restrict access to students within a specific radius of your location when you start the exam.</span>
                            </div>
                            <div class="relative">
                                <input type="checkbox" name="isLocationRestricted" id="toggle-location" value="1" class="sr-only peer" onchange="toggleRadiusInput()" <?= ($exam && $exam['isLocationRestricted']) ? 'checked' : '' ?>>
                                <div class="w-11 h-6 bg-gray-200 peer-focus:outline-none rounded-full peer dark:bg-slate-700 peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-gray-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all dark:border-gray-600 peer-checked:bg-red-500 transition-colors"></div>
                            </div>
                        </label>
                        
                        <div id="radius-container" class="pl-6 border-l-2 border-red-500 mt-3 transition-all duration-300 <?= ($exam && $exam['isLocationRestricted']) ? 'block' : 'hidden' ?>">
                            <label class="block text-sm font-bold text-gray-700 dark:text-gray-300 mb-1">Geofence Radius (Meters)</label>
                            <input type="number" name="allowedRadius" id="input-radius" min="10" value="<?= $exam ? ($exam['allowedRadius'] ?: '50') : '50' ?>" class="w-full sm:w-1/2 px-4 py-2 bg-white dark:bg-slate-800 border border-gray-200 dark:border-slate-700 rounded-[3px] text-sm focus:outline-none focus:ring-2 focus:ring-red-500/50 text-gray-900 dark:text-white transition-colors">
                            <p class="text-xs text-gray-500 mt-1">Recommended: 50m for a standard lecture hall.</p>
                        </div>
                    </div>
                </div>
            </div>

            <div class="mt-8 pt-6 border-t border-gray-200 dark:border-slate-700 flex justify-end">
                <button type="submit" id="btn-save-settings" class="bg-primary hover:bg-primary-hover text-white px-6 py-2.5 rounded-[3px] font-bold text-sm transition-all shadow-sm flex items-center gap-2">
                    <i data-lucide="save" class="h-4 w-4"></i> <?= $exam ? 'Save Settings' : 'Create Exam & Continue' ?>
                </button>
            </div>
        </form>
    </div>

    <?php if ($exam): ?>
    <!-- Questions Tab -->
    <div id="tab-questions" class="p-6 hidden">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-6">
            <p class="text-sm text-gray-500 dark:text-gray-400">Total points: <span class="font-bold text-gray-900 dark:text-white" id="total-points">0</span></p>
            <div class="flex items-center gap-2">
                <button onclick="openImportModal()" class="bg-white dark:bg-slate-800 border border-gray-200 dark:border-slate-700 text-gray-700 dark:text-gray-300 hover:bg-gray-50 dark:hover:bg-slate-700 px-4 py-2 rounded-[3px] font-bold text-sm transition-all shadow-sm flex items-center gap-2">
                    <i data-lucide="sparkles" class="h-4 w-4 text-amber-500"></i> Bulk Import / AI Scan
                </button>
                <button onclick="openQuestionModal()" class="bg-primary hover:bg-primary-hover text-white px-4 py-2 rounded-[3px] font-bold text-sm transition-all shadow-sm flex items-center gap-2">
                    <i data-lucide="plus" class="h-4 w-4"></i> Add Question
                </button>
            </div>
        </div>

        <div id="questions-list" class="space-y-4">
            <!-- Questions injected via JS -->
        </div>
    </div>
    <?php endif; ?>
</div>

<!-- Question Editor Modal -->
<div id="questionModal" class="fixed inset-0 z-[500] hidden">
    <div class="absolute inset-0 bg-gray-900/40 dark:bg-black/60 backdrop-blur-sm transition-opacity" onclick="closeQuestionModal()"></div>
    
    <div class="fixed inset-0 flex items-center justify-center p-4">
        <div class="bg-white dark:bg-slate-900 rounded-[3px] shadow-lg w-full max-w-2xl max-h-[90vh] overflow-y-auto transform transition-all border border-gray-200 dark:border-slate-700">
            <form id="question-form" onsubmit="saveQuestion(event)">
                <input type="hidden" name="action" value="save_question">
                <input type="hidden" name="examId" value="<?= $exam['id'] ?? '' ?>">
                <input type="hidden" name="questionId" id="modal-q-id" value="">
                
                <div class="px-6 py-4 border-b border-gray-200 dark:border-slate-700 flex justify-between items-center bg-gray-50 dark:bg-slate-800">
                    <h3 class="text-lg font-bold text-gray-900 dark:text-white" id="modal-q-title">Add Question</h3>
                    <button type="button" onclick="closeQuestionModal()" class="text-gray-400 hover:text-gray-500 dark:hover:text-gray-300">
                        <i data-lucide="x" class="h-5 w-5"></i>
                    </button>
                </div>
                
                <div class="p-6 space-y-5">
                    <!-- Question Type Selector -->
                    <div>
                        <label class="block text-sm font-bold text-gray-700 dark:text-gray-300 mb-2">Question Type</label>
                        <div class="grid grid-cols-2 gap-3">
                            <label class="flex items-center gap-3 p-3 rounded-[3px] border border-gray-200 dark:border-slate-700 cursor-pointer hover:border-primary transition-colors bg-gray-50 dark:bg-slate-800/60 has-[:checked]:border-primary has-[:checked]:bg-primary/5">
                                <input type="radio" name="type" value="Objective" id="type-objective" checked onchange="toggleQuestionTypeUI()" class="text-primary focus:ring-primary/20">
                                <div>
                                    <span class="block text-sm font-bold text-gray-900 dark:text-white flex items-center gap-1.5">
                                        <i data-lucide="list" class="h-4 w-4 text-blue-500"></i> Objective
                                    </span>
                                    <span class="block text-xs text-gray-500 dark:text-gray-400">Multiple choice (A, B, C, D)</span>
                                </div>
                            </label>

                            <label class="flex items-center gap-3 p-3 rounded-[3px] border border-gray-200 dark:border-slate-700 cursor-pointer hover:border-primary transition-colors bg-gray-50 dark:bg-slate-800/60 has-[:checked]:border-primary has-[:checked]:bg-primary/5">
                                <input type="radio" name="type" value="Theory" id="type-theory" onchange="toggleQuestionTypeUI()" class="text-primary focus:ring-primary/20">
                                <div>
                                    <span class="block text-sm font-bold text-gray-900 dark:text-white flex items-center gap-1.5">
                                        <i data-lucide="file-text" class="h-4 w-4 text-purple-500"></i> Theory / Essay
                                    </span>
                                    <span class="block text-xs text-gray-500 dark:text-gray-400">Short answer or long explanation</span>
                                </div>
                            </label>
                        </div>
                    </div>

                    <div>
                        <label class="block text-sm font-bold text-gray-700 dark:text-gray-300 mb-1">Question Text</label>
                        <textarea name="text" id="modal-q-text" required rows="3" class="w-full px-4 py-2 bg-white dark:bg-slate-800 border border-gray-200 dark:border-slate-700 rounded-[3px] text-sm focus:outline-none focus:ring-2 focus:ring-primary/20 text-gray-900 dark:text-white transition-colors placeholder-gray-400" placeholder="Type your question here..."></textarea>
                    </div>
                    
                    <div>
                        <label class="block text-sm font-bold text-gray-700 dark:text-gray-300 mb-1">Marks / Points</label>
                        <input type="number" name="marks" id="modal-q-points" required min="1" value="1" class="w-32 px-4 py-2 bg-white dark:bg-slate-800 border border-gray-200 dark:border-slate-700 rounded-[3px] text-sm focus:outline-none focus:ring-2 focus:ring-primary/20 text-gray-900 dark:text-white transition-colors">
                    </div>

                    <!-- Objective Section (Options) -->
                    <div id="section-objective" class="pt-4 border-t border-gray-100 dark:border-slate-800 space-y-3">
                        <div class="flex items-center justify-between mb-1">
                            <label class="block text-sm font-bold text-gray-700 dark:text-gray-300">Answer Options</label>
                            <span class="text-xs text-gray-400">Click a letter to mark it as the correct answer</span>
                        </div>
                        
                        <div class="space-y-3" id="modal-options-container">
                            <!-- JS injected options -->
                        </div>
                    </div>

                    <!-- Theory Section (Model Answer / Rubric) -->
                    <div id="section-theory" class="hidden pt-4 border-t border-gray-100 dark:border-slate-800 space-y-2">
                        <label class="block text-sm font-bold text-gray-700 dark:text-gray-300">
                            Model Answer / Grading Rubric <span class="text-xs font-normal text-gray-400">(Optional guidelines for grading)</span>
                        </label>
                        <textarea name="modelAnswer" id="modal-q-model-answer" rows="3" class="w-full px-4 py-2 bg-white dark:bg-slate-800 border border-gray-200 dark:border-slate-700 rounded-[3px] text-sm focus:outline-none focus:ring-2 focus:ring-primary/20 text-gray-900 dark:text-white transition-colors placeholder-gray-400" placeholder="Provide key points, sample answer, or marking guide..."></textarea>
                    </div>
                </div>
                
                <div class="px-6 py-4 bg-gray-50 dark:bg-slate-800 border-t border-gray-200 dark:border-slate-700 flex justify-end gap-3">
                    <button type="button" onclick="closeQuestionModal()" class="px-4 py-2 text-sm font-bold text-gray-600 dark:text-gray-300 hover:bg-gray-100 dark:hover:bg-slate-700 rounded-[3px] transition-colors">Cancel</button>
                    <button type="submit" id="btn-save-question" class="bg-primary hover:bg-primary-hover text-white px-5 py-2 text-sm font-bold rounded-[3px] transition-colors shadow-sm flex items-center gap-2">
                        <i data-lucide="check" class="h-4 w-4"></i> Save Question
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Bulk Import & AI Vision Modal -->
<div id="importModal" class="fixed inset-0 z-[500] hidden">
    <div class="absolute inset-0 bg-gray-900/40 dark:bg-black/60 backdrop-blur-sm transition-opacity" onclick="closeImportModal()"></div>
    
    <div class="fixed inset-0 flex items-center justify-center p-4">
        <div class="bg-white dark:bg-slate-900 rounded-[3px] shadow-xl w-full max-w-3xl max-h-[90vh] flex flex-col overflow-hidden border border-gray-200 dark:border-slate-700">
            <!-- Header -->
            <div class="px-6 py-4 border-b border-gray-200 dark:border-slate-700 flex justify-between items-center bg-gray-50 dark:bg-slate-800">
                <div>
                    <h3 class="text-base font-bold text-gray-900 dark:text-white flex items-center gap-2">
                        <i data-lucide="sparkles" class="h-5 w-5 text-amber-500"></i> Import Questions / AI Vision OCR
                    </h3>
                    <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">Digitize question papers from Word, PDF, text, or photos of handwritten notes.</p>
                </div>
                <button type="button" onclick="closeImportModal()" class="text-gray-400 hover:text-gray-500 dark:hover:text-gray-300">
                    <i data-lucide="x" class="h-5 w-5"></i>
                </button>
            </div>
            
            <!-- Body Step 1 -->
            <div class="p-6 overflow-y-auto flex-1 space-y-5" id="import-body-step1">
                <!-- Tabs: AI Vision / File Upload / Paste Text -->
                <div class="flex border-b border-gray-200 dark:border-slate-700 overflow-x-auto whitespace-nowrap">
                    <button type="button" id="tab-btn-vision" onclick="switchImportTab('vision')" class="px-4 py-2.5 text-xs font-bold border-b-2 border-primary text-primary transition-colors flex items-center gap-1.5">
                        <i data-lucide="camera" class="h-4 w-4 text-amber-500"></i> 📸 Scan Photo / Handwriting (Gemini 2.5)
                    </button>
                    <button type="button" id="tab-btn-upload" onclick="switchImportTab('upload')" class="px-4 py-2.5 text-xs font-bold border-b-2 border-transparent text-gray-500 hover:text-gray-700 dark:hover:text-gray-300 transition-colors flex items-center gap-1.5">
                        <i data-lucide="file-text" class="h-4 w-4"></i> Word (.docx) / PDF / CSV
                    </button>
                    <button type="button" id="tab-btn-paste" onclick="switchImportTab('paste')" class="px-4 py-2.5 text-xs font-bold border-b-2 border-transparent text-gray-500 hover:text-gray-700 dark:hover:text-gray-300 transition-colors flex items-center gap-1.5">
                        <i data-lucide="clipboard-paste" class="h-4 w-4"></i> Paste Raw Text
                    </button>
                </div>

                <!-- 1. AI Vision OCR Tab (Handwriting & Photo Papers) -->
                <div id="import-tab-vision" class="block space-y-4">
                    <!-- Two-button capture zone -->
                    <div class="grid grid-cols-2 gap-3">
                        <!-- Camera Capture (opens device camera on mobile) -->
                        <button type="button" onclick="document.getElementById('vision-camera-input').click()"
                                class="flex flex-col items-center justify-center gap-2 border-2 border-dashed border-amber-300 dark:border-amber-700/60 hover:border-amber-500 rounded-[3px] p-5 bg-amber-50/30 dark:bg-amber-950/20 transition-colors">
                            <i data-lucide="camera" class="h-8 w-8 text-amber-500"></i>
                            <span class="text-xs font-bold text-gray-800 dark:text-gray-200">📸 Use Camera</span>
                            <span class="text-[10px] text-gray-500">Snap a photo now</span>
                            <!-- capture="environment" opens rear camera by default on mobile -->
                            <input type="file" id="vision-camera-input" accept="image/*" capture="environment" class="hidden" onchange="handleVisionImageSelect(this)">
                        </button>

                        <!-- File Upload (from gallery / file system) -->
                        <button type="button" onclick="document.getElementById('vision-image-input').click()"
                                class="flex flex-col items-center justify-center gap-2 border-2 border-dashed border-gray-300 dark:border-slate-700 hover:border-primary rounded-[3px] p-5 bg-gray-50/50 dark:bg-slate-800/40 transition-colors">
                            <i data-lucide="image-up" class="h-8 w-8 text-primary"></i>
                            <span class="text-xs font-bold text-gray-800 dark:text-gray-200">📁 Upload Image</span>
                            <span class="text-[10px] text-gray-500">JPG, PNG, WEBP, PDF scan</span>
                            <input type="file" id="vision-image-input" accept="image/*" class="hidden" onchange="handleVisionImageSelect(this)">
                        </button>
                    </div>
                    <p class="text-center text-[11px] text-gray-400">Powered by <strong class="text-amber-600">Gemini 2.5 Flash Vision</strong> · Reads printed &amp; handwritten questions · Falls back to HuggingFace Qwen2-VL</p>

                    <!-- Image Preview Container -->
                    <div id="vision-preview-container" class="hidden p-3 bg-gray-50 dark:bg-slate-800 rounded border border-gray-200 dark:border-slate-700 flex items-center gap-4">
                        <img id="vision-preview-img" src="" alt="Scan Preview" class="h-16 w-16 object-cover rounded border border-gray-300">
                        <div class="flex-1">
                            <span class="text-xs font-bold text-gray-800 dark:text-gray-200 block" id="vision-file-name">image.jpg</span>
                            <span class="text-[11px] text-green-600 font-medium">Ready for Vision AI handwriting extraction</span>
                        </div>
                    </div>

                    <!-- Gemini API Key configuration -->
                    <div class="bg-gray-50 dark:bg-slate-800/80 p-4 rounded-[3px] border border-gray-200 dark:border-slate-700 space-y-3">
                        <div class="flex items-center justify-between">
                            <label class="text-xs font-bold text-gray-700 dark:text-gray-300 flex items-center gap-1.5">
                                <i data-lucide="key" class="h-3.5 w-3.5 text-primary"></i> Google Gemini API Key
                            </label>
                            <a href="https://aistudio.google.com/app/apikey" target="_blank" class="text-[11px] text-primary hover:underline font-bold">
                                Get Free API Key &nearr;
                            </a>
                        </div>
                        <input type="password" id="vision-api-key" value="<?= htmlspecialchars($savedGeminiApiKey) ?>" placeholder="AIzaSy..." class="w-full px-3 py-2 bg-white dark:bg-slate-900 border border-gray-200 dark:border-slate-700 rounded-[3px] text-xs font-mono focus:outline-none focus:ring-2 focus:ring-primary/20 text-gray-900 dark:text-white">
                        <div class="flex items-center gap-2">
                            <input type="checkbox" id="save-vision-key" checked class="rounded border-gray-300 text-primary focus:ring-primary/20 cursor-pointer">
                            <label for="save-vision-key" class="text-[11px] text-gray-500 dark:text-gray-400 cursor-pointer">Save this key to my account for future scans</label>
                        </div>
                    </div>
                </div>

                <!-- 2. File Upload Tab (Word / PDF / CSV) -->
                <div id="import-tab-upload" class="hidden space-y-4">
                    <div class="border-2 border-dashed border-gray-300 dark:border-slate-700 hover:border-primary rounded-[3px] p-8 text-center bg-gray-50/50 dark:bg-slate-800/40 transition-colors cursor-pointer" onclick="document.getElementById('import-file-input').click()">
                        <i data-lucide="file-text" class="h-10 w-10 text-primary mx-auto mb-2"></i>
                        <p class="text-sm font-bold text-gray-700 dark:text-gray-200" id="file-select-label">Click to select Word Document (.docx), PDF, or CSV</p>
                        <p class="text-xs text-gray-400 mt-1">Supports typed documents with standard numbering (1., A., B., C., Answer: B)</p>
                        <input type="file" id="import-file-input" accept=".docx,.pdf,.csv,.txt" class="hidden" onchange="handleFileSelect(this)">
                    </div>
                </div>

                <!-- 3. Paste Text Tab -->
                <div id="import-tab-paste" class="hidden space-y-3">
                    <label class="block text-xs font-bold text-gray-700 dark:text-gray-300">Paste your questions below:</label>
                    <textarea id="import-paste-input" rows="8" class="w-full px-4 py-3 bg-white dark:bg-slate-800 border border-gray-200 dark:border-slate-700 rounded-[3px] text-xs font-mono focus:outline-none focus:ring-2 focus:ring-primary/20 text-gray-900 dark:text-white transition-colors" placeholder="1. What is the capital of Nigeria?
A. Lagos
B. Abuja
C. Kano
D. Ibadan
Answer: B

2. Explain the core principle of OOP. (5 marks)
Answer: Object-Oriented Programming is based on classes and objects..."></textarea>
                </div>

                <!-- Guidelines Note -->
                <div class="bg-blue-50 dark:bg-blue-950/40 border border-blue-200 dark:border-blue-800/60 rounded-[3px] p-3 text-xs text-blue-800 dark:text-blue-300">
                    <strong class="font-bold block mb-1">Supported Format Guidelines:</strong>
                    <ul class="list-disc pl-4 space-y-0.5 text-[11px]">
                        <li><strong>Objective Questions:</strong> Numbered prompt (e.g. <code>1. What is...</code>), options (<code>A. Option</code>, <code>B. Option</code>), and correct answer (<code>Answer: B</code>).</li>
                        <li><strong>Theory Questions:</strong> Numbered prompt with optional points (e.g. <code>2. Explain recursion (5 marks)</code>) and optional rubric (<code>Answer: ...</code>).</li>
                    </ul>
                </div>
            </div>

            <!-- Body Step 2 (Preview Screen) -->
            <div class="p-6 overflow-y-auto flex-1 space-y-4 hidden" id="import-body-step2">
                <div class="flex items-center justify-between">
                    <div>
                        <h4 class="text-sm font-bold text-gray-900 dark:text-white flex items-center gap-2">
                            <span>Detected Questions (<span id="parsed-count">0</span>)</span>
                            <span id="parsed-source-badge" class="text-[10px] font-bold uppercase px-2 py-0.5 rounded bg-green-50 text-green-700 border border-green-200"></span>
                        </h4>
                        <p class="text-xs text-gray-400 mt-0.5">Review and verify the extracted questions before batch importing into your exam.</p>
                    </div>
                    <button type="button" onclick="backToImportStep1()" class="text-xs font-bold text-primary hover:underline">
                        &larr; Upload another file/scan
                    </button>
                </div>

                <div id="parsed-preview-list" class="space-y-3 max-h-[350px] overflow-y-auto pr-1">
                    <!-- Preview items injected by JS -->
                </div>
            </div>

            <!-- Footer -->
            <div class="px-6 py-4 bg-gray-50 dark:bg-slate-800 border-t border-gray-200 dark:border-slate-700 flex justify-between items-center">
                <button type="button" onclick="closeImportModal()" class="px-4 py-2 text-sm font-bold text-gray-600 dark:text-gray-300 hover:bg-gray-100 dark:hover:bg-slate-700 rounded-[3px] transition-colors">Cancel</button>
                
                <div id="import-footer-actions">
                    <button type="button" id="btn-parse-file" onclick="parseFileOrText()" class="bg-primary hover:bg-primary-hover text-white px-5 py-2 text-sm font-bold rounded-[3px] transition-colors shadow-sm flex items-center gap-2">
                        <i data-lucide="sparkles" class="h-4 w-4"></i> Scan & Extract Questions
                    </button>
                    <button type="button" id="btn-confirm-import" onclick="confirmBatchImport()" class="hidden bg-green-600 hover:bg-green-700 text-white px-5 py-2 text-sm font-bold rounded-[3px] transition-colors shadow-sm flex items-center gap-2">
                        <i data-lucide="check-check" class="h-4 w-4"></i> Confirm & Import All
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
    // Tab Switching logic
    function switchTab(tab) {
        document.getElementById('tab-settings').classList.toggle('hidden', tab !== 'settings');
        document.getElementById('tab-questions').classList.toggle('hidden', tab !== 'questions');
        
        const btnS = document.getElementById('tab-btn-settings');
        const btnQ = document.getElementById('tab-btn-questions');
        
        if (tab === 'settings') {
            btnS.className = "px-6 py-3 text-sm font-bold border-b-2 border-primary text-primary transition-colors";
            btnQ.className = "px-6 py-3 text-sm font-bold border-b-2 border-transparent text-gray-500 hover:text-gray-700 dark:hover:text-gray-300 transition-colors";
        } else {
            btnS.className = "px-6 py-3 text-sm font-bold border-b-2 border-transparent text-gray-500 hover:text-gray-700 dark:hover:text-gray-300 transition-colors";
            btnQ.className = "px-6 py-3 text-sm font-bold border-b-2 border-primary text-primary transition-colors";
            renderQuestions();
        }
    }

    function toggleRadiusInput() {
        const checked = document.getElementById('toggle-location').checked;
        const container = document.getElementById('radius-container');
        const input = document.getElementById('input-radius');
        if (checked) {
            container.classList.remove('hidden');
            input.required = true;
        } else {
            container.classList.add('hidden');
            input.required = false;
        }
    }

    async function saveExamSettings(e) {
        e.preventDefault();
        const form = e.target;
        const fd = new FormData(form);
        const btn = document.getElementById('btn-save-settings');
        const ogHTML = btn.innerHTML;
        btn.innerHTML = '<i data-lucide="loader-2" class="h-4 w-4 animate-spin"></i> Saving...';
        btn.disabled = true;
        if(typeof lucide !== 'undefined') lucide.createIcons();

        try {
            const res = await fetch('../api/save_exam_settings.php', { method: 'POST', body: fd });
            const data = await res.json();
            if (data.success) {
                if (fd.get('action') === 'create') {
                    window.location.href = `exam_builder.php?id=${data.id}`;
                } else {
                    btn.innerHTML = '<i data-lucide="check" class="h-4 w-4"></i> Saved Successfully';
                    if(typeof lucide !== 'undefined') lucide.createIcons();
                    setTimeout(() => { btn.innerHTML = ogHTML; btn.disabled = false; if(typeof lucide !== 'undefined') lucide.createIcons(); }, 2000);
                }
            } else {
                alert("Error: " + data.error);
                btn.innerHTML = ogHTML; btn.disabled = false;
            }
        } catch (err) {
            alert("Network error.");
            btn.innerHTML = ogHTML; btn.disabled = false;
        }
    }

    // Questions Data Model
    let questions = <?= json_encode($questions) ?>;
    let parsedImportQuestions = [];
    let currentImportTab = 'vision';

    function toggleQuestionTypeUI() {
        const isObjective = document.getElementById('type-objective').checked;
        const objectiveSection = document.getElementById('section-objective');
        const theorySection = document.getElementById('section-theory');
        
        if (isObjective) {
            objectiveSection.classList.remove('hidden');
            theorySection.classList.add('hidden');
            document.querySelectorAll('#modal-options-container input[type="text"]').forEach(input => input.required = true);
        } else {
            objectiveSection.classList.add('hidden');
            theorySection.classList.remove('hidden');
            document.querySelectorAll('#modal-options-container input[type="text"]').forEach(input => input.required = false);
        }
    }

    function renderQuestions() {
        const container = document.getElementById('questions-list');
        container.innerHTML = '';
        let totalPoints = 0;

        if (questions.length === 0) {
            container.innerHTML = `
                <div class="border-2 border-dashed border-gray-200 dark:border-slate-700 rounded-[3px] p-12 text-center">
                    <i data-lucide="help-circle" class="h-10 w-10 text-gray-300 mx-auto mb-3"></i>
                    <h3 class="text-gray-500 font-bold mb-1">No questions added</h3>
                    <p class="text-xs text-gray-400">Click 'Add Question' or 'Bulk Import / AI Scan' to build this exam.</p>
                </div>
            `;
        } else {
            questions.forEach((q, index) => {
                totalPoints += parseInt(q.marks);
                const isTheory = (q.type === 'Theory');
                
                let bodyHtml = '';
                if (isTheory) {
                    bodyHtml = `
                        <div class="mt-2 text-xs text-gray-500 dark:text-gray-400 bg-gray-50 dark:bg-slate-800/80 p-3 rounded-[3px] border border-gray-100 dark:border-slate-700/60">
                            <span class="font-bold text-gray-700 dark:text-gray-300 block mb-1">Model Answer / Rubric:</span>
                            <span class="italic">${q.correctAnswer ? q.correctAnswer : 'No rubric provided (manual grading)'}</span>
                        </div>
                    `;
                } else {
                    let optionsHtml = '';
                    const letters = ['A', 'B', 'C', 'D', 'E', 'F'];
                    (q.parsedOptions || []).forEach((opt, idx) => {
                        const isCorrect = opt.isCorrect == 1 || opt.isCorrect == true;
                        optionsHtml += `
                            <div class="flex items-center gap-2 text-sm">
                                <span class="font-bold w-6 text-gray-400">${letters[idx]}.</span>
                                <span class="${isCorrect ? 'text-green-600 dark:text-green-400 font-bold' : 'text-gray-600 dark:text-gray-400'}">${opt.optionText}</span>
                                ${isCorrect ? '<i data-lucide="check-circle-2" class="h-4 w-4 text-green-500 ml-1"></i>' : ''}
                            </div>
                        `;
                    });
                    bodyHtml = `
                        <div class="space-y-2 pl-6 border-l-2 border-gray-100 dark:border-slate-700">
                            ${optionsHtml}
                        </div>
                    `;
                }

                const typeBadge = isTheory 
                    ? '<span class="inline-flex items-center gap-1 text-[10px] font-bold uppercase px-2 py-0.5 rounded bg-purple-50 text-purple-700 dark:bg-purple-950/40 dark:text-purple-300 border border-purple-200 dark:border-purple-800"><i data-lucide="file-text" class="h-3 w-3"></i> Theory</span>'
                    : '<span class="inline-flex items-center gap-1 text-[10px] font-bold uppercase px-2 py-0.5 rounded bg-blue-50 text-blue-700 dark:bg-blue-950/40 dark:text-blue-300 border border-blue-200 dark:border-blue-800"><i data-lucide="list" class="h-3 w-3"></i> Objective</span>';

                container.innerHTML += `
                    <div class="bg-white dark:bg-slate-800 border border-gray-200 dark:border-slate-700 rounded-[3px] p-5 shadow-sm group">
                        <div class="flex justify-between items-start mb-3">
                            <div>
                                <div class="flex items-center gap-2 mb-1">
                                    ${typeBadge}
                                    <span class="text-xs font-bold text-gray-400">Question ${index + 1}</span>
                                </div>
                                <h4 class="font-bold text-gray-900 dark:text-white text-sm">${q.text}</h4>
                            </div>
                            <div class="flex items-center gap-3">
                                <span class="bg-gray-100 dark:bg-slate-700 text-gray-600 dark:text-gray-300 text-xs font-bold px-2 py-1 rounded-[3px]">${q.marks} pt(s)</span>
                                <div class="opacity-0 group-hover:opacity-100 transition-opacity flex gap-2">
                                    <button onclick="editQuestion(${q.id})" class="text-gray-400 hover:text-primary transition-colors" title="Edit"><i data-lucide="edit-2" class="h-4 w-4"></i></button>
                                    <button onclick="deleteQuestion(${q.id})" class="text-gray-400 hover:text-red-500 transition-colors" title="Delete"><i data-lucide="trash-2" class="h-4 w-4"></i></button>
                                </div>
                            </div>
                        </div>
                        ${bodyHtml}
                    </div>
                `;
            });
        }
        
        document.getElementById('total-points').innerText = totalPoints;
        const countSpan = document.getElementById('tab-questions-count');
        if (countSpan) countSpan.innerText = questions.length;
        if(typeof lucide !== 'undefined') lucide.createIcons();
    }

    // Question Modal Logic
    function openQuestionModal(qId = null) {
        document.getElementById('questionModal').classList.remove('hidden');
        const container = document.getElementById('modal-options-container');
        container.innerHTML = '';
        
        if (qId) {
            document.getElementById('modal-q-title').innerText = 'Edit Question';
            const q = questions.find(x => x.id == qId);
            document.getElementById('modal-q-id').value = q.id;
            document.getElementById('modal-q-text').value = q.text;
            document.getElementById('modal-q-points').value = q.marks;
            
            const isTheory = (q.type === 'Theory');
            document.getElementById('type-theory').checked = isTheory;
            document.getElementById('type-objective').checked = !isTheory;
            
            document.getElementById('modal-q-model-answer').value = isTheory ? (q.correctAnswer || '') : '';

            // Build options
            const letters = ['A', 'B', 'C', 'D'];
            for(let i=0; i<4; i++) {
                const opt = (q.parsedOptions && q.parsedOptions[i]) || { optionText: '', isCorrect: false };
                addOptionInput(letters[i], opt.optionText, opt.isCorrect == 1);
            }
        } else {
            document.getElementById('modal-q-title').innerText = 'Add Question';
            document.getElementById('modal-q-id').value = '';
            document.getElementById('modal-q-text').value = '';
            document.getElementById('modal-q-points').value = '1';
            document.getElementById('modal-q-model-answer').value = '';
            document.getElementById('type-objective').checked = true;
            
            addOptionInput('A', '', true);
            addOptionInput('B', '', false);
            addOptionInput('C', '', false);
            addOptionInput('D', '', false);
        }

        toggleQuestionTypeUI();
        if(typeof lucide !== 'undefined') lucide.createIcons();
    }

    function addOptionInput(letter, text, isCorrect) {
        const container = document.getElementById('modal-options-container');
        const html = `
            <div class="flex items-center gap-3">
                <div class="flex items-center justify-center relative">
                    <input type="radio" name="correctOption" value="${letter}" ${isCorrect ? 'checked' : ''} class="peer sr-only">
                    <div class="w-8 h-8 rounded-full border-2 border-gray-200 dark:border-slate-700 flex items-center justify-center peer-checked:border-green-500 peer-checked:bg-green-50 transition-colors cursor-pointer text-sm font-bold text-gray-500 peer-checked:text-green-600" onclick="this.previousElementSibling.checked=true">
                        ${letter}
                    </div>
                </div>
                <input type="text" name="option_${letter}" value="${text}" placeholder="Option ${letter}" class="flex-1 px-4 py-2 bg-white dark:bg-slate-800 border border-gray-200 dark:border-slate-700 rounded-[3px] text-sm focus:outline-none focus:ring-2 focus:ring-primary/20 text-gray-900 dark:text-white transition-colors">
            </div>
        `;
        container.insertAdjacentHTML('beforeend', html);
    }

    function closeQuestionModal() {
        document.getElementById('questionModal').classList.add('hidden');
    }

    async function saveQuestion(e) {
        e.preventDefault();
        const fd = new FormData(e.target);
        
        const btn = document.getElementById('btn-save-question');
        const og = btn.innerHTML;
        btn.innerHTML = '<i data-lucide="loader-2" class="h-4 w-4 animate-spin"></i> Saving...';
        btn.disabled = true;

        try {
            const res = await fetch('../api/save_question.php', { method: 'POST', body: fd });
            const data = await res.json();
            if (data.success) {
                window.location.reload(); 
            } else {
                alert("Error: " + data.error);
                btn.innerHTML = og; btn.disabled = false;
            }
        } catch (err) {
            alert("Network error.");
            btn.innerHTML = og; btn.disabled = false;
        }
    }

    async function deleteQuestion(qId) {
        if (!confirm("Are you sure you want to delete this question?")) return;
        
        const fd = new FormData();
        fd.append('action', 'delete_question');
        fd.append('id', qId);
        
        try {
            const res = await fetch('../api/save_question.php', { method: 'POST', body: fd });
            const data = await res.json();
            if (data.success) {
                questions = questions.filter(q => q.id != qId);
                renderQuestions();
            } else {
                alert("Error: " + data.error);
            }
        } catch(err) {
            alert("Network error.");
        }
    }

    function editQuestion(qId) {
        openQuestionModal(qId);
    }

    // ==========================================
    // Bulk Import & AI Vision OCR Logic
    // ==========================================
    function openImportModal() {
        document.getElementById('importModal').classList.remove('hidden');
        backToImportStep1();
        if(typeof lucide !== 'undefined') lucide.createIcons();
    }

    function closeImportModal() {
        document.getElementById('importModal').classList.add('hidden');
    }

    function switchImportTab(tab) {
        currentImportTab = tab;
        document.getElementById('import-tab-vision').classList.toggle('hidden', tab !== 'vision');
        document.getElementById('import-tab-upload').classList.toggle('hidden', tab !== 'upload');
        document.getElementById('import-tab-paste').classList.toggle('hidden', tab !== 'paste');
        
        const btnV = document.getElementById('tab-btn-vision');
        const btnU = document.getElementById('tab-btn-upload');
        const btnP = document.getElementById('tab-btn-paste');

        btnV.className = tab === 'vision' ? "px-4 py-2.5 text-xs font-bold border-b-2 border-primary text-primary transition-colors flex items-center gap-1.5" : "px-4 py-2.5 text-xs font-bold border-b-2 border-transparent text-gray-500 hover:text-gray-700 dark:hover:text-gray-300 transition-colors flex items-center gap-1.5";
        btnU.className = tab === 'upload' ? "px-4 py-2.5 text-xs font-bold border-b-2 border-primary text-primary transition-colors flex items-center gap-1.5" : "px-4 py-2.5 text-xs font-bold border-b-2 border-transparent text-gray-500 hover:text-gray-700 dark:hover:text-gray-300 transition-colors flex items-center gap-1.5";
        btnP.className = tab === 'paste' ? "px-4 py-2.5 text-xs font-bold border-b-2 border-primary text-primary transition-colors flex items-center gap-1.5" : "px-4 py-2.5 text-xs font-bold border-b-2 border-transparent text-gray-500 hover:text-gray-700 dark:hover:text-gray-300 transition-colors flex items-center gap-1.5";
    }

    function handleVisionImageSelect(input) {
        if (input.files && input.files[0]) {
            const file = input.files[0];
            // Sync preview
            document.getElementById('vision-file-name').innerText = file.name;
            const previewImg = document.getElementById('vision-preview-img');
            previewImg.src = URL.createObjectURL(file);
            document.getElementById('vision-preview-container').classList.remove('hidden');
            // If camera was used, also set the label on the other button area for UX clarity
            if (input.id === 'vision-camera-input') {
                document.getElementById('vision-image-input').value = ''; // clear file input
            } else {
                document.getElementById('vision-camera-input').value = '';
            }
        }
    }

    function handleFileSelect(input) {
        if (input.files && input.files[0]) {
            document.getElementById('file-select-label').innerHTML = `<strong class="text-primary">${input.files[0].name}</strong> selected`;
        }
    }

    function backToImportStep1() {
        document.getElementById('import-body-step1').classList.remove('hidden');
        document.getElementById('import-body-step2').classList.add('hidden');
        document.getElementById('btn-parse-file').classList.remove('hidden');
        document.getElementById('btn-confirm-import').classList.add('hidden');
    }

    async function parseFileOrText() {
        const btn = document.getElementById('btn-parse-file');
        const og = btn.innerHTML;
        btn.disabled = true;

        if (currentImportTab === 'vision') {
            btn.innerHTML = '<i data-lucide="loader-2" class="h-4 w-4 animate-spin"></i> Analyzing Handwriting with Gemini Vision...';
            if(typeof lucide !== 'undefined') lucide.createIcons();

            // Check camera input first, then file input
            const cameraInput = document.getElementById('vision-camera-input');
            const fileInput   = document.getElementById('vision-image-input');
            const imageInput  = (cameraInput && cameraInput.files && cameraInput.files[0]) ? cameraInput : fileInput;

            if (!imageInput || !imageInput.files || !imageInput.files[0]) {
                alert("Please snap a photo or upload an image of the question paper first.");
                btn.innerHTML = og; btn.disabled = false;
                return;
            }

            const apiKey = document.getElementById('vision-api-key').value.trim();
            const saveKey = document.getElementById('save-vision-key').checked;

            const fd = new FormData();
            fd.append('image', imageInput.files[0]);
            fd.append('geminiApiKey', apiKey);
            if (saveKey) fd.append('saveKey', '1');

            try {
                const res = await fetch('../api/ai_vision_ocr.php', { method: 'POST', body: fd });
                const data = await res.json();
                
                if (data.success && data.questions && data.questions.length > 0) {
                    parsedImportQuestions = data.questions;
                    document.getElementById('parsed-source-badge').innerText = data.source || 'Vision AI';
                    renderParsedPreview();
                    
                    document.getElementById('import-body-step1').classList.add('hidden');
                    document.getElementById('import-body-step2').classList.remove('hidden');
                    document.getElementById('btn-parse-file').classList.add('hidden');
                    document.getElementById('btn-confirm-import').classList.remove('hidden');
                } else {
                    alert(data.error || "AI could not extract questions from this image.");
                }
            } catch (err) {
                alert("An error occurred during Vision AI processing.");
            } finally {
                btn.innerHTML = og; btn.disabled = false;
                if(typeof lucide !== 'undefined') lucide.createIcons();
            }

        } else {
            btn.innerHTML = '<i data-lucide="loader-2" class="h-4 w-4 animate-spin"></i> Parsing Document...';
            if(typeof lucide !== 'undefined') lucide.createIcons();

            const fd = new FormData();
            if (currentImportTab === 'upload') {
                const fileInput = document.getElementById('import-file-input');
                if (!fileInput.files || !fileInput.files[0]) {
                    alert("Please select a file first.");
                    btn.innerHTML = og; btn.disabled = false;
                    return;
                }
                fd.append('file', fileInput.files[0]);
            } else {
                const pasteText = document.getElementById('import-paste-input').value.trim();
                if (!pasteText) {
                    alert("Please paste your questions text.");
                    btn.innerHTML = og; btn.disabled = false;
                    return;
                }
                fd.append('text', pasteText);
            }

            try {
                const res = await fetch('../api/parse_questions_file.php', { method: 'POST', body: fd });
                const data = await res.json();
                
                if (data.success && data.questions && data.questions.length > 0) {
                    parsedImportQuestions = data.questions;
                    document.getElementById('parsed-source-badge').innerText = 'Document Parser';
                    renderParsedPreview();
                    
                    document.getElementById('import-body-step1').classList.add('hidden');
                    document.getElementById('import-body-step2').classList.remove('hidden');
                    document.getElementById('btn-parse-file').classList.add('hidden');
                    document.getElementById('btn-confirm-import').classList.remove('hidden');
                } else {
                    alert(data.error || "No questions could be parsed.");
                }
            } catch (err) {
                alert("An error occurred during file parsing.");
            } finally {
                btn.innerHTML = og; btn.disabled = false;
                if(typeof lucide !== 'undefined') lucide.createIcons();
            }
        }
    }

    function renderParsedPreview() {
        document.getElementById('parsed-count').innerText = parsedImportQuestions.length;
        const container = document.getElementById('parsed-preview-list');
        container.innerHTML = '';

        parsedImportQuestions.forEach((q, idx) => {
            const isTheory = q.type === 'Theory';
            let detailsHtml = '';
            
            if (isTheory) {
                detailsHtml = `<p class="text-xs text-gray-500 italic mt-1">${q.correctAnswer ? 'Rubric: ' + q.correctAnswer : 'Theory essay prompt'}</p>`;
            } else {
                const letters = ['A', 'B', 'C', 'D', 'E'];
                detailsHtml = '<div class="grid grid-cols-2 gap-1 mt-2">';
                (q.options || []).forEach((opt, optIdx) => {
                    const isCorr = (opt === q.correctAnswer);
                    detailsHtml += `
                        <div class="text-xs ${isCorr ? 'text-green-600 font-bold' : 'text-gray-500'}">
                            ${letters[optIdx] || optIdx + 1}. ${opt} ${isCorr ? '✓' : ''}
                        </div>
                    `;
                });
                detailsHtml += '</div>';
            }

            container.innerHTML += `
                <div class="p-3 bg-gray-50 dark:bg-slate-800/60 rounded-[3px] border border-gray-200 dark:border-slate-700 flex justify-between items-start gap-3">
                    <div class="flex-1">
                        <div class="flex items-center gap-2 mb-1">
                            <span class="text-[10px] font-bold uppercase px-1.5 py-0.5 rounded ${isTheory ? 'bg-purple-100 text-purple-700' : 'bg-blue-100 text-blue-700'}">${q.type}</span>
                            <span class="text-xs font-bold text-gray-700 dark:text-gray-300">Q${idx + 1}.</span>
                            <span class="text-xs font-medium text-gray-900 dark:text-white">${q.text}</span>
                        </div>
                        ${detailsHtml}
                    </div>
                    <div class="flex items-center gap-2">
                        <span class="text-xs font-bold text-gray-500">${q.marks} pt</span>
                        <button type="button" onclick="removeParsedQuestion(${idx})" class="text-gray-400 hover:text-red-500 p-1">
                            <i data-lucide="trash-2" class="h-3.5 w-3.5"></i>
                        </button>
                    </div>
                </div>
            `;
        });

        if(typeof lucide !== 'undefined') lucide.createIcons();
    }

    function removeParsedQuestion(idx) {
        parsedImportQuestions.splice(idx, 1);
        if (parsedImportQuestions.length === 0) {
            backToImportStep1();
        } else {
            renderParsedPreview();
        }
    }

    async function confirmBatchImport() {
        if (parsedImportQuestions.length === 0) return;
        
        const btn = document.getElementById('btn-confirm-import');
        const og = btn.innerHTML;
        btn.innerHTML = '<i data-lucide="loader-2" class="h-4 w-4 animate-spin"></i> Importing ' + parsedImportQuestions.length + ' Questions...';
        btn.disabled = true;

        const fd = new FormData();
        fd.append('examId', '<?= $exam['id'] ?? '' ?>');
        fd.append('questions', JSON.stringify(parsedImportQuestions));

        try {
            const res = await fetch('../api/batch_save_questions.php', { method: 'POST', body: fd });
            const data = await res.json();
            
            if (data.success) {
                alert(`Success! ${data.count} questions imported into your question bank.`);
                window.location.reload();
            } else {
                alert("Error: " + data.error);
                btn.innerHTML = og; btn.disabled = false;
            }
        } catch(err) {
            alert("Network error during import.");
            btn.innerHTML = og; btn.disabled = false;
        }
    }

    document.addEventListener('DOMContentLoaded', () => {
        if(typeof lucide !== 'undefined') lucide.createIcons();
        if(questions.length > 0) renderQuestions();
    });
</script>

<?php require_once 'includes/footer.php'; ?>
