<?php
// edit.php

require_once 'db_connect.php';
require_once 'logger.php'; 

$message = '';
$record_id = 0;
$record = null;

if (isset($_GET['id'])) {
    $record_id = intval($_GET['id']);
    
    // 1. جلب البيانات الحالية للسجل (النسخة القديمة)
    $sql_select = "SELECT * FROM records WHERE id = ?";
    if ($stmt_select = $conn->prepare($sql_select)) {
        $stmt_select->bind_param("i", $record_id);
        $stmt_select->execute();
        $result = $stmt_select->get_result();
        
        if ($result->num_rows == 1) {
            $record = $result->fetch_assoc();
            // حفظ النسخة القديمة للتسجيل لاحقاً
            $old_record = $record; 
        } else {
            $message = "<div class='alert alert-danger'>خطأ: السجل غير موجود.</div>";
            $conn->close();
            exit();
        }
        $stmt_select->close();
    }
}

// معالجة إرسال نموذج التعديل (UPDATE)
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['action']) && $_POST['action'] == 'update' && $record) {
    
    // 2. معالجة وتجهيز المدخلات الجديدة (النسخة الجديدة)
    $new_data = [];
    $new_data['title'] = $conn->real_escape_string($_POST['title']);
    $new_data['description'] = $conn->real_escape_string($_POST['description']);
    $new_data['category'] = $conn->real_escape_string($_POST['category']);
    $new_data['is_important'] = isset($_POST['is_important']) ? 1 : 0; 
    $new_data['frequency'] = $conn->real_escape_string($_POST['frequency']); 
    
    $new_data['data_value'] = filter_var($_POST['data_value'], FILTER_VALIDATE_FLOAT); 
    if ($new_data['data_value'] === false) $new_data['data_value'] = 0.00; 

    $new_data['due_date'] = !empty($_POST['due_date']) ? $conn->real_escape_string($_POST['due_date']) : NULL;
    
    // 3. مقارنة البيانات القديمة بالجديدة لتحديد التغييرات
    $changes_detected = [];
    $fields_to_check = ['title', 'description', 'category', 'is_important', 'frequency', 'data_value', 'due_date'];
    
    foreach ($fields_to_check as $field) {
        $old_val = (string)($old_record[$field] ?? ''); // استخدام القيمة القديمة
        $new_val = (string)($new_data[$field] ?? '');  // استخدام القيمة الجديدة

        // المعالجة الخاصة لحقل is_important ليكون نصي
        if ($field === 'is_important') {
            $old_display = $old_val ? 'مهم' : 'عادي';
            $new_display = $new_val ? 'مهم' : 'عادي';
            
            if ($old_val != $new_val) {
                $changes_detected[ucfirst($field)] = ['old' => $old_display, 'new' => $new_display];
            }
        } 
        // المعالجة العامة للحقول الأخرى
        else if ($old_val !== $new_val) {
             // استخدام أسماء حقول واضحة للسجلات
             $display_field = match($field) {
                'title' => 'العنوان',
                'description' => 'الوصف',
                'category' => 'التصنيف',
                'frequency' => 'التكرار',
                'data_value' => 'القيمة الرقمية',
                'due_date' => 'تاريخ الاستحقاق',
                default => ucfirst($field),
            };

            $changes_detected[$display_field] = ['old' => $old_val, 'new' => $new_val];
        }
    }

    // 4. إجراء التحديث فقط في حال وجود تغييرات
    if (!empty($changes_detected)) {
        // استعلام التحديث
        $sql_update = "UPDATE records SET 
                        title = ?, 
                        description = ?, 
                        category = ?, 
                        is_important = ?, 
                        frequency = ?, 
                        data_value = ?, 
                        due_date = ? 
                       WHERE id = ?";
                       
        if ($stmt_update = $conn->prepare($sql_update)) {
            $stmt_update->bind_param("sssisdsi", 
                $new_data['title'], 
                $new_data['description'], 
                $new_data['category'], 
                $new_data['is_important'], 
                $new_data['frequency'], 
                $new_data['data_value'], 
                $new_data['due_date'], 
                $record_id
            );

            if ($stmt_update->execute()) {
                $message = "<div class='alert alert-success'>تم تحديث السجل بنجاح! تم تغيير " . count($changes_detected) . " حقل.</div>";
                
                // ✅ تسجيل عملية التعديل المتعمقة
                log_action(
                    'EDIT', 
                    'تم تعديل السجل ID:' . $record_id . ' - العنوان: ' . $new_data['title'],
                    'EDIT.PHP', // الصفحة
                    $changes_detected // التفاصيل العميقة
                );
                
                // إعادة تحميل البيانات المُحدثة (لتظهر في النموذج)
                $record = array_merge($record, $new_data); 
                
            } else {
                $message = "<div class='alert alert-danger'>خطأ في التحديث: " . $stmt_update->error . "</div>";
            }
            $stmt_update->close();
        }
    } else {
         $message = "<div class='alert alert-info'>لم يتم إجراء أي تغييرات على السجل.</div>";
    }
}

