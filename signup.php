<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Instructor Signup - AcadEx</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <script src="https://unpkg.com/lucide@latest"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    fontFamily: { sans: ['Plus Jakarta Sans', 'sans-serif'], inter: ['Inter', 'sans-serif'] },
                    colors: {
                        primary: 'hsl(168, 60%, 22%)',
                        'primary-hover': 'hsl(168, 60%, 28%)',
                    }
                }
            }
        }
    </script>
    <style>
        body { font-family: 'Plus Jakarta Sans', sans-serif; background-color: #f9fafb; margin: 0; }
        .inter { font-family: 'Inter', sans-serif; }
    </style>
</head>
<body class="h-screen flex flex-col md:flex-row overflow-hidden">

    <!-- LEFT SIDE: Visual Experience -->
    <div class="hidden md:flex md:w-[45%] lg:w-[40%] bg-[#050505] p-12 flex-col justify-between relative overflow-hidden">
        <div class="absolute top-0 left-0 w-full h-full pointer-events-none">
            <div class="absolute top-1/4 left-1/4 w-96 h-96 bg-primary/20 rounded-full blur-[120px]"></div>
        </div>

        <a href="index.php" class="relative z-10 flex items-center gap-2 text-white font-bold text-2xl tracking-tight w-fit hover:opacity-80 transition-opacity">
            <i data-lucide="graduation-cap" class="text-primary h-7 w-7"></i>
            AcadEx
        </a>

        <div class="relative z-10 my-auto">
            <i data-lucide="shield-check" class="h-16 w-16 text-primary mb-6"></i>
            <h2 class="text-4xl lg:text-5xl font-bold text-white mb-6 leading-tight">Join AcadEx.</h2>
            <p class="text-gray-400 text-lg leading-relaxed inter max-w-md">
                Create an instructor account to start deploying foolproof, offline-first examinations.
            </p>
        </div>

        <div class="relative z-10 text-gray-500 text-sm inter">
            &copy; <script>document.write(new Date().getFullYear())</script> AcadEx Technologies.
        </div>
    </div>

    <!-- RIGHT SIDE: Form -->
    <div class="w-full md:w-[55%] lg:w-[60%] flex flex-col justify-center px-6 py-6 sm:px-12 lg:px-24 relative overflow-y-auto h-full">
        
        <a href="index.php" class="md:hidden flex items-center gap-2 text-gray-900 font-bold mb-8 w-fit">
            <i data-lucide="graduation-cap" class="text-primary h-6 w-6"></i> AcadEx
        </a>

        <div class="w-full max-w-md mx-auto">
            <div class="mb-6">
                <h1 class="text-2xl font-bold text-gray-900 mb-1">Instructor Sign up</h1>
                <p class="text-gray-500 inter text-sm">Create your account to get started.</p>
            </div>

            <div id="alert-box" class="hidden mb-6 p-4 rounded-[3px] text-sm text-center font-semibold"></div>

            <form id="signupForm" class="flex flex-col gap-4">
                <div class="space-y-3">
                    <div>
                        <label class="block text-sm font-bold text-gray-900 mb-2">Full Name</label>
                        <div class="relative">
                            <i data-lucide="user" class="absolute left-4 top-1/2 -translate-y-1/2 h-5 w-5 text-gray-400"></i>
                            <input required name="fullName" id="fullName" type="text" placeholder="Dr. John Doe" class="w-full pl-10 pr-4 py-2.5 rounded-[3px] border border-gray-200 bg-white focus:outline-none focus:ring-2 focus:ring-primary focus:border-transparent transition-all inter text-gray-900 text-sm" />
                        </div>
                    </div>
                    
                    <div>
                        <label class="block text-sm font-bold text-gray-900 mb-2">Email Address</label>
                        <div class="relative">
                            <i data-lucide="mail" class="absolute left-4 top-1/2 -translate-y-1/2 h-5 w-5 text-gray-400"></i>
                            <input required name="email" id="email" type="email" placeholder="instructor@university.edu" class="w-full pl-10 pr-4 py-2.5 rounded-[3px] border border-gray-200 bg-white focus:outline-none focus:ring-2 focus:ring-primary focus:border-transparent transition-all inter text-gray-900 text-sm" />
                        </div>
                    </div>

                    <div>
                        <label class="block text-sm font-bold text-gray-900 mb-2">Institution</label>
                        <div class="relative">
                            <i data-lucide="building-2" class="absolute left-4 top-1/2 -translate-y-1/2 h-5 w-5 text-gray-400"></i>
                            <input required name="institution" id="institution" type="text" placeholder="OAUSTECH" class="w-full pl-10 pr-4 py-2.5 rounded-[3px] border border-gray-200 bg-white focus:outline-none focus:ring-2 focus:ring-primary focus:border-transparent transition-all inter text-gray-900 text-sm" />
                        </div>
                    </div>
                    
                    <div>
                        <label class="block text-sm font-bold text-gray-900 mb-2">Password</label>
                        <div class="relative">
                            <i data-lucide="lock" class="absolute left-4 top-1/2 -translate-y-1/2 h-5 w-5 text-gray-400"></i>
                            <input required name="password" id="password" type="password" placeholder="••••••••" class="w-full pl-10 pr-10 py-2.5 rounded-[3px] border border-gray-200 bg-white focus:outline-none focus:ring-2 focus:ring-primary focus:border-transparent transition-all inter text-gray-900 text-sm" />
                            <button type="button" id="togglePassword" class="absolute right-3 top-1/2 -translate-y-1/2 text-gray-400 hover:text-gray-600 transition-colors">
                                <i data-lucide="eye" id="eyeIcon" class="h-4 w-4"></i>
                            </button>
                        </div>
                    </div>
                </div>
                
                <div class="mt-4 pt-4">
                    <button type="submit" id="submitBtn" class="w-full bg-primary hover:bg-primary-hover text-white font-bold py-3 rounded-[3px] transition-all flex items-center justify-center gap-2 shadow-lg shadow-primary/20 text-sm">
                        <span>Sign Up</span>
                        <i data-lucide="arrow-right" class="h-5 w-5"></i>
                    </button>
                </div>
            </form>

            <p class="text-center text-sm text-gray-500 inter mt-8">
                Already have an account? <a href="login.php" class="text-primary font-bold hover:underline">Sign in</a>
            </p>
        </div>
    </div>

    <script>
        lucide.createIcons();

        const togglePassword = document.getElementById('togglePassword');
        const passwordInput = document.getElementById('password');
        const signupForm = document.getElementById('signupForm');
        const alertBox = document.getElementById('alert-box');
        const submitBtn = document.getElementById('submitBtn');

        togglePassword.addEventListener('click', () => {
            const type = passwordInput.getAttribute('type') === 'password' ? 'text' : 'password';
            passwordInput.setAttribute('type', type);
        });

        signupForm.addEventListener('submit', async (e) => {
            e.preventDefault();
            
            submitBtn.disabled = true;
            submitBtn.innerHTML = '<span>Creating account...</span>';

            const formData = new FormData(signupForm);

            try {
                const response = await fetch('api/auth.php?action=signup', {
                    method: 'POST',
                    body: formData
                });
                
                const text = await response.text();
                let data;
                try {
                    data = JSON.parse(text);
                } catch(jsonErr) {
                    if (text.includes('This site requires Javascript') || text.includes('__test')) {
                        signupForm.action = 'api/auth.php?action=signup';
                        signupForm.method = 'POST';
                        signupForm.submit();
                        return;
                    }
                    throw jsonErr;
                }
                
                alertBox.classList.remove('hidden', 'bg-green-50', 'text-green-700', 'bg-red-50', 'text-red-600', 'border', 'border-red-200', 'border-green-200');
                
                if (data.success) {
                    alertBox.classList.add('bg-green-50', 'text-green-700', 'border', 'border-green-200');
                    alertBox.innerText = data.message;
                    setTimeout(() => {
                        window.location.href = data.redirect;
                    }, 1500);
                } else {
                    alertBox.classList.add('bg-red-50', 'text-red-600', 'border', 'border-red-200');
                    alertBox.innerText = data.message;
                    submitBtn.disabled = false;
                    submitBtn.innerHTML = '<span>Sign Up</span><i data-lucide="arrow-right" class="h-5 w-5"></i>';
                    lucide.createIcons();
                }
            } catch (error) {
                alertBox.classList.remove('hidden');
                alertBox.classList.add('bg-red-50', 'text-red-600', 'border', 'border-red-200');
                alertBox.innerText = 'Network error occurred. Please refresh the page and try again.';
                submitBtn.disabled = false;
                submitBtn.innerHTML = '<span>Sign Up</span><i data-lucide="arrow-right" class="h-5 w-5"></i>';
                lucide.createIcons();
            }
        });
    </script>
</body>
</html>
