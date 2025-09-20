<?php
session_start();
require 'config.php';

// Проверка авторизации
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

// Функция для назначения сотрудников
function assignEmployees($conn, $request_id, $station, $limit) {
    $stmt = $conn->prepare("
        SELECT id FROM employees 
        WHERE station = ? AND is_active = TRUE 
          AND (current_request_id IS NULL OR current_request_id = 0)
        LIMIT ?
    ");
    $stmt->bind_param("si", $station, $limit);
    $stmt->execute();
    $result = $stmt->get_result();
    
    $assigned = 0;
    while ($row = $result->fetch_assoc()) {
        try {
            // Назначаем сотрудника на заявку
            $conn->query("INSERT INTO assignments (request_id, employee_id) VALUES ($request_id, {$row['id']})");
            $conn->query("UPDATE employees SET current_request_id = $request_id WHERE id = {$row['id']}");
            $assigned++;
        } catch (Exception $e) {
            error_log("Ошибка назначения сотрудника: " . $e->getMessage());
        }
    }
    
    return $assigned;
}

// Функция для получения ближайших станций
function getNearbyStations($station) {
    $station_relations = [
        'Новые Черемушки' => ['Профсоюзная', 'Академическая', 'Озерная', 'Саларьево'],
        'Профсоюзная' => ['Новые Черемушки', 'Академическая', 'Озерная', 'Саларьево'],
        'Академическая' => ['Профсоюзная', 'Новые Черемушки', 'Озерная', 'Саларьево'],
        'Озерная' => ['Академическая', 'Профсоюзная', 'Саларьево', 'Новые Черемушки'],
        'Саларьево' => ['Озерная', 'Академическая', 'Профсоюзная', 'Новые Черемушки']
    ];
    return $station_relations[$station] ?? [];
}

// Функция для сохранения уведомления
function storeDelayedNotification($user_id, $request_id) {
    if (!file_exists('notifications')) {
        mkdir('notifications', 0777, true);
    }
    file_put_contents(
        "notifications/$user_id.$request_id.json", 
        json_encode([
            'created_at' => time(),
            'request_id' => $request_id,
            'user_id' => $user_id,
            'status' => 'pending'
        ])
    );
}

// Основная обработка формы
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Валидация данных
    $required_fields = ['type', 'start_station', 'end_station', 'time'];
    foreach ($required_fields as $field) {
        if (empty($_POST[$field])) {
            die("Не заполнено обязательное поле: $field");
        }
    }

    $user_id = $_SESSION['user_id'];
    $type = $_POST['type'];
    $start_station = $_POST['start_station'];
    $end_station = $_POST['end_station'];
    $request_time = $_POST['time'];
    $has_luggage = isset($_POST['has_luggage']) ? 1 : 0;

    // Определение требуемого количества сотрудников
    if ($type == 'wheelchair') {
        $required_employees = rand(2, 4);
    } else {
        $required_employees = $has_luggage ? 2 : 1;
    }

    try {
        $conn->begin_transaction();

        // Создание заявки
        $stmt = $conn->prepare("INSERT INTO requests 
                              (user_id, request_type, start_station, end_station, 
                               request_time, required_employees, has_luggage, status) 
                              VALUES (?, ?, ?, ?, ?, ?, ?, 'new')");
        $stmt->bind_param("issssii", $user_id, $type, $start_station, $end_station, 
                         $request_time, $required_employees, $has_luggage);
        
        if (!$stmt->execute()) {
            throw new Exception("Ошибка создания заявки: " . $conn->error);
        }

        $request_id = $conn->insert_id;
        
        // Первичное назначение сотрудников
        $assigned_count = assignEmployees($conn, $request_id, $start_station, $required_employees);
        
        // Доназначение с других станций при необходимости
        if ($assigned_count < $required_employees) {
            $needed = $required_employees - $assigned_count;
            $nearby_stations = getNearbyStations($start_station);
            
            foreach ($nearby_stations as $station) {
                if ($needed <= 0) break;
                $new_assignees = assignEmployees($conn, $request_id, $station, $needed);
                $assigned_count += $new_assignees;
                $needed -= $new_assignees;
            }
        }
        
        // Финализация статуса
        $status = ($assigned_count >= $required_employees) ? 'assigned' : 'pending';
        $update_stmt = $conn->prepare("UPDATE requests SET status = ? WHERE id = ?");
        $update_stmt->bind_param("si", $status, $request_id);
        
        if (!$update_stmt->execute()) {
            throw new Exception("Ошибка обновления статуса: " . $conn->error);
        }

        $conn->commit();
        
        // Подготовка уведомления
        storeDelayedNotification($user_id, $request_id);
        
        header("Location: view.php?request_id=$request_id");
        exit();

    } catch (Exception $e) {
        $conn->rollback();
        error_log("Ошибка обработки заявки: " . $e->getMessage());
        die("Произошла ошибка при обработке вашей заявки. Пожалуйста, попробуйте позже.");
    }
} else {
    header("Location: create.php");
    exit();
}
?>