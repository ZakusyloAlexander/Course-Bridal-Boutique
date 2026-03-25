<?php if (session_status() === PHP_SESSION_NONE) session_start(); ?>
<!DOCTYPE html>
<html lang="uk">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <title>Bridal Boutique - Весiльнi сукнi</title>
  <link rel="stylesheet" href="style.css?v=4">
</head>
<body>
<header class="site-header">
  <div class="container topbar">
    <a class="logo" href="catalog.php">Bridal Boutique</a>
    <nav class="nav">
      <a href="catalog.php">Каталог</a>
      <a href="cart_page.php">Кошик (<?= isset($_SESSION['cart']) ? array_sum(array_column($_SESSION['cart'], 'qty')) : 0 ?>)</a>
      <?php if (isset($_SESSION['user'])): ?>
        <span class="hello"><?= htmlspecialchars($_SESSION['user']['full_name']); ?></span>
        <?php if ($_SESSION['user']['role'] === 'admin'): ?>
          <a href="admin.php">Адмiн-панель</a>
        <?php endif; ?>
        <a href="logout.php">Вихiд</a>
      <?php else: ?>
        <a href="login.php">Вхiд</a>
        <a class="accent" href="register.php">Реєстрацiя</a>
      <?php endif; ?>
    </nav>
  </div>
</header>
<main class="container page-content">
