import re

with open('exam/index.php', 'r', encoding='utf-8') as f:
    content = f.read()

target = r"<\?php if \(\$exam && \$exam\['status'\] === 'Live'\): \?>\s+</div>\s+<\?php elseif \(\$exam && in_array\(\$exam\['status'\], \['Draft','Scheduled','Upcoming','Pending'\]\)\): \?>"

replacement = r"""<?php if ($exam && $exam['status'] === 'Live'): ?>
            <form method="POST" id="join-form" class="flex flex-col gap-4" onsubmit="handleSubmit(event)">
                <input type="hidden" name="examId" value="<?= htmlspecialchars($exam['publicId']) ?>">

                <!-- STEP 1: RULES -->
                <div id="step-rules" class="flex flex-col gap-4">
                    <div class="p-6 rounded-[8px] bg-red-50/50 border border-red-100 shadow-sm">
                        <div class="w-12 h-12 bg-red-100 rounded-full flex items-center justify-center mb-4 mx-auto">
                            <i data-lucide="shield-alert" class="h-6 w-6 text-red-600"></i>
                        </div>
                        <h3 class="text-base font-bold text-red-700 mb-4 text-center">Strict Anti-Cheat Rules</h3>
                        <ul class="text-sm inter text-red-600/90 space-y-3 list-disc pl-4 leading-relaxed">
                            <li><strong>No Tab Switching:</strong> Minimizing the browser or switching to another app (like WhatsApp/calculator) will instantly force-submit your exam.</li>
                            <li><strong>No Exiting Fullscreen:</strong> Once the exam starts, pressing ESC or trying to exit fullscreen will submit your exam.</li>
                            <li><strong>No Refreshing:</strong> Refreshing the page (F5) is strictly prohibited and logs a violation.</li>
                        </ul>
                    </div>
                    <button type="button" onclick="document.getElementById('step-rules').classList.add('hidden'); const f = document.getElementById('step-form'); f.classList.remove('hidden'); f.classList.add('animate-fade-slide-up');" class="w-full bg-red-600 hover:bg-red-700 active:scale-[0.98] hover:scale-[1.02] text-white font-bold py-3.5 rounded-md transition-all duration-200 flex items-center justify-center gap-2 shadow-sm text-sm">
                        I Understand & Agree <i data-lucide="arrow-right" class="h-4 w-4"></i>
                    </button>
                </div>

                <!-- STEP 2: FORM -->
                <div id="step-form" class="flex flex-col gap-4 hidden">
                    <!-- Matric Number -->
                    <div>
                        <label class="block text-sm font-bold text-gray-900 mb-2">Matric / Registration Number</label>
                        <div class="relative">
                            <i data-lucide="id-card" class="absolute left-4 top-1/2 -translate-y-1/2 h-4 w-4 text-gray-400"></i>
                            <input type="text" name="matricNo" id="matricNo"
                                   value="<?= strtoupper(htmlspecialchars($_POST['matricNo'] ?? '')) ?>"
                                   placeholder="e.g. CSC/2021/001"
                                   autocomplete="off" required
                                   oninput="this.value = this.value.toUpperCase()"
                                   style="text-transform: uppercase;"
                                   class="w-full pl-11 pr-4 py-2.5 rounded-[6px] border <?= $joinError ? 'border-red-400 bg-red-50 focus:ring-red-500' : 'border-gray-300 bg-white focus:ring-primary' ?> focus:outline-none focus:ring-2 focus:border-transparent transition-all inter text-gray-900 text-sm shadow-sm">
                        </div>
                        <p class="mt-1.5 text-xs text-gray-400 inter">Enter exactly as on your student ID card.</p>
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
                                   class="w-full pl-11 pr-4 py-2.5 rounded-[6px] border <?= $joinError ? 'border-red-400 bg-red-50 focus:ring-red-500' : 'border-gray-300 bg-white focus:ring-primary' ?> focus:outline-none focus:ring-2 focus:border-transparent transition-all inter text-gray-900 text-sm shadow-sm">
                        </div>
                        <p class="mt-1.5 text-xs text-gray-400 inter">Must match exactly as registered in the course.</p>
                    </div>

                    <!-- Level -->
                    <div>
                        <label class="block text-sm font-bold text-gray-900 mb-2">Academic Level</label>
                        <div class="relative">
                            <i data-lucide="layers" class="absolute left-4 top-1/2 -translate-y-1/2 h-4 w-4 text-gray-400"></i>
                            <select name="level" required class="w-full pl-11 pr-4 py-2.5 rounded-[6px] border <?= $joinError ? 'border-red-400 bg-red-50 focus:ring-red-500' : 'border-gray-300 bg-white focus:ring-primary' ?> focus:outline-none focus:ring-2 focus:border-transparent transition-all inter text-gray-900 text-sm appearance-none cursor-pointer shadow-sm">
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
                    <!-- Hidden GPS fields -->
                    <input type="hidden" id="geo-lat" name="geoLat">
                    <input type="hidden" id="geo-lng" name="geoLng">
                    <div id="geo-status" class="hidden p-3 rounded-[4px] text-xs inter font-semibold flex items-center gap-2"></div>
                    <?php endif; ?>

                    <!-- Submit -->
                    <div class="mt-2">
                        <button type="submit" id="btn-join"
                                class="w-full bg-primary hover:bg-primary-hover active:scale-[0.98] hover:scale-[1.02] text-white font-bold py-3.5 rounded-md transition-all duration-200 flex items-center justify-center gap-2 shadow-sm text-sm">
                            <span>Join Exam</span>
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

            <?php elseif ($exam && in_array($exam['status'], ['Draft','Scheduled','Upcoming','Pending'])): ?>"""

content = re.sub(target, replacement, content)

style_target = r"\.spinner \{ width:18px;height:18px;border:2\.5px solid rgba\(255,255,255,\.3\);border-top-color:#fff;border-radius:50%;animation:spin \.7s linear infinite;flex-shrink:0; \}"
style_replacement = r"""\.spinner \{ width:18px;height:18px;border:2.5px solid rgba(255,255,255,.3);border-top-color:#fff;border-radius:50%;animation:spin .7s linear infinite;flex-shrink:0; \}
        @keyframes fadeSlideUp { from { opacity: 0; transform: translateY(10px); } to { opacity: 1; transform: translateY(0); } }
        .animate-fade-slide-up { animation: fadeSlideUp 0.4s ease-out forwards; }"""

content = re.sub(style_target, style_replacement, content)

with open('exam/index.php', 'w', encoding='utf-8') as f:
    f.write(content)
