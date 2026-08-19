                </div> <!-- max-w-6xl -->
            </div> <!-- Scrollable Main Content -->

            <!-- Mobile Bottom Nav -->
            <div class="md:hidden fixed bottom-0 left-0 right-0 bg-white dark:bg-slate-900 border-t border-gray-200 dark:border-slate-800 z-50 flex items-center justify-around px-1 sm:px-2 py-1 pb-safe transition-colors duration-200 shadow-[0_-4px_6px_-1px_rgba(0,0,0,0.05)]">
                <?php
                $mobileLinks = [
                    ['path' => 'index.php', 'icon' => 'home', 'name' => 'Dashboard'],
                    ['path' => 'courses.php', 'icon' => 'book-open', 'name' => 'Courses'],
                    ['path' => 'exams.php', 'icon' => 'file-text', 'name' => 'Exams'],
                    ['path' => 'score_injector.php', 'icon' => 'wand-2', 'name' => 'Injector'],
                ];
                foreach ($mobileLinks as $link):
                    $isActive = ($currentPage == $link['path']);
                ?>
                <a href="<?= $link['path'] ?>" class="flex flex-col items-center gap-1 p-2 min-w-[56px] sm:min-w-[64px] transition-colors <?= $isActive ? 'text-primary font-bold' : 'text-gray-400 dark:text-gray-500 hover:text-gray-900 dark:hover:text-white' ?>">
                    <i data-lucide="<?= $link['icon'] ?>" class="h-5 w-5"></i>
                    <span class="text-[10px] text-center leading-tight truncate w-full"><?= $link['name'] ?></span>
                </a>
                <?php endforeach; ?>
                
                <!-- "More" Button -->
                <button id="mobileMoreBtn" class="flex flex-col items-center gap-1 p-2 min-w-[56px] sm:min-w-[64px] transition-colors text-gray-400 dark:text-gray-500 hover:text-gray-900 dark:hover:text-white">
                    <i data-lucide="menu" class="h-5 w-5"></i>
                    <span class="text-[10px] text-center leading-tight truncate w-full">More</span>
                </button>
            </div>

            <!-- "More" Bottom Sheet Modal -->
            <div id="mobileMoreSheet" class="md:hidden fixed inset-x-0 bottom-[60px] bg-white dark:bg-slate-900 border-t border-gray-200 dark:border-slate-800 shadow-[0_-10px_20px_-5px_rgba(0,0,0,0.1)] z-40 transform translate-y-full transition-transform duration-300 ease-in-out rounded-t-[16px] pb-safe hidden">
                <div class="p-4 grid grid-cols-2 gap-4">
                    <a href="settings.php" class="flex flex-col items-center gap-2 p-3 rounded-[8px] bg-gray-50 dark:bg-slate-800 hover:bg-gray-100 dark:hover:bg-slate-700 transition-colors <?= $currentPage == 'settings.php' ? 'text-primary font-bold' : 'text-gray-600 dark:text-gray-300' ?>">
                        <i data-lucide="settings" class="h-6 w-6"></i>
                        <span class="text-[11px] font-semibold">Settings</span>
                    </a>
                    <a href="logout.php" class="flex flex-col items-center gap-2 p-3 rounded-[8px] bg-red-50 dark:bg-red-900/20 hover:bg-red-100 dark:hover:bg-red-900/40 text-red-600 dark:text-red-400 transition-colors">
                        <i data-lucide="log-out" class="h-6 w-6"></i>
                        <span class="text-[11px] font-semibold">Sign Out</span>
                    </a>
                </div>
            </div>

        </div> <!-- Main Column -->
    </div> <!-- flex h-screen -->

    <script>
        lucide.createIcons();

        // Mobile "More" Sheet Toggle Logic
        const mobileMoreBtn = document.getElementById('mobileMoreBtn');
        const mobileMoreSheet = document.getElementById('mobileMoreSheet');
        let isMoreOpen = false;

        if (mobileMoreBtn && mobileMoreSheet) {
            mobileMoreBtn.addEventListener('click', (e) => {
                e.stopPropagation();
                if (!isMoreOpen) {
                    mobileMoreSheet.classList.remove('hidden');
                    // slight delay to allow display:block to apply before transforming
                    setTimeout(() => {
                        mobileMoreSheet.classList.remove('translate-y-full');
                        mobileMoreBtn.classList.add('text-primary');
                        mobileMoreBtn.classList.remove('text-gray-400', 'dark:text-gray-500');
                    }, 10);
                    isMoreOpen = true;
                } else {
                    mobileMoreSheet.classList.add('translate-y-full');
                    mobileMoreBtn.classList.remove('text-primary');
                    mobileMoreBtn.classList.add('text-gray-400', 'dark:text-gray-500');
                    setTimeout(() => {
                        mobileMoreSheet.classList.add('hidden');
                    }, 300); // match transition duration
                    isMoreOpen = false;
                }
            });

            // Close sheet when clicking outside
            document.addEventListener('click', (e) => {
                if (isMoreOpen && !mobileMoreSheet.contains(e.target) && !mobileMoreBtn.contains(e.target)) {
                    mobileMoreSheet.classList.add('translate-y-full');
                    mobileMoreBtn.classList.remove('text-primary');
                    mobileMoreBtn.classList.add('text-gray-400', 'dark:text-gray-500');
                    setTimeout(() => {
                        mobileMoreSheet.classList.add('hidden');
                    }, 300);
                    isMoreOpen = false;
                }
            });
        }

        // Theme Toggle Logic
        const themeToggleBtn = document.getElementById('themeToggleBtn');
        const themeIcon = document.getElementById('themeIcon');
        
        if (localStorage.getItem('theme') === 'dark' || (!('theme' in localStorage) && window.matchMedia('(prefers-color-scheme: dark)').matches)) {
            document.documentElement.classList.add('dark');
            if(themeIcon) themeIcon.setAttribute('data-lucide', 'sun');
        } else {
            document.documentElement.classList.remove('dark');
            if(themeIcon) themeIcon.setAttribute('data-lucide', 'moon');
        }
        lucide.createIcons();

        if (themeToggleBtn) {
            themeToggleBtn.addEventListener('click', () => {
                document.documentElement.classList.toggle('dark');
                if (document.documentElement.classList.contains('dark')) {
                    localStorage.setItem('theme', 'dark');
                    themeIcon.setAttribute('data-lucide', 'sun');
                } else {
                    localStorage.setItem('theme', 'light');
                    themeIcon.setAttribute('data-lucide', 'moon');
                }
                lucide.createIcons();
            });
        }
    </script>
</body>
</html>
