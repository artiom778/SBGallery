<?php
require_once 'config.php';

$albumPath = $_GET['album'] ?? '';
if (empty($albumPath) || !is_dir(UPLOAD_DIR . $albumPath)) {
    $_SESSION['message'] = 'Альбом не найден';
    header('Location: index.php');
    exit();
}

// Обработка установки обложки
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['set_cover'])) {
    $filename = basename($_POST['set_cover']);
    $filepath = UPLOAD_DIR . $albumPath . '/' . $filename;
    
    if (file_exists($filepath)) {
        if (setAlbumCover($albumPath, $filename)) {
            $_SESSION['message'] = "Обложка альбома обновлена!";
        } else {
            $_SESSION['message'] = "Ошибка при установке обложки";
        }
    }
    header('Location: album.php?album=' . urlencode($albumPath));
    exit();
}

$albumInfo = getAlbumInfo($albumPath);
$files = getAlbumFiles($albumPath);
$message = $_SESSION['message'] ?? '';
$uploadErrors = $_SESSION['upload_errors'] ?? [];
unset($_SESSION['message']);
unset($_SESSION['upload_errors']);
?>

<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($albumInfo['name']) ?> - Технологии успеха Фотогалерея</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            padding: 20px;
        }
        .container { max-width: 1200px; margin: 0 auto; }
        .header {
            background: white;
            border-radius: 15px;
            padding: 20px;
            margin-bottom: 30px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.2);
        }
        .back-btn {
            display: inline-block;
            background: #6c757d;
            color: white;
            padding: 8px 20px;
            border-radius: 20px;
            text-decoration: none;
            margin-bottom: 15px;
            font-size: 14px;
            transition: background 0.3s;
        }
        .back-btn:hover { background: #5a6268; }
        h1 { color: #333; margin-bottom: 10px; font-size: 28px; }
        .album-description { color: #666; margin-bottom: 20px; line-height: 1.5; }
        .album-stats {
            background: #f8f9fa;
            padding: 15px;
            border-radius: 10px;
            margin-top: 15px;
            display: flex;
            gap: 20px;
            flex-wrap: wrap;
            justify-content: space-between;
            align-items: center;
        }
        .stat-item { display: flex; align-items: center; gap: 8px; color: #666; font-size: 14px; }
        .actions { display: flex; gap: 15px; flex-wrap: wrap; margin-top: 20px; }
        .btn {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 10px 25px;
            border: none;
            border-radius: 25px;
            cursor: pointer;
            font-size: 14px;
            font-weight: bold;
            transition: transform 0.3s;
            text-decoration: none;
            display: inline-block;
        }
        .btn:hover { transform: translateY(-2px); }
        .message {
            background: #4caf50;
            color: white;
            padding: 12px;
            border-radius: 8px;
            margin-bottom: 20px;
            text-align: center;
        }
        .message.warning { background: #ff9800; }
        .gallery {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
            gap: 20px;
        }
        .media-card {
            background: white;
            border-radius: 10px;
            overflow: hidden;
            box-shadow: 0 5px 15px rgba(0,0,0,0.2);
            transition: transform 0.3s;
            cursor: pointer;
            position: relative;
        }
        .media-card:hover { transform: translateY(-5px); }
        .media-card img, .media-card video {
            width: 100%;
            height: 200px;
            object-fit: cover;
        }
        .media-card video { background: #000; }
        .play-overlay {
            position: absolute;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            font-size: 48px;
            color: white;
            text-shadow: 0 0 10px rgba(0,0,0,0.5);
            pointer-events: none;
            z-index: 2;
        }
        .cover-badge {
            position: absolute;
            top: 10px;
            left: 10px;
            background: linear-gradient(135deg, #ffd700, #ffed4e);
            color: #333;
            padding: 4px 10px;
            border-radius: 20px;
            font-size: 11px;
            font-weight: bold;
            z-index: 2;
        }
        .file-number {
            position: absolute;
            top: 10px;
            right: 10px;
            background: rgba(0,0,0,0.6);
            color: white;
            padding: 4px 8px;
            border-radius: 5px;
            font-size: 11px;
            font-weight: bold;
        }
        .file-info {
            padding: 10px;
            font-size: 12px;
            color: #666;
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 8px;
        }
        .file-actions { display: flex; gap: 8px; }
        .set-cover-btn {
            background: linear-gradient(135deg, #ffd700, #ffed4e);
            color: #333;
            border: none;
            padding: 5px 10px;
            border-radius: 5px;
            cursor: pointer;
            font-size: 11px;
            font-weight: bold;
        }
        .delete-file {
            background: #ff4444;
            color: white;
            border: none;
            padding: 5px 10px;
            border-radius: 5px;
            cursor: pointer;
            font-size: 11px;
        }
        .delete-file:hover { background: #cc0000; }
        .empty {
            text-align: center;
            padding: 60px;
            background: white;
            border-radius: 15px;
            color: #666;
        }
        /* Модальное окно */
        .modal {
            display: none;
            position: fixed;
            z-index: 9999;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            background: rgba(0,0,0,0.95);
        }
        .modal-content {
            margin: auto;
            display: block;
            max-width: 85%;
            max-height: 75%;
            object-fit: contain;
            position: absolute;
            top: 45%;
            left: 50%;
            transform: translate(-50%, -50%);
            z-index: 10000;
        }
        .modal-video {
            width: 80%;
            max-width: 1000px;
            background: #000;
        }
        .nav-btn-modal {
            position: fixed;
            top: 50%;
            transform: translateY(-50%);
            background: rgba(0,0,0,0.6);
            color: white;
            border: 2px solid rgba(255,255,255,0.3);
            font-size: 50px;
            padding: 20px 25px;
            cursor: pointer;
            z-index: 10001;
            border-radius: 50%;
            transition: all 0.3s;
        }
        .nav-btn-modal:hover { background: rgba(0,0,0,0.9); transform: translateY(-50%) scale(1.1); }
        .prev-btn { left: 30px; }
        .next-btn { right: 30px; }
        .bottom-nav {
            position: fixed;
            bottom: 20px;
            left: 50%;
            transform: translateX(-50%);
            background: rgba(0,0,0,0.85);
            border-radius: 50px;
            padding: 12px 24px;
            display: flex;
            gap: 15px;
            z-index: 10001;
        }
        .bottom-nav-btn {
            background: rgba(255,255,255,0.1);
            color: white;
            border: none;
            padding: 10px 20px;
            border-radius: 40px;
            cursor: pointer;
            font-size: 14px;
            font-weight: bold;
            transition: all 0.3s;
        }
        .bottom-nav-btn:hover { background: rgba(255,255,255,0.3); transform: scale(1.05); }
        .close-modal {
            position: fixed;
            top: 20px;
            right: 30px;
            color: white;
            font-size: 40px;
            cursor: pointer;
            z-index: 10001;
            background: none;
            border: none;
        }
        .file-counter {
            position: fixed;
            top: 20px;
            left: 20px;
            background: rgba(0,0,0,0.7);
            color: white;
            padding: 8px 16px;
            border-radius: 20px;
            font-size: 14px;
            z-index: 10001;
        }
        .slideshow-btn {
            position: fixed;
            top: 20px;
            right: 100px;
            background: rgba(0,0,0,0.7);
            color: white;
            border: none;
            padding: 8px 20px;
            border-radius: 25px;
            cursor: pointer;
            font-size: 14px;
            z-index: 10001;
        }
        @media (max-width: 768px) {
            .nav-btn-modal { font-size: 30px; padding: 12px 18px; }
            .prev-btn { left: 10px; }
            .next-btn { right: 10px; }
            .bottom-nav { padding: 8px 16px; gap: 8px; }
            .bottom-nav-btn { padding: 6px 12px; font-size: 11px; }
            .modal-video { width: 95%; }
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <a href="index.php" class="back-btn">← Назад к альбомам</a>
            <h1>📁 <?= htmlspecialchars($albumInfo['name']) ?></h1>
            <?php if (!empty($albumInfo['description'])): ?>
                <div class="album-description"><?= nl2br(htmlspecialchars($albumInfo['description'])) ?></div>
            <?php endif; ?>
            <div class="album-stats">
                <div class="stat-item">📷 Всего файлов: <strong><?= count($files) ?></strong></div>
                <div class="stat-item">📸 Фото: <strong><?= count(array_filter($files, fn($f) => !$f['is_video'])) ?></strong></div>
                <div class="stat-item">🎬 Видео: <strong><?= count(array_filter($files, fn($f) => $f['is_video'])) ?></strong></div>
            </div>
            <div class="actions">
                <a href="upload.php?album=<?= urlencode($albumPath) ?>" class="btn">➕ Добавить файлы</a>
                <a href="create_album.php?edit=<?= urlencode($albumPath) ?>" class="btn">✏️ Редактировать альбом</a>
            </div>
        </div>

        <?php if ($message): ?>
            <div class="message"><?= htmlspecialchars($message) ?></div>
        <?php endif; ?>

        <?php if (!empty($uploadErrors)): ?>
            <div class="message warning">
                <strong>⚠️ Ошибки при загрузке:</strong><br>
                <?php foreach ($uploadErrors as $error): ?>
                    <?= htmlspecialchars($error) ?><br>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <?php if (empty($files)): ?>
            <div class="empty">
                <p>🖼️ В этом альбоме пока нет файлов</p>
                <p style="margin-top: 20px;">Нажмите "Добавить файлы", чтобы загрузить фото или видео</p>
            </div>
        <?php else: ?>
            <div class="gallery">
                <?php foreach ($files as $index => $file): ?>
                    <div class="media-card" onclick="openModal(<?= $index ?>)">
                        <?php if ($file['is_cover']): ?>
                            <div class="cover-badge">⭐ ОБЛОЖКА</div>
                        <?php endif; ?>
                        <div class="file-number">#<?= $index + 1 ?></div>
                        <?php if ($file['is_video']): ?>
                            <video src="<?= UPLOAD_DIR . $albumPath . '/' . htmlspecialchars($file['filename']) ?>" preload="metadata"></video>
                            <div class="play-overlay">▶</div>
                        <?php else: ?>
                            <img src="<?= UPLOAD_DIR . $albumPath . '/' . htmlspecialchars($file['filename']) ?>" alt="<?= htmlspecialchars($file['filename']) ?>">
                        <?php endif; ?>
                        <div class="file-info">
                            <span><?= getFileIcon($file['is_video']) ?> <?= date('d.m.Y H:i', $file['modified']) ?></span>
                            <div class="file-actions">
                                <?php if (!$file['is_cover']): ?>
                                    <form method="POST" onsubmit="event.stopPropagation()">
                                        <input type="hidden" name="set_cover" value="<?= htmlspecialchars($file['filename']) ?>">
                                        <button type="submit" class="set-cover-btn" onclick="event.stopPropagation()">⭐ Обложка</button>
                                    </form>
                                <?php endif; ?>
                                <form method="POST" action="upload.php" onsubmit="event.stopPropagation()">
                                    <input type="hidden" name="album" value="<?= htmlspecialchars($albumPath) ?>">
                                    <input type="hidden" name="delete_file" value="<?= htmlspecialchars($file['filename']) ?>">
                                    <button type="submit" class="delete-file" onclick="event.stopPropagation(); return confirm('Удалить файл?')">🗑</button>
                                </form>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>

    <!-- Модальное окно -->
    <div id="modal" class="modal">
        <button class="close-modal" onclick="closeModal()">✕</button>
        <button class="slideshow-btn" id="slideshowBtn" onclick="toggleSlideshow()">▶ Слайдшоу</button>
        <button class="nav-btn-modal prev-btn" onclick="prevFile()">❮</button>
        <button class="nav-btn-modal next-btn" onclick="nextFile()">❯</button>
        <div class="bottom-nav">
            <button class="bottom-nav-btn" onclick="goToFirst()">⬅️⬅️ В начало</button>
            <button class="bottom-nav-btn" onclick="goToLast()">В конец ➡️➡️</button>
            <button class="bottom-nav-btn" onclick="goToAlbums()">🏠 К альбомам</button>
        </div>
        <div class="file-counter" id="fileCounter"></div>
        <img class="modal-content" id="modalImg" style="display: none;">
        <video class="modal-content modal-video" id="modalVideo" controls style="display: none;"></video>
    </div>

    <script>
        // Собираем данные о файлах из PHP
        const filesData = <?php 
            $fileData = [];
            foreach ($files as $file) {
                $fileData[] = [
                    'url' => UPLOAD_DIR . $albumPath . '/' . $file['filename'],
                    'name' => $file['filename'],
                    'is_video' => $file['is_video']
                ];
            }
            echo json_encode($fileData);
        ?>;
        
        let currentIndex = 0;
        let slideshowInterval = null;
        let isSlideshowActive = false;
        
        const modalImg = document.getElementById('modalImg');
        const modalVideo = document.getElementById('modalVideo');
        const modal = document.getElementById('modal');
        const fileCounter = document.getElementById('fileCounter');
        const slideshowBtn = document.getElementById('slideshowBtn');
        
        function openModal(index) {
            currentIndex = index;
            updateModalContent();
            modal.style.display = "block";
            document.body.style.overflow = "hidden";
            stopSlideshow();
        }
        
        function closeModal() {
            modal.style.display = "none";
            document.body.style.overflow = "auto";
            stopSlideshow();
            if (modalVideo) {
                modalVideo.pause();
            }
        }
        
        function prevFile() {
            currentIndex--;
            if (currentIndex < 0) currentIndex = filesData.length - 1;
            updateModalContent();
            resetSlideshowTimer();
        }
        
        function nextFile() {
            currentIndex++;
            if (currentIndex >= filesData.length) currentIndex = 0;
            updateModalContent();
            resetSlideshowTimer();
        }
        
        function goToFirst() {
            currentIndex = 0;
            updateModalContent();
            resetSlideshowTimer();
        }
        
        function goToLast() {
            currentIndex = filesData.length - 1;
            updateModalContent();
            resetSlideshowTimer();
        }
        
        function goToAlbums() {
            window.location.href = 'index.php';
        }
        
        function updateModalContent() {
            const file = filesData[currentIndex];
            
            // Обновляем счетчик
            fileCounter.innerHTML = `${file.is_video ? '🎬' : '📷'} ${currentIndex + 1} / ${filesData.length} - ${file.name}`;
            
            if (file.is_video) {
                // Показываем видео, скрываем изображение
                modalImg.style.display = 'none';
                modalVideo.style.display = 'block';
                modalVideo.src = file.url;
                modalVideo.load();
                modalVideo.play();
                slideshowBtn.style.display = 'none';
                if (isSlideshowActive) stopSlideshow();
            } else {
                // Показываем изображение, скрываем видео
                modalVideo.style.display = 'none';
                modalImg.style.display = 'block';
                modalImg.src = file.url;
                slideshowBtn.style.display = 'block';
            }
        }
        
        function toggleSlideshow() {
            const currentFile = filesData[currentIndex];
            if (currentFile.is_video) return;
            
            if (isSlideshowActive) {
                stopSlideshow();
            } else {
                startSlideshow();
            }
        }
        
        function startSlideshow() {
            isSlideshowActive = true;
            slideshowBtn.innerHTML = '⏸ Остановить';
            slideshowBtn.style.background = 'rgba(244, 67, 54, 0.9)';
            
            slideshowInterval = setInterval(() => {
                let next = currentIndex + 1;
                if (next >= filesData.length) next = 0;
                if (!filesData[next].is_video) {
                    nextFile();
                } else {
                    currentIndex = next;
                    updateModalContent();
                }
            }, 3000);
        }
        
        function stopSlideshow() {
            if (slideshowInterval) {
                clearInterval(slideshowInterval);
                slideshowInterval = null;
            }
            isSlideshowActive = false;
            slideshowBtn.innerHTML = '▶ Слайдшоу';
            slideshowBtn.style.background = 'rgba(0,0,0,0.7)';
        }
        
        function resetSlideshowTimer() {
            if (isSlideshowActive) {
                stopSlideshow();
                startSlideshow();
            }
        }
        
        // Управление с клавиатуры
        document.addEventListener('keydown', function(e) {
            if (modal.style.display === "block") {
                switch(e.key) {
                    case 'ArrowLeft':
                        e.preventDefault();
                        prevFile();
                        break;
                    case 'ArrowRight':
                        e.preventDefault();
                        nextFile();
                        break;
                    case 'Escape':
                        closeModal();
                        break;
                    case ' ':
                    case 'Space':
                        e.preventDefault();
                        toggleSlideshow();
                        break;
                    case 'Home':
                        e.preventDefault();
                        goToFirst();
                        break;
                    case 'End':
                        e.preventDefault();
                        goToLast();
                        break;
                }
            }
        });
        
        // Закрытие по клику на фон
        modal.addEventListener('click', function(e) {
            if (e.target === modal) {
                closeModal();
            }
        });
        
        // Для отладки - выводим пути в консоль
        console.log('Загружено файлов:', filesData.length);
        if (filesData.length > 0) {
            console.log('Первый файл:', filesData[0]);
        }
    </script>
</body>
</html>