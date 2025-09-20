<?php
session_start();
require 'config.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$requests = $conn->query("
    SELECT r.*, 
           GROUP_CONCAT(e.full_name SEPARATOR ', ') as assigned_employees
    FROM requests r
    LEFT JOIN assignments a ON r.id = a.request_id
    LEFT JOIN employees e ON a.employee_id = e.id
    WHERE r.user_id = $user_id
    GROUP BY r.id
    ORDER BY r.request_time DESC
");
?>

<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Мои заявки</title>
    <link rel="stylesheet" href="view.css">
</head>
<body>
    <div class="form-wrapper">
        <div class="form-title">
            Мои заявки
        </div>
        
        <div class="form-content">
            <?php if ($requests->num_rows > 0): ?>
                <?php while($request = $requests->fetch_assoc()): ?>
                    <div class="request-item">
                        <div class="form-field">
                            <label>Тип сопровождения</label>
                            <div class="static-value">
                                <?= $request['request_type'] == 'visually_impaired' ? 'Слабовидящий' : 'Колясочник' ?>
                                <?php if ($request['has_luggage']): ?>
                                    <span class="luggage-badge">+ багаж</span>
                                <?php endif; ?>
                            </div>
                        </div>
                        
                        <div class="form-row">
                            <div class="form-field">
                                <label>Станция отправления</label>
                                <div class="static-value">
                                    <?= htmlspecialchars($request['start_station']) ?>
                                </div>
                            </div>
                            
                            <div class="form-field">
                                <label>Станция назначения</label>
                                <div class="static-value">
                                    <?= htmlspecialchars($request['end_station']) ?>
                                </div>
                            </div>
                        </div>
                        
                        <div class="form-row">
                            <div class="form-field">
                                <label>Дата и время</label>
                                <div class="static-value">
                                    <?= date('d.m.Y H:i', strtotime($request['request_time'])) ?>
                                </div>
                            </div>
                            
                            <div class="form-field">
                                <label>Количество сотрудников</label>
                                <div class="static-value">
                                    <?= $request['required_employees'] ?>
                                </div>
                            </div>
                        </div>
                        
                        <div class="form-field">
                            <label>Статус</label>
                            <div class="status-badge status-<?= $request['status'] ?>">
                                <?= getStatusText($request['status']) ?>
                            </div>
                        </div>
                        
                        <?php if ($request['assigned_employees']): ?>
                        <div class="form-field">
                            <label>Назначенные сотрудники</label>
                            <div class="static-value">
                                <?= $request['assigned_employees'] ?>
                            </div>
                        </div>
                        <?php endif; ?>
                        
                        <div class="divider"></div>
                    </div>
                <?php endwhile; ?>
            <?php else: ?>
                <div class="empty-state">
                    У вас пока нет созданных заявок
                </div>
            <?php endif; ?>
            
            <div class="form-actions">
                <a href="create.php" class="btn-primary">Создать новую заявку</a>
            </div>
        </div>
    </div>
</body>
</html>

<?php
function getStatusText($status) {
    $statuses = [
        'new' => 'Новая',
        'assigned' => 'Назначена',
        'in_progress' => 'В процессе',
        'completed' => 'Завершена'
    ];
    return $statuses[$status] ?? $status;
}
?>

<script>
// Проверка уведомлений
function checkNotification(requestId) {
    fetch(`/check_notifications.php?request_id=${requestId}`)
        .then(response => response.json())
        .then(data => {
            if (data.has_notification) {
                showNotification(data.message, data.original_employees, data.current_employees);
            }
        });
}

// Показ уведомления
function showNotification(message, original, current) {
    const notification = document.createElement('div');
    notification.className = 'employee-change-notification';
    notification.innerHTML = `
        <p>${message}</p>
        ${original.length ? `<p>Первоначально: ${original.join(', ')}</p>` : ''}
        <p>Теперь: ${current.join(', ')}</p>
    `;

    document.body.appendChild(notification);
    setTimeout(() => notification.remove(), 10000);
}

// Запуск проверки после загрузки страницы
document.addEventListener('DOMContentLoaded', () => {
    const urlParams = new URLSearchParams(window.location.search);
    const requestId = urlParams.get('request_id');

    if (requestId) {
        // Первая проверка через 5 секунд
        setTimeout(() => checkNotification(requestId), 5000);

        // Дальнейшие проверки каждые 10 секунд
        setInterval(() => checkNotification(requestId), 10000);
    }
});
</script>