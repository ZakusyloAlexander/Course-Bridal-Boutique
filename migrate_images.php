<?php
include "db.php";
include "ImageManager.php";

echo "<h2>🔄 Міграція зображень до нової системи</h2>";

$im = new ImageManager($pdo);

try {
    // Отримуємо всі існуючі зображення з бази даних
    $stmt = $pdo->query("SELECT image_id, product_id, image_path FROM product_images WHERE image_path LIKE 'uploads/%'");
    $existingImages = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo "<p>Знайдено <strong>" . count($existingImages) . "</strong> зображень для міграції</p>";
    
    if (count($existingImages) == 0) {
        echo "<p style='color:green'>✅ Міграція не потрібна - всі зображення вже в новій системі</p>";
        echo "<p><a href='admin_new.php'>Перейти до нової адмінки</a></p>";
        exit;
    }
    
    $migratedCount = 0;
    $errorCount = 0;
    
    foreach($existingImages as $image) {
        $oldPath = $image['image_path'];
        $productId = $image['product_id'];
        
        echo "<div style='margin:10px 0; padding:10px; border:1px solid #ddd; border-radius:5px;'>";
        echo "<strong>Міграція:</strong> " . htmlspecialchars($oldPath) . "<br>";
        
        if (!file_exists($oldPath)) {
            echo "<span style='color:red'>❌ Файл не існує</span><br>";
            $errorCount++;
            echo "</div>";
            continue;
        }
        
        // Отримуємо категорію товару
        $stmt = $pdo->prepare("SELECT category_id FROM products WHERE product_id = ?");
        $stmt->execute([$productId]);
        $product = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$product) {
            echo "<span style='color:red'>❌ Товар не знайдено</span><br>";
            $errorCount++;
            echo "</div>";
            continue;
        }
        
        $categoryId = $product['category_id'];
        
        // Створюємо нову структуру папок
        $newDir = "images/products/category_{$categoryId}/product_{$productId}";
        if (!is_dir($newDir)) {
            @mkdir($newDir, 0777, true);
        }
        
        // Генеруємо нове ім'я файлу
        $ext = strtolower(pathinfo($oldPath, PATHINFO_EXTENSION));
        $newFilename = 'migrated_' . date('Ymd_His') . '_' . $image['image_id'] . '.' . $ext;
        $newPath = $newDir . '/' . $newFilename;
        
        // Копіюємо файл
        if (copy($oldPath, $newPath)) {
            // Створюємо мініатюру
            $thumbnailPath = $im->createThumbnail($newPath, $productId, 0);
            
            // Оновлюємо базу даних
            $stmt = $pdo->prepare("UPDATE product_images SET image_path = ?, thumbnail_path = ?, original_name = ?, file_size = ? WHERE image_id = ?");
            $stmt->execute([
                $newPath,
                $thumbnailPath,
                basename($oldPath),
                filesize($newPath),
                $image['image_id']
            ]);
            
            echo "<span style='color:green'>✅ Успішно мігровано</span><br>";
            echo "<strong>Новий шлях:</strong> " . htmlspecialchars($newPath) . "<br>";
            if ($thumbnailPath) {
                echo "<strong>Мініатюра:</strong> " . htmlspecialchars($thumbnailPath) . "<br>";
            }
            
            $migratedCount++;
        } else {
            echo "<span style='color:red'>❌ Помилка копіювання</span><br>";
            $errorCount++;
        }
        
        echo "</div>";
    }
    
    echo "<hr>";
    echo "<h3>📊 Результати міграції:</h3>";
    echo "<p style='color:green'><strong>✅ Успішно мігровано:</strong> {$migratedCount}</p>";
    echo "<p style='color:red'><strong>❌ Помилок:</strong> {$errorCount}</p>";
    
    if ($migratedCount > 0) {
        echo "<hr>";
        echo "<h3>🧹 Очищення старих файлів</h3>";
        echo "<form method='post'>";
        echo "<button type='submit' name='cleanup' value='1' onclick='return confirm(\"Видалити старі файли з папки uploads/?\")' style='background:#dc3545; color:white; padding:10px; border:none; border-radius:5px; cursor:pointer;'>Видалити старі файли</button>";
        echo "</form>";
        
        if ($_POST['cleanup'] ?? false) {
            echo "<h4>Видалення старих файлів...</h4>";
            $deletedFiles = 0;
            
            foreach($existingImages as $image) {
                $oldPath = $image['image_path'];
                if (file_exists($oldPath) && strpos($oldPath, 'uploads/') === 0) {
                    if (@unlink($oldPath)) {
                        echo "<p style='color:orange'>🗑️ Видалено: " . htmlspecialchars($oldPath) . "</p>";
                        $deletedFiles++;
                    }
                    else {
                        echo "<p style='color:red'>❌ Не вдалося видалити: " . htmlspecialchars($oldPath) . "</p>";
                    }
                }
            }
            
            echo "<p><strong>Видалено {$deletedFiles} старих файлів</strong></p>";
        }
    }
    
    echo "<hr>";
    echo "<h3>🎯 Наступні кроки:</h3>";
    echo "<ul>";
    echo "<li><a href='admin_new.php'>Перейти до нової адмінки</a></li>";
    echo "<li><a href='index_new.php'>Переглянути новий каталог</a></li>";
    echo "<li><a href='check_images.php'>Перевірити зображення</a></li>";
    echo "</ul>";
    
} catch (Exception $e) {
    echo "<p style='color:red'>Помилка: " . $e->getMessage() . "</p>";
}
?>

