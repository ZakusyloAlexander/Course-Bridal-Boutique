<?php
class Order {
  private $pdo;
  public function __construct($pdo){ $this->pdo = $pdo; }

  public function create($userId, $customerData, $cart){
    $this->pdo->beginTransaction();
    try {
      $customerStmt = $this->pdo->prepare(
        "INSERT INTO customers (user_id, full_name, phone, email, city, delivery_address, notes)
         VALUES (?, ?, ?, ?, ?, ?, ?)"
      );
      $customerStmt->execute([
        $userId,
        trim($customerData['full_name']),
        trim($customerData['phone']),
        trim($customerData['email']),
        trim($customerData['city']),
        trim($customerData['delivery_address']),
        trim($customerData['notes'] ?? '')
      ]);
      $customerId = (int)$this->pdo->lastInsertId();

      // Keep account profile in sync with checkout contact data.
      $userUpdateStmt = $this->pdo->prepare("UPDATE users SET full_name = ?, email = ? WHERE user_id = ?");
      $userUpdateStmt->execute([
        trim($customerData['full_name']),
        strtolower(trim($customerData['email'])),
        (int)$userId
      ]);

      $total = 0.0;
      $normalizedItems = [];
      foreach ($cart as $dressId => $cartItem){
        $dressStmt = $this->pdo->prepare("SELECT price FROM dresses WHERE dress_id = ?");
        $dressStmt->execute([(int)$dressId]);
        $price = (float)$dressStmt->fetchColumn();
        $qty = (int)($cartItem['qty'] ?? 1);
        $size = (int)($cartItem['size'] ?? 40);
        $total += $price * $qty;
        $normalizedItems[] = ['dress_id' => (int)$dressId, 'qty' => $qty, 'size' => $size, 'price' => $price];
      }

      $orderStmt = $this->pdo->prepare(
        "INSERT INTO orders (customer_id, total_amount, payment_method, order_status)
         VALUES (?, ?, ?, 'new')"
      );
      $orderStmt->execute([$customerId, $total, $customerData['payment_method'] ?? 'cash_on_delivery']);
      $orderId = (int)$this->pdo->lastInsertId();

      foreach ($normalizedItems as $item){
        $itemStmt = $this->pdo->prepare(
          "INSERT INTO order_items (order_id, dress_id, quantity, size_selected, unit_price)
           VALUES (?, ?, ?, ?, ?)"
        );
        $itemStmt->execute([$orderId, $item['dress_id'], $item['qty'], $item['size'], $item['price']]);
      }

      $this->pdo->commit();
      return $orderId;
    } catch (Exception $e){
      $this->pdo->rollBack();
      throw $e;
    }
  }
  public function all(){
    $stmt = $this->pdo->query("SELECT o.*, c.full_name, c.email, c.phone FROM orders o
                               LEFT JOIN customers c ON c.customer_id = o.customer_id
                               ORDER BY o.order_id DESC");
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
  }
  public function items($order_id){
    $stmt = $this->pdo->prepare("SELECT oi.*, d.dress_name FROM order_items oi
                                 LEFT JOIN dresses d ON d.dress_id = oi.dress_id
                                 WHERE oi.order_id = ?");
    $stmt->execute([$order_id]);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
  }
  public function setStatus($order_id, $status){
    $stmt = $this->pdo->prepare("UPDATE orders SET order_status=? WHERE order_id=?");
    return $stmt->execute([$status, $order_id]);
  }
}
?>
