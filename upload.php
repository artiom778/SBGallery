<?php
require_once 'config.php';

// Установка PHP настроек для больших файлов
ini_set('upload_max_filesize', '500M');
ini_set('post_max_size', '10240M'); // 10GB для нескольких файлов
ini_set('max_execution_time', '3600'); // 1 час
ini_set('max_input_time', '3600');
ini_set('memory_limit', '1024M'); // 1GB памяти
ini_set('max_file_uploads', MAX_FILE_UPLOADS);

$album = $_GET['album'] ?? $_POST['album'] ?? '';

// Обработка удаления файла
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_file'])) {
    $album = $_POST['album'] ?? '';
    $filename = basename($_POST['delete_file']);
    $filepath = UPLOAD_DIR . $album . '/' . $filename;
    
    if (file_exists($filepath) && is_file($filepath)) {
        if (unlink($filepath)) {
            $_SESSION['message'] = "Файл удален";
        } else {
            $_SESSION['message'] = "Ошибка при удалении";
        }
    }
    header('Location: album.php?album=' . urlencode($album));
    exit();
}

// Обработка множественной загрузки
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['files'])) {
    if (empty($album) || !is_dir(UPLOAD_DIR . $album)) {
        $_SESSION['message'] = 'Альбом не найден';
        header('Location: index.php');
        exit();
    }
    
    $uploaded = 0;
    $failed = 0;
    $errors = [];
    $totalFiles = count($_FILES['files']['tmp_name']);
    
    if ($totalFiles > MAX_FILE_UPLOADS) {
        $_SESSION['message'] = "Превышен лимит количества файлов. Максимум: " . MAX_FILE_UPLOADS;
        header('Location: album.php?album=' . urlencode($album));
        exit();
    }
    
    foreach ($_FILES['files']['tmp_name'] as $key => $tmp_name) {
        if ($_FILES['files']['error'][$key] !== UPLOAD_ERR_OK) {
            $failed++;
            $errorCode = $_FILES['files']['error'][$key];
            $errorMsg = '';
            
            switch ($errorCode) {
                case UPLOAD_ERR_INI_SIZE:
                case UPLOAD_ERR_FORM_SIZE:
                    $errorMsg = 'превышает 500MB';
                    break;
                case UPLOAD_ERR_PARTIAL:
                    $errorMsg = 'загружен частично';
                    break;
                default:
                    $errorMsg = 'ошибка загрузки';
            }
            
            $errors[] = $_FILES['files']['name'][$key] . " - $errorMsg";
            continue;
        }
        
        $file_size = $_FILES['files']['size'][$key];
        $file_name = $_FILES['files']['name'][$key];
        
        if ($file_size > MAX_FILE_SIZE) {
            $failed++;
            $errors[] = "$file_name - превышает 500MB";
            continue;
        }
        
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mime_type = finfo_file($finfo, $tmp_name);
        finfo_close($finfo);
        
        if (!in_array($mime_type, ALLOWED_TYPES)) {
            $failed++;
            $errors[] = "$file_name - неподдерживаемый формат";
            continue;
        }
        
        $extension = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));
        $filename = uniqid() . '_' . time() . '_' . $key . '.' . $extension;
        $destination = UPLOAD_DIR . $album . '/' . $filename;
        
        if (move_uploaded_file($tmp_name, $destination)) {
            $uploaded++;
        } else {
            $failed++;
            $errors[] = "$file_name - ошибка сохранения";
        }
    }
    
    if ($uploaded > 0) {
        $_SESSION['message'] = "✅ Загружено файлов: $uploaded из $totalFiles";
        if ($failed > 0) {
            $_SESSION['message'] .= " | ❌ Ошибок: $failed";
        }
    } else {
        $_SESSION['message'] = "❌ Не удалось загрузить ни одного файла";
    }
    
    if (!empty($errors)) {
        $_SESSION['upload_errors'] = $errors;
    }
    
    header('Location: album.php?album=' . urlencode($album));
    exit();
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Загрузка файлов</title>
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

        .upload-container {
            background: white;
            border-radius: 15px;
            padding: 40px;
            max-width: 800px;
            width: 100%;
            box-shadow: 0 10px 30px rgba(0,0,0,0.2);
        }

        h1 {
            color: #333;
            margin-bottom: 10px;
            text-align: center;
        }

        .album-name {
            color: #667eea;
            margin-bottom: 30px;
            font-weight: bold;
            font-size: 18px;
            text-align: center;
        }

        .upload-area {
            border: 2px dashed #ccc;
            border-radius: 10px;
            padding: 40px;
            margin: 20px 0;
            cursor: pointer;
            transition: all 0.3s;
            background: #fafafa;
            text-align: center;
        }

        .upload-area:hover {
            border-color: #667eea;
            background: #f0f0ff;
        }

        .upload-icon {
            font-size: 64px;
            margin-bottom: 15px;
        }

        .upload-text {
            font-size: 18px;
            color: #666;
            margin-bottom: 10px;
        }

        .upload-hint {
            font-size: 12px;
            color: #999;
        }

        .format-list {
            margin-top: 10px;
            font-size: 11px;
            color: #ff9800;
            background: #fff3e0;
            display: inline-block;
            padding: 5px 10px;
            border-radius: 15px;
        }

        input[type="file"] {
            display: none;
        }

        .file-list {
            margin-top: 20px;
            max-height: 400px;
            overflow-y: auto;
        }

        .file-item {
            background: #f8f9fa;
            border-radius: 8px;
            padding: 10px;
            margin-bottom: 10px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            transition: all 0.3s;
        }

        .file-info {
            flex: 1;
        }

        .file-name {
            font-weight: bold;
            color: #333;
            margin-bottom: 5px;
            font-size: 14px;
            word-break: break-all;
        }

        .file-size {
            font-size: 11px;
            color: #999;
        }

        .remove-file {
            background: none;
            border: none;
            cursor: pointer;
            font-size: 18px;
            color: #999;
            padding: 0 5px;
        }

        .remove-file:hover {
            color: #f44336;
        }

        .button-group {
            display: flex;
            gap: 15px;
            justify-content: center;
            margin-top: 20px;
        }

        .btn {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 12px 30px;
            border: none;
            border-radius: 25px;
            cursor: pointer;
            font-size: 16px;
            font-weight: bold;
            transition: transform 0.3s;
            text-decoration: none;
            display: inline-block;
        }

        .btn:hover {
            transform: translateY(-2px);
        }

        .btn:disabled {
            opacity: 0.5;
            cursor: not-allowed;
        }

        .btn-secondary {
            background: #6c757d;
        }

        .stats {
            text-align: center;
            margin-top: 15px;
            font-size: 14px;
            color: #666;
            padding: 10px;
            background: #f8f9fa;
            border-radius: 8px;
        }

        .warning {
            background: #fff3cd;
            border: 1px solid #ffc107;
            color: #856404;
            padding: 10px;
            border-radius: 8px;
            margin-bottom: 20px;
            text-align: center;
            font-size: 13px;
        }

        @media (max-width: 768px) {
            .upload-container { padding: 20px; }
            .upload-area { padding: 20px; }
            .upload-icon { font-size: 48px; }
            .upload-text { font-size: 14px; }
        }
    </style>
