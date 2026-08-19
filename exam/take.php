<?php
session_start();
require_once '../db.php';

// ─── Security & Session Check ───────────────────────────────────────────────
$examPublicId = trim($_GET['id'] ?? '');

if (!$examPublicId || !isset($_SESSION['exam_student_id']) || $_SESSION['exam_public_id'] !== $examPublicId) {
    header("Location: index.php?id=" . urlencode($examPublicId));
    exit;
}

$studentId      = $_SESSION['exam_student_id'];
$examInternalId = $_SESSION['exam_internal_id'];

// Fetch exam details
$stmt = $pdo->prepare("SELECT * FROM exam WHERE id = ? AND status = 'Live'");
$stmt->execute([$examInternalId]);
$exam = $stmt->fetch();

if (!$exam) {
    die("This exam is no longer active.");
}

// ─── Initialize Result & Timer ──────────────────────────────────────────────
// Check if result row already exists for this attempt
$stmt = $pdo->prepare("SELECT * FROM result WHERE studentId = ? AND examId = ?");
$stmt->execute([$studentId, $examInternalId]);
$result = $stmt->fetch();

if ($result && $result['status'] === 'Completed') {
    // Already submitted
    header("Location: result.php?id=" . urlencode($examPublicId));
    exit;
} elseif ($result && $result['status'] === 'Rejected') {
    // Lecturer kicked them out
    session_destroy();
    die("Your access to this exam has been revoked by the lecturer.");
}

