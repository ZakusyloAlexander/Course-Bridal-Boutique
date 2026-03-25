<?php
include "db.php"; include "Product.php"; include "Cart.php"; include "header.php";
$c = new Cart(); $items = $c->items(); $p = new Product($pdo);
if (!$items){ echo "<p class='alert'>У кошику ще немає товарiв.</p>"; include "footer.php"; exit; }
$total = 0;
?>
<h2>Ваш кошик</h2>
<table class="table">
  <thead><tr><th>Сукня</th><th>Розмiр</th><th>К-сть</th><th>Цiна</th><th>Сума</th><th></th></tr></thead>
  <tbody>
  <?php foreach($items as $id=>$item):
        $prod = $p->find($id);
        if (!$prod) continue;
        $qty = (int)$item['qty'];
        $size = (int)$item['size'];
        $sum = $prod['price']*$qty; $total += $sum; ?>
    <tr>
      <td><?= htmlspecialchars($prod['dress_name']); ?></td>
      <td><?= $size ?></td>
      <td>
        <form method="post" action="cart_update.php" class="inline">
          <input type="hidden" name="id" value="<?= $id; ?>">
          <input class="input" type="number" name="size" min="<?= (int)$prod['size_min'] ?>" max="<?= (int)$prod['size_max'] ?>" value="<?= $size ?>" style="max-width:90px">
          <input class="input" type="number" name="qty" min="0" value="<?= (int)$qty; ?>" style="max-width:90px">
          <button type="submit">OK</button>
        </form>
      </td>
      <td><?= number_format($prod['price'], 0, ',', ' '); ?> грн</td>
      <td><?= number_format($sum, 0, ',', ' '); ?> грн</td>
      <td>
        <form method="post" action="cart_remove.php" class="inline">
          <input type="hidden" name="id" value="<?= $id; ?>">
          <button class="btn btn-outline" type="submit">Видалити</button>
        </form>
      </td>
    </tr>
  <?php endforeach; ?>
  </tbody>
</table>
<p><strong>Всього: <?= number_format($total, 0, ',', ' '); ?> грн</strong></p>
<p>
  <a class="btn btn-outline" href="catalog.php">Повернутись до каталогу</a>
  <a class="btn" href="checkout.php">Оформити замовлення</a>
</p>
<?php include "footer.php"; ?>
