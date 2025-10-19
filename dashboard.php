<?php
require_once 'db_connect.php';

// ----------------------------------------------------
// 1. جلب بيانات ملخص الإنجاز
// ----------------------------------------------------
$sql_completion = "SELECT 
    SUM(CASE WHEN is_completed = 1 THEN 1 ELSE 0 END) AS completed_count,
    SUM(CASE WHEN is_completed = 0 THEN 1 ELSE 0 END) AS pending_count,
    COUNT(*) AS total_count
FROM records";
$result_completion = $conn->query($sql_completion);
$completion_data = $result_completion->fetch_assoc();

// حساب النسبة المئوية
$total = $completion_data['total_count'];
$completed_percentage = $total > 0 ? round(($completion_data['completed_count'] / $total) * 100) : 0;

// ----------------------------------------------------
// 2. جلب بيانات حسب التكرار (Frequency)
// ----------------------------------------------------
$sql_frequency = "SELECT frequency, COUNT(*) AS count 
              FROM records 
              GROUP BY frequency ORDER BY count DESC"; // إضافة ترتيب
$result_frequency = $conn->query($sql_frequency);
$frequency_labels = [];
$frequency_data = [];
while ($row = $result_frequency->fetch_assoc()) {
    $frequency_labels[] = $row['frequency'];
    $frequency_data[] = $row['count'];
}

// ----------------------------------------------------
// 3. جلب بيانات حسب الأهمية (Importance)
// ----------------------------------------------------
$sql_importance = "SELECT 
    CASE WHEN is_important = 1 THEN 'مهم 📌' ELSE 'عادي' END as importance_status,
    COUNT(*) AS count 
    FROM records 
    GROUP BY is_important";
$result_importance = $conn->query($sql_importance);
$importance_labels = [];
$importance_data = [];
while ($row = $result_importance->fetch_assoc()) {
    $importance_labels[] = $row['importance_status'];
    $importance_data[] = $row['count'];
}

// ----------------------------------------------------
// 4. جلب بيانات حسب التصنيف والقيمة الرقمية
// ----------------------------------------------------
$sql_category_value = "SELECT category, SUM(data_value) AS total_value 
                       FROM records 
                       WHERE data_value IS NOT NULL AND data_value > 0
                       GROUP BY category ORDER BY total_value DESC LIMIT 5";
$result_category_value = $conn->query($sql_category_value);
$category_value_labels = [];
$category_value_data = [];
while ($row = $result_category_value->fetch_assoc()) {
    $category_value_labels[] = $row['category'];
    $category_value_data[] = floatval($row['total_value']); // تأكد من تحويلها إلى رقم
}

$conn->close();
?>

<!DOCTYPE html>
<html lang="ar" dir="rtl" data-bs-theme="light"> 
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>لوحة الإحصائيات | Ali Data&Information</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.rtl.min.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/chartjs-plugin-datalabels@2.2.0"></script> 
    <style>
        /* ------------------------------------------------ */
        /* UI/UX Modern Styles & Dark Mode Adaptation */
        /* ------------------------------------------------ */
        :root {
            --bs-body-bg: #f3f4f6;
            --bs-body-color: #1f2937;
            --card-bg: #ffffff;
            --shadow-color: rgba(0, 0, 0, 0.08);
            --chart-text-color: #1f2937;
        }

        [data-bs-theme="dark"] {
            --bs-body-bg: #1f2937;
            --bs-body-color: #f3f4f6;
            --card-bg: #374151;
            --shadow-color: rgba(255, 255, 255, 0.05);
            --chart-text-color: #f3f4f6; /* لون النص في المخططات للوضع الداكن */
        }
        
        body { 
            background-color: var(--bs-body-bg); 
            color: var(--bs-body-color);
            line-height: 1.6;
        }
        .container {
            max-width: 1400px;
        }
        .card { 
            background-color: var(--card-bg); 
            box-shadow: 0 8px 24px var(--shadow-color); /* ظل أكبر وأكثر نعومة */
            border: none; 
            border-radius: 1.5rem; /* حواف أكثر استدارة */
            transition: transform 0.3s ease;
        }
        .card:hover {
            transform: translateY(-5px);
        }

        /* تصميم البطاقات الإحصائية (Stat Cards) بالتدرج اللوني */
        .stat-card {
            color: white;
            padding: 2rem !important;
            border-radius: 1.5rem;
            position: relative;
            overflow: hidden;
            background: linear-gradient(135deg, var(--start-color), var(--end-color));
        }

        .stat-card .icon-overlay {
            position: absolute;
            top: -10px;
            right: -10px;
            font-size: 5rem;
            opacity: 0.15;
        }

        /* تدرجات ألوان مخصصة */
        .card-total {
            --start-color: #0d6efd;
            --end-color: #0548a8;
        }
        .card-completed {
            --start-color: #198754;
            --end-color: #0f663c;
        }
        .card-pending {
            --start-color: #dc3545;
            --end-color: #a02330;
        }

        /* تحسين مظهر شريط التقدم */
        .progress {
            height: 15px;
            border-radius: 50px;
            background-color: rgba(0, 0, 0, 0.05);
        }
        .progress-bar {
            border-radius: 50px;
            font-weight: bold;
        }
    </style>
