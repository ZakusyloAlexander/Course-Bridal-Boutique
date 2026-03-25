<?php
if (session_status() === PHP_SESSION_NONE) session_start();
include "Cart.php";
$c = new Cart();
$id = (int)($_POST['id'] ?? 0);
$c->remove($id);
header("Location: cart_page.php");
