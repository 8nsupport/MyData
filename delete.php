<?php
// delete.php

require_once 'db_connect.php';
// ✅ تضمين ملف التسجيل الجديد
require_once 'logger.php'; 

if (isset($_GET['id'])) {
    $id = intval($_GET['id']);

    // جلب عنوان السجل للتسجيل قبل الحذف
    $title = '';
    $sql_fetch_title = "SELECT title FROM records WHERE id = ?";
    if ($stmt_title = $conn->prepare($sql_fetch_title)) {
        $stmt_title->bind_param("i", $id);
        $stmt_title->execute();
        $result = $stmt_title->get_result();
        if ($result->num_rows == 1) {
            $row = $result->fetch_assoc();
            $title = $row['title'];
        }
        $stmt_title->close();
    }
    
    $sql = "DELETE FROM records WHERE id = ?";
    if ($stmt = $conn->prepare($sql)) {
        $stmt->bind_param("i", $id);
        if ($stmt->execute()) {
            
            // ✅ تسجيل عملية الحذف
            log_action('DELETE', 'تم حذف السجل ID:' . $id . ' - العنوان المحذوف: ' . $title, 'DELETE.PHP');
            
            // إعادة التوجيه للرئيسية برسالة نجاح (يمكن إضافتها عبر الجلسة)
            header("Location: index.php?message=deleted");
            exit();
        } else {
            echo "خطأ في حذف السجل: " . $stmt->error;
        }
        $stmt->close();
    }
}

$conn->close();
?>