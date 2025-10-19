<?php
// index.php - واجهة السجلات الرئيسية بتصميم البطاقات الحديثة

session_start(); // تأكد من بدء الجلسة إذا كنت تستخدمها
if (!isset($_SESSION['user_id'])) {
    // يمكنك إضافة توجيه هنا إذا كنت تستخدم نظام تسجيل الدخول
    // header("Location: login.php");
    // exit();
}

// تضمين ملف الاتصال بقاعدة البيانات
require_once 'db_connect.php';
// تضمين ملف التسجيل
require_once 'logger.php'; 

// رسالة حالة النموذج
$message = '';
$search_term = '';
$filter_importance = '';
$filter_frequency = '';
$filter_completion = '';

// ----------------------------------------------------
// معالجة إرسال نموذج إدخال البيانات الجديدة (CREATE)
// ----------------------------------------------------
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['action']) && $_POST['action'] == 'add') {
    // يجب أن يكون $conn متاحاً هنا
    if (!isset($conn) || !$conn) {
        $message = "<div class='alert alert-danger'>خطأ فادح: فشل الاتصال بقاعدة البيانات عند الإرسال.</div>";
    } else {
        // ملاحظة: استخدام real_escape_string هنا غير ضروري إذا كنت تستخدم Prepared Statements
        $title = $_POST['title'];
        $description = $_POST['description'];
        $category = $_POST['category'];
        
        $is_important = isset($_POST['is_important']) ? 1 : 0; 
        $frequency = $_POST['frequency']; 
        
        $data_value = filter_var($_POST['data_value'], FILTER_VALIDATE_FLOAT); 
        if ($data_value === false) $data_value = 0.00; 

        $due_date = !empty($_POST['due_date']) ? $_POST['due_date'] : NULL;
        $is_completed = 0; 
        
        $sql = "INSERT INTO records (title, description, category, is_important, frequency, is_completed, data_value, due_date) VALUES (?, ?, ?, ?, ?, ?, ?, ?)";
        
        if ($stmt = $conn->prepare($sql)) {
            $stmt->bind_param("sssisids", $title, $description, $category, $is_important, $frequency, $is_completed, $data_value, $due_date);
            if ($stmt->execute()) {
                $message = "<div class='alert alert-success'>تم حفظ السجل بنجاح!</div>";
                // تسجيل عملية الإنشاء
                log_action('CREATE', 'تم إنشاء سجل جديد بالعنوان: ' . $title, 'INDEX.PHP');
            } else {
                $message = "<div class='alert alert-danger'>خطأ في الحفظ: " . $stmt->error . "</div>";
            }
            $stmt->close();
        } else {
            $message = "<div class='alert alert-danger'>خطأ في تحضير أمر الإضافة.</div>";
        }
    }
}

// ----------------------------------------------------
// معالجة حذف السجل (DELETE) 
// ----------------------------------------------------
if (isset($_GET['action']) && $_GET['action'] == 'delete' && isset($_GET['id'])) {
    // توجيه لملف الحذف (أو معالجته هنا مباشرة)
    // بما أن ملف delete.php غير متوفر، سنقوم بمعالجته هنا بشكل آمن
    $id = intval($_GET['id']);
    
    // تسجيل العنوان قبل الحذف
    $title_to_log = "غير معروف";
    $sql_fetch = "SELECT title FROM records WHERE id = ?";
    if ($stmt_fetch = $conn->prepare($sql_fetch)) {
        $stmt_fetch->bind_param("i", $id);
        $stmt_fetch->execute();
        $result_fetch = $stmt_fetch->get_result();
        if ($row_fetch = $result_fetch->fetch_assoc()) {
            $title_to_log = htmlspecialchars($row_fetch['title']);
        }
        $stmt_fetch->close();
    }
    
    $sql_delete = "DELETE FROM records WHERE id = ?";
    if ($stmt_delete = $conn->prepare($sql_delete)) {
        $stmt_delete->bind_param("i", $id);
        if ($stmt_delete->execute()) {
            $message = "<div class='alert alert-success'>تم حذف السجل بنجاح.</div>";
            log_action('DELETE', "حذف السجل ID: {$id} بعنوان: {$title_to_log}", 'INDEX.PHP');
        } else {
            $message = "<div class='alert alert-danger'>خطأ في الحذف: " . $stmt_delete->error . "</div>";
        }
        $stmt_delete->close();
    }
}


