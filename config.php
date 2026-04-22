<?php
// config.php

// Запускаем сессию только если она еще не активна
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

define('BASE_DIR', __DIR__ . '/');
define('UPLOAD_DIR', 'uploads/');
define('MAX_FILE_SIZE', 500 * 1024 * 1024); // 500MB для видео
define('MAX_FILE_UPLOADS', 20); // 20 файлов за раз
define('ALLOWED_IMAGE_TYPES', ['image/jpeg', 'image/png', 'image/gif', 'image/webp']);
define('ALLOWED_VIDEO_TYPES', [
    'video/mp4', 
    'video/webm', 
    'video/ogg', 
    'video/quicktime', 
    'video/x-msvideo',
    'video/mpeg',
    'video/x-matroska',
    'video/mp2t',
    'video/3gpp',
    'video/x-flv'
]);
define('ALLOWED_TYPES', array_merge(ALLOWED_IMAGE_TYPES, ALLOWED_VIDEO_TYPES));

// Создаем папку для загрузок, если её нет
if (!file_exists(UPLOAD_DIR)) {
    mkdir(UPLOAD_DIR, 0755, true);
}

// ... остальной код config.php без изменений



// Функция для создания безопасного имени альбома
function sanitizeAlbumName($name) {
    $translit = [
        'а' => 'a', 'б' => 'b', 'в' => 'v', 'г' => 'g', 'д' => 'd', 'е' => 'e', 'ё' => 'e',
        'ж' => 'zh', 'з' => 'z', 'и' => 'i', 'й' => 'y', 'к' => 'k', 'л' => 'l', 'м' => 'm',
        'н' => 'n', 'о' => 'o', 'п' => 'p', 'р' => 'r', 'с' => 's', 'т' => 't', 'у' => 'u',
        'ф' => 'f', 'х' => 'h', 'ц' => 'ts', 'ч' => 'ch', 'ш' => 'sh', 'щ' => 'sch', 'ъ' => '',
        'ы' => 'y', 'ь' => '', 'э' => 'e', 'ю' => 'yu', 'я' => 'ya',
        'А' => 'A', 'Б' => 'B', 'В' => 'V', 'Г' => 'G', 'Д' => 'D', 'Е' => 'E', 'Ё' => 'E',
        'Ж' => 'Zh', 'З' => 'Z', 'И' => 'I', 'Й' => 'Y', 'К' => 'K', 'Л' => 'L', 'М' => 'M',
        'Н' => 'N', 'О' => 'O', 'П' => 'P', 'Р' => 'R', 'С' => 'S', 'Т' => 'T', 'У' => 'U',
        'Ф' => 'F', 'Х' => 'H', 'Ц' => 'Ts', 'Ч' => 'Ch', 'Ш' => 'Sh', 'Щ' => 'Sch', 'Ъ' => '',
        'Ы' => 'Y', 'Ь' => '', 'Э' => 'E', 'Ю' => 'Yu', 'Я' => 'Ya'
    ];
    
    $name = strtr($name, $translit);
    $name = preg_replace('/[^a-zA-Z0-9_\-]/', '_', $name);
    $name = preg_replace('/_{2,}/', '_', $name);
    return trim($name, '_');
}

// Функция для получения всех альбомов
function getAlbums() {
    $albums = [];
    if (is_dir(UPLOAD_DIR)) {
        $dirs = scandir(UPLOAD_DIR);
        foreach ($dirs as $dir) {
            if ($dir != '.' && $dir != '..' && is_dir(UPLOAD_DIR . $dir)) {
                $infoFile = UPLOAD_DIR . $dir . '/album_info.json';
                $info = ['name' => $dir, 'created' => filemtime(UPLOAD_DIR . $dir)];
                
                if (file_exists($infoFile)) {
                    $jsonInfo = json_decode(file_get_contents($infoFile), true);
                    if ($jsonInfo) {
                        $info = array_merge($info, $jsonInfo);
                    }
                }
                
                // Получаем обложку альбома
                $coverFile = UPLOAD_DIR . $dir . '/cover.txt';
                if (file_exists($coverFile)) {
                    $info['cover'] = trim(file_get_contents($coverFile));
                } else {
                    // Если обложка не задана, берем первый файл
                    $files = glob(UPLOAD_DIR . $dir . '/*.{jpg,jpeg,png,gif,webp,mp4,webm,ogg,mov,avi,mkv}', GLOB_BRACE);
                    $info['cover'] = !empty($files) ? basename($files[0]) : null;
                }
                
                // Подсчет файлов в альбоме
                $files = glob(UPLOAD_DIR . $dir . '/*.{jpg,jpeg,png,gif,webp,mp4,webm,ogg,mov,avi,mkv,mpg,mpeg,3gp,flv}', GLOB_BRACE);
                $info['file_count'] = count($files);
                $info['path'] = $dir;
                $albums[] = $info;
            }
        }
        
        usort($albums, function($a, $b) {
            return $b['created'] - $a['created'];
        });
    }
    return $albums;
}

