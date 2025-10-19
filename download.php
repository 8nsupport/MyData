<?php
require_once 'db_connect.php';

// ----------------------------------------------------
// 1. جلب بيانات الملف
// ----------------------------------------------------
if(isset($_REQUEST['id'])){
    $file_id = intval($_REQUEST['id']);
    
    $sql = "SELECT file_name, file_path, file_size, is_private, file_password FROM attachments WHERE id = ?";
    if($stmt = $conn->prepare($sql)){
        $stmt->bind_param("i", $file_id);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if($result->num_rows == 1){
            $file_data = $result->fetch_assoc();
            $file_path = $file_data['file_path'];
            $file_name = $file_data['file_name'];
            $hashed_password = $file_data['file_password'];
            $is_private = $file_data['is_private'];
            
            $stmt->close();
            
            // ----------------------------------------------------
            // 2. التحقق من كلمة المرور إذا كانت موجودة
            // ----------------------------------------------------
            
            $password_needed = !empty($hashed_password);
            $access_granted = false;
            $error_message = '';
            
            if ($password_needed) {
                // إذا تم إرسال كلمة المرور عبر نموذج POST
                if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['password'])) {
                    $submitted_password = $_POST['password'];
                    
                    // استخدام دالة التحقق الآمنة من PHP
                    if (password_verify($submitted_password, $hashed_password)) {
                        $access_granted = true; // تم منح الصلاحية
                    } else {
                        $error_message = '<div class="alert alert-danger text-center">كلمة المرور غير صحيحة. حاول مرة أخرى.</div>';
                    }
                }
            } else {
                // إذا لم يكن هناك كلمة مرور (ملف عام)، يتم منح الصلاحية مباشرة
                $access_granted = true;
            }
            
            // ----------------------------------------------------
            // 3. تنفيذ التحميل أو عرض نموذج كلمة المرور
            // ----------------------------------------------------

            if ($access_granted) {
                // إذا كان الملف موجودًا ومُصرح بالوصول
                if(file_exists($file_path)){
                    // إرسال رأسيات HTTP لدفع الملف إلى المتصفح
                    header('Content-Description: File Transfer');
                    header('Content-Type: application/octet-stream');
                    header('Content-Disposition: attachment; filename="' . $file_name . '"');
                    header('Expires: 0');
                    header('Cache-Control: must-revalidate');
                    header('Pragma: public');
                    header('Content-Length: ' . filesize($file_path));
                    
                    ob_clean();
                    flush();
                    readfile($file_path);
                    exit;
                } else {
                    die("عفواً، لم يتم العثور على الملف على الخادم.");
                }
            }
            
            // ----------------------------------------------------
            // 4. عرض نموذج طلب كلمة المرور إذا لزم الأمر
            // ----------------------------------------------------

            if ($password_needed && !$access_granted) {
                echo '<!DOCTYPE html>
                <html lang="ar" dir="rtl">
                <head>
                    <meta charset="UTF-8">
                    <title>كلمة مرور الملف</title>
                    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.rtl.min.css">
                    <style>
                        body { background-color: #f8f9fa; display: flex; justify-content: center; align-items: center; height: 100vh; } 
                        .card { max-width: 400px; padding: 20px; box-shadow: 0 4px 12px rgba(0,0,0,0.1); }
                    </style>
                </head>
                <body>
                    <div class="card">
                        <h4 class="card-title text-center text-danger mb-4">الملف محمي بكلمة مرور 🔒</h4>
                        ' . $error_message . '
                        <form action="download.php?id=' . $file_id . '" method="post">
                            <div class="mb-3">
                                <label for="password" class="form-label">الرجاء إدخال كلمة المرور للملف:</label>
                                <input type="password" class="form-control" id="password" name="password" required>
                            </div>
                            <button type="submit" class="btn btn-danger w-100">تحميل الملف</button>
                        </form>
                    </div>
                </body>
                </html>';
                exit;
            }

        } else {
            die("لم يتم العثور على أي ملف بهذا المعرف.");
        }
    }
} else {
    header("Location: files.php");
    exit;
}
$conn->close();
?>