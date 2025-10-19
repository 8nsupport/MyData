<?php
// view_shared.php - عرض السجل المشترك عبر رمز مؤقت

require_once 'db_connect.php';
require_once 'logger.php'; 

$message = '';
$record = null;
$access_level = 'none';
$token = $_GET['token'] ?? '';

if (empty($token)) {
    $message = "<div class='alert alert-danger'>رمز المشاركة مفقود.</div>";
} else {
    // 1. التحقق من الرمز وتاريخ الانتهاء
    $sql_link = "SELECT sl.*, r.title, r.description, r.category, r.data_value, r.is_important, r.frequency, r.is_completed, r.due_date 
                 FROM share_links sl
                 JOIN records r ON sl.record_id = r.id
                 WHERE sl.share_token = ? AND sl.expires_at > NOW()";
    
    if ($stmt_link = $conn->prepare($sql_link)) {
        $stmt_link->bind_param("s", $token);
        $stmt_link->execute();
        $result_link = $stmt_link->get_result();
        
        if ($result_link->num_rows == 1) {
            $link_data = $result_link->fetch_assoc();
            $record = $link_data;
            $access_level = $link_data['access_level'];
            $record_id = $link_data['record_id'];

            // تسجيل عملية الوصول (سجل متعمق)
            log_action('ACCESS', 'تم الوصول إلى السجل ID:' . $record_id . ' عبر رابط مؤقت. الصلاحية: ' . $access_level, 'VIEW_SHARED.PHP');

            // 2. معالجة التعديل إذا كانت الصلاحية "edit"
            if ($_SERVER["REQUEST_METHOD"] == "POST" && $access_level == 'edit') {
                $new_title = $conn->real_escape_string($_POST['title']);
                $new_description = $conn->real_escape_string($_POST['description']);
                
                $sql_update = "UPDATE records SET title = ?, description = ? WHERE id = ?";
                if ($stmt_update = $conn->prepare($sql_update)) {
                    $stmt_update->bind_param("ssi", $new_title, $new_description, $record_id);
                    if ($stmt_update->execute()) {
                        $message = "<div class='alert alert-success'>تم تحديث السجل بنجاح عبر الرابط المشترك!</div>";
                        
                        // تسجيل التعديل (سجل متعمق)
                        $changes = [
                            'العنوان' => ['old' => $record['title'], 'new' => $new_title],
                            'الوصف' => ['old' => $record['description'], 'new' => $new_description],
                        ];
                        log_action('SHARED_EDIT', 'تم تعديل السجل ID:' . $record_id . ' بعنوان: ' . $new_title, 'VIEW_SHARED.PHP', $changes);

                        // تحديث بيانات السجل للعرض
                        $record['title'] = $new_title;
                        $record['description'] = $new_description;

                    } else {
                        $message = "<div class='alert alert-danger'>خطأ في التحديث: " . $stmt_update->error . "</div>";
                    }
                    $stmt_update->close();
                }
            }
        } else {
            $message = "<div class='alert alert-danger'>رمز المشاركة غير صالح أو انتهت صلاحيته.</div>";
        }
        $stmt_link->close();
    }
}
$conn->close();
?>

<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>سجل مشترك (<?php echo $access_level == 'edit' ? 'تعديل' : 'قراءة فقط'; ?>) | Ali Data</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.rtl.min.css">
    <style>
        body { background-color: #f8f9fa; } 
        .card { border: none; border-radius: 1rem; box-shadow: 0 4px 12px rgba(0 0 0 / 0.1); }
        .readonly-field { background-color: #e9ecef; }
    </style>
</head>
<body>
    <div class="container my-5" style="max-width: 800px;">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h1 class="display-5 text-dark">عرض سجل مشترك (<?php echo $access_level == 'edit' ? 'تعديل متاح' : 'قراءة فقط'; ?>)</h1>
            <a href="index.php" class="btn btn-primary btn-lg">العودة للرئيسية</a>
        </div>
        
        <?php echo $message; ?>

        <?php if ($record): ?>
        <div class="card p-4 mb-5 bg-white">
            <h3 class="card-title mb-4">السجل: <?php echo htmlspecialchars($record['title']); ?></h3>
            
            <form action="view_shared.php?token=<?php echo htmlspecialchars($token); ?>" method="post">
                
                <div class="mb-3">
                    <label for="title" class="form-label">العنوان</label>
                    <input type="text" class="form-control <?php echo $access_level == 'read_only' ? 'readonly-field' : ''; ?>" id="title" name="title" value="<?php echo htmlspecialchars($record['title']); ?>" <?php echo $access_level == 'read_only' ? 'readonly' : ''; ?>>
                </div>

                <div class="mb-3">
                    <label for="description" class="form-label">الوصف التفصيلي</label>
                    <textarea class="form-control <?php echo $access_level == 'read_only' ? 'readonly-field' : ''; ?>" id="description" name="description" rows="5" <?php echo $access_level == 'read_only' ? 'readonly' : ''; ?>><?php echo htmlspecialchars($record['description']); ?></textarea>
                </div>
                
                <div class="row g-3 mb-4">
                    <div class="col-md-4">
                        <label class="form-label">التصنيف</label>
                        <input type="text" class="form-control readonly-field" value="<?php echo htmlspecialchars($record['category']); ?>" readonly>
                    </div>
                     <div class="col-md-4">
                        <label class="form-label">التكرار</label>
                        <input type="text" class="form-control readonly-field" value="<?php echo htmlspecialchars($record['frequency']); ?>" readonly>
                    </div>
                     <div class="col-md-4">
                        <label class="form-label">الأهمية</label>
                        <input type="text" class="form-control readonly-field" value="<?php echo $record['is_important'] ? 'مهم' : 'عادي'; ?>" readonly>
                    </div>
                </div>

                <?php if ($access_level == 'edit'): ?>
                    <button type="submit" class="btn btn-success btn-lg mt-3">حفظ التعديلات المشتركة</button>
                <?php else: ?>
                    <div class="alert alert-warning text-center">لا تمتلك صلاحية التعديل على هذا الرابط.</div>
                <?php endif; ?>
            </form>
        </div>
        <?php endif; ?>

    </div>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>