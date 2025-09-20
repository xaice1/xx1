<?php
session_start();
require 'config.php';

// Проверка авторизации сотрудника
if (!isset($_SESSION['employee_id'])) {
    header("Location: employee_login.php");
    exit();
}

// Проверка соединения с БД
if (!isset($conn) || $conn->connect_error) {
    die("Ошибка подключения к базе данных. Пожалуйста, попробуйте позже.");
}

// Обработка изменения статуса заявки
if (isset($_POST['new_status'])) {
    $request_id = (int)$_POST['request_id'];
    $new_status = $_POST['new_status'];

    try {
        $stmt = $conn->prepare("UPDATE requests SET status = ? WHERE id = ?");
        $stmt->bind_param("si", $new_status, $request_id);
        $stmt->execute();

        // Если заявка завершена, освобождаем сотрудников
        if ($new_status == 'completed') {
            $conn->query("
                UPDATE employees e
                JOIN assignments a ON e.id = a.employee_id
                SET e.current_request_id = NULL
                WHERE a.request_id = $request_id
            ");
        }

        $_SESSION['success'] = "Статус заявки успешно обновлен!";
    } catch (Exception $e) {
        $_SESSION['error'] = "Ошибка обновления статуса: " . $e->getMessage();
    }

    header("Location: dashboard.php");
    exit();
}

// Получение списка заявок с информацией о назначенных сотрудниках
$requests = $conn->query("
    SELECT r.*,
           u.username as user_name,
           GROUP_CONCAT(e.full_name SEPARATOR ', ') as assigned_employees,
           COUNT(a.id) as assigned_count
    FROM requests r
    LEFT JOIN users u ON r.user_id = u.id
    LEFT JOIN assignments a ON r.id = a.request_id
    LEFT JOIN employees e ON a.employee_id = e.id
    GROUP BY r.id
    ORDER BY
        CASE r.status
            WHEN 'pending' THEN 0
            WHEN 'new' THEN 1
            WHEN 'assigned' THEN 2
            WHEN 'in_progress' THEN 3
            ELSE 4
        END,
        r.request_time
");

// Получение списка всех активных сотрудников
$employees = $conn->query("
    SELECT id, full_name, position, station
    FROM employees
    WHERE is_active = TRUE
    ORDER BY station, full_name
");
?>

<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Панель управления заявками</title>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Roboto:wght@300;400;500;700&display=swap">
    <style>
        body {
            font-family: 'Roboto', sans-serif;
            background-color: #f4f4f4;
            margin: 0;
            padding: 0;
            color: #333;
        }

        .dashboard-container {
            width: 90%;
            max-width: 1200px;
            margin: 20px auto;
            background-color: #fff;
            padding: 20px;
            border-radius: 8px;
            box-shadow: 0 0 10px rgba(0, 0, 0, 0.1);
        }

        h1, h2 {
            color: #333;
            text-align: center;
        }

        .alert {
            padding: 10px;
            margin-bottom: 15px;
            border-radius: 4px;
        }

        .alert-danger {
            background-color: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }

        .alert-success {
            background-color: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }

        .requests-section {
            margin-top: 20px;
        }

        .requests-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 20px;
        }

        .request-card {
            background-color: #fff;
            border-radius: 8px;
            padding: 15px;
            box-shadow: 0 2px 5px rgba(0, 0, 0, 0.1);
            border: 1px solid #ddd;
        }

        .request-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 10px;
        }

        .request-id {
            font-weight: 500;
            color: #555;
        }

        .request-status {
            font-size: 0.9em;
            font-weight: bold;
            padding: 5px 10px;
            border-radius: 5px;
        }

        /* Status colors */
        .status-new { background-color: #e7f3ff; color: #1a73e8; }
        .status-assigned { background-color: #fff8e1; color: #ffb300; }
        .status-in_progress { background-color: #e8f5e9; color: #388e3c; }
        .status-completed { background-color: #f1f8e9; color: #558b2f; }
        .status-pending { background-color: #ffebee; color: #d32f2f; }

        .request-details {
            margin-bottom: 15px;
        }

        .detail-row {
            display: flex;
            align-items: center;
            margin-bottom: 8px;
        }

        .detail-label {
            font-weight: 500;
            width: 100px;
            color: #777;
        }

        .request-actions {
            display: flex;
            flex-direction: column;
            gap: 10px;
        }

        select, button {
            padding: 8px 12px;
            border-radius: 4px;
            border: 1px solid #ccc;
            font-size: 1em;
            cursor: pointer;
        }

        button {
            background-color: #007bff;
            color: white;
            border: none;
            transition: background-color 0.3s;
        }

        button:hover {
            background-color: #0056b3;
        }

        .assign-form {
            display: flex;
            gap: 5px;
        }

        .btn-assign {
            background-color: #28a745;
        }

        .btn-assign:hover {
            background-color: #1e7e34;
        }

        .status-form {
            display: flex;
            align-items: center;
            gap: 5px;
        }

        .status-select {
            flex-grow: 1;
            border-radius: 4px; /* Slightly more rounded */
            border: 1px solid #ced4da;
            padding: .375rem .75rem;
            font-size: 1rem;
            font-weight: 400;
            line-height: 1.5;
            color: #495057;
            background-color: #fff;
            background-clip: padding-box;
            transition: border-color .15s ease-in-out,box-shadow .15s ease-in-out;
        }

        .status-select:focus {
            border-color: #80bdff;
            outline: 0;
            box-shadow: 0 0 0 0.2rem rgba(0,123,255,.25);
        }

        .no-requests {
            text-align: center;
            font-style: italic;
            color: #777;
        }
    </style>
</head>
<body>
    <div class="dashboard-container">
        <h1>Панель управления заявками</h1>

        <?php if (isset($_SESSION['error'])): ?>
            <div class="alert alert-danger"><?= $_SESSION['error'] ?></div>
            <?php unset($_SESSION['error']); ?>
        <?php endif; ?>

        <?php if (isset($_SESSION['success'])): ?>
            <div class="alert alert-success"><?= $_SESSION['success'] ?></div>
            <?php unset($_SESSION['success']); ?>
        <?php endif; ?>

        <div class="requests-section">
            <h2>Все заявки</h2>

            <?php if ($requests->num_rows > 0): ?>
                <div class="requests-grid">
                    <?php while($request = $requests->fetch_assoc()): ?>
                        <div class="request-card status-<?= $request['status'] ?>">
                            <div class="request-header">
                                <span class="request-id">Заявка #<?= $request['id'] ?></span>
                                <span class="request-status">
                                    <?= getStatusText($request['status']) ?>
                                </span>
                            </div>

                            <div class="request-details">
                                <div class="detail-row">
                                    <span class="detail-label">Пользователь:</span>
                                    <span><?= htmlspecialchars($request['user_name']) ?></span>
                                </div>

                                <div class="detail-row">
                                    <span class="detail-label">Тип:</span>
                                    <span>
                                        <?= $request['request_type'] == 'visually_impaired' ? 'Слабовидящий' : 'Колясочник' ?>
                                        <?= $request['has_luggage'] ? ' (с багажом)' : '' ?>
                                    </span>
                                </div>

                                <div class="detail-row">
                                    <span class="detail-label">Маршрут:</span>
                                    <span>
                                        <?= htmlspecialchars($request['start_station']) ?> →
                                        <?= htmlspecialchars($request['end_station']) ?>
                                    </span>
                                </div>

                                <div class="detail-row">
                                    <span class="detail-label">Дата/время:</span>
                                    <span><?= date('d.m.Y H:i', strtotime($request['request_time'])) ?></span>
                                </div>

                                <div class="detail-row">
                                    <span class="detail-label">Сотрудники:</span>
                                    <span>
                                        <?= $request['assigned_count'] ? $request['assigned_employees'] : 'Не назначены' ?>
                                        (<?= $request['assigned_count'] ?>/<?= $request['required_employees'] ?>)
                                    </span>
                                </div>
                            </div>

                            <div class="request-actions">
                                <?php if ($request['status'] == 'pending'): ?>
                                    <form method="POST" class="assign-form">
                                        <input type="hidden" name="request_id" value="<?= $request['id'] ?>">
                                        <select name="employee_id" required>
                                            <option value="">Выберите сотрудника</option>
                                            <?php while($employee = $employees->fetch_assoc()): ?>
                                                <?php if ($employee['station'] == $request['start_station'] || in_array($employee['station'], getNearbyStations($request['start_station']))): ?>
                                                    <option value="<?= $employee['id'] ?>">
                                                        <?= htmlspecialchars($employee['full_name']) ?>
                                                        (<?= $employee['station'] ?>, <?= $employee['position'] ?>)
                                                    </option>
                                                <?php endif; ?>
                                            <?php endwhile; ?>
                                            <?php $employees->data_seek(0); // Сброс указателя результата ?>
                                        </select>
                                        <button type="submit" name="assign" class="btn-assign">Назначить</button>
                                    </form>
                                <?php endif; ?>

                                <form method="POST" class="status-form">
                                    <input type="hidden" name="request_id" value="<?= $request['id'] ?>">
                                    <select name="new_status" class="status-select" onchange="this.form.submit()">
                                        <option value="new" <?= $request['status'] == 'new' ? 'selected' : '' ?>>Новая</option>
                                        <option value="assigned" <?= $request['status'] == 'assigned' ? 'selected' : '' ?>>Назначена</option>
                                        <option value="in_progress" <?= $request['status'] == 'in_progress' ? 'selected' : '' ?>>В процессе</option>
                                        <option value="completed" <?= $request['status'] == 'completed' ? 'selected' : '' ?>>Завершена</option>
                                    </select>
                                </form>
                            </div>
                        </div>
                    <?php endwhile; ?>
                </div>
            <?php else: ?>
                <div class="no-requests">Нет активных заявок</div>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>

<?php
// Функция для получения текста статуса
function getStatusText($status) {
    $statuses = [
        'new' => 'Новая',
        'assigned' => 'Назначена',
        'in_progress' => 'В процессе',
        'completed' => 'Завершена',
        'pending' => 'Ожидает сотрудников'
    ];
    return $statuses[$status] ?? $status;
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
?>