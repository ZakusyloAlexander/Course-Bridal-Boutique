<?php
class ImageManager {
  private $pdo;
  private $basePath;
  private $webPath;
  
  public function __construct($pdo, $basePath = 'images/', $webPath = 'images/') {
    $this->pdo = $pdo;
    $this->basePath = rtrim($basePath, '/') . '/';
    $this->webPath = rtrim($webPath, '/') . '/';
    $this->createDirectories();
  }
  
  private function createDirectories() {
    $dirs = [
      $this->basePath . 'products',
      $this->basePath . 'thumbnails',
      $this->basePath . 'temp',
      $this->basePath . 'backup'
    ];
    
    foreach($dirs as $dir) {
      if (!is_dir($dir)) {
        @mkdir($dir, 0777, true);
      }
    }
  }
  
  public function uploadProductImages($productId, $categoryId, $files) {
    $uploadedImages = [];
    
    if (empty($files['name'][0])) {
      return $uploadedImages;
    }
    
    // Створюємо папку для товару
    $productDir = $this->basePath . 'products/category_' . $categoryId . '/product_' . $productId;
    if (!is_dir($productDir)) {
      @mkdir($productDir, 0777, true);
    }
    
    foreach($files['name'] as $i => $name) {
      $tmp = $files['tmp_name'][$i];
      if (!$tmp) continue;
      
      // Валідація
      if (!$this->validateImage($files, $i)) {
        continue;
      }
      
      // Генеруємо унікальне ім'я файлу
      $ext = strtolower(pathinfo($name, PATHINFO_EXTENSION));
      $filename = 'img_' . date('Ymd_His') . '_' . $i . '.' . $ext;
      $filePath = $productDir . '/' . $filename;
      
      if (move_uploaded_file($tmp, $filePath)) {
        // Створюємо мініатюру
        $thumbnailPath = $this->createThumbnail($filePath, $productId, $i);
        
        // Зберігаємо в базу даних
        $imageData = [
          'product_id' => $productId,
          'image_path' => $filePath,
          'thumbnail_path' => $thumbnailPath,
          'original_name' => $name,
          'file_size' => filesize($filePath),
          'sort_order' => $i
        ];
        
        $this->saveImageToDatabase($imageData);
        $uploadedImages[] = $imageData;
        
        echo "<p style='color:green'>✓ Зображення '{$name}' успішно завантажено</p>";
      } else {
        echo "<p style='color:red'>✗ Помилка завантаження '{$name}'</p>";
      }
    }
    
    return $uploadedImages;
  }
  
  private function validateImage($files, $index) {
    $allowedTypes = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
    $ext = strtolower(pathinfo($files['name'][$index], PATHINFO_EXTENSION));
    
    if (!in_array($ext, $allowedTypes)) {
      echo "<p style='color:red'>Файл '{$files['name'][$index]}' має недопустимий тип. Дозволені: " . implode(', ', $allowedTypes) . "</p>";
      return false;
    }
    
    if ($files['size'][$index] > 5 * 1024 * 1024) {
      echo "<p style='color:red'>Файл '{$files['name'][$index]}' занадто великий. Максимум 5MB.</p>";
      return false;
    }
    
    return true;
  }
  
  private function createThumbnail($imagePath, $productId, $index) {
    $thumbnailDir = $this->basePath . 'thumbnails/product_' . $productId;
    if (!is_dir($thumbnailDir)) {
      @mkdir($thumbnailDir, 0777, true);
    }
    
    $ext = strtolower(pathinfo($imagePath, PATHINFO_EXTENSION));
    $thumbnailPath = $thumbnailDir . '/thumb_' . basename($imagePath);
    
    // Створюємо мініатюру 300x300
    if ($this->resizeImage($imagePath, $thumbnailPath, 300, 300)) {
      return $thumbnailPath;
    }
    
    return null;
  }
  
