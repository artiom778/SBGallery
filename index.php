<?php
require_once 'config.php';
require_once 'auth.php';

$albums = getAlbums();
$message = $_SESSION['message'] ?? '';
$auth_error = $_SESSION['auth_error'] ?? '';
unset($_SESSION['message']);
unset($_SESSION['auth_error']);

$versionNumber = 18;
$currentYear = date('Y');
$isAdmin = isLoggedIn();
?>

<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Технологии успеха Фотогалерея - Альбомы</title>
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
            flex-direction: column;
        }

        .container {
            max-width: 1200px;
            margin: 0 auto;
            flex: 1;
        }

        .header {
            background: white;
            border-radius: 15px;
            padding: 20px;
            margin-bottom: 30px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.2);
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 20px;
        }

        .logo-area {
            display: flex;
            align-items: center;
            gap: 15px;
        }

        .logo-icon {
            font-size: 40px;
        }

        .site-title {
            text-align: left;
        }

        h1 {
            color: #333;
            font-size: 24px;
            margin-bottom: 5px;
        }

        .site-subtitle {
            color: #666;
            font-size: 12px;
        }

        .user-area {
            display: flex;
            gap: 15px;
            align-items: center;
        }

        .user-name {
            color: #667eea;
            font-weight: bold;
        }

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

        .btn-outline {
            background: transparent;
            border: 2px solid #667eea;
            color: #667eea;
        }

        .btn-outline:hover {
            background: #667eea;
            color: white;
        }

        .btn-danger {
            background: #ff4444;
        }

        .btn:hover {
            transform: translateY(-2px);
        }

        .message {
            background: #4caf50;
            color: white;
            padding: 12px;
            border-radius: 8px;
            margin-bottom: 20px;
            text-align: center;
        }

        .message.error {
            background: #f44336;
        }

        .albums-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
            gap: 25px;
        }

        .album-card {
            background: white;
            border-radius: 15px;
            overflow: hidden;
            box-shadow: 0 5px 15px rgba(0,0,0,0.2);
            transition: transform 0.3s;
            cursor: pointer;
            text-decoration: none;
            color: inherit;
            display: block;
        }

        .album-card:hover {
            transform: translateY(-5px);
        }

        .album-cover {
            height: 200px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            display: flex;
            align-items: center;
            justify-content: center;
            position: relative;
        }

        .album-cover img, .album-cover video {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        .album-cover .no-photo {
            font-size: 48px;
            color: white;
        }

        .album-info {
            padding: 20px;
        }

        .album-name {
            font-size: 20px;
            font-weight: bold;
            color: #333;
            margin-bottom: 10px;
        }

        .album-description {
            color: #666;
            font-size: 14px;
            margin-bottom: 10px;
            line-height: 1.4;
        }

        .album-stats {
            color: #999;
            font-size: 12px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-top: 10px;
        }

        .delete-album {
            background: #ff4444;
            color: white;
            border: none;
            padding: 5px 10px;
            border-radius: 5px;
            cursor: pointer;
            font-size: 12px;
        }

        .delete-album:hover {
            background: #cc0000;
        }

        .empty {
            text-align: center;
            padding: 60px;
            background: white;
            border-radius: 15px;
            color: #666;
        }

        .footer {
            text-align: center;
            padding: 20px;
            margin-top: 40px;
            color: white;
            font-size: 14px;
            text-shadow: 0 1px 2px rgba(0,0,0,0.2);
        }

        .footer-content {
            background: rgba(0,0,0,0.3);
            backdrop-filter: blur(5px);
            display: inline-block;
            padding: 10px 25px;
            border-radius: 30px;
            border: 1px solid rgba(255,255,255,0.2);
        }

        .version {
            font-family: monospace;
            letter-spacing: 0.5px;
        }

        @media (max-width: 768px) {
            .albums-grid {
                grid-template-columns: 1fr;
            }
            
            .header {
                flex-direction: column;
                text-align: center;
            }
            
            .logo-area {
                flex-direction: column;
                text-align: center;
            }
            
            .site-title {
                text-align: center;
            }
            
            .user-area {
                justify-content: center;
            }
            
            .footer {
                font-size: 11px;
                padding: 15px;
            }
            
            .footer-content {
                padding: 8px 18px;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <div class="logo-area">
                <div class="logo-icon">📸</div>
                <div class="site-title">
                    <h1>Технологии успеха Фотогалерея</h1>
                    <div class="site-subtitle">Ваши воспоминания в надежном месте</div>
                </div>
            </div>
            <div class="user-area">
                <?php if ($isAdmin): ?>
                    <span class="user-name">👤 Администратор</span>
                    <a href="logout.php" class="btn btn-outline">🚪 Выйти</a>
                <?php else: ?>
                    <a href="login.php" class="btn">🔐 Войти</a>
                <?php endif; ?>
                <?php if ($isAdmin): ?>
                    <a href="create_album.php" class="btn">➕ Создать альбом</a>
                <?php endif; ?>
            </div>
        </div>

        <?php if ($message): ?>
            <div class="message"><?= htmlspecialchars($message) ?></div>
        <?php endif; ?>

        <?php if ($auth_error): ?>
            <div class="message error"><?= htmlspecialchars($auth_error) ?></div>
        <?php endif; ?>

        <?php if (empty($albums)): ?>
            <div class="empty">
                <p>📭 У вас пока нет альбомов</p>
                <?php if ($isAdmin): ?>
                    <p style="margin-top: 20px;">Нажмите "Создать альбом", чтобы начать</p>
                <?php else: ?>
                    <p style="margin-top: 20px;">Альбомы будут добавлены администратором</p>
                <?php endif; ?>
            </div>
        <?php else: ?>
            <div class="albums-grid">
                <?php foreach ($albums as $album): ?>
                    <div class="album-card" onclick="window.location.href='album.php?album=<?= urlencode($album['path']) ?>'">
                        <div class="album-cover">
                            <?php
                            $coverFile = null;
                            $coverTxt = UPLOAD_DIR . $album['path'] . '/cover.txt';
                            if (file_exists($coverTxt)) {
                                $coverName = trim(file_get_contents($coverTxt));
                                $coverPath = UPLOAD_DIR . $album['path'] . '/' . $coverName;
                                if (file_exists($coverPath)) {
                                    $coverFile = $coverPath;
                                }
                            }
                            if (!$coverFile) {
                                $coverPhoto = glob(UPLOAD_DIR . $album['path'] . '/*.{jpg,jpeg,png,gif,webp,mp4,webm,ogg,mov,avi}', GLOB_BRACE);
                                $coverFile = !empty($coverPhoto) ? $coverPhoto[0] : null;
                            }
                            ?>
                            <?php if ($coverFile && file_exists($coverFile)): ?>
                                <?php
                                $ext = strtolower(pathinfo($coverFile, PATHINFO_EXTENSION));
                                $isVideo = in_array($ext, ['mp4', 'webm', 'ogg', 'mov', 'avi', 'mkv']);
                                ?>
                                <?php if ($isVideo): ?>
                                    <video src="<?= $coverFile ?>" preload="metadata" style="width:100%; height:100%; object-fit:cover;"></video>
                                    <div style="position:absolute; top:50%; left:50%; transform:translate(-50%,-50%); font-size:48px; color:white; text-shadow:0 0 10px rgba(0,0,0,0.5);">▶</div>
                                <?php else: ?>
                                    <img src="<?= $coverFile ?>" alt="Cover">
                                <?php endif; ?>
                            <?php else: ?>
                                <div class="no-photo">🖼️</div>
                            <?php endif; ?>
                        </div>
                        <div class="album-info">
                            <div class="album-name"><?= htmlspecialchars($album['name']) ?></div>
                            <?php if (!empty($album['description'])): ?>
                                <div class="album-description"><?= htmlspecialchars($album['description']) ?></div>
                            <?php endif; ?>
                            <div class="album-stats">
                                <span>📷 <?= $album['file_count'] ?? 0 ?> файлов</span>
                                <span>📅 <?= date('d.m.Y', $album['created']) ?></span>
                                <?php if ($isAdmin): ?>
                                    <form method="POST" action="delete_album.php" onsubmit="event.stopPropagation()">
                                        <input type="hidden" name="album" value="<?= htmlspecialchars($album['path']) ?>">
                                        <button type="submit" class="delete-album" onclick="event.stopPropagation(); return confirm('Удалить альбом и все файлы?')">🗑 Удалить</button>
                                    </form>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>

    <div class="footer">
        <div class="footer-content">
            © <?= $currentYear ?> Технологии успеха Фотогалерея 
            <span class="version">v 1.<?= $versionNumber ?></span>
        </div>
    </div>
</body>
</html>