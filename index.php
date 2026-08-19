<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>AcadEx - Secure Online Examination Platform</title>
    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    
    <!-- Tailwind CSS -->
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    fontFamily: {
                        sans: ['Plus Jakarta Sans', 'sans-serif'],
                        inter: ['Inter', 'sans-serif'],
                    },
                    colors: {
                        primary: 'hsl(168, 60%, 22%)',
                        'primary-hover': 'hsl(168, 60%, 28%)',
                        'primary-light': 'hsl(168, 45%, 42%)',
                        'primary-subtle': 'hsl(168, 30%, 94%)',
                        'accent-gold': 'hsl(45, 90%, 55%)',
                        'accent-red': 'hsl(4, 75%, 55%)',
                    }
                }
            }
        }
    </script>
    
    <!-- Lucide Icons -->
    <script src="https://unpkg.com/lucide@latest"></script>

    <style>
        body {
            font-family: 'Plus Jakarta Sans', sans-serif;
            background-color: #050505;
            color: #ffffff;
            margin: 0;
            padding: 0;
            overflow-x: hidden;
        }
        
        .inter { font-family: 'Inter', sans-serif; }
        
        /* Smooth scrolling */
        html { scroll-behavior: smooth; }

        /* Custom Animations */
        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(20px); }
            to { opacity: 1; transform: translateY(0); }
        }
        .animate-fade-in {
            animation: fadeIn 0.8s cubic-bezier(0.16, 1, 0.3, 1) forwards;
        }
        
        /* Feature Cards */
        .feature-card {
            transition: all 0.5s cubic-bezier(0.16, 1, 0.3, 1);
        }
        .feature-card.active {
            flex-grow: 8;
        }
        .feature-card:not(.active) {
            flex-grow: 1;
            cursor: pointer;
        }
        .feature-card:not(.active):hover .bg-overlay {
            opacity: 0.6;
        }

        /* Custom Scrollbar */
        ::-webkit-scrollbar { width: 8px; height: 8px; }
        ::-webkit-scrollbar-track { background: #050505; }
        ::-webkit-scrollbar-thumb { background: #333; border-radius: 4px; }
        ::-webkit-scrollbar-thumb:hover { background: #555; }
    </style>
</head>
<body class="antialiased">

    <!-- HERO SECTION -->
    <section class="relative min-h-screen w-full bg-black flex flex-col justify-end">
        <!-- Background Image -->
        <img src="https://images.unsplash.com/photo-1577896851231-70ef18881754?q=80&w=2070&auto=format&fit=crop" 
             alt="Students studying" 
             class="absolute inset-0 h-full w-full object-cover opacity-60" />
        
        <!-- Gradient Overlay -->
        <div class="pointer-events-none absolute inset-0 bg-gradient-to-b from-black/40 via-black/20 to-black/80"></div>

        <!-- Navbar -->
        <nav class="fixed left-1/2 top-0 z-50 -translate-x-1/2 w-[95%] max-w-[1200px] px-4 mt-4">
            <div class="flex items-center justify-between rounded-full bg-[#050505] px-6 py-4 border border-white/10 shadow-[0_4px_30px_rgba(0,0,0,0.5)]">
                <div class="text-white font-bold text-xl tracking-tight flex items-center gap-2">
                    <i data-lucide="graduation-cap" class="text-primary h-6 w-6"></i>
                    AcadEx
                </div>
                <div class="hidden md:flex items-center gap-8">
                    <a href="#features" class="text-sm font-medium text-white/80 hover:text-white transition-colors">Features</a>
                    <a href="#how-it-works" class="text-sm font-medium text-white/80 hover:text-white transition-colors">How it Works</a>
                    <a href="#security" class="text-sm font-medium text-white/80 hover:text-white transition-colors">Security</a>
                </div>
                <div class="flex items-center">
                    <a href="signup.php" class="bg-primary hover:bg-primary-hover text-white text-sm font-semibold py-2 px-6 rounded-full transition-colors">
                        Get Started
                    </a>
                </div>
            </div>
        </nav>

        <!-- Hero Content -->
        <div class="relative z-10 w-full px-6 pb-12 pt-32 md:px-12 md:pb-16 max-w-7xl mx-auto">
            <div class="grid grid-cols-12 items-end gap-8">
                <div class="col-span-12 md:col-span-8 animate-fade-in" style="animation-delay: 0.1s;">
                    <h1 class="font-bold leading-[0.9] tracking-tighter text-[15vw] sm:text-[12vw] md:text-[10vw] text-white">
                        AcadEx<span class="text-primary align-top text-[0.4em]">*</span>
                    </h1>
                </div>
                <div class="col-span-12 flex flex-col gap-6 md:col-span-4 pb-2 animate-fade-in" style="animation-delay: 0.3s;">
                    <p class="text-white/80 text-sm md:text-base leading-relaxed">
                        The state-of-the-art PWA examination platform designed for absolute reliability. Experience seamless offline testing, robust anti-cheat controls, and real-time monitoring.
                    </p>
                    <a href="signup.php" class="group inline-flex items-center gap-3 self-start rounded-full bg-primary py-1.5 pl-6 pr-1.5 text-sm md:text-base font-semibold text-white transition-all hover:bg-primary-hover">
                        Get Started
                        <span class="flex h-10 w-10 items-center justify-center rounded-full bg-white/20 transition-transform group-hover:scale-110">
                            <i data-lucide="arrow-right" class="h-4 w-4 text-white"></i>
                        </span>
                    </a>
                </div>
            </div>
        </div>
    </section>

    <!-- EXPANDING CARDS SECTION -->
    <section id="features" class="bg-white pt-32 pb-24 px-4 sm:px-8 text-black">
        <div class="max-w-[1200px] mx-auto text-center mb-16">
            <h2 class="text-4xl md:text-5xl font-bold tracking-tight text-gray-900 mb-4">
                Built for <span class="text-primary">Absolute Reliability.</span>
            </h2>
            <p class="text-gray-500 text-lg max-w-2xl mx-auto inter">
                Explore our core features.
            </p>
        </div>

        <div class="max-w-[1200px] mx-auto w-full">
            <div class="flex flex-col md:flex-row h-[70vh] md:h-[500px] w-full gap-4 transition-all duration-500" id="feature-container">
                <!-- Feature 1 -->
                <div class="feature-card active relative rounded-[3px] overflow-hidden min-h-[80px] h-[10vh] md:h-full flex-grow flex-[8]" onclick="activateCard(this)">
                    <img src="https://images.unsplash.com/photo-1516321497487-e288fb19713f?q=80&w=2070&auto=format&fit=crop" class="absolute inset-0 w-full h-full object-cover" />
                    <div class="bg-overlay absolute inset-0 bg-gradient-to-t from-black/90 via-black/40 to-transparent transition-opacity duration-700 opacity-80"></div>
                    <div class="absolute inset-0 p-6 flex flex-col justify-end items-start h-full">
                        <div class="active-content text-white">
                            <div class="bg-primary/20 text-white backdrop-blur-md px-3 py-1 rounded-full text-sm font-semibold w-fit mb-4 flex items-center gap-2 border border-primary/30">
                                <i data-lucide="wifi-off" class="h-4 w-4"></i> Never lose a submission
                            </div>
                            <h3 class="text-3xl md:text-4xl font-bold mb-3">Offline-First Resilience</h3>
                            <p class="text-white/80 text-sm md:text-base max-w-md leading-relaxed inter">
                                Continue exams even if the network fails. Answers are saved locally and sync automatically.
                            </p>
                        </div>
                        <div class="inactive-content hidden items-center gap-4 text-white">
                            <div class="bg-white/20 backdrop-blur-md p-3 rounded-full"><i data-lucide="wifi-off" class="h-6 w-6"></i></div>
                            <h3 class="font-bold whitespace-nowrap md:rotate-[-90deg] md:-translate-x-12 md:-translate-y-24 md:origin-left text-lg">Offline-First</h3>
                        </div>
                    </div>
                </div>

                <!-- Feature 2 -->
                <div class="feature-card relative rounded-[3px] overflow-hidden min-h-[80px] h-[10vh] md:h-full flex-[1]" onclick="activateCard(this)">
                    <img src="https://images.unsplash.com/photo-1503676260728-1c00da094a0b?q=80&w=2022&auto=format&fit=crop" class="absolute inset-0 w-full h-full object-cover" />
                    <div class="bg-overlay absolute inset-0 bg-gradient-to-t from-black/90 via-black/40 to-transparent transition-opacity duration-700 opacity-40"></div>
                    <div class="absolute inset-0 p-6 flex flex-col justify-end items-start h-full">
                        <div class="active-content hidden text-white">
                            <div class="bg-primary/20 text-white backdrop-blur-md px-3 py-1 rounded-full text-sm font-semibold w-fit mb-4 flex items-center gap-2 border border-primary/30">
                                <i data-lucide="activity" class="h-4 w-4"></i> Lecturer Dashboard
                            </div>
                            <h3 class="text-3xl md:text-4xl font-bold mb-3">Real-Time Monitoring</h3>
                            <p class="text-white/80 text-sm md:text-base max-w-md leading-relaxed inter">
                                Lecturers have a live view of the exam hall, tracking submissions and active students.
                            </p>
                        </div>
                        <div class="inactive-content flex items-center gap-4 text-white">
                            <div class="bg-white/20 backdrop-blur-md p-3 rounded-full"><i data-lucide="activity" class="h-6 w-6"></i></div>
                            <h3 class="font-bold whitespace-nowrap md:rotate-[-90deg] md:-translate-x-12 md:-translate-y-24 md:origin-left text-lg">Monitoring</h3>
                        </div>
                    </div>
                </div>
                
                <!-- Feature 3 -->
                <div class="feature-card relative rounded-[3px] overflow-hidden min-h-[80px] h-[10vh] md:h-full flex-[1]" onclick="activateCard(this)">
                    <img src="https://images.unsplash.com/photo-1523050854058-8df90110c9f1?q=80&w=2070&auto=format&fit=crop" class="absolute inset-0 w-full h-full object-cover" />
                    <div class="bg-overlay absolute inset-0 bg-gradient-to-t from-black/90 via-black/40 to-transparent transition-opacity duration-700 opacity-40"></div>
                    <div class="absolute inset-0 p-6 flex flex-col justify-end items-start h-full">
                        <div class="active-content hidden text-white">
                            <div class="bg-primary/20 text-white backdrop-blur-md px-3 py-1 rounded-full text-sm font-semibold w-fit mb-4 flex items-center gap-2 border border-primary/30">
                                <i data-lucide="shield-alert" class="h-4 w-4"></i> Total Security
                            </div>
                            <h3 class="text-3xl md:text-4xl font-bold mb-3">Anti-Cheat Lockdown</h3>
                            <p class="text-white/80 text-sm md:text-base max-w-md leading-relaxed inter">
                                Strict fullscreen enforcement, copy-paste restrictions, and continuous visibility monitoring.
                            </p>
                        </div>
                        <div class="inactive-content flex items-center gap-4 text-white">
                            <div class="bg-white/20 backdrop-blur-md p-3 rounded-full"><i data-lucide="shield-alert" class="h-6 w-6"></i></div>
                            <h3 class="font-bold whitespace-nowrap md:rotate-[-90deg] md:-translate-x-12 md:-translate-y-24 md:origin-left text-lg">Anti-Cheat</h3>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- HOW IT WORKS SECTION -->
    <section id="how-it-works" class="bg-[#050505] py-24 px-6 sm:px-12 text-white relative overflow-hidden">
        <div class="max-w-[900px] mx-auto relative z-10">
            <div class="text-center mb-16">
                <div class="inline-flex items-center gap-2 px-4 py-2 rounded-full bg-white/5 border border-white/10 text-sm font-medium mb-6">
                    <span class="w-2 h-2 rounded-full bg-primary animate-pulse"></span>
                    Simple Workflow
                </div>
                <h2 class="text-4xl md:text-5xl font-bold tracking-tight mb-4">
                    How AcadEx <span class="text-white/50">Works.</span>
                </h2>
                <p class="text-white/60 text-lg max-w-xl mx-auto">
                    A seamless end-to-end process that guarantees security while remaining incredibly easy to use.
                </p>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div class="rounded-[3px] border border-white/10 p-8 flex flex-col bg-white/[0.03] hover:border-white/30 transition-colors">
                    <div class="h-12 w-12 rounded-2xl bg-black/50 border border-white/10 flex items-center justify-center mb-4">
                        <i data-lucide="user-plus" class="text-primary h-6 w-6"></i>
                    </div>
                    <h3 class="text-xl font-semibold mb-2">1. Lecturer Prepares</h3>
                    <p class="text-sm text-white/60 leading-relaxed inter">The lecturer logs in, sets the questions, defines the examination venue geofence, and generates a unique exam link.</p>
                </div>
                <div class="rounded-[3px] border border-white/10 p-8 flex flex-col bg-primary/10 hover:border-white/30 transition-colors">
                    <div class="h-12 w-12 rounded-2xl bg-black/50 border border-white/10 flex items-center justify-center mb-4">
                        <i data-lucide="shield-check" class="text-accent-gold h-6 w-6"></i>
                    </div>
                    <h3 class="text-xl font-semibold mb-2">2. Student Joins</h3>
                    <p class="text-sm text-white/60 leading-relaxed inter">Students click the link, their location is verified against the venue radius, and they enter the secure waiting room.</p>
                </div>
                <div class="rounded-[3px] border border-white/10 p-8 flex flex-col bg-accent-gold/10 hover:border-white/30 transition-colors">
                    <div class="h-12 w-12 rounded-2xl bg-black/50 border border-white/10 flex items-center justify-center mb-4">
                        <i data-lucide="file-check" class="text-blue-400 h-6 w-6"></i>
                    </div>
                    <h3 class="text-xl font-semibold mb-2">3. Absolute Start</h3>
                    <p class="text-sm text-white/60 leading-relaxed inter">The lecturer clicks 'Start'. All approved students receive the exam simultaneously, locked in fullscreen.</p>
                </div>
                <div class="rounded-[3px] border border-white/10 p-8 flex flex-col bg-white/[0.03] hover:border-white/30 transition-colors">
                    <div class="h-12 w-12 rounded-2xl bg-black/50 border border-white/10 flex items-center justify-center mb-4">
                        <i data-lucide="check-circle" class="text-green-400 h-6 w-6"></i>
                    </div>
                    <h3 class="text-xl font-semibold mb-2">4. Auto-Grade</h3>
                    <p class="text-sm text-white/60 leading-relaxed inter">Once time expires or the student finishes, answers are synced to the cloud. Objective questions are auto-graded instantly.</p>
                </div>
            </div>
        </div>
    </section>

    <!-- SECURITY HIGHLIGHT SECTION -->
    <section id="security" class="bg-white py-24 px-6 sm:px-12 text-gray-900 overflow-hidden">
        <div class="max-w-[1200px] mx-auto grid grid-cols-1 md:grid-cols-2 gap-12 lg:gap-20 items-center">
            <div class="w-full relative order-2 md:order-1">
                <div class="relative rounded-[3px] overflow-hidden shadow-2xl border border-gray-200 aspect-[4/3] group">
                    <img src="https://images.unsplash.com/photo-1516321497487-e288fb19713f?q=80&w=2070&auto=format&fit=crop" class="w-full h-full object-cover transition-transform duration-700 group-hover:scale-105" />
                    <div class="absolute inset-0 bg-gradient-to-t from-gray-900/90 via-gray-900/20 to-transparent"></div>
                    <div class="absolute bottom-6 left-6 right-6 bg-white/10 backdrop-blur-xl rounded-[3px] p-5 border border-white/20 shadow-2xl overflow-hidden">
                        <div class="absolute top-0 left-0 w-full h-1 bg-gradient-to-r from-primary to-blue-500"></div>
                        <div class="flex items-center gap-4">
                            <div class="relative flex h-4 w-4">
                                <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-green-400 opacity-75"></span>
                                <span class="relative inline-flex rounded-full h-4 w-4 bg-green-500 border-2 border-white"></span>
                            </div>
                            <div>
                                <h5 class="font-bold text-white text-base">Engine Active</h5>
                                <p class="text-sm text-gray-300 inter">Monitoring 1,204 sessions</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="w-full flex flex-col justify-center order-1 md:order-2">
                <div class="inline-flex items-center gap-2 px-4 py-2 rounded-full bg-red-50 border border-red-100 text-sm font-bold text-red-600 mb-6 w-fit">
                    <i data-lucide="shield" class="h-4 w-4"></i> Military-Grade Security
                </div>
                <h2 class="text-4xl lg:text-5xl font-bold tracking-tight mb-6 leading-tight">
                    Uncompromising <br/><span class="text-primary">Exam Integrity.</span>
                </h2>
                <p class="text-gray-500 text-lg mb-10 inter leading-relaxed">
                    AcadEx employs a multi-layered Anti-Cheat Engine that monitors, detects, and prevents malpractice in real-time. We give institutions total confidence in every result.
                </p>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-6">
                    <div class="flex flex-col items-start gap-3">
                        <div class="h-10 w-10 rounded-xl bg-gray-50 border border-gray-100 flex items-center justify-center text-primary"><i data-lucide="focus"></i></div>
                        <h4 class="font-bold">Fullscreen Lockdown</h4>
                        <p class="text-gray-500 text-sm inter">Students are locked into the exam environment. Switching tabs triggers a warning.</p>
                    </div>
                    <div class="flex flex-col items-start gap-3">
                        <div class="h-10 w-10 rounded-xl bg-gray-50 border border-gray-100 flex items-center justify-center text-accent-gold"><i data-lucide="scan-face"></i></div>
                        <h4 class="font-bold">Biometric Identity</h4>
                        <p class="text-gray-500 text-sm inter">Continuous webcam verification and pre-exam photo matching.</p>
                    </div>
                    <div class="flex flex-col items-start gap-3">
                        <div class="h-10 w-10 rounded-xl bg-gray-50 border border-gray-100 flex items-center justify-center text-red-500"><i data-lucide="lock"></i></div>
                        <h4 class="font-bold">Copy-Paste Block</h4>
                        <p class="text-gray-500 text-sm inter">Clipboard cleared. Keyboard shortcuts for copying are strictly disabled.</p>
                    </div>
                    <div class="flex flex-col items-start gap-3">
                        <div class="h-10 w-10 rounded-xl bg-gray-50 border border-gray-100 flex items-center justify-center text-blue-500"><i data-lucide="fingerprint"></i></div>
                        <h4 class="font-bold">Device Fingerprint</h4>
                        <p class="text-gray-500 text-sm inter">Detects unauthorized devices, virtual machines, or multiple login attempts.</p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- FINAL CTA -->
    <section class="bg-white py-24 px-6 sm:px-12">
        <div class="max-w-[1200px] mx-auto">
            <div class="bg-primary rounded-[3px] overflow-hidden relative px-6 py-20 text-center flex flex-col items-center">
                <div class="absolute top-0 right-0 w-1/2 h-full bg-gradient-to-l from-white/10 to-transparent pointer-events-none"></div>
                <h2 class="text-4xl md:text-5xl font-bold text-white mb-6 max-w-3xl relative z-10">
                    Ready to secure your institution's exams?
                </h2>
                <p class="text-white/80 text-lg md:text-xl max-w-2xl inter mb-10 relative z-10">
                    Join top universities in deploying AcadEx for offline-first, foolproof examinations. Get started with a demo today.
                </p>
                <div class="flex flex-col sm:flex-row gap-4 justify-center relative z-10">
                    <a href="signup.php" class="bg-white text-primary font-bold px-8 py-4 rounded-full flex items-center gap-2 hover:bg-gray-50 transition-colors shadow-xl">
                        Request a Demo
                        <i data-lucide="arrow-right" class="h-5 w-5"></i>
                    </a>
                    <a href="#" class="bg-black/20 text-white border border-white/20 font-bold px-8 py-4 rounded-full hover:bg-black/30 transition-colors">
                        View Pricing
                    </a>
                </div>
            </div>
        </div>
    </section>

    <!-- FOOTER -->
    <footer class="bg-[#050505] pt-20 pb-10 px-6 sm:px-12 border-t border-white/10">
        <div class="max-w-[1200px] mx-auto">
            <div class="grid grid-cols-1 md:grid-cols-4 gap-12 mb-16">
                <div>
                    <div class="text-white font-bold text-xl flex items-center gap-2 mb-4">
                        <i data-lucide="graduation-cap" class="text-primary h-6 w-6"></i>
                        AcadEx
                    </div>
                    <p class="text-gray-400 inter text-sm leading-relaxed">
                        The premier PWA examination platform built for absolute reliability and uncompromising integrity.
                    </p>
                </div>
                <div>
                    <h4 class="text-white font-bold mb-6">Platform</h4>
                    <ul class="space-y-4 text-sm text-gray-400 inter">
                        <li><a href="#" class="hover:text-primary transition-colors">Offline Mode</a></li>
                        <li><a href="#" class="hover:text-primary transition-colors">Anti-Cheat Engine</a></li>
                        <li><a href="#" class="hover:text-primary transition-colors">Lecturer Dashboard</a></li>
                    </ul>
                </div>
                <div>
                    <h4 class="text-white font-bold mb-6">Company</h4>
                    <ul class="space-y-4 text-sm text-gray-400 inter">
                        <li><a href="#" class="hover:text-primary transition-colors">About Us</a></li>
                        <li><a href="#" class="hover:text-primary transition-colors">Contact</a></li>
                    </ul>
                </div>
                <div>
                    <h4 class="text-white font-bold mb-6">Legal</h4>
                    <ul class="space-y-4 text-sm text-gray-400 inter">
                        <li><a href="#" class="hover:text-primary transition-colors">Privacy Policy</a></li>
                        <li><a href="#" class="hover:text-primary transition-colors">Terms of Service</a></li>
                    </ul>
                </div>
            </div>
            <div class="pt-8 border-t border-white/10 flex items-center justify-between">
                <p class="text-gray-500 text-sm inter">
                    &copy; <script>document.write(new Date().getFullYear())</script> AcadEx Technologies. All rights reserved.
                </p>
                <p class="text-gray-500 text-sm inter">
                    developed by <a href="https://jaytech.io" target="_blank" rel="noopener noreferrer" class="text-white hover:text-primary transition-colors font-medium">Jaytech</a>
                </p>
            </div>
        </div>
    </footer>

    <script>
        // Initialize Lucide icons
        lucide.createIcons();

        // Expanding Cards Logic
        function activateCard(clickedCard) {
            const cards = document.querySelectorAll('.feature-card');
            cards.forEach(card => {
                if (card === clickedCard) {
                    card.classList.add('active');
                    card.classList.replace('flex-[1]', 'flex-[8]');
                    card.querySelector('.active-content').classList.remove('hidden');
                    card.querySelector('.inactive-content').classList.add('hidden');
                    card.querySelector('.inactive-content').classList.remove('flex');
                    card.querySelector('.bg-overlay').classList.replace('opacity-40', 'opacity-80');
                } else {
                    card.classList.remove('active');
                    card.classList.replace('flex-[8]', 'flex-[1]');
                    card.querySelector('.active-content').classList.add('hidden');
                    card.querySelector('.inactive-content').classList.remove('hidden');
                    card.querySelector('.inactive-content').classList.add('flex');
                    card.querySelector('.bg-overlay').classList.replace('opacity-80', 'opacity-40');
                }
            });
        }
    </script>
</body>
</html>