// ----------------------------------------------------
// 1. بناء شرط البحث والتصفية
// ----------------------------------------------------
$where_clause = " WHERE 1 "; 

if (isset($_GET['search_term']) && !empty(trim($_GET['search_term']))) {
    $search_term = $conn->real_escape_string($_GET['search_term']);
    // ****** تم التصحيح هنا: إضافة r. لتحديد الجدول وحل مشكلة الغموض ******
    $where_clause .= " AND (r.title LIKE '%$search_term%' OR r.description LIKE '%$search_term%' OR r.category LIKE '%$search_term%')";
}
if (isset($_GET['filter_importance']) && $_GET['filter_importance'] !== '') {
    $filter_importance = $_GET['filter_importance'];
    $where_clause .= " AND r.is_important = " . intval($filter_importance); // تم التأمين أكثر باستخدام intval
}
if (isset($_GET['filter_frequency']) && $_GET['filter_frequency'] !== '') {
    $filter_frequency = $conn->real_escape_string($_GET['filter_frequency']);
    $where_clause .= " AND r.frequency = '$filter_frequency'";
}
if (isset($_GET['filter_completion']) && $_GET['filter_completion'] !== '') {
    $filter_completion = $_GET['filter_completion'];
    $where_clause .= " AND r.is_completed = " . intval($filter_completion); // تم التأمين أكثر باستخدام intval
}

// ----------------------------------------------------
// 2. جلب جميع السجلات مع عداد المرفقات (JOIN)
// ----------------------------------------------------
$records = [];
// استخدام LEFT JOIN و COUNT لعد المرفقات لكل سجل
$sql = "SELECT r.*, COUNT(a.id) AS attachment_count
        FROM records r
        LEFT JOIN attachments a ON r.id = a.record_id
        $where_clause
        GROUP BY r.id
        -- ترتيب الأولوية: غير المنجز أولاً، ثم حسب الأهمية، ثم حسب تاريخ الاستحقاق
        ORDER BY r.is_completed ASC, r.due_date ASC, r.is_important DESC, r.created_at DESC";
// السطر 104 كان هنا تقريباً:
$result = $conn->query($sql);

if ($result === FALSE) {
    // عرض خطأ SQL لمساعدتك في التصحيح
    $message .= "<div class='alert alert-danger'>خطأ في الاستعلام: " . $conn->error . "</div>";
    // يمكنك إضافة log_action هنا: log_action('SQL_ERROR', 'خطأ في جلب السجلات: ' . $conn->error . ' الاستعلام: ' . $sql, 'INDEX.PHP');
} elseif ($result->num_rows > 0) {
    while($row = $result->fetch_assoc()) {
        $records[] = $row;
    }
}

// ----------------------------------------------------
// 3. تصنيف السجلات وإحصائياتها
// ----------------------------------------------------
// (بقية كود التصنيف والإحصائيات كما هو)
$categorized_records = [
    'Pending' => [
        'Daily' => [], 'Weekly' => [], 'Monthly' => [], 'Other' => []
    ],
    'Completed' => [
        'Daily' => [], 'Weekly' => [], 'Monthly' => [], 'Other' => []
    ]
];
$total_records = count($records);
$completed_count = 0;
$today = date('Y-m-d'); 

foreach ($records as $record) {
    $completion_status = $record['is_completed'] ? 'Completed' : 'Pending';
    if ($record['is_completed']) {
        $completed_count++;
    }

    $frequency_key = $record['frequency'];
    if (!isset($categorized_records[$completion_status][$frequency_key])) {
        $frequency_key = 'Other'; 
    }
    $categorized_records[$completion_status][$frequency_key][] = $record;
}
$pending_count = $total_records - $completed_count;
$completion_percentage = $total_records > 0 ? round(($completed_count / $total_records) * 100) : 0;

// إغلاق الاتصال بقاعدة البيانات
// يجب إعادة فتح الاتصال لإغلاقه هنا إذا كان قد تم إغلاقه مسبقًا في معالجة POST
// ولكن يفضل الإغلاق مرة واحدة في نهاية الملف إذا لم يكن هناك استخدام آخر للاتصال
if (isset($conn) && $conn) {
    $conn->close();
}


