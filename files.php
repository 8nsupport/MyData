<?php
require_once 'db_connect.php';

$message = '';

// ----------------------------------------------------
// 1. معالجة طلب تحميل الملفات
// ----------------------------------------------------
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['action']) && $_POST['action'] == 'upload') {
    $record_id = intval($_POST['record_id']);
    $is_private = isset($_POST['is_private']) ? 1 : 0;
    $file_password = $_POST['file_password'] ?? ''; // جلب كلمة المرور

    $hashed_password = NULL;
    // يتم تشفير كلمة المرور فقط إذا تم إدخالها
    if (!empty($file_password)) {
        $hashed_password = password_hash($file_password, PASSWORD_DEFAULT);
        // لزيادة الأمان، يتم تفعيل السرية تلقائياً إذا تم تعيين كلمة مرور
        $is_private = 1; 
    }
    
    if (isset($_FILES['file']) && $_FILES['file']['error'] == 0 && $record_id > 0) {
        
        $target_dir = "secure_uploads/"; 
        $original_file_name = basename($_FILES["file"]["name"]);
        $file_extension = pathinfo($original_file_name, PATHINFO_EXTENSION);
        
        $unique_file_name = uniqid() . '_' . time() . '.' . $file_extension;
        $target_file = $target_dir . $unique_file_name;
        $file_size = $_FILES["file"]["size"];
        
        if (move_uploaded_file($_FILES["file"]["tmp_name"], $target_file)) {
            
            // تحديث SQL لإضافة file_password
            $sql = "INSERT INTO attachments (record_id, file_name, file_path, file_size, is_private, file_password) VALUES (?, ?, ?, ?, ?, ?)";
            if ($stmt = $conn->prepare($sql)) {
                // إضافة النوع string لـ $hashed_password
                $stmt->bind_param("issiis", $record_id, $original_file_name, $target_file, $file_size, $is_private, $hashed_password);
                if ($stmt->execute()) {
                    $message = "<div class='alert alert-success'>تم تحميل الملف '$original_file_name' وحفظه بنجاح! كلمة المرور مشفرة.</div>";
                } else {
                    $message = "<div class='alert alert-danger'>خطأ في حفظ بيانات الملف في قاعدة البيانات: " . $stmt->error . "</div>";
                }
                $stmt->close();
            }
        } else {
            $message = "<div class='alert alert-danger'>حدث خطأ أثناء نقل الملف إلى الخادم. تحقق من صلاحيات المجلد (777 مؤقتاً).</div>";
        }
    } else {
        $message = "<div class='alert alert-warning'>الرجاء اختيار ملف وتحديد سجل صحيح.</div>";
    }
}

// ----------------------------------------------------
// معالجة طلب حذف الملف (بدون تغيير)
// ----------------------------------------------------
if (isset($_GET['action']) && $_GET['action'] == 'delete_file' && isset($_GET['file_id'])) {
    // ... الكود كما هو ...
    // حذف الملف الفعلي من الخادم
    $file_id = intval($_GET['file_id']);
    
    $sql_get = "SELECT file_path FROM attachments WHERE id = ?";
    if ($stmt_get = $conn->prepare($sql_get)) {
        $stmt_get->bind_param("i", $file_id);
        $stmt_get->execute();
        $result = $stmt_get->get_result();
        
        if ($result->num_rows == 1) {
            $row = $result->fetch_assoc();
            $file_path = $row['file_path'];
            
            $sql_delete = "DELETE FROM attachments WHERE id = ?";
            if ($stmt_delete = $conn->prepare($sql_delete)) {
                $stmt_delete->bind_param("i", $file_id);
                if ($stmt_delete->execute()) {
                    if (file_exists($file_path)) {
                        unlink($file_path); 
                        $message = "<div class='alert alert-info'>تم حذف الملف بنجاح.</div>";
                    } else {
                        $message = "<div class='alert alert-warning'>تم حذف السجل من القاعدة، لكن الملف لم يوجد على الخادم.</div>";
                    }
                }
                $stmt_delete->close();
            }
        }
        $stmt_get->close();
    }
    header("Location: files.php");
    exit();
}

// ----------------------------------------------------
// جلب السجلات وقائمة الملفات (مع إضافة فلترة اختيارية)
// ----------------------------------------------------
$records_list = [];
$sql_records = "SELECT id, title FROM records ORDER BY id DESC";
$result_records = $conn->query($sql_records);
if ($result_records) {
    while($row = $result_records->fetch_assoc()) {
        $records_list[] = $row;
    }
}

$attachments = [];
$filter_clause = "";
if (isset($_GET['record_id_filter']) && intval($_GET['record_id_filter']) > 0) {
    $filter_id = intval($_GET['record_id_filter']);
    $filter_clause = " WHERE a.record_id = {$filter_id} ";
    $message .= "<div class='alert alert-info'>تمت تصفية الملفات حسب السجل ID: {$filter_id}</div>";
}


