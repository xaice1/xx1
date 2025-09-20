<!DOCTYPE html>
<html lang="ru" dir="ltr">
   <head>
      <meta charset="utf-8">
      <meta name="viewport" content="width=device-width, initial-scale=1.0">
      <link rel="stylesheet" href="design.css">
      <title>Login</title>
   </head>
   <body>
      <div class="wrapper">
         <div class="title">
            Авторизация
         </div>
         <form action="login.php" method="post">
            <div class="field">
               <input type="email" id="email" name="email" required>
               <label>Электронная почта</label>
            </div>
            <div class="field">
               <input type="password" id="password" name="password" required>
               <label>Пароль</label>
            </div>
            <div class="content">
               <div class="checkbox">
                  <input type="checkbox" id="remember-me">
                  <label for="remember-me">Запомнить меня</label>
               </div>
            </div>
            <div class="field">
               <input type="submit" name="login" value="Авторизироваться">
               </div>
            <div class="signup-link">Нет аккаунта? <a href="register.php">Зарегистрироваться</a>
            </div>
            <div class="employee-link" style="margin-top: 10px;">
                <a href="employee_login.php" >Я сотрудник</a>
            </div>
         </form>
      </div>

<?php
 session_start();
 if (isset($_POST['login'])) {
    $email = $_POST['email'];
    $password = $_POST['password'];
    $mysqli = new mysqli('localhost', 'root', '', 
'user_db');
    if ($mysqli->connect_error) {
        die('Ошибка подключения (' . $mysqli
>connect_errno . ') ' . $mysqli->connect_error);
    }
    $stmt = $mysqli->prepare("SELECT id, username, 
password, gender, phonenumber, fullname FROM users WHERE email = ?");
    $stmt->bind_param('s', $email);
    $stmt->execute();
    $stmt->store_result();
    if ($stmt->num_rows > 0) {
        $stmt->bind_result($id, $username, 
$hashed_password, $phonenumber, $fullname, $gender);
        $stmt->fetch();
        if (password_verify($password, $hashed_password)) 
{
            $_SESSION['user_id'] = $id;
            $_SESSION['username'] = $username;
            header("Location: create.php");
            exit();
        } else {
            echo "Неверный пароль!";
        }
    } else {
        echo "Пользователь не найден!";
    }
    $stmt->close();
    $mysqli->close();
 }
 ?>
 </body>
  </html>