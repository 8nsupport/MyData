<?php
// complete.php

require_once 'db_connect.php';
// ✅ تضمين ملف التسجيل الجديد
require_once 'logger.php'; 

if (isset($_GET['id']) && isset($_GET['status'])) {
    $id = intval($_GET['id']);
    $status = intval($_GET['status']); // 1 for complete, 0 for uncomplete

    // جلب عنوان السجل للتسجيل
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
    
    $sql = "UPDATE records SET is_completed = ? WHERE id = ?";
    if ($stmt = $conn->prepare($sql)) {
        $stmt->bind_param("ii", $status, $id);
        if ($stmt->execute()) {
            
            if ($status == 1) {
                // ✅ تسجيل عملية الإنجاز
                log_action('COMPLETE', 'تم إنجاز المهمة ID:' . $id . ' - العنوان: ' . $title, 'COMPLETE.PHP');
            } else {
                // ✅ تسجيل عملية الاستعادة
                log_action('UNCOMPLETE', 'تم استعادة المهمة ID:' . $id . ' - العنوان: ' . $title, 'COMPLETE.PHP');
            }
            
            // إعادة التوجيه للرئيسية
            header("Location: index.php");
            exit();
        } else {
            echo "خطأ: " . $stmt->error;
        }
        $stmt->close();
    }
}

$conn->close();
?>