<?php
// auth.php - система авторизации

// Запускаем сессию только если она еще не активна
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Данные пользователя (в реальном проекте храните в БД)
define('ADMIN_LOGIN', 'admin');
define('ADMIN_PASSWORD', 'QAZ54321xx');

// Функция проверки авторизации
function isLoggedIn() {
    return isset($_SESSION['user']) && $_SESSION['user'] === 'admin';
}

// Функция входа
function login($login, $password) {
    if ($login === ADMIN_LOGIN && $password === ADMIN_PASSWORD) {
        $_SESSION['user'] = 'admin';
        $_SESSION['login_time'] = time();
        return true;
    }
    return false;
}

// Функция выхода
function logout() {
    // Очищаем сессию
    $_SESSION = array();
    
    // Удаляем cookie сессии
    if (ini_get("session.use_cookies")) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000,
            $params["path"], $params["domain"],
            $params["secure"], $params["httponly"]
        );
    }
    
    // Уничтожаем сессию
    session_destroy();
    
    header('Location: index.php');
    exit();
}

// Проверка авторизации для админ-действий
function requireAdmin() {
    if (!isLoggedIn()) {
        $_SESSION['auth_error'] = 'Требуется авторизация для выполнения этого действия';
        header('Location: login.php');
        exit();
    }
}

// Проверка, имеет ли пользователь права на удаление
function canDelete() {
    return isLoggedIn();
}

// Проверка, имеет ли пользователь права на создание альбомов
function canCreateAlbum() {
    return isLoggedIn();
}

// Проверка, имеет ли пользователь права на установку обложки
function canSetCover() {
    return isLoggedIn();
}
?>