$conn->close();
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>تعديل السجل #<?php echo $record_id; ?> | Ali Data</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.rtl.min.css">
    <style>
        body { background-color: #f8f9fa; } 
        .card { border: none; border-radius: 1rem; box-shadow: 0 4px 12px rgba(0,0,0,0.1); }
    </style>
</head>
<body>
    <div class="container my-5" style="max-width: 800px;">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h1 class="display-5 text-dark">تعديل السجل #<?php echo $record_id; ?></h1>
            <a href="index.php" class="btn btn-primary btn-lg">العودة للرئيسية</a>
        </div>
        
        <?php echo $message; ?>

        <?php if ($record): ?>
        <div class="card p-4 mb-5 bg-white">
            <h3 class="card-title mb-4">بيانات السجل الحالي: <?php echo htmlspecialchars($record['title']); ?></h3>
            <form action="edit.php?id=<?php echo $record_id; ?>" method="post">
                <input type="hidden" name="action" value="update">
                
                <div class="row g-3 mb-3">
                    <div class="col-md-6">
                        <label for="title" class="form-label">العنوان (مختصر)</label>
                        <input type="text" class="form-control" id="title" name="title" value="<?php echo htmlspecialchars($record['title']); ?>" required>
                    </div>
                    <div class="col-md-6">
                        <label for="category" class="form-label">التصنيف</label>
                        <input type="text" class="form-control" id="category" name="category" value="<?php echo htmlspecialchars($record['category']); ?>" required>
                    </div>
                </div>

                <div class="mb-3">
                    <label for="description" class="form-label">الوصف التفصيلي</label>
                    <textarea class="form-control" id="description" name="description" rows="3"><?php echo htmlspecialchars($record['description']); ?></textarea>
                </div>
                
                <div class="row g-3 mb-4">
                    <div class="col-md-4">
                        <label for="frequency_add" class="form-label">تكرار المهمة</label>
                        <select class="form-select" id="frequency_add" name="frequency" required>
                            <option value="Daily" <?php echo ($record['frequency'] == 'Daily') ? 'selected' : ''; ?>>يومي</option>
                            <option value="Weekly" <?php echo ($record['frequency'] == 'Weekly') ? 'selected' : ''; ?>>أسبوعي</option>
                            <option value="Monthly" <?php echo ($record['frequency'] == 'Monthly') ? 'selected' : ''; ?>>شهري</option>
                            <option value="Other" <?php echo ($record['frequency'] == 'Other') ? 'selected' : ''; ?>>أخرى/غير محدد</option>
                        </select>
                    </div>
                    
                    <div class="col-md-4">
                        <label for="due_date_add" class="form-label">تاريخ الاستحقاق</label>
                        <input type="date" class="form-control" id="due_date_add" name="due_date" value="<?php echo htmlspecialchars($record['due_date']); ?>">
                    </div>
                    
                    <div class="col-md-4">
                        <label for="data_value_add" class="form-label">قيمة رقمية</label>
                        <input type="number" step="0.01" class="form-control" id="data_value_add" name="data_value" value="<?php echo htmlspecialchars($record['data_value']); ?>">
                    </div>
                </div>
                
                <div class="col-12 mt-4">
                    <div class="form-check form-switch">
                        <input class="form-check-input" type="checkbox" role="switch" id="is_important_add" name="is_important" <?php echo $record['is_important'] ? 'checked' : ''; ?>>
                        <label class="form-check-label" for="is_important_add">تحديد كـ "سجل مهم" (أولوية عالية)</label>
                    </div>
                </div>
                
                <div class="d-flex justify-content-between mt-4 pt-3 border-top">
                    <button type="submit" class="btn btn-warning btn-lg">حفظ التعديلات</button>
                    <a href="files.php?record_id_filter=<?php echo $record_id; ?>" class="btn btn-dark btn-lg">إدارة الملفات المرفقة</a>
                </div>
            </form>
        </div>
        <?php endif; ?>

    </div>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>