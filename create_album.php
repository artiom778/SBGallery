<?php
require_once 'config.php';
require_once 'auth.php';
requireAdmin(); // Только для администратора
<?php
require_once 'config.php';

$error = '';
$editAlbum = $_GET['edit'] ?? '';

// Режим редактирования
if ($editAlbum && is_dir(UPLOAD_DIR . $editAlbum)) {
    $albumInfo = getAlbumInfo($editAlbum);
    $albumName = $albumInfo['name'];
    $albumDescription = $albumInfo['description'];
    $isEdit = true;
} else {
    $albumName = '';
    $albumDescription = '';
    $isEdit = false;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $albumName = trim($_POST['album_name'] ?? '');
    $description = trim($_POST['description'] ?? '');
    
    if (empty($albumName)) {
        $error = 'Введите название альбома';
    } else {
        if ($isEdit && $editAlbum) {
            // Обновление существующего альбома
            if (updateAlbumInfo($editAlbum, $albumName, $description)) {
                $_SESSION['message'] = "Альбом '$albumName' успешно обновлен!";
                header('Location: album.php?album=' . urlencode($editAlbum));
                exit();
            } else {
                $error = 'Ошибка при обновлении альбома';
            }
        } else {
            // Создание нового альбома
            $safeName = sanitizeAlbumName($albumName);
            $albumPath = UPLOAD_DIR . $safeName;
            
            // Добавляем суффикс если альбом существует
            $counter = 1;
            $originalPath = $albumPath;
            while (file_exists($albumPath)) {
                $albumPath = $originalPath . '_' . $counter;
                $counter++;
            }
            
            if (mkdir($albumPath, 0755, true)) {
                updateAlbumInfo(basename($albumPath), $albumName, $description);
                $_SESSION['message'] = "Альбом '$albumName' успешно создан!";
                header('Location: index.php');
                exit();
            } else {
                $error = 'Ошибка при создании альбома';
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $isEdit ? 'Редактировать альбом' : 'Создать альбом' ?></title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            padding: 20px;
            display: flex;
            justify-content: center;
            align-items: center;
        }

        .form-container {
            background: white;
            border-radius: 15px;
            padding: 40px;
            max-width: 500px;
            width: 100%;
            box-shadow: 0 10px 30px rgba(0,0,0,0.2);
        }

        h1 {
            color: #333;
            margin-bottom: 30px;
            text-align: center;
        }

        .form-group {
            margin-bottom: 20px;
        }

        label {
            display: block;
            margin-bottom: 8px;
            color: #333;
            font-weight: bold;
        }

        input, textarea {
            width: 100%;
            padding: 12px;
            border: 2px solid #e0e0e0;
            border-radius: 8px;
            font-size: 16px;
            transition: border-color 0.3s;
        }

        input:focus, textarea:focus {
            outline: none;
            border-color: #667eea;
        }

        textarea {
            resize: vertical;
            min-height: 100px;
        }

        .btn {
            width: 100%;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 12px;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            font-size: 16px;
            font-weight: bold;
            transition: transform 0.3s;
        }

        .btn:hover {
            transform: translateY(-2px);
        }

        .btn-secondary {
            background: #6c757d;
            margin-top: 10px;
        }

        .error {
            background: #f44336;
            color: white;
            padding: 12px;
            border-radius: 8px;
            margin-bottom: 20px;
            text-align: center;
        }
    </style>
</head>
<body>
    <div class="form-container">
        <h1><?= $isEdit ? '✏️ Редактировать альбом' : '📁 Создать новый альбом' ?></h1>
        
        <?php if ($error): ?>
            <div class="error"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>
        
        <form method="POST">
            <div class="form-group">
                <label for="album_name">Название альбома *</label>
                <input type="text" id="album_name" name="album_name" value="<?= htmlspecialchars($albumName) ?>" required autofocus>
            </div>
            
            <div class="form-group">
                <label for="description">Описание (необязательно)</label>
                <textarea id="description" name="description" placeholder="Опишите, что находится в этом альбоме..."><?= htmlspecialchars($albumDescription) ?></textarea>
            </div>
            
            <button type="submit" class="btn"><?= $isEdit ? 'Сохранить изменения' : 'Создать альбом' ?></button>
            <a href="<?= $isEdit ? 'album.php?album=' . urlencode($editAlbum) : 'index.php' ?>" class="btn btn-secondary" style="display: block; text-align: center; text-decoration: none;">Отмена</a>
        </form>
    </div>
</body>
</html>