<?php
include "db.php";
include "Product.php";
include "Order.php";
include "header.php";

if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'admin') {
  echo "<p class='alert'>Доступ дозволено лише адмiнiстратору.</p>";
  include "footer.php";
  exit;
}

$catalog = new Product($pdo);
$ordersService = new Order($pdo);
$tab = $_GET['tab'] ?? 'dresses';

if ($tab === 'dresses' && $_SERVER['REQUEST_METHOD'] === 'POST') {
  if (isset($_POST['create'])) $catalog->create($_POST);
  if (isset($_POST['update']) && !empty($_POST['dress_id'])) $catalog->update((int)$_POST['dress_id'], $_POST);
  if (isset($_POST['delete']) && !empty($_POST['dress_id'])) $catalog->delete((int)$_POST['dress_id']);
}

if ($tab === 'suppliers' && $_SERVER['REQUEST_METHOD'] === 'POST') {
  if (isset($_POST['create_supplier'])) {
    $stmt = $pdo->prepare("INSERT INTO suppliers (supplier_name, contact_person, phone, email) VALUES (?, ?, ?, ?)");
    $stmt->execute([
      trim($_POST['supplier_name'] ?? ''),
      trim($_POST['contact_person'] ?? ''),
      trim($_POST['phone'] ?? ''),
      trim($_POST['email'] ?? '')
    ]);
  }
  if (isset($_POST['update_supplier']) && !empty($_POST['supplier_id'])) {
    $stmt = $pdo->prepare("UPDATE suppliers SET supplier_name = ?, contact_person = ?, phone = ?, email = ? WHERE supplier_id = ?");
    $stmt->execute([
      trim($_POST['supplier_name'] ?? ''),
      trim($_POST['contact_person'] ?? ''),
      trim($_POST['phone'] ?? ''),
      trim($_POST['email'] ?? ''),
      (int)$_POST['supplier_id']
    ]);
  }
  if (isset($_POST['delete_supplier']) && !empty($_POST['supplier_id'])) {
    $stmt = $pdo->prepare("DELETE FROM suppliers WHERE supplier_id = ?");
    $stmt->execute([(int)$_POST['supplier_id']]);
  }
}

if ($tab === 'orders' && isset($_POST['set_status'])) {
  $ordersService->setStatus((int)$_POST['order_id'], $_POST['status']);
}

$categories = $pdo->query("SELECT category_id, category_name FROM categories ORDER BY category_name")->fetchAll(PDO::FETCH_ASSOC);
$suppliers = $pdo->query("SELECT supplier_id, supplier_name, contact_person, phone, email FROM suppliers ORDER BY supplier_name")->fetchAll(PDO::FETCH_ASSOC);
?>

<h2>Адмiн-панель</h2>
<p>
  <a href="admin.php?tab=dresses">Сукнi</a> |
  <a href="admin.php?tab=orders">Замовлення</a> |
  <a href="admin.php?tab=customers">Клiєнти</a> |
  <a href="admin.php?tab=suppliers">Постачальники</a>
</p>

