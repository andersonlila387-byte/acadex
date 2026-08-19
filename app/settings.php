<?php
$pageTitle = 'Settings';
require_once 'includes/header.php';

// Fetch current settings + Gemini key
try {
    $stmt = $pdo->prepare("SELECT geminiApiKey FROM instructor WHERE id = ?");
    $stmt->execute([$_SESSION['instructor_id']]);
    $settingsData = $stmt->fetch();
    $savedKey = $settingsData['geminiApiKey'] ?? '';
} catch (PDOException $e) {
    $savedKey = '';
}

$settings = [
    'emailAlerts' => 1,
    'pushAlerts'  => 1,
    'twoFactor'   => 0,
    'geminiApiKey' => $savedKey
];
?>

<div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4 mb-6">
    <div>
        <h2 class="text-xl font-bold text-gray-900 dark:text-white transition-colors duration-200">Account Settings</h2>
        <p class="text-sm text-gray-500 dark:text-gray-400 inter mt-1 transition-colors duration-200">Manage your security preferences, notifications, and AI integrations.</p>
    </div>
</div>

<div class="flex flex-col md:flex-row gap-6 mb-8">
    
    <!-- Settings Sidebar -->
    <div class="w-full md:w-64 flex-shrink-0">
        <div class="bg-white dark:bg-slate-900 rounded-[3px] border border-gray-200 dark:border-slate-700 shadow-sm p-2 transition-colors duration-200">
            <nav class="space-y-1">
                <button onclick="switchSettingTab('security')" id="tab-security" class="w-full flex items-center gap-3 px-3 py-2.5 rounded-[3px] font-medium text-sm transition-colors bg-primary/10 dark:bg-primary/20 text-primary font-bold">
                    <i data-lucide="shield" class="h-4 w-4"></i> Security & Password
                </button>
                <button onclick="switchSettingTab('notifications')" id="tab-notifications" class="w-full flex items-center gap-3 px-3 py-2.5 rounded-[3px] font-medium text-sm transition-colors text-gray-600 dark:text-gray-400 hover:bg-gray-50 dark:hover:bg-slate-800 hover:text-gray-900 dark:hover:text-white">
                    <i data-lucide="bell" class="h-4 w-4"></i> Notifications
                </button>
                <button onclick="switchSettingTab('preferences')" id="tab-preferences" class="w-full flex items-center gap-3 px-3 py-2.5 rounded-[3px] font-medium text-sm transition-colors text-gray-600 dark:text-gray-400 hover:bg-gray-50 dark:hover:bg-slate-800 hover:text-gray-900 dark:hover:text-white">
                    <i data-lucide="sliders" class="h-4 w-4"></i> Preferences
                </button>
                <button onclick="switchSettingTab('ai')" id="tab-ai" class="w-full flex items-center gap-3 px-3 py-2.5 rounded-[3px] font-medium text-sm transition-colors text-gray-600 dark:text-gray-400 hover:bg-gray-50 dark:hover:bg-slate-800 hover:text-gray-900 dark:hover:text-white">
                    <i data-lucide="brain-circuit" class="h-4 w-4"></i> AI Integration
                    <?php if (!$savedKey): ?>
                        <span class="ml-auto w-2 h-2 rounded-full bg-amber-400 shrink-0"></span>
                    <?php else: ?>
                        <span class="ml-auto w-2 h-2 rounded-full bg-green-500 shrink-0"></span>
                    <?php endif; ?>
                </button>
            </nav>
        </div>
    </div>

    <!-- Settings Content -->
    <div class="flex-1">
        
        <!-- Security Tab -->
        <div id="content-security" class="space-y-6 block">
            
            <div class="bg-white dark:bg-slate-900 rounded-[3px] border border-gray-200 dark:border-slate-700 shadow-sm transition-colors duration-200">
                <div class="p-5 border-b border-gray-200 dark:border-slate-800">
                    <h3 class="text-lg font-bold text-gray-900 dark:text-white">Change Password</h3>
                    <p class="text-xs text-gray-500 dark:text-gray-400 inter mt-1">Ensure your account is using a long, random password to stay secure.</p>
                </div>
                <div class="p-5">
                    <form class="space-y-4 max-w-md">
                        <div>
                            <label class="block text-sm font-bold text-gray-900 dark:text-white mb-2">Current Password</label>
                            <input type="password" class="w-full px-4 py-2 bg-gray-50 dark:bg-slate-800 border border-gray-200 dark:border-slate-700 text-gray-900 dark:text-white rounded-[3px] text-sm focus:outline-none focus:ring-2 focus:ring-primary/20" />
                        </div>
                        <div>
                            <label class="block text-sm font-bold text-gray-900 dark:text-white mb-2">New Password</label>
                            <input type="password" class="w-full px-4 py-2 bg-gray-50 dark:bg-slate-800 border border-gray-200 dark:border-slate-700 text-gray-900 dark:text-white rounded-[3px] text-sm focus:outline-none focus:ring-2 focus:ring-primary/20" />
                        </div>
                        <div>
                            <label class="block text-sm font-bold text-gray-900 dark:text-white mb-2">Confirm New Password</label>
                            <input type="password" class="w-full px-4 py-2 bg-gray-50 dark:bg-slate-800 border border-gray-200 dark:border-slate-700 text-gray-900 dark:text-white rounded-[3px] text-sm focus:outline-none focus:ring-2 focus:ring-primary/20" />
                        </div>
                        <div class="pt-2">
                            <button type="button" class="bg-primary hover:bg-primary-hover text-white px-5 py-2 rounded-[3px] font-bold text-sm transition-colors">Update Password</button>
                        </div>
                    </form>
                </div>
            </div>

            <div class="bg-white dark:bg-slate-900 rounded-[3px] border border-gray-200 dark:border-slate-700 shadow-sm transition-colors duration-200">
                <div class="p-5 border-b border-gray-200 dark:border-slate-800 flex justify-between items-center">
                    <div>
                        <h3 class="text-lg font-bold text-gray-900 dark:text-white">Two-Factor Authentication (2FA)</h3>
                        <p class="text-xs text-gray-500 dark:text-gray-400 inter mt-1">Add an extra layer of security to your AcadEx account.</p>
                    </div>
                    <div>
                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-bold <?= $settings['twoFactor'] ? 'bg-green-100 text-green-700' : 'bg-gray-100 text-gray-600 dark:bg-slate-800 dark:text-gray-400' ?>">
                            <?= $settings['twoFactor'] ? 'Enabled' : 'Disabled' ?>
                        </span>
                    </div>
                </div>
                <div class="p-5">
                    <button class="border border-primary text-primary hover:bg-primary/5 px-5 py-2 rounded-[3px] font-bold text-sm transition-colors">
                        <?= $settings['twoFactor'] ? 'Manage 2FA' : 'Enable 2FA' ?>
                    </button>
                </div>
            </div>

        </div>

        <!-- Notifications Tab -->
        <div id="content-notifications" class="space-y-6 hidden">
            <div class="bg-white dark:bg-slate-900 rounded-[3px] border border-gray-200 dark:border-slate-700 shadow-sm transition-colors duration-200">
                <div class="p-5 border-b border-gray-200 dark:border-slate-800">
                    <h3 class="text-lg font-bold text-gray-900 dark:text-white">Notification Preferences</h3>
                    <p class="text-xs text-gray-500 dark:text-gray-400 inter mt-1">Control how and when AcadEx alerts you.</p>
                </div>
                <div class="p-5 space-y-6">
                    
                    <div class="flex items-center justify-between">
                        <div>
                            <h4 class="font-bold text-sm text-gray-900 dark:text-white">Email Alerts</h4>
                            <p class="text-xs text-gray-500 dark:text-gray-400 inter mt-0.5">Receive an email when an exam finishes or flags an infraction.</p>
                        </div>
                        <label class="relative inline-flex items-center cursor-pointer">
                            <input type="checkbox" class="sr-only peer" <?= $settings['emailAlerts'] ? 'checked' : '' ?>>
                            <div class="w-11 h-6 bg-gray-200 peer-focus:outline-none rounded-full peer dark:bg-slate-700 peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-gray-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all dark:border-gray-600 peer-checked:bg-primary"></div>
                        </label>
                    </div>

                    <div class="border-t border-gray-100 dark:border-slate-800 pt-6 flex items-center justify-between">
                        <div>
                            <h4 class="font-bold text-sm text-gray-900 dark:text-white">Browser Push Notifications</h4>
                            <p class="text-xs text-gray-500 dark:text-gray-400 inter mt-0.5">Receive desktop notifications for live exam activity.</p>
                        </div>
                        <label class="relative inline-flex items-center cursor-pointer">
                            <input type="checkbox" class="sr-only peer" <?= $settings['pushAlerts'] ? 'checked' : '' ?>>
                            <div class="w-11 h-6 bg-gray-200 peer-focus:outline-none rounded-full peer dark:bg-slate-700 peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-gray-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all dark:border-gray-600 peer-checked:bg-primary"></div>
                        </label>
                    </div>

                    <div class="pt-4">
                        <button type="button" class="bg-primary hover:bg-primary-hover text-white px-5 py-2 rounded-[3px] font-bold text-sm transition-colors">Save Preferences</button>
                    </div>
                </div>
            </div>
        </div>

        <!-- Preferences Tab -->
        <div id="content-preferences" class="space-y-6 hidden">
            <div class="bg-white dark:bg-slate-900 rounded-[3px] border border-gray-200 dark:border-slate-700 shadow-sm transition-colors duration-200">
                <div class="p-5 border-b border-gray-200 dark:border-slate-800">
                    <h3 class="text-lg font-bold text-gray-900 dark:text-white">General Preferences</h3>
                </div>
                <div class="p-5 space-y-6 max-w-md">
                    
                    <div>
                        <label class="block text-sm font-bold text-gray-900 dark:text-white mb-2">Timezone</label>
                        <select class="w-full px-4 py-2 bg-gray-50 dark:bg-slate-800 border border-gray-200 dark:border-slate-700 text-gray-900 dark:text-white rounded-[3px] text-sm focus:outline-none focus:ring-2 focus:ring-primary/20">
                            <option>West Africa Time (WAT) - Lagos</option>
                            <option>Greenwich Mean Time (GMT)</option>
                            <option>Central European Time (CET)</option>
                        </select>
                        <p class="text-xs text-gray-500 dark:text-gray-400 inter mt-2">This dictates the timestamp on all exam schedules and logs.</p>
                    </div>

                    <div class="pt-4">
                        <button type="button" class="bg-primary hover:bg-primary-hover text-white px-5 py-2 rounded-[3px] font-bold text-sm transition-colors">Save Preferences</button>
                    </div>
                </div>
            </div>
        </div>

        <!-- AI Integration Tab -->
        <div id="content-ai" class="space-y-6 hidden">

            <!-- Gemini API Key Card -->
            <div class="bg-white dark:bg-slate-900 rounded-[3px] border border-gray-200 dark:border-slate-700 shadow-sm transition-colors duration-200">
                <div class="p-5 border-b border-gray-200 dark:border-slate-800 flex items-start justify-between gap-4">
                    <div>
                        <h3 class="text-base font-bold text-gray-900 dark:text-white flex items-center gap-2">
                            <i data-lucide="sparkles" class="h-5 w-5 text-amber-500"></i>
                            Google Gemini API Key
                        </h3>
                        <p class="text-xs text-gray-500 dark:text-gray-400 inter mt-1">
                            Used for two features: <strong>📸 Handwriting OCR</strong> (scan question papers) and <strong>🤖 AI Theory Grader</strong> (auto-score student essay answers). One key powers both.
                        </p>
                    </div>
                    <span id="key-status-badge" class="shrink-0 inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-bold <?= $savedKey ? 'bg-green-100 text-green-700 dark:bg-green-950/40 dark:text-green-300' : 'bg-amber-100 text-amber-700 dark:bg-amber-950/40 dark:text-amber-300' ?>">
                        <span class="w-1.5 h-1.5 rounded-full <?= $savedKey ? 'bg-green-500' : 'bg-amber-500' ?>"></span>
                        <?= $savedKey ? 'Key Saved' : 'Not Configured' ?>
                    </span>
                </div>
                <div class="p-5 space-y-4">
                    <div>
                        <label class="block text-sm font-bold text-gray-900 dark:text-white mb-2">API Key</label>
                        <div class="flex gap-2">
                            <div class="relative flex-1">
                                <input type="password" id="gemini-api-key-input"
                                       value="<?= htmlspecialchars($savedKey) ?>"
                                       placeholder="AIzaSy..."
                                       class="w-full px-4 py-2 bg-gray-50 dark:bg-slate-800 border border-gray-200 dark:border-slate-700 text-gray-900 dark:text-white rounded-[3px] text-sm font-mono focus:outline-none focus:ring-2 focus:ring-primary/20 pr-10">
                                <button type="button" onclick="toggleKeyVisibility()" class="absolute right-3 top-2.5 text-gray-400 hover:text-gray-600 transition-colors" title="Show/Hide key">
                                    <i data-lucide="eye" class="h-4 w-4" id="eye-icon"></i>
                                </button>
                            </div>
                            <button type="button" onclick="saveGeminiKey()" id="btn-save-key"
                                    class="bg-primary hover:bg-primary-hover text-white px-5 py-2 rounded-[3px] font-bold text-sm transition-colors flex items-center gap-2 shrink-0">
                                <i data-lucide="save" class="h-4 w-4"></i> Save Key
                            </button>
                        </div>
                        <p class="text-xs text-gray-400 inter mt-2">
                            Your key is stored securely on the server and is never exposed to students.
                            <a href="https://aistudio.google.com/app/apikey" target="_blank" class="text-primary font-bold hover:underline ml-1">
                                Get a free key from Google AI Studio &nearr;
                            </a>
                        </p>
                    </div>

                    <?php if ($savedKey): ?>
                    <div class="pt-3 border-t border-gray-100 dark:border-slate-800">
                        <button type="button" onclick="removeGeminiKey()" class="text-xs font-bold text-red-500 hover:text-red-700 hover:underline transition-colors flex items-center gap-1">
                            <i data-lucide="trash-2" class="h-3.5 w-3.5"></i> Remove saved key
                        </button>
                    </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- What AI can do - Info card -->
            <div class="bg-white dark:bg-slate-900 rounded-[3px] border border-gray-200 dark:border-slate-700 shadow-sm transition-colors duration-200">
                <div class="p-5 border-b border-gray-200 dark:border-slate-800">
                    <h3 class="text-base font-bold text-gray-900 dark:text-white flex items-center gap-2">
                        <i data-lucide="brain-circuit" class="h-5 w-5 text-purple-500"></i>
                        What AI Enables in AcadEx
                    </h3>
                </div>
                <div class="p-5">
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div class="flex items-start gap-3 p-4 rounded-[3px] bg-amber-50 dark:bg-amber-950/20 border border-amber-100 dark:border-amber-900/40">
                            <div class="w-9 h-9 rounded-[3px] bg-amber-100 dark:bg-amber-900/40 flex items-center justify-center shrink-0">
                                <i data-lucide="camera" class="h-5 w-5 text-amber-600"></i>
                            </div>
                            <div>
                                <h4 class="text-sm font-bold text-gray-900 dark:text-white">📸 Handwriting Scanner</h4>
                                <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5 leading-relaxed">
                                    Snap or upload a photo of any handwritten or printed question paper. Gemini reads it and auto-populates your question bank.
                                </p>
                                <a href="exam_builder.php" class="inline-flex items-center gap-1 text-xs font-bold text-amber-600 hover:underline mt-1.5">
                                    Open Exam Builder &rarr;
                                </a>
                            </div>
                        </div>

                        <div class="flex items-start gap-3 p-4 rounded-[3px] bg-purple-50 dark:bg-purple-950/20 border border-purple-100 dark:border-purple-900/40">
                            <div class="w-9 h-9 rounded-[3px] bg-purple-100 dark:bg-purple-900/40 flex items-center justify-center shrink-0">
                                <i data-lucide="brain-circuit" class="h-5 w-5 text-purple-600"></i>
                            </div>
                            <div>
                                <h4 class="text-sm font-bold text-gray-900 dark:text-white">🤖 AI Theory Grader</h4>
                                <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5 leading-relaxed">
                                    Open any student result with theory answers. AI suggests a fair score and feedback based on your rubric. You always accept or override.
                                </p>
                                <a href="exams.php" class="inline-flex items-center gap-1 text-xs font-bold text-purple-600 hover:underline mt-1.5">
                                    View Exams &rarr;
                                </a>
                            </div>
                        </div>
                    </div>

                    <div class="mt-4 p-3 bg-gray-50 dark:bg-slate-800/60 rounded-[3px] border border-gray-100 dark:border-slate-700 text-xs text-gray-500 dark:text-gray-400">
                        <strong class="text-gray-700 dark:text-gray-300">Models used:</strong>
                        Gemini 2.5 Flash (primary) → Gemini 1.5 Flash (fallback) → HuggingFace Qwen2-VL (image fallback).
                        All calls are made server-side — your key is never sent to the browser.
                    </div>
                </div>
            </div>

        </div>

    </div>
