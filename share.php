<?php
// share.php - صفحة ربط ومشاركة آمنة (محدثة لإنشاء وحذف الروابط)

require_once 'db_connect.php';
require_once 'logger.php'; 

$message = '';
$shared_link = '';
$records = [];

// تعريف الرابط الأساسي مرة واحدة للاستخدام في جميع الأقسام
$base_url = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? "https" : "http") . "://$_SERVER[HTTP_HOST]";

// 1. جلب قائمة السجلات لاختيار السجل المراد مشاركته
$sql_records = "SELECT id, title FROM records ORDER BY id DESC";
$result_records = $conn->query($sql_records);
if ($result_records && $result_records->num_rows > 0) {
    while($row = $result_records->fetch_assoc()) {
        $records[] = $row;
    }
}

// 2. معالجة إنشاء رابط المشاركة (CREATE)
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['action']) && $_POST['action'] == 'create_link') {
    
    $record_id = intval($_POST['record_id']);
    $access_level = $conn->real_escape_string($_POST['access_level']);
    $expiry_days = intval($_POST['expiry_days']);
    
    if ($record_id > 0 && $expiry_days > 0) {
        
        // توليد رمز فريد وآمن (64 حرفاً عشوائياً)
        $share_token = bin2hex(random_bytes(32)); 
        
        // حساب تاريخ الانتهاء
        $expires_at = date('Y-m-d H:i:s', strtotime("+$expiry_days days"));
        
        // حفظ الرابط في قاعدة البيانات
        $sql_insert = "INSERT INTO share_links (record_id, share_token, access_level, expires_at) VALUES (?, ?, ?, ?)";
        
        if ($stmt_insert = $conn->prepare($sql_insert)) {
            $stmt_insert->bind_param("isss", $record_id, $share_token, $access_level, $expires_at);
            
            if ($stmt_insert->execute()) {
                
                // بناء الرابط النهائي
                $shared_link = $base_url . dirname($_SERVER['PHP_SELF']) . "/view_shared.php?token=" . $share_token; 
                
                $message = "<div class='alert alert-success'>تم إنشاء رابط المشاركة بنجاح!</div>";
                
                // تسجيل عملية إنشاء الرابط
                log_action('SHARE_CREATE', 'تم إنشاء رابط مشاركة جديد للسجل ID:' . $record_id . ' بصلاحية: ' . $access_level, 'SHARE.PHP');
                
            } else {
                $message = "<div class='alert alert-danger'>خطأ في حفظ الرابط: " . $stmt_insert->error . "</div>";
            }
            $stmt_insert->close();
        }
    } else {
        $message = "<div class='alert alert-warning'>الرجاء اختيار سجل وتحديد فترة صلاحية صحيحة.</div>";
    }
}

// 3. معالجة حذف رابط المشاركة (DELETE)
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['action']) && $_POST['action'] == 'delete_link') {
    $link_id = intval($_POST['link_id']);
    $log_details = '';

    if ($link_id > 0) {
        
        // 3.1 جلب تفاصيل الرابط قبل الحذف للتسجيل
        $sql_fetch = "SELECT record_id, access_level FROM share_links WHERE id = ?";
        if ($stmt_fetch = $conn->prepare($sql_fetch)) {
            $stmt_fetch->bind_param("i", $link_id);
            $stmt_fetch->execute();
            $result_fetch = $stmt_fetch->get_result();
            $link_details = $result_fetch->fetch_assoc();
            $stmt_fetch->close();

            if ($link_details) {
                $log_details = "تم إلغاء رابط المشاركة ID: {$link_id} للسجل ID: {$link_details['record_id']} والصلاحية: {$link_details['access_level']}";
            } else {
                $log_details = "محاولة إلغاء رابط برقم غير موجود ID: {$link_id}";
            }
        }
        
        // 3.2 تنفيذ عملية الحذف
        $sql_delete = "DELETE FROM share_links WHERE id = ?";

        if ($stmt_delete = $conn->prepare($sql_delete)) {
            $stmt_delete->bind_param("i", $link_id);

            if ($stmt_delete->execute()) {
                $message = "<div class='alert alert-success'>تم حذف (إلغاء) رابط المشاركة بنجاح.</div>";
                // تسجيل عملية الحذف
                log_action('SHARE_DELETE', $log_details, 'SHARE.PHP');
            } else {
                $message = "<div class='alert alert-danger'>خطأ في حذف الرابط: " . $stmt_delete->error . "</div>";
            }
            $stmt_delete->close();
        }
    } else {
        $message = "<div class='alert alert-warning'>معرف الرابط غير صالح للحذف.</div>";
    }
}


// 4. جلب الروابط الحالية للعرض
$current_links = [];
$sql_links = "SELECT sl.id, sl.share_token, sl.access_level, sl.expires_at, r.title 
             FROM share_links sl 
             JOIN records r ON sl.record_id = r.id 
             ORDER BY sl.created_at DESC";
$result_links = $conn->query($sql_links);
if ($result_links && $result_links->num_rows > 0) {
    while($row = $result_links->fetch_assoc()) {
        $current_links[] = $row;
    }
}

$conn->close();
?>

