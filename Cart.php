<?php
class Cart {
  public function add($dressId, $qty = 1, $size = 40){
    if (!isset($_SESSION['cart'])) $_SESSION['cart'] = [];
    if (!isset($_SESSION['cart'][$dressId])) {
      $_SESSION['cart'][$dressId] = ['qty' => 0, 'size' => (int)$size];
    }
    $_SESSION['cart'][$dressId]['qty'] += max(1, (int)$qty);
    $_SESSION['cart'][$dressId]['size'] = (int)$size;
  }

  public function set($dressId, $qty, $size = null){
    if (!isset($_SESSION['cart'])) $_SESSION['cart'] = [];
    if ((int)$qty <= 0) {
      unset($_SESSION['cart'][$dressId]);
      return;
    }
    if (!isset($_SESSION['cart'][$dressId])) {
      $_SESSION['cart'][$dressId] = ['qty' => (int)$qty, 'size' => (int)$size];
      return;
    }
    $_SESSION['cart'][$dressId]['qty'] = (int)$qty;
    if ($size !== null) $_SESSION['cart'][$dressId]['size'] = (int)$size;
  }

  public function remove($dressId){
    if (isset($_SESSION['cart'][$dressId])) unset($_SESSION['cart'][$dressId]);
  }
  public function clear(){ unset($_SESSION['cart']); }
  public function items(){ return $_SESSION['cart'] ?? []; }
}
?>