// ----------------------------------------------------
// 4. دالة لطباعة البطاقات (تحديث جذري)
// ----------------------------------------------------
function print_records_cards($records, $title) {
    global $today; 
    
    if (empty($records)) {
        echo '<div class="alert alert-light text-center border-0" role="alert">لا يوجد مهام ' . $title . ' محفوظة بناءً على الفلاتر الحالية.</div>';
        return;
    }
    
    // استخدام row-cols-lg-3 لعرض 3 بطاقات في الصفوف الكبيرة
    echo '<div class="row row-cols-1 row-cols-md-2 row-cols-lg-3 g-4 mb-5">';
    
    foreach ($records as $record) {
        $card_class = 'shadow-sm h-100 task-card';
        $icon = '📋';
        $status_color = 'text-gray-900'; 
        
        // منطق الـ UI الديناميكي
        if ($record['is_completed']) {
            $card_class .= ' completed-card opacity-75'; 
            $icon = '✅';
            $status_color = 'text-success';
        } elseif ($record['due_date'] && $record['due_date'] < $today) {
            $card_class .= ' border-danger border-2 delayed-card'; 
            $icon = '🚨';
            $status_color = 'text-danger';
        } elseif ($record['is_important']) {
            $card_class .= ' border-warning border-2 important-card'; 
            $icon = '⭐';
        }

        echo '<div class="col">';
        // جعل البطاقة قابلة للنقر للتعديل
        echo '<div class="card ' . $card_class . '" onclick="window.location.href=\'edit.php?id=' . $record['id'] . '\'">'; 
        echo '<div class="card-body p-4">';
        
        // Header: العنوان والأهمية
        echo '<div class="d-flex justify-content-between align-items-start mb-3">';
        echo '<h5 class="card-title fw-bold ' . $status_color . '">' . $icon . ' ' . htmlspecialchars($record['title']) . '</h5>';
        
        // شارة الأهمية
        if ($record['is_important']) {
            echo '<span class="badge bg-danger-subtle text-danger p-2 rounded-pill">مهم جداً 📌</span>';
        }
        echo '</div>'; // end header

        // Description
        echo '<p class="card-text text-muted small">' . htmlspecialchars(mb_substr($record['description'], 0, 120, 'UTF-8')) . (mb_strlen($record['description'], 'UTF-8') > 120 ? '...' : '') . '</p>';
        
        // Metadata (Tags)
        echo '<div class="d-flex flex-wrap gap-2 my-3">';
        // التكرار
        echo '<span class="badge rounded-pill bg-info-subtle text-info fw-normal">' . htmlspecialchars($record['frequency']) . '</span>';
        // التصنيف
        echo '<span class="badge rounded-pill bg-primary-subtle text-primary fw-normal">' . htmlspecialchars($record['category']) . '</span>';
        // القيمة الرقمية
        if ($record['data_value'] > 0) {
             echo '<span class="badge rounded-pill bg-secondary-subtle text-secondary fw-normal">قيمة: ' . number_format($record['data_value'], 2) . '</span>';
        }
        echo '</div>'; // end tags
        
        // Footer: التاريخ والمرفقات والإجراءات
        echo '<div class="mt-3 border-top pt-3">';
        echo '<div class="d-flex justify-content-between align-items-center mb-3 small text-muted">';
        echo '<span>الاستحقاق: <strong>' . ($record['due_date'] ? date('Y-m-d', strtotime($record['due_date'])) : 'لا يوجد') . '</strong></span>';
        echo '<span>المرفقات: <strong class="text-info">' . $record['attachment_count'] . '</strong></span>';
        echo '</div>';
        
        // Actions
        echo '<div class="d-flex flex-wrap gap-2">';
        // زر الإنجاز والتعديل وحذف الملفات
        if (!$record['is_completed']) {
            echo '<a href="complete.php?id=' . $record['id'] . '&status=1" class="btn btn-sm btn-success flex-grow-1 shadow-sm">إنجاز ✅</a>';
        } else {
            echo '<a href="complete.php?id=' . $record['id'] . '&status=0" class="btn btn-sm btn-info flex-grow-1 shadow-sm">استعادة ↩️</a>';
        }
        echo '<a href="edit.php?id=' . $record['id'] . '" class="btn btn-sm btn-outline-primary shadow-sm">تعديل</a>';
        echo '<a href="files.php?record_id_filter=' . $record['id'] . '" class="btn btn-sm btn-outline-dark shadow-sm">الملفات</a>'; 
        echo '<a href="index.php?action=delete&id=' . $record['id'] . '" class="btn btn-sm btn-outline-danger shadow-sm" onclick="return confirm(\'هل أنت متأكد من حذف هذا السجل؟\')">حذف</a>';
        echo '</div>'; // end actions

        echo '</div>'; // end footer
        echo '</div>'; // end card-body
        echo '</div>'; // end card
        echo '</div>'; // end col
    }

    echo '</div>'; // end row
}
?>

