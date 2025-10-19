<?php
// logger.php - دالة بسيطة لتسجيل العمليات في ملف app_logs.txt (محدثة للتسجيل المتعمق)

function log_action($action_type, $details, $page = 'N/A', $deep_details = null) {
    // 1. تحديد ملف السجل
    $log_file = 'app_logs.txt';
    
    // 2. تحديد مصدر العملية (IP المستخدم)
    $ip_address = $_SERVER['REMOTE_ADDR'] ?? 'UNKNOWN_IP';
    $user = "System_Admin"; 
    
    // 3. بناء الرسالة التفصيلية
    $detail_message = $details;

    // إضافة التفاصيل العميقة إذا كانت موجودة (مثال: بيانات التعديل)
    if (is_array($deep_details) && !empty($deep_details)) {
        $changes = [];
        foreach ($deep_details as $field => $data) {
            // تنسيق التغييرات: [Field] Old: Value1 -> New: Value2
            $changes[] = sprintf(
                "[%s] القديمة: '%s' -> الجديدة: '%s'",
                $field,
                $data['old'],
                $data['new']
            );
        }
        $detail_message .= " | التغييرات المفصلة: " . implode('; ', $changes);
    }

    // 4. تنسيق رسالة السجل النهائية
    // التنسيق الجديد: [DATE TIME] [USER @ IP] [PAGE] [ACTION]: DETAILS
    $log_entry = sprintf(
        "[%s] [%s @ %s] [%s] [%s]: %s\n",
        date("Y-m-d H:i:s"), // التاريخ والوقت
        $user,
        $ip_address,
        strtoupper($page), // الصفحة التي حدثت فيها العملية
        strtoupper($action_type), // نوع العملية
        $detail_message 
    );
    
    // 5. كتابة السجل في الملف
    file_put_contents($log_file, $log_entry, FILE_APPEND | LOCK_EX);
}