$sql_attachments = "SELECT a.*, r.title AS record_title 
                    FROM attachments a
                    JOIN records r ON a.record_id = r.id
                    $filter_clause
                    ORDER BY a.uploaded_at DESC";
$result_attachments = $conn->query($sql_attachments);

if ($result_attachments) {
    while($row = $result_attachments->fetch_assoc()) {
        $attachments[] = $row;
    }
}

$conn->close();
?>

<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>إدارة الملفات السرية | Ali Data&Information</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.rtl.min.css">
    <style>
        body { background-color: #f8f9fa; } 
        .card { border: none; border-radius: 1rem; box-shadow: 0 4px 12px rgba(0,0,0,0.1); }
    </style>
</head>
<body>
    <div class="container my-5">
        <div class="d-flex justify-content-between align-items-center mb-5">
            <h1 class="display-4 text-dark">إدارة الملفات والمرفقات 📁</h1>
            <a href="index.php" class="btn btn-outline-primary btn-lg">العودة للرئيسية</a>
        </div>
        
        <?php echo $message; ?>

        <div class="card p-4 mb-5 bg-light">
            <h3 class="card-title mb-4">رفع ملف جديد</h3>
            <form action="files.php" method="post" enctype="multipart/form-data">
                <input type="hidden" name="action" value="upload">
                <div class="row g-3">
                    
                    <div class="col-md-4">
                        <label for="file" class="form-label">اختر الملف</label>
                        <input type="file" class="form-control" id="file" name="file" required>
                    </div>

                    <div class="col-md-3">
                        <label for="record_id" class="form-label">ربط بسجل بيانات</label>
                        <select class="form-select" id="record_id" name="record_id" required>
                            <option value="">اختر السجل المرتبط...</option>
                            <?php foreach ($records_list as $record): ?>
                                <option value="<?php echo $record['id']; ?>">
                                    ID: <?php echo $record['id'] . ' - ' . htmlspecialchars($record['title']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="col-md-3">
                        <label for="file_password" class="form-label text-danger fw-bold">كلمة المرور للملف (اختياري)</label>
                        <input type="password" class="form-control" id="file_password" name="file_password" placeholder="اترك فارغًا للملفات العامة">
                        <small class="text-muted">إذا أدخلت كلمة مرور، يصبح الملف سرياً تلقائيًا.</small>
                    </div>
                    
                    <div class="col-md-2 d-flex align-items-center pt-4">
                         <div class="form-check form-switch">
                            <input class="form-check-input" type="checkbox" role="switch" id="is_private" name="is_private">
                            <label class="form-check-label" for="is_private">ملف سري/خاص 🔒</label>
                        </div>
                    </div>
                </div>
                <button type="submit" class="btn btn-primary mt-4">رفع وحفظ الملف</button>
            </form>
        </div>

        <h2 class="mb-4 mt-5">جميع الملفات المرفوعة (<?php echo count($attachments); ?>)</h2>
        <div class="data-table mb-5">
            <table class="table table-hover table-striped">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>اسم الملف</th>
                        <th>الحماية</th>
                        <th>حجم الملف</th>
                        <th>مرتبط بالسجل</th>
                        <th>تاريخ الرفع</th>
                        <th>الإجراءات</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!empty($attachments)): ?>
                    <?php foreach ($attachments as $file): ?>
                    <tr>
                        <td><?php echo $file['id']; ?></td>
                        <td>
                            <?php echo htmlspecialchars($file['file_name']); ?>
                        </td>
                        <td>
                            <?php if (!empty($file['file_password'])): ?>
                                <span class="badge text-bg-danger">بكلمة مرور 🔑</span>
                            <?php elseif ($file['is_private']): ?>
                                <span class="badge text-bg-warning">سري 🔒</span>
                            <?php else: ?>
                                <span class="badge text-bg-success">عام</span>
                            <?php endif; ?>
                        </td>
                        <td><?php echo round($file['file_size'] / 1024, 2) . ' KB'; ?></td>
                        <td>
                            <span class="badge text-bg-info">ID: <?php echo $file['record_id']; ?></span>
                            <?php echo htmlspecialchars($file['record_title']); ?>
                        </td>
                        <td><?php echo date('Y-m-d H:i', strtotime($file['uploaded_at'])); ?></td>
                        <td>
                            <a href="download.php?id=<?php echo $file['id']; ?>" class="btn btn-sm btn-primary me-1">تحميل</a>
                            <a href="files.php?action=delete_file&file_id=<?php echo $file['id']; ?>" 
                               class="btn btn-sm btn-danger" 
                               onclick="return confirm('هل أنت متأكد من حذف هذا الملف؟')">حذف</a>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                    <?php else: ?>
                    <tr><td colspan="7" class="text-center text-muted">لم يتم رفع أي ملفات بعد.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

    </div>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>