<!DOCTYPE html>
<html lang="ar" dir="rtl" data-bs-theme="light"> 
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ali Data&Information - لوحة التحكم</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.rtl.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <style>
        /* ------------------------------------------------ */
        /* UI/UX Modern Styles */
        /* ------------------------------------------------ */
        :root {
            --bs-body-bg: #f3f4f6; /* خلفية فاتحة ناعمة */
            --bs-body-color: #1f2937; /* لون نص داكن */
            --card-bg: #ffffff;
            --primary-blue: #3b82f6; /* Blue-500 */
            --shadow-color: rgba(0, 0, 0, 0.08);
        }

        [data-bs-theme="dark"] {
            --bs-body-bg: #1f2937; /* Gray-900 */
            --bs-body-color: #f3f4f6;
            --card-bg: #374151; /* Gray-700 */
            --shadow-color: rgba(255, 255, 255, 0.05);
        }
        
        body { 
            background-color: var(--bs-body-bg); 
            color: var(--bs-body-color);
            line-height: 1.6;
        }
        .container {
            max-width: 1400px;
        }
        
        /* تصميم البطاقة الحديثة */
        .card.task-card { 
            background-color: var(--card-bg); 
            border: 1px solid rgba(0, 0, 0, 0.1); 
            box-shadow: 0 4px 12px var(--shadow-color); 
            border-radius: 1rem; /* حواف مستديرة أكثر */
            transition: transform 0.2s, box-shadow 0.2s;
            cursor: pointer; 
        }
        .card.task-card:hover {
            transform: translateY(-3px); 
            box-shadow: 0 8px 20px rgba(0, 0, 0, 0.15); 
        }
        
        /* ------------------------------------------------ */
        /* Data-Driven Styling */
        /* ------------------------------------------------ */

        /* 1. بطاقات متأخرة (Delayed) */
        .card.delayed-card {
            border-left: 6px solid var(--bs-danger) !important; 
            background-color: var(--bs-danger-bg-subtle) !important;
        }
        
        /* 2. بطاقات مهمة (Important) */
        .card.important-card {
            border-left: 6px solid var(--bs-warning) !important; 
        }
        
        /* 3. بطاقات منجزة (Completed) */
        .card.completed-card {
             border-left: 6px solid var(--bs-success) !important; 
             background-color: var(--bs-success-bg-subtle) !important;
        }

        /* تعديلات عامة */
        .btn { border-radius: 0.5rem; font-weight: 500;}
        .form-control, .form-select {
            border-radius: 0.5rem;
            border-color: #d1d5db;
        }
        .badge { font-size: 0.75em; padding: 0.5em 0.8em; }
    </style>
