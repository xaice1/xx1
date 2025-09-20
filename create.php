<?php
session_start();
require 'config.php';

$stations = ['Новые Черемушки', 'Профсоюзная', 'Академическая', 'Озерная', 'Саларьево'];

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}
?>

<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Создать заявку</title>
    <link rel="stylesheet" href="create.css">
</head>
<body>
    <div class="form-container">
        <h1>Создание новой заявки</h1>
        
        <form method="POST" action="createhandler.php">
            <div class="form-group">
                <label>Тип сопровождения</label>
                <select name="type" required>
                    <option value="">Выберите тип</option>
                    <option value="visually_impaired">Слабовидящий</option>
                    <option value="wheelchair">Колясочник</option>
                </select>
            </div>
            
            <div class="form-group">
                <label>Станция отправления</label>
                <select name="start_station" required>
                    <option value="">Выберите станцию</option>
                    <?php foreach($stations as $station): ?>
                        <option value="<?= $station ?>"><?= $station ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            
            <div class="form-group">
                <label>Станция назначения</label>
                <select name="end_station" required>
                    <option value="">Выберите станцию</option>
                    <?php foreach($stations as $station): ?>
                        <option value="<?= $station ?>"><?= $station ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            
            <div class="form-group">
                <label>Дата и время</label>
                <input type="datetime-local" name="time" required>
            </div>
            
            <div class="checkbox-group">
                <input type="checkbox" id="has_luggage" name="has_luggage">
                <label for="has_luggage">Есть багаж</label>
            </div>
            
            <div class="form-actions">
                <button type="button" class="btn btn-secondary" onclick="location.href='view.php'">Просмотр заявок</button>
                <button type="submit" class="btn btn-primary">Создать заявку</button>
            </div>
        </form>
    </div>
</body>
</html>