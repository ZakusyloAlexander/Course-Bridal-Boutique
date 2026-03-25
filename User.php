<?php
class User {
  private $pdo;
  public function __construct($pdo){ $this->pdo = $pdo; }

  public function register($name, $email, $password){
    $fullName = trim($name);
    $normalizedEmail = strtolower(trim($email));
    if ($fullName === ''){
      throw new Exception('Вкажіть імʼя.');
    }
    if (!filter_var($normalizedEmail, FILTER_VALIDATE_EMAIL)){
      throw new Exception('Некоректний email.');
    }
    if (strlen((string)$password) < 6){
      throw new Exception('Пароль має містити щонайменше 6 символів.');
    }
    // Check duplicate email first for friendly error
    $check = $this->pdo->prepare("SELECT 1 FROM users WHERE email = ? LIMIT 1");
    $check->execute([$normalizedEmail]);
    if ($check->fetchColumn()){
      throw new Exception('Користувач з таким email вже існує.');
    }
    $hash = password_hash($password, PASSWORD_BCRYPT);
    $stmt = $this->pdo->prepare("INSERT INTO users (full_name, email, password, role) VALUES (?, ?, ?, 'customer')");
    try {
      $stmt->execute([$fullName, $normalizedEmail, $hash]);
    } catch (PDOException $e) {
      if (($e->errorInfo[0] ?? '') === '23000') {
        throw new Exception('Користувач з таким email вже існує.');
      }
      throw $e;
    }
    return true;
  }
  public function login($email, $password){
    $normalizedEmail = strtolower(trim($email));
    $stmt = $this->pdo->prepare("SELECT * FROM users WHERE email = ?");
    $stmt->execute([$normalizedEmail]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);
    if ($user && password_verify($password, $user['password'])){
      $_SESSION['user'] = $user;
      return true;
    }
    return false;
  }
}
?>
