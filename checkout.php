<?php
include "db.php"; include "Order.php"; include "Cart.php"; include "header.php";
if (!isset($_SESSION['user'])){ echo "<p class='alert'>Для оформлення потрiбен вхiд в акаунт.</p>"; include "footer.php"; exit; }
$c = new Cart(); $items = $c->items();
if (!$items){ echo "<p class='alert'>Кошик порожнiй.</p>"; include "footer.php"; exit; }
if ($_SERVER['REQUEST_METHOD'] === 'POST'){
  try {
    $o = new Order($pdo);
    $id = $o->create($_SESSION['user']['user_id'], $_POST, $items);
    $c->clear();
    echo "<p class='success'>Дякуємо! Замовлення №{$id} успiшно створено.</p><p><a class='btn' href='catalog.php'>Повернутись у каталог</a></p>";
    include "footer.php"; exit;
  } catch (Exception $e) {
    echo "<p class='alert'>Помилка оформлення: " . htmlspecialchars($e->getMessage()) . "</p>";
  }
}
?>
<h2>Оформлення замовлення</h2>
<form method="post" class="card">
  <label>ПIБ
    <input class="input" type="text" name="full_name" required value="<?= htmlspecialchars($_SESSION['user']['full_name']) ?>">
  </label>
  <label>Телефон
    <input class="input" type="text" name="phone" required placeholder="+380...">
  </label>
  <label>Email
    <input class="input" type="email" name="email" required value="<?= htmlspecialchars($_SESSION['user']['email']) ?>">
  </label>
  <label>Мiсто
    <input class="input" type="text" name="city" required>
  </label>
  <label>Адреса доставки
    <input class="input" type="text" name="delivery_address" required>
  </label>
  <label>Спосiб оплати
    <select name="payment_method" class="input">
      <option value="cash_on_delivery">Пiсляплата</option>
      <option value="card">Оплата карткою</option>
    </select>
  </label>
  <label>Коментар
    <textarea class="input" name="notes" rows="3" placeholder="Побажання до примiрки або доставки"></textarea>
  </label>
  <button type="submit">Пiдтвердити замовлення</button>
</form>
<?php include "footer.php"; ?>
