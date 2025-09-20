<?php
session_start();
require 'config.php';

if (!isset($_SESSION['user_id'])) {
    header("HTTP/1.1 403 Forbidden");
    exit();
}

$user_id = $_SESSION['user_id'];
$request_id = $_GET['request_id'] ?? 0;

// Проверяем наличие уведомления
$notification_file = "notifications/$user_id.$request_id.json";
if (file_exists($notification_file)) {
    $data = json_decode(file_get_contents($notification_file), true);
    
    if ($data['status'] == 'pending' && (time() - $data['created_at']) > 5) {
        // Проверяем изменения в назначениях
        $original = $conn->query("
            SELECT GROUP_CONCAT(e.id) as original_employees 
            FROM assignments a
            JOIN employees e ON a.employee_id = e.id
            WHERE a.request_id = $request_id
              AND a.assigned_at <= FROM_UNIXTIME({$data['created_at']})
        ")->fetch_assoc()['original_employees'];
        
        $current = $conn->query("
            SELECT GROUP_CONCAT(e.id) as current_employees
            FROM assignments a
            JOIN employees e ON a.employee_id = e.id
            WHERE a.request_id = $request_id
        ")->fetch_assoc()['current_employees'];
        
        if ($original != $current) {
            $data['status'] = 'completed';
            $data['message'] = 'Состав сопровождающих был изменен';
            file_put_contents($notification_file, json_encode($data));
            
            echo json_encode([
                'has_notification' => true,
                'message' => $data['message'],
                'original_employees' => $original ? explode(',', $original) : [],
                'current_employees' => explode(',', $current)
            ]);
            exit();
        }
    }
}

echo json_encode(['has_notification' => false]);
?>