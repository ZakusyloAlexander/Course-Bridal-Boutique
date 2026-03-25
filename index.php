<?php
include "db.php"; include "Product.php"; include "header.php";
$p = new Product($pdo);
$sort = $_GET['sort'] ?? 'dress_id';
$dir = $_GET['dir'] ?? 'DESC';
$filters = [
  'category_id' => $_GET['category_id'] ?? null,
  'style' => $_GET['style'] ?? null,
  'size' => $_GET['size'] ?? null,
  'min_price' => $_GET['min_price'] ?? null,
  'max_price' => $_GET['max_price'] ?? null,
  'q' => $_GET['q'] ?? null,
];
$products = $p->all($sort, $dir, $filters);
?>
<section class="hero">
  <h1>Весiльнi сукнi з характером</h1>
  <p class="muted">Пiдберiть iдеальний образ за стилем, розмiром i бюджетом.</p>
</section>
<form method="get" class="filters">
    <input class="input" type="text" name="q" value="<?= htmlspecialchars($_GET['q'] ?? '') ?>" placeholder="Назва або опис">
    <select name="category_id">
      <option value="">Усi категорiї</option>
      <?php $cats = $pdo->query("SELECT category_id, category_name FROM categories ORDER BY category_name")->fetchAll(PDO::FETCH_ASSOC); foreach($cats as $c): ?>
        <option value="<?= $c['category_id'] ?>" <?= (isset($_GET['category_id']) && $_GET['category_id']==$c['category_id'])?'selected':'' ?>><?= htmlspecialchars($c['category_name']) ?></option>
      <?php endforeach; ?>
    </select>
    <select name="style">
      <option value="">Будь-який стиль</option>
      <?php foreach(['A-line','Mermaid','Princess','Boho','Minimal'] as $style): ?>
        <option value="<?= $style ?>" <?= (($_GET['style'] ?? '') === $style) ? 'selected' : '' ?>><?= $style ?></option>
      <?php endforeach; ?>
    </select>
    <input class="input" type="number" name="size" min="34" max="56" value="<?= htmlspecialchars($_GET['size'] ?? '') ?>" placeholder="Розмiр">
    <input class="input" type="number" step="0.01" name="min_price" value="<?= htmlspecialchars($_GET['min_price'] ?? '') ?>" placeholder="Цiна вiд">
    <input class="input" type="number" step="0.01" name="max_price" value="<?= htmlspecialchars($_GET['max_price'] ?? '') ?>" placeholder="Цiна до">
    <button type="submit">Застосувати</button>
    <a class="btn btn-outline" href="catalog.php">Скинути</a>
</form>

<div class="catalog-grid">
<?php foreach($products as $prod): ?>
  <div class="dress-card">
    <div class="dress-card-visual" aria-hidden="true">
      <span class="dress-card-visual-text"><?= htmlspecialchars($prod['dress_name']); ?></span>
    </div>
    <div class="dress-body">
      <h3><?= htmlspecialchars($prod['dress_name']); ?></h3>
      <div class="muted"><?= htmlspecialchars($prod['style']); ?>, <?= htmlspecialchars($prod['color']); ?></div>
      <div class="muted">Розмiри: <?= (int)$prod['size_min'] ?>-<?= (int)$prod['size_max'] ?></div>
      <div class="price"><?= number_format($prod['price'], 0, ',', ' ') ?> грн</div>
      <a class="btn" href="product_page.php?id=<?= $prod['dress_id']; ?>">Сторiнка сукнi</a>
    </div>
  </div>
<?php endforeach; ?>
</div>
<?php include "footer.php"; ?>
