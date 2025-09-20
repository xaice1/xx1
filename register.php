<!DOCTYPE html>
<html lang="ru" dir="ltr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <link rel="stylesheet" href="designregister.css">
  <title>Registration</title>
</head>
<body>
  <div class="container">
    <div class="title">Регистрация</div>
    <div class="content">
      <form action="register.php" method="post" >
        <div class="user-details">
          <div class="input-box">
            <span class="details">Полное имя</span>
            <input type="text" Id="fullname" name="fullname"placeholder="Введите ваше имя" required>
          </div>
          <div class="input-box">
            <span class="details">Имя пользователя</span>
            <input type="text" id="username" name="username" placeholder="Введите ваше имя пользователя" required>
          </div>
          <div class="input-box">
            <span class="details">Email</span>
            <input type="email" id="email" name="email" placeholder="Введите вашу почту" required>
          </div>
          <div class="input-box">
            <span class="details">Номер телефона</span>
            <input type="text" id="phonenumber" name="phonenumber" placeholder="Введите ваш номер телефона" required>
          </div>
          <div class="input-box">
            <span class="details">Пароль</span>
            <input type="password"  id="password" name="password" placeholder="Введите ваш пароль" required>
          </div>>
          <div class="input-box">
            <span class="details">Подтверждение пароля</span>
            <input type="password" placeholder="Подтвердите ваш пароль" required>
          </div>
        </div>
        <div class="gender-details">
          <input type="radio" name="gender" id="dot-1">
          <input type="radio" name="gender" id="dot-2">
          <input type="radio" name="gender" id="dot-3">
          <span class="gender-title">Пол</span>
          <div class="category">
            <label for="dot-1">
              <span class="dot one"></span>
              <span class="gender">Муж</span>
            </label>
            <label for="dot-2">
              <span class="dot two"></span>
              <span class="gender">Жен</span>
            </label>
            <label for="dot-3">
              <span class="dot three"></span>
              <span class="gender">Предпочитаю не говорить</span>
            </label>
          </div>
        </div>
        <div class="button">
          <input type="submit" name="register" value="Зарегистрироваться">
        </div>
        <div class="signup-link">Есть аккаунт? <a href="login.php">Авторизироваться</a>
            </div>
      </form>
    </div>
  </div>
</body>
</html>
 <?php
 if (isset($_POST['register'])) {
    $fullname = $_POST['fullname'];
    $username = $_POST['username'];
    $email = $_POST['email'];
    $phonenumber = $_POST['phonenumber'];
    $password = password_hash($_POST['password'], 
PASSWORD_BCRYPT);
    $gender = $_POST['gender'];
    
    $mysqli = new mysqli('localhost', 'root', '', 
'user_db');
    if ($mysqli->connect_error) {
        die('Ошибка подключения (' . $mysqli
>connect_errno . ') ' . $mysqli->connect_error);
    }
    $stmt = $mysqli->prepare("INSERT INTO users (fullname, username, email, phonenumber, password, gender) VALUES (?, ?, ?, ?, ?, ?)");
    $stmt->bind_param('ssssss', $fullname, $username, $email, $phonenumber, $password, $gender);
    $stmt->execute();
    $stmt->close();
    $mysqli->close();
    echo "Регистрация прошла успешно!";
 }
 ?>