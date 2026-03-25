<?php
include "db.php";

echo "<h2>Оновлення каталогу весiльних суконь</h2>";

try {
    $exists = $pdo->query("SELECT COUNT(*) FROM dresses")->fetchColumn();
    if ((int)$exists === 0) {
        $pdo->exec("INSERT INTO categories (category_name) VALUES ('Класичні'),('Мінімалістичні'),('Розкішні'),('Бохо'),('Для церемонії')");
        echo "<p>Категорiї додано.</p>";
    }
    echo "<p>База даних готова. Якщо потрiбна повна перебудова, iмпортуйте файл Online-storeofcheerfu.sql.</p>";
} catch (Exception $e) {
    echo "<p>Помилка: " . htmlspecialchars($e->getMessage()) . "</p>";
}
?>
