<?php
// إعدادات الاتصال بقاعدة البيانات
define('DB_SERVER', 'localhost');
define('DB_USERNAME', 'root'); // اسم المستخدم الافتراضي
define('DB_PASSWORD', '');     // كلمة المرور الافتراضية
define('DB_NAME', 'ali_data_db');

// محاولة الاتصال بـ MySQL
$conn = new mysqli(DB_SERVER, DB_USERNAME, DB_PASSWORD, DB_NAME);

// التحقق من الاتصال
if ($conn->connect_error) {
    die("فشل الاتصال: " . $conn->connect_error);
}

// تعيين ترميز الأحرف (مهم لدعم اللغة العربية)
$conn->set_charset("utf8mb4");
?>