<?php if ($tab === 'dresses'): ?>
  <?php $editing = !empty($_GET['edit']) ? $catalog->find((int)$_GET['edit']) : null; ?>
  <div class="card">
    <h3><?= $editing ? 'Редагування сукнi' : 'Додати сукню' ?></h3>
    <form method="post">
      <input type="hidden" name="dress_id" value="<?= htmlspecialchars($editing['dress_id'] ?? '') ?>">
      <label>Назва <input class="input" type="text" name="dress_name" required value="<?= htmlspecialchars($editing['dress_name'] ?? '') ?>"></label>
      <label>Категорiя
        <select class="input" name="category_id" required>
          <?php foreach($categories as $cat): ?>
            <option value="<?= $cat['category_id'] ?>" <?= (($editing['category_id'] ?? '') == $cat['category_id']) ? 'selected' : '' ?>><?= htmlspecialchars($cat['category_name']) ?></option>
          <?php endforeach; ?>
        </select>
      </label>
      <label>Бренд <input class="input" type="text" name="brand" value="<?= htmlspecialchars($editing['brand'] ?? '') ?>" placeholder="Напр. White Rose"></label>
      <label>Постачальник
        <select class="input" name="supplier_id">
          <option value="">Не вказано</option>
          <?php foreach($suppliers as $supplier): ?>
            <option value="<?= $supplier['supplier_id'] ?>" <?= (($editing['supplier_id'] ?? '') == $supplier['supplier_id']) ? 'selected' : '' ?>><?= htmlspecialchars($supplier['supplier_name']) ?></option>
          <?php endforeach; ?>
        </select>
      </label>
      <label>Стиль
        <select class="input" name="style">
          <?php foreach(['A-line','Mermaid','Princess','Boho','Minimal'] as $style): ?>
            <option value="<?= $style ?>" <?= (($editing['style'] ?? '') === $style) ? 'selected' : '' ?>><?= $style ?></option>
          <?php endforeach; ?>
        </select>
      </label>
      <label>Колiр <input class="input" type="text" name="color" value="<?= htmlspecialchars($editing['color'] ?? 'Ivory') ?>"></label>
      <label>Розмiр вiд <input class="input" type="number" name="size_min" value="<?= htmlspecialchars($editing['size_min'] ?? 38) ?>"></label>
      <label>Розмiр до <input class="input" type="number" name="size_max" value="<?= htmlspecialchars($editing['size_max'] ?? 46) ?>"></label>
      <label>Цiна <input class="input" type="number" step="0.01" name="price" value="<?= htmlspecialchars($editing['price'] ?? '') ?>" required></label>
      <label>Кiлькiсть на складi <input class="input" type="number" name="stock_count" value="<?= htmlspecialchars($editing['stock_count'] ?? 0) ?>"></label>
      <label>Опис <textarea class="input" name="description" rows="3"><?= htmlspecialchars($editing['description'] ?? '') ?></textarea></label>
      <label><input type="checkbox" name="in_stock" value="1" <?= !empty($editing['in_stock']) ? 'checked' : '' ?>> У наявностi</label>
      <p>
        <button name="create" value="1">Створити</button>
        <button name="update" value="1">Оновити</button>
      </p>
    </form>
  </div>

  <?php $list = $catalog->all('dress_id', 'DESC'); ?>
  <h3>Список суконь</h3>
  <table class="table">
    <thead><tr><th>ID</th><th>Назва</th><th>Бренд</th><th>Постачальник</th><th>Стиль</th><th>Цiна</th><th>Склад</th><th>Дiї</th></tr></thead>
    <tbody>
    <?php foreach($list as $dress): ?>
      <tr>
        <td><?= $dress['dress_id'] ?></td>
        <td><?= htmlspecialchars($dress['dress_name']) ?></td>
        <td><?= htmlspecialchars($dress['brand'] ?? '') ?></td>
        <td><?= htmlspecialchars($dress['supplier_name'] ?? '—') ?></td>
        <td><?= htmlspecialchars($dress['style']) ?></td>
        <td><?= number_format($dress['price'], 0, ',', ' ') ?> грн</td>
        <td><?= (int)$dress['stock_count'] ?></td>
        <td>
          <a href="admin.php?tab=dresses&edit=<?= $dress['dress_id'] ?>">Редагувати</a>
          <form method="post" style="display:inline">
            <input type="hidden" name="dress_id" value="<?= $dress['dress_id'] ?>">
            <button class="btn btn-outline" name="delete" value="1" onclick="return confirm('Видалити сукню?')">Видалити</button>
          </form>
        </td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>

<?php elseif ($tab === 'orders'): ?>
  <?php $orders = $ordersService->all(); ?>
  <h3>Замовлення</h3>
  <table class="table">
    <thead><tr><th>ID</th><th>Клiєнт</th><th>Сума</th><th>Статус</th><th>Товари</th><th>Оновити</th></tr></thead>
    <tbody>
    <?php foreach($orders as $order): ?>
      <?php $orderItems = $ordersService->items($order['order_id']); ?>
      <tr>
        <td><?= $order['order_id'] ?></td>
        <td><?= htmlspecialchars($order['full_name']) ?><br><span class="muted"><?= htmlspecialchars($order['phone']) ?></span></td>
        <td><?= number_format($order['total_amount'], 0, ',', ' ') ?> грн</td>
        <td><?= htmlspecialchars($order['order_status']) ?></td>
        <td>
          <?php foreach($orderItems as $item): ?>
            <div><?= htmlspecialchars($item['dress_name']) ?>, р. <?= (int)$item['size_selected'] ?> x <?= (int)$item['quantity'] ?></div>
          <?php endforeach; ?>
        </td>
        <td>
          <form method="post">
            <input type="hidden" name="order_id" value="<?= $order['order_id'] ?>">
            <select class="input" name="status">
              <?php foreach(['new','confirmed','in_progress','completed','cancelled'] as $status): ?>
                <option value="<?= $status ?>" <?= $status === $order['order_status'] ? 'selected' : '' ?>><?= $status ?></option>
              <?php endforeach; ?>
            </select>
            <button name="set_status" value="1">Зберегти</button>
          </form>
        </td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>

