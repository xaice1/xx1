<!DOCTYPE html>
<html lang="ru" dir="ltr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="empl.css">
    <title>Employee Login</title>
</head>
<body>
    <div class="wrapper">
        <div class="title">
            Вход для сотрудников
        </div>
        <form action="employee_login.php" method="post">
            <div class="field">
                <input type="text" id="username" name="username" required>
                <label>Имя пользователя</label>
            </div>
            <div class="field">
               <input type="email" id="email" name="email" required>
               <label>Электронная почта</label>
            </div>
            <div class="field">
                <input type="password" id="password" name="password" required>
                <label>Пароль</label>
            </div>
            <div class="field">
                <input type="submit" name="employee_login" value="Войти">
            </div>
            <div class="employee-link" style="margin-top: 20px;">
                <a href="login.php">Обычный вход</a>
            </div>
        </form>
    </div>

    <?php
    session_start();
    if (isset($_POST['employee_login'])) {
        $username = $_POST['username'];
        $password = $_POST['password'];
        $mysqli = new mysqli('localhost', 'root', '', 'user_db');
        
        if ($mysqli->connect_error) {
            die('Ошибка подключения: ' . $mysqli->connect_error);
        }
        
        $stmt = $mysqli->prepare("SELECT id, password, position FROM employees WHERE username = ?");
        $stmt->bind_param('s', $username);
        $stmt->execute();
        $stmt->store_result();
        
        if ($stmt->num_rows > 0) {
            $stmt->bind_result($id, $hashed_password, $position);
            $stmt->fetch();
            
            if (password_verify($password, $hashed_password)) {
                $_SESSION['employee_id'] = $id;
                $_SESSION['position'] = $position;
                header("Location: dashboard.php");
                exit();
            } else {
                echo "<div class='error'>Неверный пароль!</div>";
            }
        } else {
            echo "<div class='error'>Сотрудник не найден!</div>";
        }
        
        $stmt->close();
        $mysqli->close();
    }
    ?>
</body>
</html>