// Функция для получения всех файлов из альбома
function getAlbumFiles($albumPath) {
    $files = [];
    $fullPath = UPLOAD_DIR . $albumPath;
    
    if (is_dir($fullPath)) {
        $items = scandir($fullPath);
        foreach ($items as $item) {
            if ($item != '.' && $item != '..' && $item != 'album_info.json' && $item != 'cover.txt') {
                $ext = strtolower(pathinfo($item, PATHINFO_EXTENSION));
                $isVideo = in_array($ext, ['mp4', 'webm', 'ogg', 'mov', 'avi', 'mpeg', 'mpg', 'mkv', '3gp', 'flv', 'ts']);
                $isImage = in_array($ext, ['jpg', 'jpeg', 'png', 'gif', 'webp']);
                
                if ($isVideo || $isImage) {
                    $files[] = [
                        'filename' => $item,
                        'size' => filesize($fullPath . '/' . $item),
                        'modified' => filemtime($fullPath . '/' . $item),
                        'is_video' => $isVideo,
                        'is_image' => $isImage,
                        'is_cover' => isCover($albumPath, $item),
                        'type' => $isVideo ? 'video' : 'image'
                    ];
                }
            }
        }
        
        usort($files, function($a, $b) {
            return $b['modified'] - $a['modified'];
        });
    }
    return $files;
}

// Функция для проверки, является ли файл обложкой
function isCover($albumPath, $filename) {
    $coverFile = UPLOAD_DIR . $albumPath . '/cover.txt';
    if (file_exists($coverFile)) {
        $cover = trim(file_get_contents($coverFile));
        return $cover === $filename;
    }
    return false;
}

// Функция для установки обложки альбома
function setAlbumCover($albumPath, $filename) {
    $coverFile = UPLOAD_DIR . $albumPath . '/cover.txt';
    return file_put_contents($coverFile, $filename);
}

// Функция для получения информации об альбоме
function getAlbumInfo($albumPath) {
    $infoFile = UPLOAD_DIR . $albumPath . '/album_info.json';
    $defaultInfo = [
        'name' => $albumPath,
        'description' => '',
        'created' => filemtime(UPLOAD_DIR . $albumPath)
    ];
    
    if (file_exists($infoFile)) {
        $jsonInfo = json_decode(file_get_contents($infoFile), true);
        if ($jsonInfo) {
            $defaultInfo = array_merge($defaultInfo, $jsonInfo);
        }
    }
    
    return $defaultInfo;
}

// Функция для обновления информации об альбоме
function updateAlbumInfo($albumPath, $name, $description) {
    $infoFile = UPLOAD_DIR . $albumPath . '/album_info.json';
    $info = [
        'name' => $name,
        'description' => $description,
        'updated' => time()
    ];
    return file_put_contents($infoFile, json_encode($info, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
}

// Функция для форматирования размера файла
function formatFileSize($bytes) {
    if ($bytes >= 1073741824) {
        return number_format($bytes / 1073741824, 2) . ' GB';
    } elseif ($bytes >= 1048576) {
        return number_format($bytes / 1048576, 2) . ' MB';
    } elseif ($bytes >= 1024) {
        return number_format($bytes / 1024, 2) . ' KB';
    } else {
        return $bytes . ' bytes';
    }
}

// Функция для получения иконки типа файла
function getFileIcon($isVideo) {
    return $isVideo ? '🎬' : '📷';
}
?>