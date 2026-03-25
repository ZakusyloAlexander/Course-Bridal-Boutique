<?php
if (session_status() === PHP_SESSION_NONE) session_start();
include "Cart.php";
$c = new Cart();
$id = (int)($_POST['id'] ?? 0);
$qty = (int)($_POST['qty'] ?? 0);
$size = (int)($_POST['size'] ?? 40);
$c->set($id, $qty, $size);
header("Location: cart_page.php");