<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>مشاركة آمنة (Share) | Ali Data</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.rtl.min.css">
    <style>
        body { background-color: #f8f9fa; } 
        .card { border: none; border-radius: 1rem; box-shadow: 0 4px 12px rgba(0 0 0 / 0.1); }
        .token-link { word-break: break-all; font-size: 0.9em; background: #eee; padding: 8px; border-radius: 5px; }
        .table th, .table td { vertical-align: middle; }
    </style>
</head>
<body>
    <div class="container my-5">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h1 class="display-5 text-dark">نظام المشاركة الآمنة بالرموز 🔗</h1>
            <a href="index.php" class="btn btn-primary btn-lg">العودة للرئيسية</a>
        </div>
        
        <?php echo $message; ?>

        <!-- قسم إنشاء رابط جديد -->
        <div class="card p-4 mb-5 bg-white">
            <h3 class="card-title mb-4 text-info">إنشاء رابط مشاركة مؤقت جديد</h3>
            <form action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>" method="post">
                <input type="hidden" name="action" value="create_link">
                
                <div class="row g-3 mb-4">
                    <div class="col-md-6">
                        <label for="record_id" class="form-label">1. اختيار السجل للمشاركة</label>
                        <select class="form-select" id="record_id" name="record_id" required>
                            <option value="">-- اختر سجل --</option>
                            <?php foreach ($records as $rec): ?>
                                <option value="<?php echo $rec['id']; ?>"><?php echo htmlspecialchars($rec['title']); ?> (ID: <?php echo $rec['id']; ?>)</option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="col-md-3">
                        <label for="access_level" class="form-label">2. تحديد صلاحية الوصول</label>
                        <select class="form-select" id="access_level" name="access_level" required>
                            <option value="read_only" selected>قراءة فقط 👁️</option>
                            <option value="edit">قراءة وتعديل ✍️</option>
                        </select>
                    </div>
                    
                    <div class="col-md-3">
                        <label for="expiry_days" class="form-label">3. الصلاحية (بالأيام)</label>
                        <input type="number" class="form-control" id="expiry_days" name="expiry_days" value="7" min="1" required>
                    </div>
                </div>
                
                <button type="submit" class="btn btn-info btn-lg w-100">توليد الرابط الآن</button>
            </form>
            
            <?php if ($shared_link): ?>
                <div class="mt-4 pt-3 border-top">
                    <label class="form-label fw-bold text-success">الرابط الذي تم توليده:</label>
                    <div class="token-link">
                        <?php echo htmlspecialchars($shared_link); ?>
                    </div>
                    <button class="btn btn-sm btn-outline-secondary mt-2" onclick="document.execCommand('copy', false, '<?php echo $shared_link; ?>')">نسخ الرابط</button>
                    <a href="<?php echo htmlspecialchars($shared_link); ?>" target="_blank" class="btn btn-sm btn-outline-primary mt-2">فتح الرابط</a>
                </div>
            <?php endif; ?>
        </div>

        <!-- قسم الروابط النشطة الحالية (مع خيار الحذف) -->
        <div class="card p-4 bg-white">
            <h3 class="card-title mb-4 text-dark">الروابط النشطة الحالية</h3>
             <?php if (!empty($current_links)): ?>
                <div class="table-responsive">
                    <table class="table table-striped table-hover">
                        <thead>
                            <tr>
                                <th>السجل</th>
                                <th>الصلاحية</th>
                                <th>ينتهي في</th>
                                <th>الرابط</th>
                                <th>الإجراء</th> <!-- عمود جديد للإجراءات -->
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($current_links as $link): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($link['title']); ?></td>
                                <td>
                                    <span class="badge text-bg-<?php echo $link['access_level'] == 'edit' ? 'danger' : 'success'; ?>">
                                        <?php echo $link['access_level'] == 'edit' ? 'تعديل' : 'قراءة فقط'; ?>
                                    </span>
                                </td>
                                <td><?php echo htmlspecialchars($link['expires_at']); ?></td>
                                <td>
                                    <a href="<?php echo $base_url . dirname($_SERVER['PHP_SELF']) . "/view_shared.php?token=" . $link['share_token']; ?>" target="_blank" class="btn btn-sm btn-outline-info">عرض الرابط</a>
                                </td>
                                <td>
                                    <!-- نموذج الحذف -->
                                    <form method="post" action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>" onsubmit="return confirm('هل أنت متأكد من رغبتك في إلغاء هذا الرابط؟ لن يعود صالحاً للاستخدام.');">
                                        <input type="hidden" name="action" value="delete_link">
                                        <input type="hidden" name="link_id" value="<?php echo $link['id']; ?>">
                                        <button type="submit" class="btn btn-sm btn-outline-danger">إلغاء 🗑️</button>
                                    </form>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <div class="alert alert-info text-center">لا توجد روابط مشاركة نشطة حالياً.</div>
            <?php endif; ?>
        </div>

    </div>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // دالة نسخ الرابط باستخدام document.execCommand لضمان التوافقية
        function copyToClipboard(text) {
            const textarea = document.createElement('textarea');
            textarea.value = text;
            document.body.appendChild(textarea);
            textarea.select();
            try {
                document.execCommand('copy');
                // لا تستخدم alert()
            } catch (err) {
                console.error('Failed to copy text: ', err);
            }
            document.body.removeChild(textarea);
        }
        
        // استبدال onclick في الزر
        document.addEventListener('DOMContentLoaded', function() {
            const copyButton = document.querySelector('.btn-outline-secondary');
            if (copyButton) {
                 // استبدال دالة النسخ لتجنب مشكلة الـ onclick المباشر في بعض البيئات
                const linkToCopy = copyButton.getAttribute('onclick').match(/'([^']*)'/)[1];
                copyButton.onclick = function() {
                    copyToClipboard(linkToCopy);
                    // يمكنك إضافة رسالة نجاح بسيطة هنا إذا أردت
                    // مثال: copyButton.textContent = 'تم النسخ!';
                };
            }
        });
    </script>
</body>
</html>
