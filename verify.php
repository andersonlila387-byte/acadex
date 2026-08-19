<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Verify Account - AcadEx</title>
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
            <i data-lucide="mail-check" class="h-12 w-12 text-primary mx-auto mb-4"></i>
            <h1 class="text-2xl font-bold text-gray-900">Check your email</h1>
            <p class="text-gray-500 inter text-sm mt-2">We sent a 6-digit verification code to your email.</p>
        </div>
        <div id="alert-box" class="hidden mb-4 p-3 rounded-[3px] text-sm text-center font-semibold"></div>
        <form id="verifyForm" class="flex flex-col gap-4">
            <div>
                <label class="block text-sm font-bold text-gray-900 mb-2">Verification Code</label>
                <input required id="code" type="text" placeholder="123456" class="w-full px-4 py-2.5 rounded-[3px] border border-gray-200 focus:outline-none focus:ring-2 focus:ring-primary focus:border-transparent text-center text-lg tracking-widest font-bold" />
            </div>
            <button type="submit" id="submitBtn" class="w-full bg-primary hover:bg-primary-hover text-white font-bold py-3 rounded-[3px] transition-all">Verify Account</button>
        </form>
    </div>
    <script>
        lucide.createIcons();
        const email = new URLSearchParams(window.location.search).get('email');
        document.getElementById('verifyForm').addEventListener('submit', async (e) => {
            e.preventDefault();
            const btn = document.getElementById('submitBtn');
            const alertBox = document.getElementById('alert-box');
            btn.disabled = true;
            btn.innerText = 'Verifying...';
            try {
                const res = await fetch('api/auth.php?action=verify', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ email, code: document.getElementById('code').value })
                });
                const data = await res.json();
                alertBox.classList.remove('hidden', 'bg-green-50', 'text-green-700', 'bg-red-50', 'text-red-600');
                if (data.success) {
                    alertBox.classList.add('bg-green-50', 'text-green-700');
                    alertBox.innerText = data.message;
                    setTimeout(() => window.location.href = data.redirect, 1000);
                } else {
                    alertBox.classList.add('bg-red-50', 'text-red-600');
                    alertBox.innerText = data.message;
                    btn.disabled = false;
                    btn.innerText = 'Verify Account';
                }
            } catch (error) {
                alertBox.classList.remove('hidden');
                alertBox.classList.add('bg-red-50', 'text-red-600');
                alertBox.innerText = 'Network error.';
                btn.disabled = false;
                btn.innerText = 'Verify Account';
            }
        });
    </script>
</body>
</html>
