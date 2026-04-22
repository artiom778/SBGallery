<?php
require_once 'config.php';
require_once 'auth.php';
requireAdmin(); // Только для администратора

// Проверяем, был ли передан альбом
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['album'])) {
    $albumPath = basename($_POST['album']); // Безопасное получение имени
    $fullPath = UPLOAD_DIR . $albumPath;
    
    // Проверяем, существует ли альбом
    if (is_dir($fullPath)) {
        // Функция для рекурсивного удаления папки со всем содержимым
        function deleteDirectory($dir) {
            if (!file_exists($dir)) {
                return true;
            }
            
            if (!is_dir($dir)) {
                return unlink($dir);
            }
            
            foreach (scandir($dir) as $item) {
                if ($item == '.' || $item == '..') {
                    continue;
                }
                
                if (!deleteDirectory($dir . DIRECTORY_SEPARATOR . $item)) {
                    return false;
                }
            }
            
            return rmdir($dir);
        }
        
        // Удаляем альбом
        if (deleteDirectory($fullPath)) {
            $_SESSION['message'] = "Альбом '" . htmlspecialchars($albumPath) . "' успешно удален";
        } else {
            $_SESSION['message'] = "Ошибка при удалении альбома";
        }
    } else {
        $_SESSION['message'] = "Альбом не найден";
    }
} else {
    $_SESSION['message'] = "Не указан альбом для удаления";
}

// Перенаправляем на главную страницу
header('Location: index.php');
exit();
?>