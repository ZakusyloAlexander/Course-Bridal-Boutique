<?php
include "db.php";
if (session_status() === PHP_SESSION_NONE) session_start();
if (!isset($_GET['secret'])) { die("Forbidden"); }

$email = 'admin@bridal.local';
$password = 'Admin123!';
$hash = password_hash($password, PASSWORD_BCRYPT);

$existsStmt = $pdo->prepare("SELECT COUNT(*) FROM users WHERE email = ?");
$existsStmt->execute([$email]);
$exists = (int)$existsStmt->fetchColumn();

if (!$exists){
  $stmt = $pdo->prepare("INSERT INTO users (full_name, email, password, role) VALUES (?, ?, ?, 'admin')");
  $stmt->execute(['Site Administrator', $email, $hash]);
  echo "Admin user created: {$email} / {$password}";
} else {
  echo "Admin already exists: {$email}";
}
