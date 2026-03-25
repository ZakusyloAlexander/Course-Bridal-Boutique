<?php
include "db.php"; include "User.php"; include "header.php";
$err = "";
if ($_SERVER['REQUEST_METHOD'] === 'POST'){
  $u = new User($pdo);
  if ($u->login($_POST['email'], $_POST['password'])){ header("Location: index.php"); exit; }
  else $err = "Невірний email або пароль";
}
?>
<h2>Вхiд до Bridal Boutique</h2>
<?php if($err): ?><p class="alert"><?= $err; ?></p><?php endif; ?>
<form method="post" class="card form">
  <label>Email <input class="input" type="email" name="email" required></label>
  <label>Пароль <input class="input" type="password" name="password" required></label>
  <button class="btn primary" type="submit">Увійти</button>
</form>
<p>Ще немає профiлю? <a href="register.php">Створити акаунт</a></p>
<?php include "footer.php"; ?>
