<?php
include "db.php";
include "Product.php";

echo "<h2>Перевірка зображень товарів</h2>";

$p = new Product($pdo);

try {
    // Отримуємо всі зображення з бази даних
    $stmt = $pdo->query("SELECT image_id, product_id, image_path FROM product_images ORDER BY product_id");
    $images = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    $totalImages = count($images);
    $existingImages = 0;
    $missingImages = 0;
    $brokenLinks = [];
    
    echo "<p>Перевіряємо {$totalImages} зображень...</p>";
    
    foreach($images as $image) {
        $imagePath = $image['image_path'];
        
        if(file_exists($imagePath)) {
            $existingImages++;
            echo "<p style='color:green'>✓ {$imagePath}</p>";
        } else {
            $missingImages++;
            $brokenLinks[] = $image;
            echo "<p style='color:red'>✗ {$imagePath} (не знайдено)</p>";
        }
    }
    
    echo "<hr>";
    echo "<h3>Статистика:</h3>";
    echo "<p><strong>Всього зображень:</strong> {$totalImages}</p>";
    echo "<p style='color:green'><strong>Існуючих:</strong> {$existingImages}</p>";
    echo "<p style='color:red'><strong>Відсутніх:</strong> {$missingImages}</p>";
    
    if($missingImages > 0) {
        echo "<hr>";
        echo "<h3>Відсутні зображення:</h3>";
        echo "<form method='post'>";
        echo "<button type='submit' name='cleanup' value='1' onclick='return confirm(\"Видалити всі посилання на відсутні зображення?\")' style='background:#dc3545; color:white; padding:10px; border:none; border-radius:5px; cursor:pointer;'>Очистити відсутні зображення</button>";
        echo "</form>";
        
        echo "<table border='1' style='border-collapse:collapse; margin-top:20px;'>";
        echo "<tr><th>ID</th><th>Товар ID</th><th>Шлях</th><th>Дія</th></tr>";
        
        foreach($brokenLinks as $broken) {
            echo "<tr>";
            echo "<td>{$broken['image_id']}</td>";
            echo "<td>{$broken['product_id']}</td>";
            echo "<td>{$broken['image_path']}</td>";
            echo "<td><a href='admin.php?tab=products&images={$broken['product_id']}&imgdel={$broken['image_id']}' onclick='return confirm(\"Видалити?\")'>Видалити</a></td>";
            echo "</tr>";
        }
        echo "</table>";
    }
    
    // Обробка очищення
    if($_POST['cleanup'] ?? false) {
        echo "<hr>";
        echo "<h3>Очищення відсутніх зображень...</h3>";
        
        $deletedCount = 0;
        foreach($brokenLinks as $broken) {
            $stmt = $pdo->prepare("DELETE FROM product_images WHERE image_id = ?");
            if($stmt->execute([$broken['image_id']])) {
                $deletedCount++;
                echo "<p style='color:orange'>Видалено: {$broken['image_path']}</p>";
            }
        }
        
        echo "<p><strong>Видалено {$deletedCount} записів з бази даних.</strong></p>";
        echo "<p><a href='check_images.php'>Оновити перевірку</a></p>";
    }
    
    echo "<hr>";
    echo "<h3>Рекомендації:</h3>";
    echo "<ul>";
    echo "<li>Переконайтеся, що папка 'uploads' існує та має правильні права доступу</li>";
    echo "<li>При переносі сайту на інший сервер скопіюйте папку 'uploads' разом з файлами</li>";
    echo "<li>Регулярно перевіряйте цілісність зображень за допомогою цього скрипта</li>";
    echo "<li>Використовуйте відносні шляхи для зображень (наприклад: 'uploads/image.jpg')</li>";
    echo "</ul>";
    
    echo "<p><a href='admin.php'>Повернутися до адмінки</a> | <a href='index.php'>Переглянути каталог</a></p>";
    
} catch (Exception $e) {
    echo "<p style='color:red'>Помилка: " . $e->getMessage() . "</p>";
}
?>

