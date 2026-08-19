<?php
$pageTitle = 'Dashboard';
// In a real app we would load the session here, but header.php handles it.
// We'll also fetch mock stats directly here or via an API call, but rendering straight in PHP is fine since we are mocking it to look exactly like the React one.

// Start buffering or just include header
require_once 'includes/header.php';
?>

<!-- Page Header Area -->
<div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4 mb-6">
    <div>
        <h2 class="text-xl font-bold text-gray-900 dark:text-white transition-colors duration-200">Dashboard Overview</h2>
        <p class="text-sm text-gray-500 dark:text-gray-400 inter mt-1 transition-colors duration-200">Monitor your courses and student performance.</p>
    </div>
    <a href="courses.php" class="bg-primary hover:bg-primary-hover text-white px-5 py-2.5 rounded-[3px] font-bold flex items-center gap-2 transition-all shadow-sm">
        <i data-lucide="plus-circle" class="h-5 w-5"></i> Create Course
    </a>
</div>

<!-- 4 Quick Stats Grid -->
<div class="grid grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-6 mb-8 animate-fade-in-up">
    <!-- Stat 1 -->
    <div class="bg-white dark:bg-slate-900 p-3 sm:p-6 rounded-[3px] border border-gray-200 dark:border-slate-700 shadow-sm flex flex-col sm:flex-row items-center sm:items-center gap-2 sm:gap-4 text-center sm:text-left min-w-0 transition-colors duration-200">
        <div class="p-2 sm:p-3 bg-blue-50 text-blue-600 rounded-full flex-shrink-0">
            <i data-lucide="book-open" class="h-5 w-5 sm:h-6 sm:w-6"></i>
        </div>
        <div class="min-w-0 w-full">
            <p class="text-[11px] sm:text-sm inter text-gray-500 dark:text-gray-400 truncate transition-colors duration-200">Active Exams</p>
            <p id="stat-active-exams" class="text-lg sm:text-2xl font-bold text-gray-900 dark:text-white truncate transition-colors duration-200">-</p>
        </div>
    </div>

    <!-- Stat 2 -->
    <div class="bg-white dark:bg-slate-900 p-3 sm:p-6 rounded-[3px] border border-gray-200 dark:border-slate-700 shadow-sm flex flex-col sm:flex-row items-center sm:items-center gap-2 sm:gap-4 text-center sm:text-left min-w-0 transition-colors duration-200">
        <div class="p-2 sm:p-3 bg-indigo-50 text-indigo-600 rounded-full flex-shrink-0">
            <i data-lucide="file-text" class="h-5 w-5 sm:h-6 sm:w-6"></i>
        </div>
        <div class="min-w-0 w-full">
            <p class="text-[11px] sm:text-sm inter text-gray-500 dark:text-gray-400 truncate transition-colors duration-200">Total Exams</p>
            <p id="stat-total-exams" class="text-lg sm:text-2xl font-bold text-gray-900 dark:text-white truncate transition-colors duration-200">-</p>
        </div>
    </div>
    
    <!-- Stat 3 -->
    <div class="bg-white dark:bg-slate-900 p-3 sm:p-6 rounded-[3px] border border-gray-200 dark:border-slate-700 shadow-sm flex flex-col sm:flex-row items-center sm:items-center gap-2 sm:gap-4 text-center sm:text-left min-w-0 transition-colors duration-200">
        <div class="p-2 sm:p-3 bg-green-50 text-green-600 rounded-full flex-shrink-0">
            <i data-lucide="users" class="h-5 w-5 sm:h-6 sm:w-6"></i>
        </div>
        <div class="min-w-0 w-full">
            <p class="text-[11px] sm:text-sm inter text-gray-500 dark:text-gray-400 truncate transition-colors duration-200">Total Students</p>
            <p id="stat-total-students" class="text-lg sm:text-2xl font-bold text-gray-900 dark:text-white truncate transition-colors duration-200">-</p>
        </div>
    </div>

    <!-- Stat 4 -->
    <div class="bg-white dark:bg-slate-900 p-3 sm:p-6 rounded-[3px] border border-gray-200 dark:border-slate-700 shadow-sm flex flex-col sm:flex-row items-center sm:items-center gap-2 sm:gap-4 text-center sm:text-left min-w-0 transition-colors duration-200">
        <div class="p-2 sm:p-3 bg-orange-50 text-orange-600 rounded-full flex-shrink-0">
            <i data-lucide="trending-up" class="h-5 w-5 sm:h-6 sm:w-6"></i>
        </div>
        <div class="min-w-0 w-full">
            <p class="text-[11px] sm:text-sm inter text-gray-500 dark:text-gray-400 truncate transition-colors duration-200">Avg. Score</p>
            <p id="stat-avg-score" class="text-lg sm:text-2xl font-bold text-gray-900 dark:text-white truncate transition-colors duration-200">-%</p>
        </div>
    </div>
