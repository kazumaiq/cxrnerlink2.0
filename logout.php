<?php
// Улучшенный logout.php с обработкой ошибок
error_reporting(0);
ini_set('display_errors', 0);

// Убеждаемся, что сессия запущена
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Очищаем все данные сессии
$_SESSION = array();

// Удаляем cookie сессии, если он существует
if (isset($_COOKIE[session_name()])) {
    setcookie(session_name(), '', time() - 3600, '/');
}

// Уничтожаем сессию
if (session_status() === PHP_SESSION_ACTIVE) {
    session_destroy();
}

// Редирект на страницу входа
header('Location: login.php');
exit;
?>