</head>
<body>
    <div class="container my-5">

        <header class="d-flex justify-content-between align-items-center mb-5 pb-3 border-bottom">
            <h1 class="display-5 text-primary fw-bold">Ali Data&Information 🚀</h1>
            <div class="d-flex align-items-center">
                <a href="share.php" class="btn btn-outline-primary me-2 shadow-sm">مشاركة 🔒</a>
                <a href="logs.php" class="btn btn-outline-warning me-2 shadow-sm">السجلات 📄</a>
                <a href="dashboard.php" class="btn btn-outline-success me-2 shadow-sm">الإحصائيات</a>
                <a href="files.php" class="btn btn-outline-dark me-3 shadow-sm">الملفات</a> 
                <div class="form-check form-switch d-inline-block">
                    <input class="form-check-input p-2" type="checkbox" role="switch" id="darkModeSwitch" onclick="toggleTheme()">
                    <label class="form-check-label small" for="darkModeSwitch">الوضع الداكن</label>
                </div>
            </div>
        </header>

        <?php if ($message): ?>
            <div class="alert alert-success text-center shadow-sm" role="alert"><?php echo $message; ?></div>
        <?php endif; ?>

        <div class="card p-4 mb-5 border-0">
            <h4 class="mb-3 text-secondary">نظرة عامة على التقدم</h4>
            <div class="row text-center g-3">
                <div class="col-md-4">
                    <div class="p-3 rounded-3 bg-light">
                        <h5 class="text-primary display-6 fw-bold"><?php echo $total_records; ?></h5>
                        <p class="text-muted mb-0">إجمالي السجلات</p>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="p-3 rounded-3 bg-light">
                        <h5 class="text-success display-6 fw-bold"><?php echo $completed_count; ?></h5>
                        <p class="text-muted mb-0">مهام منجزة</p>
                    </div>
                    
                </div>
                <div class="col-md-4">
                    <div class="p-3 rounded-3 bg-light">
                        <h5 class="text-danger display-6 fw-bold"><?php echo $pending_count; ?></h5>
                        <p class="text-muted mb-0">قيد الإنجاز</p>
                    </div>
                </div>
            </div>
            <div class="progress mt-4" role="progressbar" aria-label="Completion Progress" aria-valuenow="<?php echo $completion_percentage; ?>" aria-valuemin="0" aria-valuemax="100" style="height: 12px;">
                <div class="progress-bar bg-success" style="width: <?php echo $completion_percentage; ?>%"><?php echo $completion_percentage; ?>% إنجاز</div>
            </div>
        </div>

        <div class="card p-4 mb-5 border-0">
            <h3 class="card-title mb-4 text-secondary">البحث والتصفية</h3>
            <form action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>" method="get">
                <div class="row g-3 align-items-end">
                    <div class="col-md-4">
                        <label for="search_term" class="form-label small text-muted">بحث في العنوان/الوصف/التصنيف</label>
                        <input type="text" class="form-control shadow-sm" id="search_term" name="search_term" 
                                value="<?php echo htmlspecialchars($search_term); ?>" placeholder="أدخل كلمة للبحث...">
                    </div>
                    
                    <div class="col-md-3">
                        <label for="filter_frequency" class="form-label small text-muted">تصفية التكرار</label>
                        <select class="form-select shadow-sm" id="filter_frequency" name="filter_frequency">
                            <option value="">كل التكرارات</option>
                            <option value="Daily" <?php echo ($filter_frequency == 'Daily') ? 'selected' : ''; ?>>يومي</option>
                            <option value="Weekly" <?php echo ($filter_frequency == 'Weekly') ? 'selected' : ''; ?>>أسبوعي</option>
                            <option value="Monthly" <?php echo ($filter_frequency == 'Monthly') ? 'selected' : ''; ?>>شهري</option>
                            <option value="Other" <?php echo ($filter_frequency == 'Other') ? 'selected' : ''; ?>>أخرى</option>
                        </select>
                    </div>

                    <div class="col-md-2">
                        <label for="filter_importance" class="form-label small text-muted">تصفية الأهمية</label>
                        <select class="form-select shadow-sm" id="filter_importance" name="filter_importance">
                            <option value="">الكل</option>
                            <option value="1" <?php echo ($filter_importance === '1') ? 'selected' : ''; ?>>مهم فقط</option>
                            <option value="0" <?php echo ($filter_importance === '0') ? 'selected' : ''; ?>>عادي فقط</option>
                        </select>
                    </div>

                    <div class="col-md-2">
                        <label for="filter_completion" class="form-label small text-muted">حالة الإنجاز</label>
                        <select class="form-select shadow-sm" id="filter_completion" name="filter_completion">
                            <option value="">الكل</option>
                            <option value="0" <?php echo ($filter_completion === '0') ? 'selected' : ''; ?>>قيد الإنجاز</option>
                            <option value="1" <?php echo ($filter_completion === '1') ? 'selected' : ''; ?>>منجز</option>
                        </select>
                    </div>

                    <div class="col-md-1">
                        <button type="submit" class="btn btn-primary w-100 shadow-sm">بحث</button>
                    </div>
                </div>
            </form>
        </div>

        <div class="card p-4 mb-5 border-0">
            <h3 class="card-title mb-4 text-primary">إدخال سجل جديد ➕</h3>
            <form action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>" method="post">
                <input type="hidden" name="action" value="add">
                <div class="row g-3">
                    <div class="col-md-6">
                        <label for="title" class="form-label small text-muted">العنوان (مختصر)</label>
                        <input type="text" class="form-control shadow-sm" id="title" name="title" required>
                        
                    </div>
                    <div class="col-md-6">
                        <label for="category" class="form-label small text-muted">التصنيف</label>
                        <input type="text" class="form-control shadow-sm" id="category" name="category" required>
                    </div>
                    <div class="col-12">
                        <label for="description" class="form-label small text-muted">الوصف التفصيلي</label>
                        <textarea class="form-control shadow-sm" id="description" name="description" rows="3"></textarea>
                    </div>
                    
                    <div class="col-md-4">
                        <label for="frequency_add" class="form-label small text-muted">تكرار المهمة</label>
                        <select class="form-select shadow-sm" id="frequency_add" name="frequency" required>
                            <option value="Daily" selected>يومي</option>
                            <option value="Weekly">أسبوعي</option>
                            <option value="Monthly">شهري</option>
                            <option value="Other">أخرى/غير محدد</option>
                        </select>
                        
                    </div>
                    
                    <div class="col-md-4">
                        <label for="due_date_add" class="form-label small text-muted">تاريخ الاستحقاق (اختياري)</label>
                        <input type="date" class="form-control shadow-sm" id="due_date_add" name="due_date">
                    </div>
                    
                    <div class="col-md-4">
                        <label for="data_value_add" class="form-label small text-muted">قيمة رقمية (اختياري)</label>
                        <input type="number" step="0.01" class="form-control shadow-sm" id="data_value_add" name="data_value">
                    </div>
                    
                    <div class="col-12 mt-4">
                        <div class="form-check form-switch">
                            <input class="form-check-input" type="checkbox" role="switch" id="is_important_add" name="is_important">
                            <label class="form-check-label" for="is_important_add">تحديد كـ "سجل مهم" 📌</label>
                        </div>
                    </div>
                </div>
                <button type="submit" class="btn btn-primary btn-lg mt-4 shadow-sm">حفظ البيانات</button>
            </form>
        </div>

        <hr class="mt-5 mb-5 border-2">
        <h2 class="mb-4 text-dark">المهام قيد الإنجاز (Pending) ⏳</h2>
        
        <h3 class="mb-3 mt-4 text-secondary fs-4 fw-bold border-bottom pb-2">مهام يومية (Daily)</h3>
        <?php print_records_cards($categorized_records['Pending']['Daily'], 'يومية قيد الإنجاز'); ?>
        
        <h3 class="mb-3 mt-4 text-secondary fs-4 fw-bold border-bottom pb-2">مهام أسبوعية (Weekly)</h3>
        <?php print_records_cards($categorized_records['Pending']['Weekly'], 'أسبوعية قيد الإنجاز'); ?>
        
        <h3 class="mb-3 mt-4 text-secondary fs-4 fw-bold border-bottom pb-2">مهام شهرية (Monthly)</h3>
        <?php print_records_cards($categorized_records['Pending']['Monthly'], 'شهرية قيد الإنجاز'); ?>
        
        <h3 class="mb-3 mt-4 text-secondary fs-4 fw-bold border-bottom pb-2">مهام أخرى / غير مصنفة</h3>
        <?php print_records_cards($categorized_records['Pending']['Other'], 'أخرى قيد الإنجاز'); ?>


        <hr class="mt-5 mb-5 border-2">
        <h2 class="mb-4 text-dark">المهام المنجزة (Completed) ✅</h2>
        <h3 class="mb-3 mt-4 text-secondary fs-4 fw-bold border-bottom pb-2">المهام المنجزة (جميع الفئات)</h3>
        <?php 
        // دمج جميع المهام المنجزة لعرضها في قسم واحد لتصميم أبسط
        $completed_all = array_merge(
            $categorized_records['Completed']['Daily'],
            $categorized_records['Completed']['Weekly'],
            $categorized_records['Completed']['Monthly'],
            $categorized_records['Completed']['Other']
        );
        print_records_cards($completed_all, 'المنجزة'); 
        ?>
    </div>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    
    <script>
        function toggleTheme() {
            const body = document.documentElement;
            const currentTheme = body.getAttribute('data-bs-theme');
            const newTheme = currentTheme === 'light' ? 'dark' : 'light';
            
            body.setAttribute('data-bs-theme', newTheme);
            localStorage.setItem('theme', newTheme);
            
            document.getElementById('darkModeSwitch').checked = (newTheme === 'dark');
        }

        document.addEventListener('DOMContentLoaded', (event) => {
            const savedTheme = localStorage.getItem('theme') || 'light';
            document.documentElement.setAttribute('data-bs-theme', savedTheme);
            document.getElementById('darkModeSwitch').checked = (savedTheme === 'dark');
        });
    </script>
</body>
</html>