  private function resizeImage($sourcePath, $destPath, $maxWidth, $maxHeight) {
    $imageInfo = getimagesize($sourcePath);
    if (!$imageInfo) return false;
    
    $sourceWidth = $imageInfo[0];
    $sourceHeight = $imageInfo[1];
    $mimeType = $imageInfo['mime'];
    
    // Розраховуємо нові розміри зі збереженням пропорцій
    $ratio = min($maxWidth / $sourceWidth, $maxHeight / $sourceHeight);
    $newWidth = intval($sourceWidth * $ratio);
    $newHeight = intval($sourceHeight * $ratio);
    
    // Створюємо зображення
    switch ($mimeType) {
      case 'image/jpeg':
        $sourceImage = imagecreatefromjpeg($sourcePath);
        break;
      case 'image/png':
        $sourceImage = imagecreatefrompng($sourcePath);
        break;
      case 'image/gif':
        $sourceImage = imagecreatefromgif($sourcePath);
        break;
      case 'image/webp':
        $sourceImage = imagecreatefromwebp($sourcePath);
        break;
      default:
        return false;
    }
    
    if (!$sourceImage) return false;
    
    // Створюємо нове зображення
    $destImage = imagecreatetruecolor($newWidth, $newHeight);
    
    // Зберігаємо прозорість для PNG та GIF
    if ($mimeType == 'image/png' || $mimeType == 'image/gif') {
      imagealphablending($destImage, false);
      imagesavealpha($destImage, true);
      $transparent = imagecolorallocatealpha($destImage, 255, 255, 255, 127);
      imagefilledrectangle($destImage, 0, 0, $newWidth, $newHeight, $transparent);
    }
    
    // Змінюємо розмір
    imagecopyresampled($destImage, $sourceImage, 0, 0, 0, 0, $newWidth, $newHeight, $sourceWidth, $sourceHeight);
    
    // Зберігаємо
    $result = false;
    switch ($mimeType) {
      case 'image/jpeg':
        $result = imagejpeg($destImage, $destPath, 85);
        break;
      case 'image/png':
        $result = imagepng($destImage, $destPath, 8);
        break;
      case 'image/gif':
        $result = imagegif($destImage, $destPath);
        break;
      case 'image/webp':
        $result = imagewebp($destImage, $destPath, 85);
        break;
    }
    
    // Очищуємо пам'ять
    imagedestroy($sourceImage);
    imagedestroy($destImage);
    
    return $result;
  }
  
  private function saveImageToDatabase($imageData) {
    $stmt = $this->pdo->prepare("INSERT INTO product_images (product_id, image_path, thumbnail_path, original_name, file_size, sort_order) VALUES (?, ?, ?, ?, ?, ?)");
    return $stmt->execute([
      $imageData['product_id'],
      $imageData['image_path'],
      $imageData['thumbnail_path'],
      $imageData['original_name'],
      $imageData['file_size'],
      $imageData['sort_order']
    ]);
  }
  
  public function getProductImages($productId) {
    $stmt = $this->pdo->prepare("SELECT * FROM product_images WHERE product_id = ? ORDER BY sort_order, image_id");
    $stmt->execute([$productId]);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
  }
  
  public function getFirstImage($productId) {
    $stmt = $this->pdo->prepare("SELECT image_path, thumbnail_path FROM product_images WHERE product_id = ? ORDER BY sort_order, image_id LIMIT 1");
    $stmt->execute([$productId]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($row) {
      // Повертаємо мініатюру якщо вона існує, інакше оригінал
      if ($row['thumbnail_path'] && file_exists($row['thumbnail_path'])) {
        return $row['thumbnail_path'];
      } elseif ($row['image_path'] && file_exists($row['image_path'])) {
        return $row['image_path'];
      }
    }
    
    return null;
  }
  
  public function deleteImage($imageId) {
    // Отримуємо дані про зображення
    $stmt = $this->pdo->prepare("SELECT image_path, thumbnail_path FROM product_images WHERE image_id = ?");
    $stmt->execute([$imageId]);
    $image = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($image) {
      // Видаляємо файли
      if ($image['image_path'] && file_exists($image['image_path'])) {
        @unlink($image['image_path']);
      }
      if ($image['thumbnail_path'] && file_exists($image['thumbnail_path'])) {
        @unlink($image['thumbnail_path']);
      }
      
      // Видаляємо запис з бази даних
      $del = $this->pdo->prepare("DELETE FROM product_images WHERE image_id = ?");
      return $del->execute([$imageId]);
    }
    
    return false;
  }
  
  public function getImageStats() {
    $stmt = $this->pdo->query("SELECT COUNT(*) as total FROM product_images");
    $total = $stmt->fetch(PDO::FETCH_ASSOC)['total'];
    
    $stmt = $this->pdo->query("SELECT SUM(file_size) as total_size FROM product_images WHERE file_size IS NOT NULL");
    $totalSize = $stmt->fetch(PDO::FETCH_ASSOC)['total_size'] ?? 0;
    
    return [
      'total_images' => $total,
      'total_size' => $totalSize,
      'total_size_mb' => round($totalSize / 1024 / 1024, 2)
    ];
  }
}
?>

