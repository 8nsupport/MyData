<?php
// logs.php - صفحة لعرض جميع سجلات العمليات (محدثة لدعم التسجيل المتعمق ووضع الثيمات)

$log_file = 'app_logs.txt';
$logs = [];
$clear_message = ''; // تهيئة الرسالة

// ----------------------------------------------------
// 1. معالجة مسح السجل
// ----------------------------------------------------
if (isset($_GET['action']) && $_GET['action'] == 'clear') {
    // يجب التحقق من مصدر الطلب إذا كانت البيئة حساسة، لكننا نعتمد على التأكيد في الواجهة
    if (file_exists($log_file) && unlink($log_file)) {
        $clear_message = '<div class="alert alert-success alert-dismissible fade show" role="alert">
                            تم مسح سجلات العمليات بنجاح.
                            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                          </div>';
    } else {
         $clear_message = '<div class="alert alert-danger alert-dismissible fade show" role="alert">
                             فشل مسح سجل العمليات أو الملف غير موجود.
                             <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                           </div>';
    }
}

// ----------------------------------------------------
// 2. قراءة وتحليل السجلات
// ----------------------------------------------------
if (file_exists($log_file)) {
    // قراءة محتوى الملف وعكس الترتيب لعرض الأحدث أولاً
    $content = file_get_contents($log_file);
    // استخدام FILE_SKIP_EMPTY_LINES لتنظيف المحتوى بشكل أفضل
    $log_lines = array_reverse(explode("\n", trim($content)));
    
    foreach ($log_lines as $line) {
        if (empty(trim($line))) continue;

        // تحليل السطر باستخدام التعبير النمطي الجديد: [DATE TIME] [USER @ IP] [PAGE] [ACTION]: DETAILS
        if (preg_match('/^\[(.*?)\] \[(.*?) @ (.*?)\] \[(.*?)\] \[(.*?)\]: (.*)$/', $line, $matches)) {
            $details_full = $matches[6];
            $deep_changes = [];
            
            // محاولة فصل التفاصيل العميقة عن الرسالة الأساسية
            $parts = explode(' | التغييرات المفصلة: ', $details_full, 2);
            $main_details = $parts[0];
            
            if (isset($parts[1])) {
                // تقسيم التغييرات المفصلة (التي تكون مفصولة بـ ;)
                $raw_changes = explode('; ', $parts[1]);
                foreach ($raw_changes as $change_item) {
                    // تحليل كل تغيير: [Field] القديمة: 'Value1' -> الجديدة: 'Value2'
                    if (preg_match("/^\[(.*?)\] القديمة: '(.*?)' -> الجديدة: '(.*?)'$/", $change_item, $change_matches)) {
                        // استخدام htmlspecialchars لضمان الأمان في العرض
                        $deep_changes[] = [
                            'field' => htmlspecialchars($change_matches[1]),
                            'old' => htmlspecialchars($change_matches[2]),
                            'new' => htmlspecialchars($change_matches[3]),
                        ];
                    }
                }
            }

            $logs[] = [
                'timestamp' => htmlspecialchars($matches[1]), 
                'user' => htmlspecialchars($matches[2]),
                'ip' => htmlspecialchars($matches[3]), 
                'page' => htmlspecialchars($matches[4]),
                'action' => htmlspecialchars($matches[5]),
                'details' => htmlspecialchars($main_details),
                'deep_changes' => $deep_changes 
            ];
        } else {
             // سجل غير منسق
             $logs[] = ['details' => htmlspecialchars($line), 'action' => 'UNFORMATTED', 'timestamp' => 'N/A', 'user' => 'N/A', 'ip' => 'N/A', 'page' => 'N/A', 'deep_changes' => []];
        }
    }
}
?>

