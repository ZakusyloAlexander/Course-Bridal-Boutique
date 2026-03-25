<?php
include "db.php"; include "Product.php"; include "Cart.php"; include "header.php";
$p = new Product($pdo); $item = $p->find($_GET['id'] ?? 0);
if (!$item){ echo "<p class='alert'>Сукню не знайдено</p>"; include "footer.php"; exit; }
if ($_SERVER['REQUEST_METHOD'] === 'POST'){
  $c = new Cart();
  $c->add($item['dress_id'], (int)($_POST['qty'] ?? 1), (int)($_POST['size'] ?? $item['size_min']));
  echo "<p class='success'>Сукню додано до кошика.</p>";
}
?>
<div class="product-layout">
  <div>
    <div class="product-visual" aria-hidden="true">
      <span class="product-visual-text"><?= htmlspecialchars($item['dress_name']); ?></span>
    </div>
  </div>
  <div>
    <h2><?= htmlspecialchars($item['dress_name']); ?></h2>
    <p class="muted"><?= htmlspecialchars($item['category_name']); ?> / <?= htmlspecialchars($item['style']); ?></p>
    <p><?= nl2br(htmlspecialchars($item['description'])); ?></p>
    <div class="muted">Колiр: <?= htmlspecialchars($item['color']); ?></div>
    <div class="muted">Доступнi розмiри: <?= (int)$item['size_min']; ?>-<?= (int)$item['size_max']; ?></div>
    <div class="price"><?= number_format($item['price'], 0, ',', ' '); ?> грн</div>
    <form method="post" class="card">
      <label>Розмiр
        <input type="number" name="size" min="<?= (int)$item['size_min']; ?>" max="<?= (int)$item['size_max']; ?>" value="<?= (int)$item['size_min']; ?>" class="input">
      </label>
      <label>Кiлькiсть
        <input type="number" name="qty" min="1" value="1" class="input">
      </label>
      <button type="submit">Додати в кошик</button>
    </form>
  </div>
</div>
<?php include "footer.php"; ?>