</div>

<!-- Analytics Grid -->
<div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-8 animate-fade-in-up" style="animation-delay: 0.2s">
    
    <!-- Enrollment Donut Chart (Simulated with Chart.js) -->
    <div class="bg-white dark:bg-slate-900 rounded-[3px] p-6 border border-gray-200 dark:border-slate-700 shadow-sm transition-colors duration-200">
        <h2 class="text-lg font-bold text-gray-900 dark:text-white mb-6 transition-colors duration-200">Total Enrollment Breakdown</h2>
        <div class="flex flex-col md:flex-row items-center justify-center gap-8">
            <div class="w-48 h-48 relative">
                <canvas id="enrollmentChart"></canvas>
                <div class="absolute inset-0 flex flex-col items-center justify-center text-center pointer-events-none">
                    <span id="chart-total-students" class="text-3xl font-bold leading-none text-gray-900 dark:text-white transition-colors duration-200">-</span>
                    <span class="text-xs text-gray-400 dark:text-gray-500 inter mt-1 transition-colors duration-200">Students</span>
                </div>
            </div>
            <div id="donut-legend" class="space-y-4">
                <!-- Legend injected via JS -->
            </div>
        </div>
    </div>

    <!-- Assessment Type Analysis Bar Chart (Simulated with Chart.js) -->
    <div class="bg-white dark:bg-slate-900 rounded-[3px] p-6 border border-gray-200 dark:border-slate-700 shadow-sm transition-colors duration-200">
        <div class="flex justify-between items-center mb-6">
            <h2 class="text-lg font-bold text-gray-900 dark:text-white transition-colors duration-200">Assessment Type Averages</h2>
        </div>
        <div class="h-48 w-full relative">
            <canvas id="assessmentChart"></canvas>
        </div>
    </div>
</div>

<!-- Recent Exams Overview Table -->
<div class="bg-white dark:bg-slate-900 rounded-[3px] border border-gray-200 dark:border-slate-700 shadow-sm overflow-hidden transition-colors duration-200 animate-fade-in-up" style="animation-delay: 0.4s">
    <div class="p-4 md:p-6 border-b border-gray-200 dark:border-slate-700 flex flex-col sm:flex-row sm:justify-between sm:items-center gap-4 transition-colors duration-200">
        <h2 class="text-lg font-bold text-gray-900 dark:text-white transition-colors duration-200">Recent Exams Overview</h2>
        <div class="flex items-center justify-between sm:justify-end gap-4">
            <button class="text-gray-500 dark:text-gray-400 font-bold text-sm hover:text-gray-900 dark:text-white transition-colors">View All</button>
            <a href="exams.php" class="bg-primary/10 hover:bg-primary/20 text-primary px-3 py-1.5 rounded-[3px] font-bold text-sm flex items-center gap-1.5 transition-colors">
                <i data-lucide="plus-circle" class="h-4 w-4"></i> Create Exam
            </a>
        </div>
    </div>
    <div class="overflow-x-auto">
        <table class="w-full text-left text-sm inter whitespace-nowrap">
            <thead class="bg-gray-50 dark:bg-slate-800 text-gray-500 dark:text-gray-400 font-medium border-b border-gray-200 dark:border-slate-700 transition-colors duration-200">
                <tr>
                    <th class="px-4 py-3 md:px-6 md:py-4">Assessment Name</th>
                    <th class="px-4 py-3 md:px-6 md:py-4">Module</th>
                    <th class="px-4 py-3 md:px-6 md:py-4">Level</th>
                    <th class="px-4 py-3 md:px-6 md:py-4">Date</th>
                    <th class="px-4 py-3 md:px-6 md:py-4 text-center">Submissions</th>
                    <th class="px-4 py-3 md:px-6 md:py-4 text-center">Avg. Score</th>
                </tr>
            </thead>
            <tbody id="recent-exams-tbody" class="divide-y divide-gray-100 dark:divide-slate-700/50">
                <!-- Data injected via JS -->
            </tbody>
        </table>
    </div>