<!DOCTYPE html>
<html lang="ar" dir="rtl" data-bs-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>سجلات العمليات (Logs) المتعمقة | Ali Data</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.rtl.min.css">
    <style>
        /* ------------------------------------------------ */
        /* UI/UX Modern Styles & Dark Mode Adaptation */
        /* ------------------------------------------------ */
        :root {
            --bs-body-bg: #f3f4f6;
            --bs-body-color: #1f2937;
            --card-bg: #ffffff;
            --shadow-color: rgba(0, 0, 0, 0.08);
            --deep-change-bg: #e5e7eb; /* Light Gray */
            --table-header-bg: #e9ecef;
        }

        [data-bs-theme="dark"] {
            --bs-body-bg: #1f2937;
            --bs-body-color: #f3f4f6;
            --card-bg: #374151;
            --shadow-color: rgba(255, 255, 255, 0.05);
            --deep-change-bg: #4b5563; /* Darker Gray */
            --table-header-bg: #495057;
            --bs-table-hover-bg: #4f5b6b; /* تمييز الصفوف عند التحويم */
            --bs-table-striped-bg: #374151; /* لون الشريط الداكن */
            --bs-table-color: #f3f4f6;
        }
        
        body { 
            background-color: var(--bs-body-bg); 
            color: var(--bs-body-color);
            transition: background-color 0.3s, color 0.3s;
        }
        .card { 
            background-color: var(--card-bg); 
            box-shadow: 0 8px 24px var(--shadow-color);
            border: none; 
            border-radius: 1rem;
            transition: background-color 0.3s, box-shadow 0.3s;
        }

        /* أنماط صفوف العمليات الملونة */
        .table-action-create { --bs-table-bg: #d1e7dd; --bs-table-hover-bg: #c1e1d0; } /* Light Green */
        .table-action-edit { --bs-table-bg: #fff3cd; --bs-table-hover-bg: #ffeec0; } /* Light Yellow */
        .table-action-delete { --bs-table-bg: #f8d7da; --bs-table-hover-bg: #f6c4c9; } /* Light Red */
        .table-action-complete { --bs-table-bg: #cfe2ff; --bs-table-hover-bg: #bfd9ff; } /* Light Blue */
        .table-action-uncomplete { --bs-table-bg: #fce9e9; --bs-table-hover-bg: #f8dbdb; } /* Lighter Red */
        .table-action-unformatted { --bs-table-bg: #e2e3e5; --bs-table-hover-bg: #d7d8db; } /* Light Gray */

        /* تعديلات الوضع الداكن لصفوف الأكشن */
        [data-bs-theme="dark"] .table-action-create { --bs-table-bg: #1e3f2d; --bs-table-hover-bg: #2d553f; } 
        [data-bs-theme="dark"] .table-action-edit { --bs-table-bg: #4f4215; --bs-table-hover-bg: #635222; }
        [data-bs-theme="dark"] .table-action-delete { --bs-table-bg: #5f2128; --bs-table-hover-bg: #742a32; }
        [data-bs-theme="dark"] .table-action-complete { --bs-table-bg: #1c3d6f; --bs-table-hover-bg: #2a518e; }
        [data-bs-theme="dark"] .table-action-uncomplete { --bs-table-bg: #4d2b2b; --bs-table-hover-bg: #633c3c; }
        [data-bs-theme="dark"] .table-action-unformatted { --bs-table-bg: #2f363d; --bs-table-hover-bg: #404851; }

        /* أنماط جدول التغييرات العميقة */
        .deep-change-table {
            background-color: var(--deep-change-bg);
            font-size: 0.85em;
            margin-top: 5px;
            border-radius: 0.5rem;
            overflow: hidden; /* لإخفاء الحواف الزائدة */
        }
        .deep-change-table th {
            padding: 5px 10px;
            background-color: var(--table-header-bg);
            border-bottom: 1px solid var(--bs-border-color);
        }
        .deep-change-table td {
            padding: 2px 10px;
        }
    </style>
</head>
<body>
    <div class="container my-5">
        <header class="d-flex justify-content-between align-items-center mb-5 pb-3 border-bottom">
            <h1 class="display-5 text-dark fw-bold">سجلات العمليات والمراقبة المتعمقة 🔎</h1>
            <div class="d-flex align-items-center">
                <a href="index.php" class="btn btn-outline-primary btn-lg me-3 shadow-sm">العودة للرئيسية</a>
                <a href="?action=clear" class="btn btn-danger btn-lg me-3 shadow-sm" onclick="return confirm('هل أنت متأكد من مسح جميع السجلات؟')">مسح السجلات</a>
                
                <div class="form-check form-switch d-inline-block">
                    <input class="form-check-input p-2" type="checkbox" role="switch" id="darkModeSwitch" onclick="toggleTheme()">
                    <label class="form-check-label" for="darkModeSwitch">الوضع الداكن</label>
                </div>
            </div>
        </header>
        
        <?php if (!empty($clear_message)) echo $clear_message; ?>

        <div class="data-table mb-5 card p-4">
            <h3 class="mb-4 text-secondary">السجلات الحديثة (الأحدث أولاً)</h3>
            
            <?php if (!empty($logs)): ?>
                <div class="table-responsive">
                    <table class="table table-hover table-striped">
                        <thead>
                            <tr class="table-dark">
                                <th>التاريخ والوقت</th>
                                <th>الصفحة</th>
                                <th>العملية</th>
                                <th>تفاصيل العملية والتغييرات</th>
                                <th>المستخدم (IP)</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($logs as $log): 
                                $action_class = 'table-action-' . strtolower($log['action']);
                                // تحديد لون الشارة بناءً على العملية
                                $badge_color = match(strtolower($log['action'])) {
                                    'create' => 'success',
                                    'edit' => 'warning',
                                    'delete' => 'danger',
                                    'complete' => 'primary',
                                    'uncomplete' => 'info',
                                    default => 'secondary',
                                };
                            ?>
                            <tr class="<?php echo $action_class; ?>">
                                <td><?php echo $log['timestamp']; ?></td>
                                <td><span class="badge text-bg-secondary"><?php echo $log['page']; ?></span></td>
                                <td><span class="badge text-bg-<?php echo $badge_color; ?>"><?php echo $log['action']; ?></span></td>
                                <td>
                                    <strong><?php echo $log['details']; ?></strong>
                                    
                                    <?php if (!empty($log['deep_changes'])): ?>
                                        <div class="deep-change-table mt-2">
                                            <table class="w-100 table-borderless m-0">
                                                <thead>
                                                    <tr>
                                                        <th class="text-secondary">الحقل</th>
                                                        <th class="text-danger">القيمة القديمة</th>
                                                        <th class="text-success">القيمة الجديدة</th>
                                                    </tr>
                                                </thead>
                                                <tbody>
                                                    <?php foreach ($log['deep_changes'] as $change): ?>
                                                        <tr>
                                                            <td class="fw-bold"><?php echo $change['field']; ?></td>
                                                            <td class="text-danger"><?php echo $change['old']; ?></td>
                                                            <td class="text-success"><?php echo $change['new']; ?></td>
                                                        </tr>
                                                    <?php endforeach; ?>
                                                </tbody>
                                            </table>
                                        </div>
                                    <?php endif; ?>
                                </td>
                                <td><span class="badge text-bg-dark"><?php echo $log['user']; ?></span> (<?php echo $log['ip']; ?>)</td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <div class="alert alert-info text-center">لا توجد سجلات عمليات حالياً.</div>
            <?php endif; ?>
        </div>
    </div>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

    <script>
        // ----------------------------------------------------
        // دالة تبديل الوضع الداكن/الفاتح
        // ----------------------------------------------------
        function toggleTheme() {
            const html = document.documentElement;
            const currentTheme = html.getAttribute('data-bs-theme');
            const newTheme = currentTheme === 'light' ? 'dark' : 'light';
            
            html.setAttribute('data-bs-theme', newTheme);
            localStorage.setItem('theme', newTheme);
            
            // تحديث حالة زر التبديل
            document.getElementById('darkModeSwitch').checked = (newTheme === 'dark');
        }

        // تطبيق السمة المحفوظة عند تحميل الصفحة
        document.addEventListener('DOMContentLoaded', () => {
            const savedTheme = localStorage.getItem('theme') || 'light';
            document.documentElement.setAttribute('data-bs-theme', savedTheme);
            
            // تهيئة زر التبديل بناءً على السمة المحفوظة
            document.getElementById('darkModeSwitch').checked = (savedTheme === 'dark');
        });
    </script>
</body>
</html>