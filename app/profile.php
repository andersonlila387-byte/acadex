<?php
$pageTitle = 'Instructor Profile';
require_once 'includes/header.php';
?>

<div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4 mb-6">
    <div>
        <h2 class="text-xl font-bold text-gray-900 dark:text-white transition-colors duration-200">Instructor Profile</h2>
        <p class="text-sm text-gray-500 dark:text-gray-400 inter mt-1 transition-colors duration-200">Manage your personal information and academic credentials.</p>
    </div>
</div>

<div class="grid grid-cols-1 lg:grid-cols-3 gap-6 mb-8">
    <!-- Left Column: Profile Card -->
    <div class="lg:col-span-1 space-y-6">
        <div class="bg-white dark:bg-slate-900 rounded-[3px] border border-gray-200 dark:border-slate-700 shadow-sm p-6 text-center transition-colors duration-200">
            <div class="h-24 w-24 bg-primary/10 dark:bg-primary/20 rounded-full flex items-center justify-center text-primary font-bold text-3xl mx-auto mb-4 border-2 border-primary/20 dark:border-primary/30">
                <?= substr($user['fullName'], 0, 1) ?>
            </div>
            <h3 class="text-xl font-bold text-gray-900 dark:text-white"><?= htmlspecialchars($user['title'] . ' ' . $user['fullName']) ?></h3>
            <p class="text-sm text-gray-500 dark:text-gray-400 inter mt-1"><?= htmlspecialchars($user['faculty']) ?> Department</p>
            <p class="text-xs font-bold text-primary bg-primary/10 inline-block px-3 py-1 rounded-full mt-3">Verified Instructor</p>
        </div>
    </div>

    <!-- Right Column: Profile Details Form -->
    <div class="lg:col-span-2">
        <div class="bg-white dark:bg-slate-900 rounded-[3px] border border-gray-200 dark:border-slate-700 shadow-sm transition-colors duration-200">
            <div class="p-6 border-b border-gray-200 dark:border-slate-800">
                <h3 class="text-lg font-bold text-gray-900 dark:text-white">Personal Information</h3>
            </div>
            <div class="p-6">
                <form class="space-y-4">
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-sm font-bold text-gray-900 dark:text-white mb-2">Title</label>
                            <div class="relative">
                                <i data-lucide="user" class="absolute left-3 top-1/2 -translate-y-1/2 h-4 w-4 text-gray-400"></i>
                                <select class="w-full pl-9 pr-4 py-2 bg-gray-50 dark:bg-slate-800 border border-gray-200 dark:border-slate-700 text-gray-900 dark:text-white rounded-[3px] text-sm focus:outline-none focus:ring-2 focus:ring-primary/20 appearance-none">
                                    <option value="Dr." <?= $user['title'] == 'Dr.' ? 'selected' : '' ?>>Dr.</option>
                                    <option value="Prof." <?= $user['title'] == 'Prof.' ? 'selected' : '' ?>>Prof.</option>
                                    <option value="Mr." <?= $user['title'] == 'Mr.' ? 'selected' : '' ?>>Mr.</option>
                                    <option value="Mrs." <?= $user['title'] == 'Mrs.' ? 'selected' : '' ?>>Mrs.</option>
                                    <option value="Ms." <?= $user['title'] == 'Ms.' ? 'selected' : '' ?>>Ms.</option>
                                </select>
                            </div>
                        </div>
                        <div>
                            <label class="block text-sm font-bold text-gray-900 dark:text-white mb-2">Full Name</label>
                            <input type="text" value="<?= htmlspecialchars($user['fullName']) ?>" class="w-full px-4 py-2 bg-gray-50 dark:bg-slate-800 border border-gray-200 dark:border-slate-700 text-gray-900 dark:text-white rounded-[3px] text-sm focus:outline-none focus:ring-2 focus:ring-primary/20" />
                        </div>
                    </div>
                    
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-sm font-bold text-gray-900 dark:text-white mb-2">Institution</label>
                            <div class="relative">
                                <i data-lucide="building-2" class="absolute left-3 top-1/2 -translate-y-1/2 h-4 w-4 text-gray-400"></i>
                                <input type="text" value="<?= htmlspecialchars($user['institution']) ?>" class="w-full pl-9 pr-4 py-2 bg-gray-50 dark:bg-slate-800 border border-gray-200 dark:border-slate-700 text-gray-900 dark:text-white rounded-[3px] text-sm focus:outline-none focus:ring-2 focus:ring-primary/20" />
                            </div>
                        </div>
                        <div>
                            <label class="block text-sm font-bold text-gray-900 dark:text-white mb-2">Faculty / Department</label>
                            <input type="text" value="<?= htmlspecialchars($user['faculty']) ?>" class="w-full px-4 py-2 bg-gray-50 dark:bg-slate-800 border border-gray-200 dark:border-slate-700 text-gray-900 dark:text-white rounded-[3px] text-sm focus:outline-none focus:ring-2 focus:ring-primary/20" />
                        </div>
                    </div>

                    <div>
                        <label class="block text-sm font-bold text-gray-900 dark:text-white mb-2">Email Address</label>
                        <div class="relative">
                            <i data-lucide="mail" class="absolute left-3 top-1/2 -translate-y-1/2 h-4 w-4 text-gray-400"></i>
                            <input type="email" value="<?= htmlspecialchars($user['email'] ?? '') ?>" readonly class="w-full pl-9 pr-4 py-2 bg-gray-100 dark:bg-slate-900 border border-gray-200 dark:border-slate-700 text-gray-500 dark:text-gray-400 rounded-[3px] text-sm focus:outline-none cursor-not-allowed" />
                        </div>
                        <p class="text-xs text-gray-500 mt-1 inter">Contact support to change your verified academic email address.</p>
                    </div>

                    <div class="pt-4 flex justify-end">
                        <button type="button" class="bg-primary hover:bg-primary-hover text-white px-6 py-2.5 rounded-[3px] font-bold text-sm flex items-center gap-2 transition-all shadow-sm">
                            <i data-lucide="save" class="h-4 w-4"></i> Save Changes
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>
