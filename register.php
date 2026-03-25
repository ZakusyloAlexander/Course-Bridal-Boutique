<?php
include "db.php"; include "User.php"; include "header.php";
$msg = ""; $err = "";
if ($_SERVER['REQUEST_METHOD'] === 'POST'){
  try {
    $u = new User($pdo);
    $u->register($_POST['name'], $_POST['email'], $_POST['password']);
    $msg = "Реєстрація успішна. Тепер можете увійти.";
  } catch (Exception $e){
    $err = "Помилка: " . $e->getMessage();
  }
}
?>
<h2>Реєстрацiя в Bridal Boutique</h2>
<?php if($msg): ?><p class="success"><?= $msg; ?></p><?php endif; ?>
<?php if($err): ?><p class="alert"><?= $err; ?></p><?php endif; ?>
<form method="post" class="card form">
  <label>Ім’я <input class="input" type="text" name="name" required></label>
  <label>Email <input class="input" type="email" name="email" required></label>
  <label>Пароль <input class="input" type="password" name="password" required minlength="6"></label>
  <button class="btn primary" type="submit">Зареєструватися</button>
</form>
<p>Вже є акаунт? <a href="login.php">Увiйти</a></p>
<?php include "footer.php"; ?>