</head>
<body>
    <div class="container my-5">
        <header class="d-flex justify-content-between align-items-center mb-5 pb-3 border-bottom">
            <h1 class="display-5 text-primary fw-bold">لوحة الإحصائيات والتحليل 📊</h1>
            <div class="d-flex align-items-center">
                <a href="index.php" class="btn btn-outline-primary me-3 shadow-sm">العودة إلى السجلات</a>
                <div class="form-check form-switch d-inline-block">
                    <input class="form-check-input p-2" type="checkbox" role="switch" id="darkModeSwitch" onclick="toggleTheme()">
                    <label class="form-check-label" for="darkModeSwitch">الوضع الداكن</label>
                </div>
            </div>
        </header>
        
        <h2 class="mb-4 text-secondary">ملخص الأداء</h2>
        <div class="row g-4 mb-5 text-center">
            <div class="col-md-4">
                <div class="stat-card card-total">
                    <span class="icon-overlay">#</span>
                    <h2 class="display-3 fw-bold"><?php echo $completion_data['total_count']; ?></h2>
                    <p class="fs-5 mb-0">إجمالي السجلات</p>
                </div>
            </div>
            <div class="col-md-4">
                <div class="stat-card card-completed">
                    <span class="icon-overlay">✓</span>
                    <h2 class="display-3 fw-bold"><?php echo $completion_data['completed_count']; ?></h2>
                    <p class="fs-5 mb-0">مهام منجزة</p>
                </div>
            </div>
            <div class="col-md-4">
                <div class="stat-card card-pending">
                    <span class="icon-overlay">!</span>
                    <h2 class="display-3 fw-bold"><?php echo $completion_data['pending_count']; ?></h2>
                    <p class="fs-5 mb-0">قيد الإنجاز</p>
                </div>
            </div>
        </div>

        <div class="card p-4 mb-5 border-0">
            <h5 class="mb-3 text-secondary">نسبة الإنجاز الكلية (<?php echo $completed_percentage; ?>%)</h5>
            <div class="progress" role="progressbar" aria-label="Completion Progress" aria-valuenow="<?php echo $completed_percentage; ?>" aria-valuemin="0" aria-valuemax="100">
                <div class="progress-bar bg-success" style="width: <?php echo $completed_percentage; ?>%"><?php echo $completed_percentage; ?>%</div>
            </div>
        </div>
        
        <h2 class="mb-4 text-secondary mt-5">التحليل حسب الفئات</h2>
        <div class="row g-4">
            <div class="col-md-4">
                <div class="card p-4 h-100">
                    <h5 class="card-title text-center mb-4 text-primary">حالة الإنجاز الكلية</h5>
                    <canvas id="completionChart"></canvas>
                </div>
            </div>
            
            <div class="col-md-4">
                <div class="card p-4 h-100">
                    <h5 class="card-title text-center mb-4 text-info">التكرار (يومي/أسبوعي/شهري)</h5>
                    <canvas id="frequencyChart"></canvas>
                </div>
            </div>

            <div class="col-md-4">
                <div class="card p-4 h-100">
                    <h5 class="card-title text-center mb-4 text-danger">التصنيف حسب الأهمية</h5>
                    <canvas id="importanceChart"></canvas>
                </div>
            </div>
            
            <?php if (!empty($category_value_data)): ?>
            <div class="col-md-12">
                <div class="card p-4 mt-4">
                    <h5 class="card-title text-center mb-4 text-success">إجمالي القيمة الرقمية حسب التصنيف (أعلى 5) 💰</h5>
                    <canvas id="categoryValueChart"></canvas>
                </div>
            </div>
            <?php endif; ?>
        </div>

    </div>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

    <script>
        // دالة لتهيئة إعدادات المخطط للوضع الداكن/الفاتح
        function getChartConfig() {
            const isDarkMode = document.documentElement.getAttribute('data-bs-theme') === 'dark';
            const textColor = isDarkMode ? '#f3f4f6' : '#1f2937';
            const gridColor = isDarkMode ? 'rgba(255, 255, 255, 0.1)' : 'rgba(0, 0, 0, 0.1)';

            return {
                responsive: true,
                maintainAspectRatio: true,
                plugins: {
                    legend: {
                        position: 'bottom',
                        labels: {
                            color: textColor,
                            font: { size: 14 }
                        }
                    },
                    tooltip: {
                         // تعريب التلميحات
                        rtl: true,
                        bodyFont: { family: 'inherit' }
                    },
                    datalabels: { // إعدادات عرض البيانات على الشرائح/الأعمدة
                        color: isDarkMode ? '#1f2937' : '#ffffff',
                        formatter: (value, context) => {
                             // يعرض النسبة المئوية للـ Pie/Doughnut charts
                             if (context.chart.config.type === 'pie' || context.chart.config.type === 'doughnut') {
                                 const total = context.chart.data.datasets[0].data.reduce((a, b) => a + b, 0);
                                 const percentage = Math.round((value / total) * 100);
                                 return percentage > 5 ? percentage + '%' : null; // إخفاء النسب الصغيرة
                             }
                             return value;
                        },
                        font: { weight: 'bold' }
                    }
                },
                scales: {
                    x: {
                        display: true,
                        grid: { color: gridColor },
                        ticks: { color: textColor }
                    },
                    y: {
                        display: true,
                        grid: { color: gridColor },
                        ticks: { color: textColor }
                    }
                }
            };
        }

        // تسجيل plugin datalabels
        Chart.register(ChartDataLabels);

        let charts = {}; // لحفظ مرجع المخططات

        // ----------------------------------------------------
        // دالة رسم المخططات
        // ----------------------------------------------------
        function drawCharts() {
            // إعدادات مشتركة
            const config = getChartConfig();

            // إتلاف المخططات القديمة قبل إعادة الرسم (لتجنب التكرار في تغيير الوضع الداكن)
            Object.values(charts).forEach(chart => {
                if (chart) chart.destroy();
            });

            // 1. مخطط حالة الإنجاز (Pie)
            const completionCtx = document.getElementById('completionChart').getContext('2d');
            charts.completion = new Chart(completionCtx, {
                type: 'pie',
                data: {
                    labels: ['منجز', 'قيد الإنجاز'],
                    datasets: [{
                        data: [<?php echo $completion_data['completed_count']; ?>, <?php echo $completion_data['pending_count']; ?>],
                        backgroundColor: ['#198754', '#dc3545'], // Success, Danger
                        hoverOffset: 10
                    }]
                },
                options: { ...config, scales: {} } // مخطط الدائري لا يحتاج إلى Scales
            });

            // 2. مخطط حسب التكرار (Bar)
            const frequencyCtx = document.getElementById('frequencyChart').getContext('2d');
            charts.frequency = new Chart(frequencyCtx, {
                type: 'bar',
                data: {
                    labels: <?php echo json_encode($frequency_labels); ?>,
                    datasets: [{
                        label: 'عدد السجلات',
                        data: <?php echo json_encode($frequency_data); ?>,
                        backgroundColor: ['#0d6efd', '#17a2b8', '#ffc107', '#6c757d'],
                        borderColor: config.plugins.legend.labels.color,
                        borderWidth: 1
                    }]
                },
                options: { 
                    ...config, 
                    plugins: { ...config.plugins, legend: { display: false } } 
                }
            });

            // 3. مخطط الأهمية (Doughnut)
            const importanceCtx = document.getElementById('importanceChart').getContext('2d');
            charts.importance = new Chart(importanceCtx, {
                type: 'doughnut',
                data: {
                    labels: <?php echo json_encode($importance_labels); ?>,
                    datasets: [{
                        data: <?php echo json_encode($importance_data); ?>,
                        backgroundColor: ['#adb5bd', '#dc3545'], // Secondary, Danger
                        hoverOffset: 10
                    }]
                },
                options: { ...config, scales: {} }
            });

            // 4. مخطط القيمة الرقمية حسب التصنيف (Horizontal Bar)
            <?php if (!empty($category_value_data)): ?>
            const categoryValueCtx = document.getElementById('categoryValueChart').getContext('2d');
            charts.categoryValue = new Chart(categoryValueCtx, {
                type: 'bar',
                data: {
                    labels: <?php echo json_encode($category_value_labels); ?>,
                    datasets: [{
                        label: 'إجمالي القيمة',
                        data: <?php echo json_encode($category_value_data); ?>,
                        backgroundColor: '#0dcaf0', 
                        borderColor: config.plugins.legend.labels.color,
                        borderWidth: 1
                    }]
                },
                options: { 
                    ...config, 
                    indexAxis: 'y', // عرض أفقي
                    plugins: { ...config.plugins, legend: { display: false } } 
                }
            });
            <?php endif; ?>
        }

        // ----------------------------------------------------
        // دالة تبديل الوضع الداكن/الفاتح
        // ----------------------------------------------------
        function toggleTheme() {
            const body = document.documentElement;
            const currentTheme = body.getAttribute('data-bs-theme');
            const newTheme = currentTheme === 'light' ? 'dark' : 'light';
            
            body.setAttribute('data-bs-theme', newTheme);
            localStorage.setItem('theme', newTheme);
            
            document.getElementById('darkModeSwitch').checked = (newTheme === 'dark');
            
            // إعادة رسم المخططات لتحديث الألوان (Grid lines, Text color)
            drawCharts(); 
        }

        // تطبيق السمة المحفوظة ورسم المخططات عند تحميل الصفحة
        document.addEventListener('DOMContentLoaded', (event) => {
            const savedTheme = localStorage.getItem('theme') || 'light';
            document.documentElement.setAttribute('data-bs-theme', savedTheme);
            document.getElementById('darkModeSwitch').checked = (savedTheme === 'dark');
            
            drawCharts(); // رسم المخططات لأول مرة
        });
    </script>
</body>
</html>