</div>

<style>
    @keyframes fadeInUp {
        from { opacity: 0; transform: translateY(10px); }
        to { opacity: 1; transform: translateY(0); }
    }
    .animate-fade-in-up {
        animation: fadeInUp 0.5s ease-out forwards;
        opacity: 0;
    }
</style>

<script>
    document.addEventListener('DOMContentLoaded', function() {
        const isDark = document.documentElement.classList.contains('dark');
        const textColor = isDark ? '#9ca3af' : '#6b7280';
        const gridColor = isDark ? '#334155' : '#f3f4f6';
        
        // Initialize Empty Charts
        let donutChart, barChart;
        let lastDataHash = '';

        function initCharts() {
            const ctxDonut = document.getElementById('enrollmentChart').getContext('2d');
            donutChart = new Chart(ctxDonut, {
                type: 'doughnut',
                data: { labels: [], datasets: [{ data: [], backgroundColor: [], borderWidth: 0, cutout: '75%' }] },
                options: {
                    responsive: true, maintainAspectRatio: false,
                    animation: { duration: 0 }, // Disable animation on updates to save resources
                    plugins: {
                        legend: { display: false },
                        tooltip: {
                            backgroundColor: isDark ? '#1e293b' : '#ffffff', titleColor: isDark ? '#f8fafc' : '#111827', bodyColor: isDark ? '#f8fafc' : '#111827', borderColor: isDark ? '#334155' : '#e5e7eb', borderWidth: 1, padding: 10, cornerRadius: 8
                        }
                    }
                }
            });

            const ctxBar = document.getElementById('assessmentChart').getContext('2d');
            barChart = new Chart(ctxBar, {
                type: 'bar',
                data: { labels: [], datasets: [{ label: 'Average Score', data: [], backgroundColor: [], borderRadius: { topLeft: 4, topRight: 4 }, borderWidth: 0, barPercentage: 0.5, categoryPercentage: 0.8 }] },
                options: {
                    responsive: true, maintainAspectRatio: false,
                    animation: { duration: 0 }, // Disable animation on updates
                    plugins: { legend: { display: false }, tooltip: { backgroundColor: isDark ? '#1e293b' : '#ffffff', titleColor: isDark ? '#f8fafc' : '#111827', bodyColor: isDark ? '#f8fafc' : '#111827', borderColor: isDark ? '#334155' : '#e5e7eb', borderWidth: 1, padding: 10, cornerRadius: 8 } },
                    scales: {
                        x: { grid: { display: false, drawBorder: false }, ticks: { color: textColor, font: { size: 11, family: 'Inter' } } },
                        y: { grid: { color: gridColor, borderDash: [3, 3], drawBorder: false }, ticks: { color: textColor, font: { size: 11, family: 'Inter' } }, beginAtZero: true, max: 100 }
                    }
                }
            });
        }

        async function fetchDashboardData() {
            try {
                const response = await fetch('../api/dashboard_stats.php');
                if (!response.ok) return;
                
                const text = await response.text();
                let data;
                try {
                    data = JSON.parse(text);
                } catch(jsonErr) {
                    return; // Ignore non-JSON security challenge responses cleanly
                }

                if (!data || !data.stats) return;

                const currentHash = JSON.stringify(data);
                
                // Only update DOM if data has changed to save CPU/RAM
                if (currentHash === lastDataHash) return;
                lastDataHash = currentHash;

                // Update Stats
                document.getElementById('stat-active-exams').innerText = data.stats.activeExams;
                document.getElementById('stat-total-exams').innerText = data.stats.totalExams;
                document.getElementById('stat-total-students').innerText = data.stats.totalStudents.toLocaleString();
                document.getElementById('stat-avg-score').innerText = data.stats.averageScore + '%';
                document.getElementById('chart-total-students').innerText = data.stats.totalStudents.toLocaleString();

                // Update Donut Chart
                donutChart.data.labels = data.enrollmentData.map(d => d.name);
                donutChart.data.datasets[0].data = data.enrollmentData.map(d => d.value);
                donutChart.data.datasets[0].backgroundColor = data.enrollmentData.map(d => d.color);
                donutChart.update();

                // Update Donut Legend
                const legendHtml = data.enrollmentData.map(d => `
                    <div class="flex items-center gap-3">
                        <span class="h-3 w-3 rounded-full" style="background-color: ${d.color}"></span>
                        <div>
                            <p class="text-sm font-bold text-gray-900 dark:text-white transition-colors duration-200">${d.name}</p>
                            <p class="text-xs text-gray-500 dark:text-gray-400 inter transition-colors duration-200">${d.value} Students</p>
                        </div>
                    </div>
                `).join('');
                document.getElementById('donut-legend').innerHTML = legendHtml;

                // Update Bar Chart
                barChart.data.labels = data.assessmentData.map(d => d.name);
                barChart.data.datasets[0].data = data.assessmentData.map(d => d.score);
                barChart.data.datasets[0].backgroundColor = data.assessmentData.map(d => d.score >= 80 ? '#0b6050' : '#3b82f6');
                barChart.update();

                // Update Recent Exams Table
                const tbody = document.getElementById('recent-exams-tbody');
                if (data.recentExams.length > 0) {
                    tbody.innerHTML = data.recentExams.map(exam => `
                        <tr class="hover:bg-gray-50 dark:hover:bg-slate-800/50 transition-colors">
                            <td class="px-4 py-3 md:px-6 md:py-4 font-bold text-gray-900 dark:text-white transition-colors duration-200">${exam.title}</td>
                            <td class="px-4 py-3 md:px-6 md:py-4 text-gray-500 dark:text-gray-400 transition-colors duration-200">${exam.courseName}</td>
                            <td class="px-4 py-3 md:px-6 md:py-4 text-gray-500 dark:text-gray-400 font-medium transition-colors duration-200">${exam.level || 'N/A'}</td>
                            <td class="px-4 py-3 md:px-6 md:py-4 text-gray-500 dark:text-gray-400 transition-colors duration-200">${exam.date}</td>
                            <td class="px-4 py-3 md:px-6 md:py-4 text-center font-medium text-gray-900 dark:text-white transition-colors duration-200">${exam.submissions ?? '0'}</td>
                            <td class="px-4 py-3 md:px-6 md:py-4 text-center">
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[10px] sm:text-xs font-medium bg-primary/10 text-primary transition-colors duration-200">${exam.avgScore ?? '0'}%</span>
                            </td>
                        </tr>
                    `).join('');
                } else {
                    tbody.innerHTML = `<tr><td colSpan="6" class="px-4 py-8 text-center text-gray-500 dark:text-gray-400">No recent exams found.</td></tr>`;
                }
            } catch (err) {
                console.error("Failed to fetch dashboard data:", err);
            }
        }

        initCharts();
        fetchDashboardData();
        
        // Poll every 10 seconds (efficiently, only updates DOM if data changed)
        setInterval(fetchDashboardData, 10000);
    });
</script>

<?php require_once 'includes/footer.php'; ?>