</head>
<body>
    <div class="upload-container">
        <h1>📤 Загрузка файлов</h1>
        <div class="album-name">Альбом: <?= htmlspecialchars($album) ?></div>
        
        <div class="warning">
            ⚡ ВНИМАНИЕ: Максимальный размер файла - 500MB<br>
            ⏱️ Большие файлы могут загружаться долго, пожалуйста, не закрывайте страницу
        </div>
        
        <div class="upload-area" id="dropZone">
            <div class="upload-icon">📷🎬</div>
            <div class="upload-text">Перетащите файлы сюда или нажмите для выбора</div>
            <div class="upload-hint">Поддерживаются: фото (JPG, PNG, GIF, WEBP) и видео (MP4, WebM, MOV, AVI, MKV и др.)</div>
            <div class="format-list">⭐ Максимальный размер файла: 500MB | До 20 файлов за раз</div>
        </div>
        
        <input type="file" name="files[]" id="fileInput" accept="image/jpeg,image/png,image/gif,image/webp,video/mp4,video/webm,video/ogg,video/quicktime,video/x-msvideo,video/x-matroska" multiple>
        
        <div class="file-list" id="fileList"></div>
        <div class="stats" id="stats" style="display: none;"></div>
        
        <div class="button-group">
            <button type="button" class="btn" id="uploadBtn" disabled>📤 Загрузить все</button>
            <a href="album.php?album=<?= urlencode($album) ?>" class="btn btn-secondary">❌ Отмена</a>
        </div>
    </div>

    <script>
        const dropZone = document.getElementById('dropZone');
        const fileInput = document.getElementById('fileInput');
        const fileList = document.getElementById('fileList');
        const uploadBtn = document.getElementById('uploadBtn');
        const statsDiv = document.getElementById('stats');
        
        let filesQueue = [];
        let isUploading = false;
        const MAX_FILE_SIZE = 500 * 1024 * 1024; // 500MB
        
        function formatSize(bytes) {
            if (bytes >= 1073741824) return (bytes / 1073741824).toFixed(2) + ' GB';
            if (bytes >= 1048576) return (bytes / 1048576).toFixed(2) + ' MB';
            if (bytes >= 1024) return (bytes / 1024).toFixed(2) + ' KB';
            return bytes + ' B';
        }
        
        function updateFileList() {
            if (filesQueue.length === 0) {
                fileList.innerHTML = '<div style="text-align: center; padding: 20px; color: #999;">Нет выбранных файлов</div>';
                uploadBtn.disabled = true;
                statsDiv.style.display = 'none';
                return;
            }
            
            uploadBtn.disabled = false;
            statsDiv.style.display = 'block';
            
            let totalSize = 0;
            filesQueue.forEach(file => {
                totalSize += file.size;
            });
            
            statsDiv.innerHTML = `📊 Выбрано: ${filesQueue.length} файлов | Общий размер: ${formatSize(totalSize)}`;
            
            let html = '';
            filesQueue.forEach((file, index) => {
                const icon = file.type.startsWith('video/') ? '🎬' : '📷';
                
                html += `
                    <div class="file-item">
                        <div class="file-info">
                            <div class="file-name">${icon} ${escapeHtml(file.name)}</div>
                            <div class="file-size">${formatSize(file.size)}</div>
                        </div>
                        <button class="remove-file" onclick="removeFile(${index})">✖</button>
                    </div>
                `;
            });
            
            fileList.innerHTML = html;
        }
        
        function addFiles(files) {
            for (let file of files) {
                const allowedTypes = ['image/jpeg', 'image/png', 'image/gif', 'image/webp', 
                    'video/mp4', 'video/webm', 'video/ogg', 'video/quicktime', 'video/x-msvideo',
                    'video/x-matroska', 'video/mpeg'];
                
                if (!allowedTypes.includes(file.type)) {
                    alert(`Файл ${file.name} не поддерживается`);
                    continue;
                }
                
                if (file.size > MAX_FILE_SIZE) {
                    alert(`Файл ${file.name} (${formatSize(file.size)}) превышает 500MB`);
                    continue;
                }
                
                const exists = filesQueue.some(f => f.name === file.name && f.size === file.size);
                if (!exists) {
                    filesQueue.push({
                        id: Date.now() + Math.random(),
                        name: file.name,
                        size: file.size,
                        type: file.type,
                        file: file
                    });
                }
            }
            updateFileList();
        }
        
        window.removeFile = function(index) {
            if (!isUploading) {
                filesQueue.splice(index, 1);
                updateFileList();
            }
        };
        
        async function uploadAllFiles() {
            if (isUploading || filesQueue.length === 0) return;
            
            isUploading = true;
            uploadBtn.disabled = true;
            uploadBtn.textContent = '⏳ Загрузка... Пожалуйста, подождите';
            
            const formData = new FormData();
            filesQueue.forEach(fileObj => {
                formData.append('files[]', fileObj.file);
            });
            formData.append('album', '<?= addslashes($album) ?>');
            
            try {
                const response = await fetch('upload.php', {
                    method: 'POST',
                    body: formData
                });
                
                if (response.ok) {
                    window.location.href = 'album.php?album=<?= urlencode($album) ?>';
                } else {
                    alert('Ошибка при загрузке. Попробуйте загрузить файлы по одному.');
                    isUploading = false;
                    uploadBtn.disabled = false;
                    uploadBtn.textContent = '📤 Загрузить все';
                }
            } catch (error) {
                alert('Ошибка соединения. Проверьте интернет и попробуйте снова.');
                isUploading = false;
                uploadBtn.disabled = false;
                uploadBtn.textContent = '📤 Загрузить все';
            }
        }
        
        dropZone.addEventListener('click', () => {
            if (!isUploading) fileInput.click();
        });
        
        fileInput.addEventListener('change', (e) => {
            if (!isUploading && e.target.files.length > 0) {
                addFiles(Array.from(e.target.files));
                fileInput.value = '';
            }
        });
        
        dropZone.addEventListener('dragover', (e) => {
            e.preventDefault();
            dropZone.classList.add('dragover');
        });
        
        dropZone.addEventListener('dragleave', () => {
            dropZone.classList.remove('dragover');
        });
        
        dropZone.addEventListener('drop', (e) => {
            e.preventDefault();
            dropZone.classList.remove('dragover');
            if (!isUploading && e.dataTransfer.files.length > 0) {
                addFiles(Array.from(e.dataTransfer.files));
            }
        });
        
        uploadBtn.addEventListener('click', uploadAllFiles);
        
        function escapeHtml(text) {
            const div = document.createElement('div');
            div.textContent = text;
            return div.innerHTML;
        }
        
        updateFileList();
    </script>
</body>
</html>