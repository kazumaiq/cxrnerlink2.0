<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Создание админ аккаунта</title>
    <style>
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            max-width: 800px;
            margin: 50px auto;
            padding: 20px;
            background: #0c0a14;
            color: #f8fafc;
        }
        h1, h2, h3 {
            color: #c084fc;
        }
        hr {
            border: 1px solid rgba(147, 51, 234, 0.3);
            margin: 20px 0;
        }
        .success {
            color: #10b981;
            font-weight: bold;
        }
        .error {
            color: #ff4444;
            font-weight: bold;
        }
        .warning {
            color: #f59e0b;
            font-weight: bold;
        }
        a {
            color: #c084fc;
        }
    </style>
</head>
<body>
<?php
// Скрипт для создания/обновления админ аккаунта
// ⚠️ ВАЖНО: Удалите этот файл после использования для безопасности!
require_once 'config.php';

// Простая защита: можно добавить пароль для доступа к скрипту
// Раскомментируйте следующие строки и установите свой пароль:
// $script_password = 'your_secret_password_here';
// if (!isset($_GET['key']) || $_GET['key'] !== $script_password) {
//     die('Access denied. Add ?key=your_secret_password_here to URL');
// }

$username = 'admin';
$email = 'admin@cxrner.com';
$password = 'admin123'; // Измените этот пароль после первого входа!

// Создаем хеш пароля
$password_hash = password_hash($password, PASSWORD_DEFAULT);

$db = getDB();

// Проверяем, существует ли админ
$stmt = $db->prepare("SELECT user_id, is_admin FROM users WHERE username = ?");
$stmt->bind_param("s", $username);
$stmt->execute();
$result = $stmt->get_result();
$existing = $result->fetch_assoc();
$stmt->close();

if ($existing) {
    // Обновляем существующего пользователя
    $stmt = $db->prepare("UPDATE users SET password_hash = ?, is_admin = 1, email = ? WHERE username = ?");
    $stmt->bind_param("sss", $password_hash, $email, $username);
    
    if ($stmt->execute()) {
        echo "✅ Админ аккаунт обновлен!<br>";
        echo "Username: <strong>$username</strong><br>";
        echo "Password: <strong>$password</strong><br>";
        echo "Email: <strong>$email</strong><br>";
        echo "is_admin: <strong>1</strong><br><br>";
        echo "⚠️ ВАЖНО: Измените пароль после первого входа!<br>";
    } else {
        echo "❌ Ошибка при обновлении: " . $db->error;
    }
    $stmt->close();
} else {
    // Создаем нового админа
    $stmt = $db->prepare("INSERT INTO users (username, email, password_hash, is_admin) VALUES (?, ?, ?, 1)");
    $stmt->bind_param("sss", $username, $email, $password_hash);
    
    if ($stmt->execute()) {
        echo "✅ Админ аккаунт создан!<br>";
        echo "Username: <strong>$username</strong><br>";
        echo "Password: <strong>$password</strong><br>";
        echo "Email: <strong>$email</strong><br>";
        echo "is_admin: <strong>1</strong><br><br>";
        echo "⚠️ ВАЖНО: Измените пароль после первого входа!<br>";
    } else {
        echo "❌ Ошибка при создании: " . $db->error;
    }
    $stmt->close();
}

// Проверяем результат
$stmt = $db->prepare("SELECT user_id, username, email, is_admin FROM users WHERE username = ?");
$stmt->bind_param("s", $username);
$stmt->execute();
$result = $stmt->get_result();
$admin = $result->fetch_assoc();
$stmt->close();

echo "<br><hr><br>";
echo "<h3>Проверка админ аккаунта:</h3>";
if ($admin) {
    echo "✅ Пользователь найден в базе данных<br>";
    echo "User ID: " . $admin['user_id'] . "<br>";
    echo "Username: " . $admin['username'] . "<br>";
    echo "Email: " . $admin['email'] . "<br>";
    echo "is_admin: " . ($admin['is_admin'] ? '1 (ДА)' : '0 (НЕТ)') . "<br>";
    
    if ($admin['is_admin'] != 1) {
        echo "<br>⚠️ ВНИМАНИЕ: is_admin не равен 1! Исправляем...<br>";
        $stmt = $db->prepare("UPDATE users SET is_admin = 1 WHERE user_id = ?");
        $stmt->bind_param("i", $admin['user_id']);
        $stmt->execute();
        $stmt->close();
        echo "✅ Исправлено!<br>";
    }
} else {
    echo "❌ Пользователь не найден!";
}

// Тест входа
echo "<br><hr><br>";
echo "<h3>Тест входа:</h3>";
$test_password = 'admin123';
$stmt = $db->prepare("SELECT password_hash FROM users WHERE username = ?");
$stmt->bind_param("s", $username);
$stmt->execute();
$result = $stmt->get_result();
$user = $result->fetch_assoc();
$stmt->close();

if ($user && password_verify($test_password, $user['password_hash'])) {
    echo "✅ Пароль 'admin123' работает!<br>";
} else {
    echo "❌ Пароль 'admin123' НЕ работает!<br>";
    echo "Попробуйте запустить этот скрипт снова или проверьте пароль в базе данных.<br>";
}

echo "<br><hr><br>";
echo "<a href='login.php' style='display: inline-block; padding: 12px 24px; background: #9333ea; color: white; text-decoration: none; border-radius: 8px; font-weight: 600;'>Перейти на страницу входа</a>";
echo "<br><br>";
echo "<p style='color: #ff4444; font-weight: bold;'>⚠️ ВАЖНО: Удалите этот файл (create_admin.php) с сервера после использования для безопасности!</p>";
?>