if (!$result) {
    // Create new result row (starts the timer)
    $stmtInsert = $pdo->prepare("
        INSERT INTO result (studentId, examId, status, tabSwitchCount, createdAt) 
        VALUES (?, ?, 'In Progress', 0, NOW())
    ");
    $stmtInsert->execute([$studentId, $examInternalId]);
    
    // Fetch newly created result
    $stmt->execute([$studentId, $examInternalId]);
    $result = $stmt->fetch();
}

// Calculate remaining time using Database time to prevent PHP vs MySQL timezone mismatches
$stmtTime = $pdo->prepare("SELECT UNIX_TIMESTAMP(createdAt) as c_time, UNIX_TIMESTAMP(NOW()) as n_time FROM result WHERE id = ?");
$stmtTime->execute([$result['id']]);
$timeData = $stmtTime->fetch();

$createdAtTime = (int)$timeData['c_time'];
$nowTime       = (int)$timeData['n_time'];
$durationSecs  = (int)$exam['duration'] * 60;

$endTime       = $createdAtTime + $durationSecs;
$timeRemaining = $endTime - $nowTime;

if ($timeRemaining <= 0) {
    // Auto-submit if time is up
    $timeRemaining = 0;
}

// ─── Handle Form Submission ─────────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_exam'])) {
    
    // Safety check - don't process if already completed or rejected
    if ($result['status'] === 'Completed') {
        header("Location: result.php?id=" . urlencode($examPublicId));
        exit;
    } elseif ($result['status'] === 'Rejected') {
        session_destroy();
        die("Your access to this exam has been revoked by the lecturer.");
    }

    $rawAnswers = $_POST['answers'] ?? [];
    $tabSwitches = (int)($_POST['tabSwitches'] ?? $result['tabSwitchCount']);
    
    $structuredAnswers = [];
    $objectiveScore = 0;

    // Fetch all questions to grade objectives immediately
    $stmtQ = $pdo->prepare("SELECT * FROM question WHERE examId = ?");
    $stmtQ->execute([$examInternalId]);
    $allQuestions = $stmtQ->fetchAll(PDO::FETCH_ASSOC);

    // Map questions for quick lookup
    $qMap = [];
    foreach ($allQuestions as $q) {
        $qMap[$q['id']] = $q;
    }

    // Process submitted answers
    foreach ($rawAnswers as $qId => $ansText) {
        $qId = (int)$qId;
        if (!isset($qMap[$qId])) continue; // Ignore if not a valid question

        $question = $qMap[$qId];
        $isCorrect = false;
        $earnedMarks = null;
        $ansText = trim($ansText);

        if ($question['type'] === 'Objective') {
            // Check if matches correct answer exactly
            if (strcasecmp($ansText, $question['correctAnswer']) === 0) {
                $objectiveScore += (float)$question['marks'];
                $earnedMarks = (float)$question['marks'];
            } else {
                $earnedMarks = 0;
                if ($exam['negativeMarking']) {
                    // Simple negative marking: subtract 50% of question marks (customizable later)
                    $objectiveScore -= ((float)$question['marks'] * 0.5);
                }
            }
            
            $structuredAnswers["q_{$qId}"] = [
                'answer'     => $ansText,
                'imageUrl'   => null,
                'finalScore' => $earnedMarks,
                'aiFeedback' => null,
                'gradeSource'=> 'auto'
            ];
        } else {
            // Theory - requires manual or AI grading later
            $structuredAnswers["q_{$qId}"] = [
                'answer'     => $ansText,
                'imageUrl'   => null,
                'finalScore' => null, // Needs grading
                'aiFeedback' => null,
                'gradeSource'=> null
            ];
        }
    }

    // Update result row
    $jsonAnswers = json_encode($structuredAnswers);
    $stmtUpdate = $pdo->prepare("
        UPDATE result 
        SET answers = ?, score = ?, status = 'Completed', tabSwitchCount = ? 
        WHERE id = ?
    ");
    $stmtUpdate->execute([$jsonAnswers, $objectiveScore, $tabSwitches, $result['id']]);

    // Redirect to results screen
    header("Location: result.php?id=" . urlencode($examPublicId));
    exit;
}

// ─── Fetch Questions for Display ────────────────────────────────────────────
$stmt = $pdo->prepare("SELECT * FROM question WHERE examId = ? ORDER BY type, id");
$stmt->execute([$examInternalId]);
$questions = $stmt->fetchAll();

// Optional: Randomize if exam settings dictate
if ($exam['randomizeQuestions']) {
    shuffle($questions);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($exam['title']) ?> — CBT Portal</title>
    
    <!-- PWA Settings -->
    <link rel="manifest" href="manifest.json">
    <meta name="theme-color" content="#115E59">
    <link rel="apple-touch-icon" href="../assets/img/icon-192x192.png">
    
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <script src="https://unpkg.com/lucide@latest"></script>
    <script>
        // 🟢 AUTO-SAVE TO LOCALSTORAGE
        const autoSaveKey = `acadex_answers_<?= $examInternalId ?>`;
        
        function saveDraft() {
            const formData = new FormData(document.getElementById('exam-form'));
            const data = {};
            formData.forEach((val, key) => {
                if (key !== 'submit_exam' && key !== 'tabSwitches') data[key] = val;
            });
            localStorage.setItem(autoSaveKey, JSON.stringify(data));
        }

        function restoreDraft() {
            const saved = localStorage.getItem(autoSaveKey);
            if (!saved) return;
            try {
                const data = JSON.parse(saved);
                for (const key in data) {
                    const input = document.querySelector(`[name="${key}"]`);
                    if (!input) continue;
                    if (input.type === 'radio' || input.type === 'checkbox') {
                        const specificRadio = document.querySelector(`[name="${key}"][value="${data[key]}"]`);
                        if (specificRadio) specificRadio.checked = true;
                    } else {
                        input.value = data[key];
                    }
                }
            } catch(e) {}
        }

        // Listen for input changes and auto-save
        document.addEventListener('DOMContentLoaded', () => {
            const form = document.getElementById('exam-form');
            if (form) {
                form.addEventListener('input', saveDraft);
                form.addEventListener('change', saveDraft);
                restoreDraft();
            }
        });
    </script>
    <style>
        body { font-family: 'Plus Jakarta Sans', sans-serif; background: #f3f4f6; overflow: hidden; }
        .inter { font-family: 'Inter', sans-serif; }
        
        @keyframes fastBlink {
            from { background-color: #fee2e2; color: #b91c1c; transform: scale(1); }
            to { background-color: #fca5a5; color: #991b1b; transform: scale(0.98); }
        }
        .fast-blink { animation: fastBlink 0.4s infinite alternate; }
        
        /* Layout Grid */
        .cbt-layout { display: grid; grid-template-columns: 1fr 320px; height: calc(100vh - 64px); }
        @media (max-width: 1024px) { 
            body { overflow: auto; background: white; }
            .cbt-layout { display: flex; flex-direction: column; height: auto; min-height: calc(100vh - 64px); }
            
            /* Top Grid Nav on Mobile */
            aside { display: block !important; order: -1; width: 100%; height: auto; border-left: none; border-bottom: 1px solid #e5e7eb; padding: 12px; background: white; position: sticky; top: 0; z-index: 40; }
            aside > div:first-child { display: none; } /* Hide "Navigation Panel" title */
            aside > div:nth-child(2) { padding: 0; overflow-x: auto; white-space: nowrap; -webkit-overflow-scrolling: touch; }
            aside > div:nth-child(2) .grid { display: inline-flex; gap: 8px; padding-bottom: 4px; }
            aside > div:last-child { display: none; } /* Hide Submit button */
            
            main { flex: 1; height: auto; overflow: visible; padding-bottom: 100px; }
            main > div.overflow-y-auto { overflow-y: visible; padding: 20px; }
            
            /* Sticky Bottom Action Bar */
            main > div:last-child { position: fixed; bottom: 0; left: 0; right: 0; height: auto; padding: 12px 20px; box-shadow: 0 -4px 15px rgba(0,0,0,0.05); z-index: 50; }
        }

        /* Custom Radio */
        .custom-radio input[type="radio"] { display: none; }
        .custom-radio label {
            display: flex; align-items: flex-start; gap: 16px;
            padding: 18px 24px; border-radius: 8px;
            border: 2px solid #e5e7eb; background: #fff;
            cursor: pointer; transition: all 0.2s; font-size: 16px;
        }
        .custom-radio label:hover { background: #f9fafb; border-color: #d1d5db; }
        .custom-radio input[type="radio"]:checked + label {
            border-color: hsl(168, 60%, 22%); background: hsla(168, 60%, 22%, 0.05);
        }
        .radio-letter {
            width: 28px; height: 28px; border-radius: 50%;
            background: #f3f4f6; color: #4b5563; font-weight: 700;
            display: flex; align-items: center; justify-content: center;
            flex-shrink: 0; font-family: 'Inter', sans-serif;
            transition: all 0.2s;
        }
        .custom-radio input[type="radio"]:checked + label .radio-letter {
            background: hsl(168, 60%, 22%); color: #fff;
        }

        /* Nav Grid Buttons */
        .nav-btn {
            width: 40px; height: 40px; border-radius: 6px; border: 1.5px solid #d1d5db;
            background: #fff; color: #374151; font-weight: 600; font-family: 'Inter', sans-serif;
            display: flex; align-items: center; justify-content: center;
            cursor: pointer; transition: all 0.15s;
        }
        .nav-btn:hover { background: #f3f4f6; }
        .nav-btn.answered { background: hsl(168, 60%, 22%); color: #fff; border-color: hsl(168, 60%, 22%); }
        .nav-btn.active { border-width: 3px; border-color: #f59e0b; box-shadow: 0 0 0 3px hsla(45,90%,55%,0.2); }

        /* Question Container */
        .q-container { display: none; }
        .q-container.active { display: block; animation: fadeIn 0.3s ease; }
        @keyframes fadeIn { from { opacity: 0; transform: translateY(10px); } to { opacity: 1; transform: translateY(0); } }

        /* Calculator */
        #calculator { display: none; }
        .calc-btn {
            background: #f3f4f6; border: 1px solid #e5e7eb; border-radius: 4px;
            font-size: 18px; font-weight: 600; padding: 12px; cursor: pointer;
            transition: background 0.1s;
        }
        .calc-btn:hover { background: #e5e7eb; }
        .calc-btn.op { background: #e0e7ff; color: #4338ca; border-color: #c7d2fe; }
        .calc-btn.eq { background: hsl(168, 60%, 22%); color: #fff; border-color: hsl(168, 60%, 22%); grid-column: span 2; }
        
        .spinner { width:18px;height:18px;border:2.5px solid rgba(255,255,255,.3);border-top-color:#fff;border-radius:50%;animation:spin .7s linear infinite; }
        @keyframes spin { to { transform: rotate(360deg); } }
    </style>
</head>
<body class="text-gray-800">

    <!-- STRICT FULLSCREEN OVERLAY -->
    <div id="fullscreen-overlay" class="fixed inset-0 bg-gray-900 z-[9999] flex flex-col items-center justify-center p-6 text-center">
        <div class="bg-white rounded-xl shadow-2xl p-10 max-w-lg w-full">
            <i data-lucide="maximize" class="h-16 w-16 text-[hsl(168,60%,22%)] mx-auto mb-4"></i>
            <h2 class="text-2xl font-black text-gray-900 mb-2">Strict Exam Mode</h2>
            <p class="text-gray-600 mb-8 leading-relaxed">This exam requires <strong>Fullscreen Mode</strong> to prevent cheating. Once you enter, pressing ESC or trying to exit fullscreen will <strong>instantly submit your exam</strong>.</p>
            <button id="enter-fullscreen-btn" class="bg-[hsl(168,60%,22%)] hover:bg-[hsl(168,60%,18%)] text-white px-8 py-4 rounded font-bold text-lg w-full transition-colors shadow-lg flex items-center justify-center gap-2">
                Enter Fullscreen & Continue
            </button>
        </div>
    </div>

    <!-- 📱 Header (Sticky) 📱 -->
    <header class="h-16 bg-[hsl(168,60%,18%)] text-white shadow-md sticky top-0 z-50 flex items-center justify-between px-4 sm:px-6">
        <div class="flex items-center gap-3 sm:gap-4 min-w-0">
            <div class="w-8 h-8 sm:w-10 sm:h-10 rounded bg-[#f59e0b] text-[#050505] flex items-center justify-center font-black text-lg sm:text-xl shrink-0">CBT</div>
            <div class="min-w-0">
                <h1 class="text-xs sm:text-sm font-bold leading-tight truncate"><?= htmlspecialchars($exam['title']) ?></h1>
                <p class="text-[10px] sm:text-xs text-white/70 font-medium truncate"><?= htmlspecialchars($_SESSION['exam_student_matric']) ?></p>
            </div>
        </div>

        <div class="flex items-center gap-2 sm:gap-6 shrink-0">
            <button type="button" onclick="toggleCalculator()" class="flex items-center justify-center p-2 sm:px-3 sm:py-1.5 bg-white/10 hover:bg-white/20 rounded-[4px] text-sm font-semibold transition-colors">
                <i data-lucide="calculator" class="h-4 w-4 sm:mr-2"></i> <span class="hidden sm:inline">Calc</span>
            </button>
            <div class="flex items-center gap-1.5 sm:gap-2 bg-white/10 px-2 sm:px-4 py-1.5 rounded-[4px] border border-white/20" id="timer-box">
                <i data-lucide="clock" class="h-3 w-3 sm:h-4 sm:w-4 text-white/70" id="timer-icon"></i>
                <span id="countdown" class="font-mono font-bold text-sm sm:text-lg tracking-wider">--:--:--</span>
            </div>
        </div>
    </header>

    <form id="exam-form" method="POST" action="take.php?id=<?= urlencode($examPublicId) ?>" class="cbt-layout">
        <input type="hidden" name="submit_exam" value="1">
        <input type="hidden" name="tabSwitches" id="tabSwitches" value="<?= (int)$result['tabSwitchCount'] ?>">

        <!-- ── Left: Main Question Area ── -->
        <main class="flex flex-col h-full bg-white relative overflow-hidden">
            
            <!-- Questions Wrapper -->
            <div class="flex-1 overflow-y-auto p-8 md:p-12 scroll-smooth">
                <?php if (empty($questions)): ?>
                    <div class="text-center mt-20">
                        <h3 class="text-xl font-bold text-gray-900">No questions available</h3>
                    </div>
                <?php else: ?>
                    <?php 
                    $qNum = 1;
                    $letters = ['A', 'B', 'C', 'D', 'E'];
                    foreach ($questions as $idx => $q): 
                        $qId = $q['id'];
                        $isTheory = ($q['type'] === 'Theory');
                    ?>
                    <div class="q-container <?= $idx === 0 ? 'active' : '' ?>" id="q-box-<?= $idx ?>">
                        
                        <!-- Question Header -->
                        <div class="flex justify-between items-end mb-8 pb-4 border-b border-gray-100">
                            <h2 class="text-2xl font-black text-gray-900">Question <?= $qNum ?> <span class="text-sm font-semibold text-gray-400 ml-2">of <?= count($questions) ?></span></h2>
                            <span class="bg-gray-100 text-gray-600 px-3 py-1 rounded-[4px] text-xs font-bold uppercase tracking-widest"><?= $q['marks'] ?> Marks</span>
                        </div>

                        <!-- Question Text -->
                        <div class="text-lg sm:text-xl text-gray-800 leading-relaxed font-medium mb-8">
                            <?= nl2br(htmlspecialchars($q['text'])) ?>
                        </div>
                        
                        <!-- Options / Answer -->
                        <?php if (!$isTheory): 
                            $options = json_decode($q['options'], true);
                            if ($exam['randomizeOptions'] && is_array($options)) { shuffle($options); }
                        ?>
                            <div class="grid grid-cols-1 gap-4 custom-radio">
                                <?php foreach ($options as $optIdx => $optText): ?>
                                    <div>
                                        <input type="radio" name="answers[<?= $qId ?>]" id="q_<?= $qId ?>_opt_<?= $optIdx ?>" value="<?= htmlspecialchars($optText) ?>" onchange="markAnswered(<?= $idx ?>)">
                                        <label for="q_<?= $qId ?>_opt_<?= $optIdx ?>">
                                            <span class="radio-letter"><?= $letters[$optIdx] ?? '*' ?></span>
                                            <span class="leading-snug"><?= htmlspecialchars($optText) ?></span>
                                        </label>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php else: ?>
                            <div>
                                <textarea name="answers[<?= $qId ?>]" rows="8" oninput="markAnswered(<?= $idx ?>)"
                                          class="w-full p-5 bg-gray-50 border-2 border-gray-200 rounded-lg focus:bg-white focus:outline-none focus:ring-2 focus:ring-[hsl(168,60%,22%)]/40 focus:border-[hsl(168,60%,22%)] transition-all text-base inter text-gray-800 placeholder-gray-400 resize-none shadow-inner"
                                          placeholder="Type your answer here..."></textarea>
                            </div>
                        <?php endif; ?>
                    </div>
                    <?php $qNum++; endforeach; ?>
                <?php endif; ?>
            </div>

            <!-- Bottom Nav Bar -->
            <div class="h-20 bg-gray-50 border-t border-gray-200 px-8 flex items-center justify-between shrink-0">
                <button type="button" onclick="prevQuestion()" id="btn-prev" class="flex items-center gap-2 px-6 py-2.5 rounded-[4px] border-2 border-gray-300 text-gray-700 font-bold hover:bg-gray-100 hover:border-gray-400 transition-all disabled:opacity-30 disabled:cursor-not-allowed">
                    <i data-lucide="chevron-left" class="h-5 w-5"></i> Previous
                </button>
                
                <button type="button" onclick="nextQuestion()" id="btn-next" class="flex items-center gap-2 px-6 py-2.5 rounded-[4px] bg-gray-900 text-white font-bold hover:bg-black transition-all shadow-md">
                    Next <i data-lucide="chevron-right" class="h-5 w-5"></i>
                </button>
            </div>
        </main>

        <!-- ── Right: Sidebar Grid ── -->
        <aside class="bg-gray-50 border-l border-gray-200 flex flex-col h-full hidden lg:flex">
            
            <div class="p-5 border-b border-gray-200 bg-white">
                <h3 class="font-bold text-gray-900 mb-1">Navigation Panel</h3>
                <p class="text-xs text-gray-500 inter">Jump to any question. Green indicates answered.</p>
            </div>

            <div class="flex-1 overflow-y-auto p-5">
                <div class="grid grid-cols-5 gap-2">
                    <?php for($i=0; $i<count($questions); $i++): ?>
                        <button type="button" onclick="goToQuestion(<?= $i ?>)" id="nav-btn-<?= $i ?>" class="nav-btn <?= $i === 0 ? 'active' : '' ?>">
                            <?= $i + 1 ?>
                        </button>
                    <?php endfor; ?>
                </div>
            </div>

            <div class="p-5 bg-white border-t border-gray-200">
                <button type="button" onclick="confirmSubmit()" class="w-full bg-[hsl(168,60%,22%)] hover:bg-[hsl(168,60%,28%)] text-white py-3 rounded-[4px] font-bold text-base transition-colors shadow-lg shadow-[hsl(168,60%,22%)]/20 flex items-center justify-center gap-2">
                    <i data-lucide="send" class="h-5 w-5"></i> Submit Exam
                </button>
            </div>
        </aside>
    </form>

    <!-- ── Calculator Modal (Draggable UI) ── -->
    <div id="calculator" class="fixed top-24 right-8 bg-white border border-gray-200 shadow-2xl rounded-lg w-72 overflow-hidden z-[90]">
        <div class="bg-gray-900 text-white px-4 py-2.5 flex justify-between items-center cursor-move" id="calc-header">
            <span class="font-bold text-sm tracking-wide"><i data-lucide="calculator" class="inline h-4 w-4 mr-1"></i> Calculator</span>
            <button onclick="toggleCalculator()" class="text-gray-400 hover:text-white"><i data-lucide="x" class="h-4 w-4"></i></button>
        </div>
        <div class="p-4">
            <input type="text" id="calc-display" readonly class="w-full bg-gray-50 border border-gray-200 rounded-[4px] p-3 text-right text-2xl font-mono font-bold text-gray-900 mb-4 focus:outline-none" value="0">
            <div class="grid grid-cols-4 gap-2">
                <button onclick="calcClear()" class="calc-btn op text-sm">C</button>
                <button onclick="calcInput('(')" class="calc-btn op">(</button>
                <button onclick="calcInput(')')" class="calc-btn op">)</button>
                <button onclick="calcInput('/')" class="calc-btn op">&divide;</button>
                
                <button onclick="calcInput('7')" class="calc-btn">7</button>
                <button onclick="calcInput('8')" class="calc-btn">8</button>
                <button onclick="calcInput('9')" class="calc-btn">9</button>
                <button onclick="calcInput('*')" class="calc-btn op">&times;</button>
                
                <button onclick="calcInput('4')" class="calc-btn">4</button>
                <button onclick="calcInput('5')" class="calc-btn">5</button>
                <button onclick="calcInput('6')" class="calc-btn">6</button>
                <button onclick="calcInput('-')" class="calc-btn op">&minus;</button>
                
                <button onclick="calcInput('1')" class="calc-btn">1</button>
                <button onclick="calcInput('2')" class="calc-btn">2</button>
                <button onclick="calcInput('3')" class="calc-btn">3</button>
                <button onclick="calcInput('+')" class="calc-btn op">+</button>
                
                <button onclick="calcInput('0')" class="calc-btn">0</button>
                <button onclick="calcInput('.')" class="calc-btn">.</button>
                <button onclick="calcEval()" class="calc-btn eq">=</button>
            </div>
        </div>
    </div>

    <!-- ── Anti-Cheat / Confirm Modal ── -->
    <div id="modal-overlay" class="fixed inset-0 bg-black/70 backdrop-blur-sm z-[100] hidden items-center justify-center p-4">
        <div class="bg-white rounded-xl shadow-2xl max-w-sm w-full p-5 text-center transform scale-95 opacity-0 transition-all duration-200" id="modal-content">
            <div id="modal-icon" class="w-10 h-10 rounded-full mx-auto mb-2 flex items-center justify-center"></div>
            <h2 id="modal-title" class="text-lg font-bold text-gray-900 mb-1"></h2>
            <p id="modal-desc" class="text-gray-500 inter text-xs mb-4 leading-relaxed"></p>
            <div id="modal-actions" class="flex flex-col sm:flex-row gap-2.5 justify-center"></div>
        </div>
    </div>

    <script>
        lucide.createIcons();

        // ─── Modal Logic (Must be at top to prevent initialization errors) ───
        const modalOverlay = document.getElementById('modal-overlay');
        const modalContent = document.getElementById('modal-content');

        function showModal(type) {
            modalOverlay.classList.remove('hidden');
            modalOverlay.classList.add('flex');
            
            setTimeout(() => {
                modalContent.classList.remove('scale-95', 'opacity-0');
                modalContent.classList.add('scale-100', 'opacity-100');
            }, 10);

            const iconEl = document.getElementById('modal-icon');
            const titleEl = document.getElementById('modal-title');
            const descEl = document.getElementById('modal-desc');
            const actionsEl = document.getElementById('modal-actions');

            if (type === 'warning') {
                iconEl.className = 'w-10 h-10 rounded-full mx-auto mb-2 flex items-center justify-center bg-red-100 text-red-600';
                iconEl.innerHTML = '<i data-lucide="alert-triangle" class="h-5 w-5"></i>';
                titleEl.textContent = 'Exam Violation: Tab Switch Detected';
                descEl.textContent = `You have navigated away from the exam window. This is a strict violation of the exam rules. Your exam is now locked and must be submitted.`;
                actionsEl.innerHTML = `<button type="button" onclick="doSubmit()" class="w-full bg-red-600 hover:bg-red-700 text-white font-bold py-2.5 rounded-[6px] shadow-md transition-colors text-sm">Submit Exam Now</button>`;
            } 
            else if (type === 'fullscreenViolation') {
                iconEl.className = 'w-10 h-10 rounded-full mx-auto mb-2 flex items-center justify-center bg-red-100 text-red-600';
                iconEl.innerHTML = '<i data-lucide="maximize" class="h-5 w-5"></i>';
                titleEl.textContent = 'Exam Violation: Exited Fullscreen';
                descEl.textContent = `You have exited fullscreen mode. This is a strict violation of the exam rules. Your exam is now locked and will be submitted automatically.`;
                actionsEl.innerHTML = `<button type="button" disabled class="w-full bg-red-600 text-white font-bold py-2.5 rounded-[6px] shadow-md opacity-70 text-sm"><div class="spinner inline-block align-middle mr-2 border-[2px]"></div> Submitting...</button>`;
            }
            else if (type === 'timeup') {
                iconEl.className = 'w-10 h-10 rounded-full mx-auto mb-2 flex items-center justify-center bg-red-100 text-red-600';
                iconEl.innerHTML = '<i data-lucide="clock" class="h-5 w-5"></i>';
                titleEl.textContent = 'Time is Up!';
                descEl.textContent = 'Your allotted time for this exam has expired. Your answers are being submitted automatically...';
                actionsEl.innerHTML = `<div class="spinner mx-auto" style="border-color: rgba(0,0,0,0.1); border-top-color: hsl(168,60%,22%);"></div>`;
            }
            else if (type === 'confirm') {
                let answered = document.querySelectorAll('.nav-btn.answered').length;
                let unanswered = totalQs - answered;
                let warningHTML = unanswered > 0 
                    ? `<div class="mt-1.5 text-red-600 font-bold bg-red-50 p-2 rounded text-xs">Warning: You have ${unanswered} unanswered question(s).</div>` 
                    : '';

                iconEl.className = 'w-10 h-10 rounded-full mx-auto mb-2 flex items-center justify-center bg-[hsl(168,60%,22%)]/10 text-[hsl(168,60%,22%)]';
                iconEl.innerHTML = '<i data-lucide="send" class="h-5 w-5"></i>';
                titleEl.textContent = 'Submit Exam?';
                descEl.innerHTML = `Are you sure you want to submit your answers? You will not be able to return to this exam once submitted.${warningHTML}`;
                actionsEl.innerHTML = `
                    <button type="button" onclick="closeModal()" class="flex-1 bg-gray-100 hover:bg-gray-200 text-gray-700 font-bold py-2.5 rounded-[6px] transition-colors text-sm">Go Back</button>
                    <button type="button" onclick="doSubmit()" class="flex-1 bg-[hsl(168,60%,22%)] hover:bg-[hsl(168,60%,28%)] text-white font-bold py-2.5 rounded-[6px] transition-colors shadow-md text-sm">Yes, Submit Now</button>
                `;
            }
            lucide.createIcons();
        }

        function closeModal() {
            modalContent.classList.remove('scale-100', 'opacity-100');
            modalContent.classList.add('scale-95', 'opacity-0');
            setTimeout(() => {
                modalOverlay.classList.add('hidden');
                modalOverlay.classList.remove('flex');
            }, 200);
        }

        function confirmSubmit() { showModal('confirm'); }

        function doSubmit() {
            timeRemaining = 0; // Prevent anti-cheat from firing during navigation
            document.getElementById('modal-actions').innerHTML = `<button disabled class="w-full bg-[hsl(168,60%,22%)] text-white font-bold py-3 rounded-[4px] opacity-70 flex justify-center items-center gap-2"><div class="spinner" style="border-width:2px;"></div> Submitting...</button>`;
            localStorage.removeItem(`acadex_answers_<?= $examInternalId ?>`);
            document.getElementById('exam-form').submit();
        }

        // ─── CBT Navigation Logic ───
        const totalQs = <?= count($questions) ?>;
        let currentQ = 0;

        function updateNavUI() {
            document.querySelectorAll('.q-container').forEach(el => el.classList.remove('active'));
            document.getElementById(`q-box-${currentQ}`).classList.add('active');

            document.querySelectorAll('.nav-btn').forEach(el => el.classList.remove('active'));
            
            const activeNavBtn = document.getElementById(`nav-btn-${currentQ}`);
            activeNavBtn.classList.add('active');
            // Scroll the button into view on mobile
            activeNavBtn.scrollIntoView({ behavior: 'smooth', block: 'nearest', inline: 'center' });

            document.getElementById('btn-prev').disabled = (currentQ === 0);
            
            const btnNext = document.getElementById('btn-next');
            if (currentQ === totalQs - 1) {
                btnNext.innerHTML = 'Finish <i data-lucide="flag" class="h-5 w-5"></i>';
                btnNext.className = 'flex items-center gap-2 px-6 py-2.5 rounded-[4px] bg-green-600 text-white font-bold hover:bg-green-700 transition-all shadow-md';
                btnNext.onclick = confirmSubmit;
            } else {
                btnNext.innerHTML = 'Next <i data-lucide="chevron-right" class="h-5 w-5"></i>';
                btnNext.className = 'flex items-center gap-2 px-6 py-2.5 rounded-[4px] bg-gray-900 text-white font-bold hover:bg-black transition-all shadow-md';
                btnNext.onclick = nextQuestion;
            }
            lucide.createIcons();
        }

        function nextQuestion() { if (currentQ < totalQs - 1) { currentQ++; updateNavUI(); } }
        function prevQuestion() { if (currentQ > 0) { currentQ--; updateNavUI(); } }
        function goToQuestion(idx) { currentQ = idx; updateNavUI(); }

        function markAnswered(idx) { document.getElementById(`nav-btn-${idx}`).classList.add('answered'); }

        setTimeout(() => {
            document.querySelectorAll('.q-container').forEach((el, idx) => {
                const inputs = el.querySelectorAll('input[type="radio"]:checked, textarea');
                if (inputs.length > 0 && (inputs[0].type === 'radio' || inputs[0].value.trim() !== '')) markAnswered(idx);
            });
        }, 100);

        // ─── Calculator Logic ───
        const calcDisplay = document.getElementById('calc-display');
        let calcVal = '';
        
        function toggleCalculator() {
            const calc = document.getElementById('calculator');
            calc.style.display = calc.style.display === 'block' ? 'none' : 'block';
        }
        function calcInput(val) {
            if (calcDisplay.value === '0' || calcDisplay.value === 'Error') calcVal = '';
            calcVal += val;
            calcDisplay.value = calcVal;
        }
        function calcClear() { calcVal = ''; calcDisplay.value = '0'; }
        function calcEval() {
            try { 
                const result = new Function('return ' + calcVal)();
                calcDisplay.value = Math.round(result * 10000) / 10000; 
                calcVal = calcDisplay.value;
            } catch(e) { calcDisplay.value = 'Error'; calcVal = ''; }
        }

        // Draggable Calculator Header (Desktop only)
        if (window.innerWidth > 1024) {
            const calcWindow = document.getElementById('calculator');
            const calcHeader = document.getElementById('calc-header');
            let isDragging = false, startX, startY, initialX, initialY;
            
            calcHeader.addEventListener('mousedown', e => {
                isDragging = true;
                startX = e.clientX; startY = e.clientY;
                const rect = calcWindow.getBoundingClientRect();
                initialX = rect.left; initialY = rect.top;
            });
            document.addEventListener('mousemove', e => {
                if (!isDragging) return;
                const dx = e.clientX - startX;
                const dy = e.clientY - startY;
                calcWindow.style.left = `${initialX + dx}px`;
                calcWindow.style.top = `${initialY + dy}px`;
                calcWindow.style.right = 'auto';
            });
            document.addEventListener('mouseup', () => isDragging = false);
        }

        // ─── Timer Logic ───
        let timeRemaining = <?= $timeRemaining ?>;
        let tabSwitchCount = parseInt(document.getElementById('tabSwitches').value) || 0;
        
        function formatTime(secs) {
            if (secs <= 0) return '00:00:00';
            const h = Math.floor(secs / 3600), m = Math.floor((secs % 3600) / 60), s = secs % 60;
            return [h, m, s].map(v => v.toString().padStart(2, '0')).join(':');
        }

        function updateTimer() {
            document.getElementById('countdown').textContent = formatTime(timeRemaining);
            
            if (timeRemaining <= 60 && timeRemaining > 0) {
                document.getElementById('timer-box').className = 'flex items-center gap-2 bg-red-600 px-4 py-1.5 rounded-[4px] border border-red-500 shadow-[0_0_15px_rgba(220,38,38,0.5)] fast-blink';
                document.getElementById('timer-icon').classList.replace('text-white/70', 'text-white');
            } else if (timeRemaining <= 300 && timeRemaining > 0) {
                document.getElementById('timer-box').className = 'flex items-center gap-2 bg-red-600 px-4 py-1.5 rounded-[4px] border border-red-500 shadow-[0_0_15px_rgba(220,38,38,0.5)]';
                document.getElementById('timer-icon').classList.replace('text-white/70', 'text-white');
            }

            if (timeRemaining <= 0) {
                clearInterval(timerInterval);
                document.getElementById('countdown').textContent = 'TIME UP';
                showModal('timeup');
                setTimeout(() => document.getElementById('exam-form').submit(), 2500);
            }
            timeRemaining--;
        }

        const timerInterval = setInterval(updateTimer, 1000);
        updateTimer(); // Safe now because showModal is defined above

        // Anti-Cheat: Fullscreen Enforcement
        const fsOverlay = document.getElementById('fullscreen-overlay');
        const fsBtn = document.getElementById('enter-fullscreen-btn');
        let hasEnteredFullscreen = false;

        fsBtn.addEventListener('click', () => {
            const elem = document.documentElement;
            
            // Function to manually unlock if API is totally missing (like on iPhones)
            const fallbackUnlock = () => {
                hasEnteredFullscreen = true;
                fsOverlay.classList.add('hidden');
                // iPhones will rely solely on the visibilitychange (tab switch) anti-cheat
            };

            if (elem.requestFullscreen) {
                elem.requestFullscreen().catch(err => {
                    // Sometimes browsers block it, let them in but rely on tab-switching
                    fallbackUnlock();
                });
            } else if (elem.webkitRequestFullscreen) { /* iPad/Mac Safari */
                elem.webkitRequestFullscreen();
            } else if (elem.msRequestFullscreen) { /* IE11 */
                elem.msRequestFullscreen();
            } else {
                /* iOS iPhone Safari does not support Fullscreen API at all */
                fallbackUnlock();
            }
        });

        const handleFullscreenChange = () => {
            if (document.fullscreenElement || document.webkitFullscreenElement) {
                // They entered fullscreen
                hasEnteredFullscreen = true;
                fsOverlay.classList.add('hidden');
            } else {
                // They exited fullscreen!
                if (hasEnteredFullscreen && timeRemaining > 0) {
                    fsOverlay.classList.remove('hidden');
                    timeRemaining = 0;
                    showModal('fullscreenViolation');
                    setTimeout(() => { doSubmit(); }, 4000);
                }
            }
        };

        document.addEventListener('fullscreenchange', handleFullscreenChange);
        document.addEventListener('webkitfullscreenchange', handleFullscreenChange);

        // Anti-Cheat: Tab Switching
        document.addEventListener('visibilitychange', () => {
            if (document.hidden && timeRemaining > 0) {
                tabSwitchCount++;
                document.getElementById('tabSwitches').value = tabSwitchCount;
                
                // STRICT MODE: Instantly submit if they leave the tab
                timeRemaining = 0; 
                showModal('warning');
                setTimeout(() => { doSubmit(); }, 4000);
            }
        });

        // Anti-Cheat: Prevent Refreshing
        window.addEventListener('beforeunload', function (e) {
            if (timeRemaining > 0) {
                e.preventDefault();
                e.returnValue = 'Are you sure you want to leave? Your exam is still in progress.';
            }
        });

        // Toast Notification System
        function showToast(message) {
            const toast = document.createElement('div');
            toast.className = 'fixed bottom-4 right-4 bg-gray-900 text-white px-6 py-3 rounded shadow-xl z-[99999] transform transition-all translate-y-10 opacity-0';
            toast.textContent = message;
            document.body.appendChild(toast);
            
            setTimeout(() => { toast.classList.remove('translate-y-10', 'opacity-0'); }, 10);
            setTimeout(() => { 
                toast.classList.add('translate-y-10', 'opacity-0'); 
                setTimeout(() => toast.remove(), 300);
            }, 3000);
        }

        document.addEventListener('keydown', function(e) {
            if (e.key === 'F5' || (e.ctrlKey && e.key === 'r') || (e.metaKey && e.key === 'r')) {
                e.preventDefault();
                showToast('Refreshing the page is strictly prohibited during the exam.');
            }
        });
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