<?php elseif ($tab === 'customers'): ?>
  <?php $customers = $pdo->query("SELECT * FROM customers ORDER BY customer_id DESC")->fetchAll(PDO::FETCH_ASSOC); ?>
  <h3>Клiєнти</h3>
  <table class="table">
    <thead><tr><th>ID</th><th>Iм'я</th><th>Телефон</th><th>Email</th><th>Адреса</th></tr></thead>
    <tbody>
    <?php foreach($customers as $customer): ?>
      <tr>
        <td><?= $customer['customer_id'] ?></td>
        <td><?= htmlspecialchars($customer['full_name']) ?></td>
        <td><?= htmlspecialchars($customer['phone']) ?></td>
        <td><?= htmlspecialchars($customer['email']) ?></td>
        <td><?= htmlspecialchars($customer['city']) ?>, <?= htmlspecialchars($customer['delivery_address']) ?></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
<?php else: ?>
  <?php $editingSupplier = !empty($_GET['edit_supplier']) ? null : null; ?>
  <?php if (!empty($_GET['edit_supplier'])): ?>
    <?php foreach ($suppliers as $sup): if ((int)$sup['supplier_id'] === (int)$_GET['edit_supplier']) { $editingSupplier = $sup; break; } endforeach; ?>
  <?php endif; ?>
  <div class="card">
    <h3><?= $editingSupplier ? 'Редагування постачальника' : 'Додати постачальника' ?></h3>
    <form method="post">
      <input type="hidden" name="supplier_id" value="<?= htmlspecialchars($editingSupplier['supplier_id'] ?? '') ?>">
      <label>Назва постачальника
        <input class="input" type="text" name="supplier_name" required value="<?= htmlspecialchars($editingSupplier['supplier_name'] ?? '') ?>">
      </label>
      <label>Контактна особа
        <input class="input" type="text" name="contact_person" value="<?= htmlspecialchars($editingSupplier['contact_person'] ?? '') ?>">
      </label>
      <label>Телефон
        <input class="input" type="text" name="phone" value="<?= htmlspecialchars($editingSupplier['phone'] ?? '') ?>">
      </label>
      <label>Email
        <input class="input" type="email" name="email" value="<?= htmlspecialchars($editingSupplier['email'] ?? '') ?>">
      </label>
      <p>
        <button name="create_supplier" value="1">Створити</button>
        <button name="update_supplier" value="1">Оновити</button>
      </p>
    </form>
  </div>

  <h3>Список постачальників</h3>
  <table class="table">
    <thead><tr><th>ID</th><th>Назва</th><th>Контакт</th><th>Телефон</th><th>Email</th><th>Дiї</th></tr></thead>
    <tbody>
    <?php foreach($suppliers as $supplier): ?>
      <tr>
        <td><?= (int)$supplier['supplier_id'] ?></td>
        <td><?= htmlspecialchars($supplier['supplier_name']) ?></td>
        <td><?= htmlspecialchars($supplier['contact_person'] ?? '') ?></td>
        <td><?= htmlspecialchars($supplier['phone'] ?? '') ?></td>
        <td><?= htmlspecialchars($supplier['email'] ?? '') ?></td>
        <td>
          <a href="admin.php?tab=suppliers&edit_supplier=<?= (int)$supplier['supplier_id'] ?>">Редагувати</a>
          <form method="post" style="display:inline">
            <input type="hidden" name="supplier_id" value="<?= (int)$supplier['supplier_id'] ?>">
            <button class="btn btn-outline" name="delete_supplier" value="1" onclick="return confirm('Видалити постачальника?')">Видалити</button>
          </form>
        </td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
<?php endif; ?>

<?php include "footer.php"; ?>
