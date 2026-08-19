<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reset Password - AcadEx</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <script src="https://unpkg.com/lucide@latest"></script>
    <script>
        tailwind.config = { theme: { extend: { fontFamily: { sans: ['Plus Jakarta Sans', 'sans-serif'], inter: ['Inter', 'sans-serif'] }, colors: { primary: 'hsl(168, 60%, 22%)', 'primary-hover': 'hsl(168, 60%, 28%)', } } } }
    </script>
</head>
<body class="h-screen bg-[#050505] flex items-center justify-center p-4">
    <div class="bg-white rounded-[3px] shadow-2xl p-8 w-full max-w-md">
        <div class="text-center mb-6">
            <i data-lucide="unlock" class="h-12 w-12 text-primary mx-auto mb-4"></i>
            <h1 class="text-2xl font-bold text-gray-900">Set New Password</h1>
            <p class="text-gray-500 inter text-sm mt-2">Enter your reset token and your new password.</p>
        </div>
        <div id="alert-box" class="hidden mb-4 p-3 rounded-[3px] text-sm text-center font-semibold"></div>
        <form id="resetForm" class="flex flex-col gap-4">
            <div>
                <label class="block text-sm font-bold text-gray-900 mb-2">Reset Token</label>
                <div class="relative">
                    <i data-lucide="hash" class="absolute left-4 top-1/2 -translate-y-1/2 h-5 w-5 text-gray-400"></i>
                    <input required id="token" type="text" placeholder="Paste your token here" class="w-full pl-10 pr-4 py-2.5 rounded-[3px] border border-gray-200 focus:outline-none focus:ring-2 focus:ring-primary focus:border-transparent inter text-sm" />
                </div>
            </div>
            <div>
                <label class="block text-sm font-bold text-gray-900 mb-2">New Password</label>
                <div class="relative">
                    <i data-lucide="lock" class="absolute left-4 top-1/2 -translate-y-1/2 h-5 w-5 text-gray-400"></i>
                    <input required id="password" type="password" placeholder="••••••••" class="w-full pl-10 pr-4 py-2.5 rounded-[3px] border border-gray-200 focus:outline-none focus:ring-2 focus:ring-primary focus:border-transparent inter text-sm" />
                </div>
            </div>
            <button type="submit" id="submitBtn" class="w-full bg-primary hover:bg-primary-hover text-white font-bold py-3 rounded-[3px] transition-all">Reset Password</button>
        </form>
    </div>
    <script>
        lucide.createIcons();
        const email = new URLSearchParams(window.location.search).get('email');
        document.getElementById('resetForm').addEventListener('submit', async (e) => {
            e.preventDefault();
            const btn = document.getElementById('submitBtn');
            const alertBox = document.getElementById('alert-box');
            btn.disabled = true;
            btn.innerText = 'Resetting...';
            try {
                const res = await fetch('api/auth.php?action=reset_password', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ 
                        email: email, 
                        token: document.getElementById('token').value,
                        password: document.getElementById('password').value
                    })
                });
                const data = await res.json();
                alertBox.classList.remove('hidden', 'bg-green-50', 'text-green-700', 'bg-red-50', 'text-red-600');
                if (data.success) {
                    alertBox.classList.add('bg-green-50', 'text-green-700');
                    alertBox.innerText = data.message;
                    setTimeout(() => window.location.href = data.redirect, 2000);
                } else {
                    alertBox.classList.add('bg-red-50', 'text-red-600');
                    alertBox.innerText = data.message;
                    btn.disabled = false;
                    btn.innerText = 'Reset Password';
                }
            } catch (error) {
                alertBox.classList.remove('hidden');
                alertBox.classList.add('bg-red-50', 'text-red-600');
                alertBox.innerText = 'Network error.';
                btn.disabled = false;
                btn.innerText = 'Reset Password';
            }
        });
    </script>
</body>
</html>
