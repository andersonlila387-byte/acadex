<?php
session_start();
require_once '../db.php';

$examPublicId = trim($_GET['id'] ?? '');
$exam   = null;
$error  = '';
$notice = '';

if ($examPublicId) {
    $stmt = $pdo->prepare("
        SELECT e.*, c.name AS courseName, c.code AS courseCode,
               i.fullName AS instructorName
        FROM exam e
        JOIN course c ON e.courseId = c.id
        JOIN instructor i ON e.instructorId = i.id
        WHERE e.publicId = ?
    ");
    $stmt->execute([$examPublicId]);
    $exam = $stmt->fetch();

    if (!$exam) {
        $error = 'Invalid or expired exam link. Please check the link shared by your lecturer.';
    } elseif ($exam['status'] === 'Completed') {
        $error = 'This exam has already ended. Submissions are now closed.';
    } elseif (in_array($exam['status'], ['Draft', 'Scheduled', 'Upcoming', 'Pending'])) {
        $notice = 'This exam has not started yet. Please wait for your lecturer to open the session, then refresh this page.';
    }
} else {
    $error = 'No exam link provided. Please use the link shared by your lecturer.';
}

$joinError = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $exam && $exam['status'] === 'Live') {
    $isAjax = (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) == 'xmlhttprequest') 
              || (isset($_POST['is_ajax']) && $_POST['is_ajax'] === '1');

    $matricNo = trim($_POST['matricNo'] ?? '');
    $fullName = trim($_POST['fullName'] ?? '');
    $level    = trim($_POST['level'] ?? '');

    if (!$matricNo || !$fullName || !$level) {
        $joinError = 'Please fill in all details (Matric Number, Full Name, and Level).';
    } else {
        // Search student
        $stmt = $pdo->prepare("
            SELECT * FROM student
            WHERE LOWER(matricNo) = LOWER(?)
               OR LOWER(email)    = LOWER(?)
               OR LOWER(fullName) = LOWER(?)
               OR LOWER(matricNo) = LOWER(?)
               OR LOWER(email)    = LOWER(?)
               OR LOWER(fullName) = LOWER(?)
            LIMIT 1
        ");
        $stmt->execute([
            $matricNo, $matricNo, $matricNo, 
            $fullName, $fullName, $fullName
        ]);
        $student = $stmt->fetch();

        // AUTO-REGISTRATION: If not in database, create instantly!
        if (!$student) {
            $stmtInsert = $pdo->prepare("
                INSERT INTO student (matricNo, fullName, email, level, role, isVerified, createdAt) 
                VALUES (?, ?, ?, ?, 'student', 1, NOW())
            ");
            $placeholderEmail = strtolower(str_replace(['/', ' '], '', $matricNo)) . "@student.acadex.com";
            $stmtInsert->execute([$matricNo, $fullName, $placeholderEmail, $level]);
            
            $stmt->execute([$matricNo, $matricNo, $matricNo, $fullName, $fullName, $fullName]);
            $student = $stmt->fetch();
        } else {
            // Update level
            $stmtUpdate = $pdo->prepare("UPDATE student SET level = ? WHERE id = ?");
            $stmtUpdate->execute([$level, $student['id']]);
            $student['level'] = $level;
        }

        // Check if student already submitted or was rejected
        $stmt = $pdo->prepare("SELECT status FROM result WHERE studentId = ? AND examId = ?");
        $stmt->execute([$student['id'], $exam['id']]);
        $existing = $stmt->fetch();

        if ($existing && $existing['status'] === 'Completed') {
            $joinError = 'You have already submitted this exam. Retakes are not allowed.';
        } elseif ($existing && $existing['status'] === 'Rejected') {
            $joinError = 'Your access to this exam has been revoked by the lecturer.';
        } else {
            // All good — set session variables
            $_SESSION['exam_student_id']     = $student['id'];
            $_SESSION['exam_student_name']   = $student['fullName'];
            $_SESSION['exam_student_matric'] = $student['matricNo'];
            $_SESSION['exam_public_id']      = $exam['publicId'];
            $_SESSION['exam_internal_id']    = $exam['id'];
            $_SESSION['exam_joined_at']      = time();

            if ($isAjax) {
                header('Content-Type: application/json');
                echo json_encode([
                    'success'  => true,
                    'redirect' => 'take.php?id=' . urlencode($exam['publicId'])
                ]);
                exit;
            } else {
                header("Location: take.php?id=" . urlencode($exam['publicId']));
                exit;
            }
        }
    }

    if ($isAjax && $joinError) {
        header('Content-Type: application/json');
        echo json_encode([
            'success' => false,
            'message' => $joinError
        ]);
        exit;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $exam ? htmlspecialchars($exam['title']) . ' — AcadEx' : 'Join Exam — AcadEx' ?></title>
    
    <!-- PWA Settings -->
    <link rel="manifest" href="manifest.json">
    <meta name="theme-color" content="#115E59">
    <link rel="apple-touch-icon" href="../assets/img/icon-192x192.png">
    
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=Inter:wght@400;500;600&display=swap" rel="stylesheet">
    <script src="https://unpkg.com/lucide@latest"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    fontFamily: {
                        sans: ['Plus Jakarta Sans', 'sans-serif'],
                        inter: ['Inter', 'sans-serif']
                    },
                    colors: {
                        primary: 'hsl(168, 60%, 22%)',
                        'primary-hover': 'hsl(168, 60%, 28%)',
                    }
                }
            }
        }
    </script>
    <style>
        body { font-family: 'Plus Jakarta Sans', sans-serif; }
        .inter { font-family: 'Inter', sans-serif; }
        @keyframes pulse-dot { 0%,100%{opacity:1;transform:scale(1)} 50%{opacity:.6;transform:scale(.8)} }
        .live-dot { animation: pulse-dot 1.5s ease-in-out infinite; display:inline-block; }
        @keyframes spin { to { transform: rotate(360deg); } }
        .spinner { width:18px;height:18px;border:2.5px solid rgba(255,255,255,.3);border-top-color:#fff;border-radius:50%;animation:spin .7s linear infinite;flex-shrink:0; }
        @keyframes fadeSlideUp { from { opacity: 0; transform: translateY(12px); } to { opacity: 1; transform: translateY(0); } }
        .animate-fade-slide-up { animation: fadeSlideUp 0.35s cubic-bezier(0.4, 0, 0.2, 1) forwards; }
    </style>
</head>
<body class="h-screen flex flex-col md:flex-row overflow-hidden">

    <!-- ════════════════════════════════════════════════════════════════════════════ -->
    <!-- LEFT PANEL                                                                  -->
    <!-- ════════════════════════════════════════════════════════════════════════════ -->
    <div class="hidden md:flex md:w-[45%] lg:w-[40%] bg-[#050505] p-12 flex-col justify-between relative overflow-hidden">

        <!-- Teal glow blob -->
        <div class="absolute top-0 left-0 w-full h-full pointer-events-none">
            <div class="absolute top-1/4 left-1/4 w-96 h-96 bg-primary/20 rounded-full blur-[120px]"></div>
        </div>

        <!-- Brand -->
        <a href="../index.php" class="relative z-10 flex items-center gap-2 text-white font-bold text-2xl tracking-tight w-fit hover:opacity-80 transition-opacity">
            <i data-lucide="graduation-cap" class="text-primary h-7 w-7"></i>
            AcadEx
        </a>

        <!-- Centre content -->
        <div class="relative z-10 my-auto">
            <?php if ($exam && $exam['status'] === 'Live'): ?>
                <i data-lucide="file-check-2" class="h-16 w-16 text-primary mb-6"></i>
                
                <div class="flex items-center gap-2 mb-4">
                    <span class="live-dot w-2.5 h-2.5 rounded-full bg-green-500"></span>
                    <span class="text-green-400 text-sm font-bold inter uppercase tracking-widest">Live Session</span>
                </div>
                
                <h2 class="text-3xl lg:text-4xl font-bold text-white mb-2 leading-tight">
                    <?= htmlspecialchars($exam['title']) ?>
                </h2>
                
                <p class="text-gray-400 text-base font-medium inter mb-6">
                    <?= htmlspecialchars($exam['courseCode']) ?> &mdash; <?= htmlspecialchars($exam['courseName']) ?>
                </p>

                <!-- Exam meta pills -->
                <div class="flex flex-wrap gap-3 mt-4">
                    <div class="flex items-center gap-2 bg-white/5 border border-white/10 rounded-full px-4 py-1.5">
                        <i data-lucide="clock" class="h-3.5 w-3.5 text-gray-400"></i>
                        <span class="text-gray-300 text-xs font-semibold inter"><?= $exam['duration'] ?> min</span>
                    </div>
                    <?php if ($exam['isLocationRestricted']): ?>
                    <div class="flex items-center gap-2 bg-white/5 border border-white/10 rounded-full px-4 py-1.5">
                        <i data-lucide="map-pin" class="h-3.5 w-3.5 text-gray-400"></i>
                        <span class="text-gray-300 text-xs font-semibold inter">GPS Verified</span>
                    </div>
                    <?php endif; ?>
                </div>

            <?php elseif ($exam && in_array($exam['status'], ['Draft','Scheduled','Upcoming','Pending'])): ?>
                <i data-lucide="clock" class="h-16 w-16 text-primary mb-6"></i>
                <h2 class="text-4xl lg:text-5xl font-bold text-white mb-4 leading-tight">
                    <?= htmlspecialchars($exam['title']) ?>
                </h2>
                <p class="text-primary text-base font-semibold mb-6">
                    <?= htmlspecialchars($exam['courseCode']) ?> &mdash; <?= htmlspecialchars($exam['courseName']) ?>
                </p>
                <p class="text-gray-400 text-base leading-relaxed inter max-w-sm">
                    This exam has not started yet. Stay on this page — it will automatically refresh every 30 seconds and open when your lecturer starts the session.
                </p>

            <?php elseif ($exam && $exam['status'] === 'Completed'): ?>
                <i data-lucide="lock" class="h-16 w-16 text-primary mb-6"></i>
                <h2 class="text-4xl lg:text-5xl font-bold text-white mb-4 leading-tight">Session Ended</h2>
                <p class="text-gray-400 text-base leading-relaxed inter max-w-sm">
                    This exam has concluded. If you believe this is an error, please contact your lecturer directly.
                </p>

            <?php else: ?>
                <i data-lucide="shield-alert" class="h-16 w-16 text-primary mb-6"></i>
                <h2 class="text-4xl lg:text-5xl font-bold text-white mb-4 leading-tight">Secure<br>Examination<br>Portal</h2>
                <p class="text-gray-400 text-base leading-relaxed inter max-w-sm">
                    AcadEx powers fair, proctored assessments with geofencing, anti-cheat telemetry, and AI-assisted grading.
                </p>
            <?php endif; ?>
        </div>

        <!-- Footer -->
        <div class="relative z-10 text-gray-500 text-sm inter">
            &copy; <?= date('Y') ?> AcadEx Technologies.
        </div>
    </div>

    <!-- ════════════════════════════════════════════════════════════════════════════ -->
    <!-- RIGHT PANEL                                                                 -->
    <!-- ════════════════════════════════════════════════════════════════════════════ -->
    <div class="w-full md:w-[55%] lg:w-[60%] flex flex-col justify-center px-6 py-6 sm:px-12 lg:px-24 relative overflow-y-auto h-full bg-white">

        <!-- Mobile brand -->
        <a href="../index.php" class="md:hidden flex items-center gap-2 text-gray-900 font-bold mb-8 w-fit">
            <i data-lucide="graduation-cap" class="text-primary h-6 w-6"></i> AcadEx
        </a>

        <div class="w-full max-w-md mx-auto">

            <!-- Heading -->
            <div class="mb-6">
                <h1 class="text-2xl font-bold text-gray-900 mb-1">
                    <?php if ($exam && $exam['status'] === 'Live'): ?>
                        Join Exam
                    <?php elseif ($exam): ?>
                        Exam Status
                    <?php else: ?>
                        Exam Not Found
                    <?php endif; ?>
                </h1>
                <p class="text-gray-500 inter text-sm">
                    <?php if ($exam && $exam['status'] === 'Live'): ?>
                        Enter your details to verify your identity and enter the exam room.
                    <?php elseif ($exam): ?>
                        This exam is not currently accepting entries.
                    <?php else: ?>
                        The link you followed appears to be invalid or has expired.
                    <?php endif; ?>
                </p>
            </div>

            <!-- Initial Server Alerts -->
            <?php if ($error): ?>
            <div class="mb-6 p-4 rounded-[6px] text-sm font-semibold inter bg-red-50 text-red-600 border border-red-200 flex items-start gap-3">
                <i data-lucide="circle-alert" class="h-4 w-4 shrink-0 mt-0.5"></i>
                <span><?= htmlspecialchars($error) ?></span>
            </div>
            <?php endif; ?>

            <?php if ($notice): ?>
            <div class="mb-6 p-4 rounded-[6px] text-sm inter bg-amber-50 text-amber-700 border border-amber-200 flex items-start gap-3">
                <i data-lucide="clock" class="h-4 w-4 shrink-0 mt-0.5"></i>
                <div>
                    <strong class="font-bold block mb-1">Not Started Yet</strong>
                    <?= htmlspecialchars($notice) ?>
                    <button onclick="location.reload()" class="block mt-2 text-xs font-bold underline text-amber-700 hover:text-amber-900 bg-transparent border-0 cursor-pointer p-0">
                        Refresh now &rarr;
                    </button>
                </div>
            </div>
            <?php endif; ?>

            <?php if ($joinError): ?>
            <div class="mb-6 p-4 rounded-[6px] text-sm font-semibold inter bg-red-50 text-red-600 border border-red-200 flex items-start gap-3">
                <i data-lucide="circle-alert" class="h-4 w-4 shrink-0 mt-0.5"></i>
                <span><?= htmlspecialchars($joinError) ?></span>
            </div>
            <?php endif; ?>

            <!-- Join Form -->
            <?php if ($exam && $exam['status'] === 'Live'): ?>
            <form method="POST" id="join-form" class="flex flex-col gap-4" onsubmit="handleAjaxSubmit(event)">
                <input type="hidden" name="examId" value="<?= htmlspecialchars($exam['publicId']) ?>">
                <input type="hidden" name="is_ajax" value="1">
                <input type="hidden" id="geo-lat" name="geoLat">
                <input type="hidden" id="geo-lng" name="geoLng">

                <!-- Dynamic AJAX Error Box -->
                <div id="ajax-error" class="hidden p-4 rounded-[6px] text-sm font-semibold inter bg-red-50 text-red-600 border border-red-200 flex items-start gap-3">
                    <i data-lucide="circle-alert" class="h-4 w-4 shrink-0 mt-0.5"></i>
                    <span id="ajax-error-msg"></span>
                </div>

                <!-- STEP 1: FORM INPUTS (SHOWN FIRST) -->
                <div id="step-form" class="flex flex-col gap-4">
                    <!-- Matric Number -->
                    <div>
                        <label class="block text-sm font-bold text-gray-900 mb-2">Matric / Registration Number</label>
                        <div class="relative">
                            <i data-lucide="id-card" class="absolute left-4 top-1/2 -translate-y-1/2 h-4 w-4 text-gray-400"></i>
                            <input type="text" name="matricNo" id="matricNo"
                                   value="<?= strtoupper(htmlspecialchars($_POST['matricNo'] ?? '')) ?>"
                                   placeholder="e.g. CSC/2021/001"
                                   autocomplete="off" required
                                   oninput="this.value = this.value.toUpperCase(); validateStep1();"
                                   style="text-transform: uppercase;"
                                   class="w-full pl-11 pr-4 py-3 rounded-[8px] border border-gray-300 bg-white focus:ring-2 focus:ring-primary focus:border-transparent transition-all inter text-gray-900 text-sm shadow-sm">
                        </div>
                        <p class="mt-1.5 text-xs text-gray-400 inter">Enter exactly as printed on your student ID card.</p>
                    </div>

                    <!-- Full Name -->
                    <div>
                        <label class="block text-sm font-bold text-gray-900 mb-2">Full Name</label>
                        <div class="relative">
                            <i data-lucide="user" class="absolute left-4 top-1/2 -translate-y-1/2 h-4 w-4 text-gray-400"></i>
                            <input type="text" name="fullName" id="fullName"
                                   value="<?= htmlspecialchars($_POST['fullName'] ?? '') ?>"
                                   placeholder="e.g. Adaeze Okonkwo"
                                   autocomplete="name" required
                                   oninput="validateStep1();"
                                   class="w-full pl-11 pr-4 py-3 rounded-[8px] border border-gray-300 bg-white focus:ring-2 focus:ring-primary focus:border-transparent transition-all inter text-gray-900 text-sm shadow-sm">
                        </div>
                        <p class="mt-1.5 text-xs text-gray-400 inter">Must match your official registration name.</p>
                    </div>

                    <!-- Level -->
                    <div>
                        <label class="block text-sm font-bold text-gray-900 mb-2">Academic Level</label>
                        <div class="relative">
                            <i data-lucide="layers" class="absolute left-4 top-1/2 -translate-y-1/2 h-4 w-4 text-gray-400"></i>
                            <select name="level" id="level" required onchange="validateStep1();"
                                    class="w-full pl-11 pr-10 py-3 rounded-[8px] border border-gray-300 bg-white focus:ring-2 focus:ring-primary focus:border-transparent transition-all inter text-gray-900 text-sm appearance-none cursor-pointer shadow-sm">
                                <option value="" disabled <?= empty($_POST['level']) ? 'selected' : '' ?>>Select your level...</option>
                                <option value="100L" <?= ($_POST['level'] ?? '') === '100L' ? 'selected' : '' ?>>100 Level (Freshman)</option>
                                <option value="200L" <?= ($_POST['level'] ?? '') === '200L' ? 'selected' : '' ?>>200 Level (Sophomore)</option>
                                <option value="300L" <?= ($_POST['level'] ?? '') === '300L' ? 'selected' : '' ?>>300 Level (Junior)</option>
                                <option value="400L" <?= ($_POST['level'] ?? '') === '400L' ? 'selected' : '' ?>>400 Level (Senior)</option>
                                <option value="500L" <?= ($_POST['level'] ?? '') === '500L' ? 'selected' : '' ?>>500 Level</option>
                                <option value="PG" <?= ($_POST['level'] ?? '') === 'PG' ? 'selected' : '' ?>>Postgraduate</option>
                            </select>
                            <i data-lucide="chevron-down" class="absolute right-4 top-1/2 -translate-y-1/2 h-4 w-4 text-gray-400 pointer-events-none"></i>
                        </div>
                    </div>

                    <?php if ($exam['isLocationRestricted']): ?>
                    <!-- Location Status Box -->
                    <div id="geo-status" class="p-3.5 rounded-[8px] text-xs inter font-semibold flex items-center gap-2.5 bg-amber-50 text-amber-800 border border-amber-200">
                        <i data-lucide="loader-2" class="h-4 w-4 shrink-0 animate-spin text-amber-600"></i>
                        <span>Detecting GPS location — required before proceeding...</span>
                    </div>
                    <?php endif; ?>

                    <!-- Next Step Button -->
                    <div class="mt-2">
                        <button type="button" id="btn-to-rules" onclick="goToRulesStep()"
                                class="w-full bg-primary hover:bg-primary-hover active:scale-[0.98] hover:scale-[1.02] text-white font-bold py-3.5 rounded-[10px] transition-all duration-200 flex items-center justify-center gap-2 shadow-lg shadow-primary/20 text-sm disabled:opacity-50 disabled:cursor-not-allowed disabled:transform-none">
                            <span>Continue to Exam Rules</span>
                            <i data-lucide="arrow-right" class="h-4 w-4"></i>
                        </button>
                    </div>
                </div>

                <!-- STEP 2: ANTI-CHEAT RULES (SHOWN SECOND) -->
                <div id="step-rules" class="flex flex-col gap-4 hidden">
                    <div class="p-6 rounded-[10px] bg-red-50/60 border border-red-100 shadow-sm">
                        <div class="w-12 h-12 bg-red-100 rounded-full flex items-center justify-center mb-4 mx-auto">
                            <i data-lucide="shield-alert" class="h-6 w-6 text-red-600"></i>
                        </div>
                        <h3 class="text-base font-bold text-red-700 mb-3 text-center">Strict Anti-Cheat Rules</h3>
                        <ul class="text-sm inter text-red-700/90 space-y-2.5 list-disc pl-4 leading-relaxed">
                            <li><strong>No Tab Switching:</strong> Minimizing the browser or switching to another app will instantly force-submit your exam.</li>
                            <li><strong>No Exiting Fullscreen:</strong> Once the exam starts, exiting fullscreen will submit your exam immediately.</li>
                            <li><strong>No Refreshing:</strong> Refreshing the page (F5) is strictly prohibited and logs a security violation.</li>
                        </ul>
                    </div>

                    <div class="flex items-center gap-3">
                        <button type="button" onclick="goToFormStep()" class="w-1/3 bg-gray-100 hover:bg-gray-200 active:scale-[0.98] text-gray-700 font-bold py-3.5 rounded-[10px] transition-all text-sm flex items-center justify-center gap-1.5">
                            <i data-lucide="arrow-left" class="h-4 w-4"></i>
                            <span>Back</span>
                        </button>
                        <button type="submit" id="btn-join" class="w-2/3 bg-red-600 hover:bg-red-700 active:scale-[0.98] hover:scale-[1.02] text-white font-bold py-3.5 rounded-[10px] transition-all duration-200 flex items-center justify-center gap-2 shadow-md text-sm">
                            <span>I Agree & Start Exam</span>
                            <i data-lucide="arrow-right" class="h-4 w-4"></i>
                        </button>
                    </div>
                </div>

                <!-- Security strip -->
                <div class="flex items-center justify-center gap-5 pt-2">
                    <span class="flex items-center gap-1.5 text-xs text-gray-400 inter">
                        <i data-lucide="shield-check" class="h-3.5 w-3.5 text-primary"></i> Anti-cheat active
                    </span>
                    <?php if ($exam['isLocationRestricted']): ?>
                    <span class="flex items-center gap-1.5 text-xs text-gray-400 inter">
                        <i data-lucide="map-pin" class="h-3.5 w-3.5 text-primary"></i> GPS verified
                    </span>
                    <?php endif; ?>
                    <span class="flex items-center gap-1.5 text-xs text-gray-400 inter">
                        <i data-lucide="lock" class="h-3.5 w-3.5 text-primary"></i> Encrypted
                    </span>
                </div>
            </form>

            <?php elseif ($exam && !$error): ?>
            <!-- Exam not live — refresh button -->
            <button onclick="location.reload()"
                    class="w-full bg-primary hover:bg-primary-hover active:scale-[0.98] hover:scale-[1.02] text-white font-bold py-3 rounded-[10px] transition-all flex items-center justify-center gap-2 shadow-lg shadow-primary/20 text-sm">
                <i data-lucide="refresh-cw" class="h-4 w-4"></i>
                <span>Check Again</span>
            </button>
            <?php endif; ?>

        </div>
    </div>

    <script>
        lucide.createIcons();

        const isLocationRestricted = <?= ($exam && $exam['isLocationRestricted']) ? 'true' : 'false' ?>;
        let locationReceived = false;

        // Validation for Step 1
        function validateStep1() {
            const matric = document.getElementById('matricNo')?.value.trim();
            const name   = document.getElementById('fullName')?.value.trim();
            const level  = document.getElementById('level')?.value;
            const btn    = document.getElementById('btn-to-rules');

            let isValid = (matric && name && level);
            
            if (isLocationRestricted) {
                isValid = isValid && locationReceived;
            }

            if (btn) {
                btn.disabled = !isValid;
            }
        }

        // Navigation between steps
        function goToRulesStep() {
            const matric = document.getElementById('matricNo')?.value.trim();
            const name   = document.getElementById('fullName')?.value.trim();
            const level  = document.getElementById('level')?.value;
            const errBox = document.getElementById('ajax-error');
            const errText= document.getElementById('ajax-error-msg');

            if (!matric || !name || !level) {
                if (errBox && errText) {
                    errText.textContent = 'Please fill in all details (Matric Number, Full Name, and Level) before proceeding.';
                    errBox.classList.remove('hidden');
                }
                return;
            }

            if (isLocationRestricted && !locationReceived) {
                if (errBox && errText) {
                    errText.textContent = 'GPS location is required for this exam. Please grant location permissions and wait for verification.';
                    errBox.classList.remove('hidden');
                }
                return;
            }

            if (errBox) errBox.classList.add('hidden');

            document.getElementById('step-form').classList.add('hidden');
            const rulesStep = document.getElementById('step-rules');
            rulesStep.classList.remove('hidden');
            rulesStep.classList.add('animate-fade-slide-up');
        }

        function goToFormStep() {
            document.getElementById('step-rules').classList.add('hidden');
            const formStep = document.getElementById('step-form');
            formStep.classList.remove('hidden');
            formStep.classList.add('animate-fade-slide-up');
        }

        // Location Detection Logic
        <?php if ($exam && $exam['isLocationRestricted'] && $exam['status'] === 'Live'): ?>
        const geoStatusEl = document.getElementById('geo-status');

        function setGeoStatus(msg, type) {
            if (!geoStatusEl) return;
            geoStatusEl.classList.remove('hidden');
            const colors = {
                warn: 'bg-amber-50 text-amber-800 border border-amber-200',
                ok:   'bg-green-50 text-green-800 border border-green-200',
                err:  'bg-red-50 text-red-700 border border-red-200'
            };
            geoStatusEl.className = 'p-3.5 rounded-[8px] text-xs inter font-semibold flex items-center gap-2.5 ' + (colors[type] || colors.warn);
            const icon = type === 'ok' ? 'check-circle-2' : (type === 'err' ? 'circle-alert' : 'loader-2');
            geoStatusEl.innerHTML = `<i data-lucide="${icon}" class="h-4 w-4 shrink-0 ${type === 'warn' ? 'animate-spin' : ''}"></i><span>${msg}</span>`;
            lucide.createIcons();
        }

        if (navigator.geolocation) {
            setGeoStatus('Detecting GPS location — required before proceeding...', 'warn');
            navigator.geolocation.getCurrentPosition(
                (pos) => {
                    const latEl = document.getElementById('geo-lat');
                    const lngEl = document.getElementById('geo-lng');
                    if (latEl && lngEl) {
                        latEl.value = pos.coords.latitude;
                        lngEl.value = pos.coords.longitude;
                    }
                    locationReceived = true;
                    setGeoStatus('GPS location verified. You can now proceed.', 'ok');
                    validateStep1();
                },
                () => {
                    locationReceived = false;
                    setGeoStatus('Location access denied. GPS verification is mandatory for this exam. Please enable location permissions in your browser and refresh.', 'err');
                    validateStep1();
                },
                { enableHighAccuracy: true, timeout: 10000 }
            );
        } else {
            locationReceived = false;
            setGeoStatus('Your browser does not support GPS location verification.', 'err');
            validateStep1();
        }
        <?php endif; ?>

        // Initial validation check
        validateStep1();

        // AJAX Submission Logic
        function handleAjaxSubmit(e) {
            e.preventDefault();
            const btn = document.getElementById('btn-join');
            const errBox = document.getElementById('ajax-error');
            const errText = document.getElementById('ajax-error-msg');
            
            if (errBox) errBox.classList.add('hidden');
            
            if (btn) {
                btn.disabled = true;
                btn.innerHTML = '<div class="spinner border-t-transparent mx-auto"></div><span>Verifying identity…</span>';
            }

            const formData = new FormData(document.getElementById('join-form'));

            fetch('index.php?id=' + encodeURIComponent('<?= $exam['publicId'] ?>'), {
                method: 'POST',
                headers: { 'X-Requested-With': 'XMLHttpRequest' },
                body: formData
            })
            .then(res => res.json())
            .then(data => {
                if (data.success) {
                    btn.innerHTML = '<i data-lucide="check" class="h-4 w-4"></i><span>Verified! Starting session…</span>';
                    lucide.createIcons();
                    window.location.href = data.redirect;
                } else {
                    if (errBox && errText) {
                        errText.textContent = data.message || 'An error occurred. Please try again.';
                        errBox.classList.remove('hidden');
                        errBox.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
                    }
                    if (btn) {
                        btn.disabled = false;
                        btn.innerHTML = '<span>I Agree & Start Exam</span><i data-lucide="arrow-right" class="h-4 w-4"></i>';
                        lucide.createIcons();
                    }
                }
            })
            .catch(err => {
                if (errBox && errText) {
                    errText.textContent = 'Connection error. Please check your network and try again.';
                    errBox.classList.remove('hidden');
                }
                if (btn) {
                    btn.disabled = false;
                    btn.innerHTML = '<span>I Agree & Start Exam</span><i data-lucide="arrow-right" class="h-4 w-4"></i>';
                    lucide.createIcons();
                }
            });
        }

        // Auto-refresh every 30s if exam hasn't started
        <?php if ($exam && in_array($exam['status'], ['Draft','Scheduled','Upcoming','Pending'])): ?>
        setTimeout(() => location.reload(), 30000);
        <?php endif; ?>
    </script>

    <!-- PWA Service Worker Registration -->
    <script>
    if ('serviceWorker' in navigator) {
        window.addEventListener('load', () => {
            navigator.serviceWorker.register('sw.js')
                .then(registration => console.log('PWA Service Worker registered'))
                .catch(err => console.log('Service Worker registration failed: ', err));
        });
    }
    </script>
</body>
</html>
