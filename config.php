<?php
// config.php
$host = 'localhost';
$user = 'root';  
$password = '';    
$dbname = 'user_db'; 

// Создаем соединение
$conn = new mysqli($host, $user, $password, $dbname);

// Проверяем соединение
if ($conn->connect_error) {
    die("Ошибка подключения: " . $conn->connect_error);
}

// Устанавливаем кодировку
$conn->set_charset("utf8mb4");
?>