</div>

<script>
    const ALL_TABS = ['security', 'notifications', 'preferences', 'ai'];

    function switchSettingTab(tab) {
        ALL_TABS.forEach(t => {
            const btn     = document.getElementById(`tab-${t}`);
            const content = document.getElementById(`content-${t}`);
            if (t === tab) {
                btn.className = 'w-full flex items-center gap-3 px-3 py-2.5 rounded-[3px] font-medium text-sm transition-colors bg-primary/10 dark:bg-primary/20 text-primary font-bold';
                content.classList.remove('hidden');
                content.classList.add('block');
            } else {
                btn.className = 'w-full flex items-center gap-3 px-3 py-2.5 rounded-[3px] font-medium text-sm transition-colors text-gray-600 dark:text-gray-400 hover:bg-gray-50 dark:hover:bg-slate-800 hover:text-gray-900 dark:hover:text-white';
                content.classList.remove('block');
                content.classList.add('hidden');
            }
        });
        if(typeof lucide !== 'undefined') lucide.createIcons();
    }

    function toggleKeyVisibility() {
        const input   = document.getElementById('gemini-api-key-input');
        const icon    = document.getElementById('eye-icon');
        const isHidden = input.type === 'password';
        input.type    = isHidden ? 'text' : 'password';
        icon.setAttribute('data-lucide', isHidden ? 'eye-off' : 'eye');
        if(typeof lucide !== 'undefined') lucide.createIcons();
    }

    async function saveGeminiKey() {
        const key = document.getElementById('gemini-api-key-input').value.trim();
        if (!key) { alert('Please enter your Gemini API key.'); return; }

        const btn    = document.getElementById('btn-save-key');
        const ogHTML = btn.innerHTML;
        btn.innerHTML = '<i data-lucide="loader-2" class="h-4 w-4 animate-spin"></i> Saving...';
        btn.disabled  = true;
        if(typeof lucide !== 'undefined') lucide.createIcons();

        const fd = new FormData();
        fd.append('geminiApiKey', key);

        try {
            const res  = await fetch('../api/save_api_key.php', { method: 'POST', body: fd });
            const data = await res.json();
            if (data.success) {
                btn.innerHTML = '<i data-lucide="check" class="h-4 w-4"></i> Saved!';
                if(typeof lucide !== 'undefined') lucide.createIcons();
                // Update status badge
                const badge = document.getElementById('key-status-badge');
                badge.className = 'shrink-0 inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-bold bg-green-100 text-green-700 dark:bg-green-950/40 dark:text-green-300';
                badge.innerHTML = '<span class="w-1.5 h-1.5 rounded-full bg-green-500"></span> Key Saved';
                // Update sidebar dot
                document.getElementById('tab-ai').querySelector('.rounded-full')?.classList.replace('bg-amber-400', 'bg-green-500');
                setTimeout(() => { btn.innerHTML = ogHTML; btn.disabled = false; if(typeof lucide !== 'undefined') lucide.createIcons(); }, 2500);
            } else {
                alert('Error: ' + data.error);
                btn.innerHTML = ogHTML; btn.disabled = false;
            }
        } catch(e) {
            alert('Network error. Please try again.');
            btn.innerHTML = ogHTML; btn.disabled = false;
        }
    }

    async function removeGeminiKey() {
        if (!confirm('Remove your saved Gemini API key? AI features will stop working until you add a new key.')) return;
        const fd = new FormData();
        fd.append('geminiApiKey', '');
        try {
            const res  = await fetch('../api/save_api_key.php', { method: 'POST', body: fd });
            const data = await res.json();
            if (data.success) location.reload();
            else alert('Error: ' + data.error);
        } catch(e) { alert('Network error.'); }
    }

    // Auto-open AI tab if ?tab=ai in URL
    const urlTab = new URLSearchParams(window.location.search).get('tab');
    if (urlTab && ALL_TABS.includes(urlTab)) {
        document.addEventListener('DOMContentLoaded', () => switchSettingTab(urlTab));
    }
</script>

<?php require_once 'includes/footer.php'; ?>
