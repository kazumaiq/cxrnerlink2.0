<?php
// Telegram Bot API для отправки релизов в группу модерации

require_once dirname(__DIR__) . '/config.php';

define('TELEGRAM_BOT_TOKEN', '7932680631:AAG3DW6gwg0Ccvuiq45aPVCSSWsOallp_Pk');
define('MODERATION_CHAT_ID', -1002117586464);

function sendToModeration($data) {
    $emoji = [
        'snowflake' => '❄️',
        'check' => '✅',
        'cross' => '❌',
        'music' => '🎵',
        'notes' => '🎶',
        'waiting' => '⏳',
        'star' => '⭐️',
        'calendar' => '📅',
        'warning' => '⚠️',
        'comment' => '💬',
        'telegram' => '📱',
        'list' => '📋'
    ];
    
    // Формируем сообщение
    $message = $emoji['snowflake'] . " <b>НОВАЯ АНКЕТА!</b>\n\n";
    $message .= "От: @" . htmlspecialchars($data['username'] ?? 'нет') . "\n";
    $message .= "ID: <code>" . htmlspecialchars($data['user_id']) . "</code>\n";
    $message .= "Тип: " . htmlspecialchars($data['type']) . "\n\n";
    
    $fields = [
        'name' => 'Название',
        'nick' => 'Ник',
        'fio' => 'ФИО',
        'date_display' => 'Дата',
        'version' => 'Версия',
        'genre' => 'Жанр',
        'link' => 'Ссылка',
        'mat' => 'Мат',
        'promo' => 'Промо',
        'comment' => 'Комментарий',
        'tg' => 'Telegram',
        'tracklist' => 'Трек-лист'
    ];
    
    foreach ($fields as $key => $label) {
        $value = $data[$key] ?? '';
        if ($key === 'date_display' && empty($value)) {
            $value = isset($data['date']) ? date('d.m.Y', strtotime($data['date'])) : '';
        }
        if (!empty($value) && $value !== '-') {
            $message .= "• <b>{$label}:</b> " . htmlspecialchars($value) . "\n";
        }
    }
    
    // Настройка прокси-сервиса
    // Пробуем сначала HTTPS, если не работает - используем HTTP
    $PROXY_URL = 'http://cxrner.x10.network/telegram_proxy.php'; // Используем HTTP для обхода проблем с SSL
    $PROXY_API_KEY = 'CXRNER_Proxy_2025_Secure_Key_12345!@#';
    
    // СНАЧАЛА сохраняем в БД, чтобы получить submit_id для кнопок
    $submit_id = null;
    $message_id = null;
    $telegram_success = false;
    
    try {
        error_log("Telegram send: Attempting to connect to database");
        $db = getDB();
        
        if (!$db) {
            error_log("Telegram send: Database connection failed");
            return ['success' => false, 'error' => 'Не удалось подключиться к базе данных'];
        }
        
        error_log("Telegram send: Database connected successfully");
        
        // Проверяем наличие таблицы
        $check_table = $db->query("SHOW TABLES LIKE 'submit_releases'");
        if (!$check_table || $check_table->num_rows === 0) {
            error_log("Telegram send: Table submit_releases not found");
            return ['success' => false, 'error' => 'Таблица submit_releases не найдена. Выполните SQL из create_submit_releases_table.sql в phpMyAdmin'];
        }
        
        // Проверяем обязательные поля
        $required_fields = ['user_id', 'type', 'name', 'nick', 'fio', 'date', 'genre', 'link', 'tg'];
        $missing_fields = [];
        foreach ($required_fields as $field) {
            if (empty($data[$field])) {
                $missing_fields[] = $field;
            }
        }
        
        if (!empty($missing_fields)) {
            error_log("Telegram send: Missing required fields: " . implode(', ', $missing_fields));
            return ['success' => false, 'error' => 'Не все обязательные поля заполнены: ' . implode(', ', $missing_fields)];
        }
        
        // Сохраняем в БД (message_id будет обновлен позже)
        $stmt = $db->prepare("INSERT INTO submit_releases (user_id, type, name, nick, fio, date, version, genre, link, mat, promo, comment, tg, tracklist, status, telegram_message_id) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'pending', NULL)");
        if (!$stmt) {
            error_log("Telegram send: Prepare failed: " . $db->error);
            throw new Exception('Prepare failed: ' . $db->error);
        }
        
        $version_val = !empty($data['version']) ? $data['version'] : null;
        $promo_val = !empty($data['promo']) ? $data['promo'] : null;
        $comment_val = !empty($data['comment']) ? $data['comment'] : null;
        $tracklist_val = !empty($data['tracklist']) ? $data['tracklist'] : null;
        
        $stmt->bind_param("isssssssssssss", 
            $data['user_id'],
            $data['type'],
            $data['name'],
            $data['nick'],
            $data['fio'],
            $data['date'],
            $version_val,
            $data['genre'],
            $data['link'],
            $data['mat'],
            $promo_val,
            $comment_val,
            $data['tg'],
            $tracklist_val
        );
        
        if ($stmt->execute()) {
            $submit_id = $db->insert_id;
            error_log("Telegram send: Insert successful, submit_id: " . $submit_id);
            $stmt->close();
        } else {
            $error_msg = 'Execute failed: ' . $stmt->error;
            error_log("Telegram send: " . $error_msg);
            $stmt->close();
            throw new Exception($error_msg);
        }
    } catch (Exception $e) {
        error_log("Error saving to database: " . $e->getMessage());
        return ['success' => false, 'error' => 'Ошибка базы данных: ' . $e->getMessage()];
    }
    
    // Теперь создаем кнопки с submit_id
    $keyboard = [
        'inline_keyboard' => [
            [
                [
                    'text' => $emoji['check'] . ' Одобрить',
                    'callback_data' => 'approve_' . $submit_id
                ],
                [
                    'text' => $emoji['cross'] . ' Отклонить',
                    'callback_data' => 'reject_' . $submit_id
                ]
            ]
        ]
    ];
    
    // Отправляем в Telegram через прокси
    $proxyData = [
        'api_key' => $PROXY_API_KEY,
        'message' => $message,
        'keyboard' => $keyboard
    ];
    
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $PROXY_URL);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($proxyData));
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
    curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, false); // Отключаем проверку имени хоста в SSL
    curl_setopt($ch, CURLOPT_TIMEOUT, 30);
    
    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $curlError = curl_error($ch);
    curl_close($ch);
    
    error_log("Telegram Proxy Request - URL: " . $PROXY_URL);
    error_log("Telegram Proxy Response - HTTP Code: " . $httpCode);
    error_log("Telegram Proxy Response - Body: " . substr($response, 0, 500));
    
    if ($curlError) {
        error_log("Telegram Proxy cURL Error: " . $curlError);
    }
    
    if ($httpCode === 200 && $response) {
        if (strpos($response, '<!DOCTYPE') === false && strpos($response, '<html') === false) {
            $proxyResult = json_decode($response, true);
            if ($proxyResult && isset($proxyResult['success']) && $proxyResult['success']) {
                $message_id = $proxyResult['message_id'] ?? 0;
                $telegram_success = true;
                error_log("Telegram Proxy: Message sent successfully, message_id: " . $message_id);
                
                // Обновляем message_id в БД
                if ($message_id > 0 && $submit_id) {
                    $update_stmt = $db->prepare("UPDATE submit_releases SET telegram_message_id = ? WHERE id = ?");
                    $update_stmt->bind_param("ii", $message_id, $submit_id);
                    $update_stmt->execute();
                    $update_stmt->close();
                }
            } else {
                error_log("Telegram Proxy: Invalid response - " . json_encode($proxyResult));
            }
        } else {
            error_log("Telegram Proxy: Received HTML instead of JSON (likely 404 or proxy not found)");
        }
    } else {
        // Ошибка соединения с прокси
        if ($httpCode === 404) {
            error_log("Telegram Proxy: HTTP 404 - Proxy file not found. Check if telegram_proxy.php is uploaded to x10hosting.");
        } elseif ($httpCode === 0 || $curlError) {
            error_log("Telegram Proxy: Connection failed - " . $curlError);
        } else {
            error_log("Telegram Proxy: HTTP Error " . $httpCode);
        }
    }
    
    if ($telegram_success) {
        return ['success' => true, 'message_id' => $message_id, 'insert_id' => $submit_id];
    } else {
        $error_detail = '';
        if ($httpCode === 404) {
            $error_detail = ' (Прокси не найден - проверьте, что telegram_proxy.php загружен на cxrner.x10.network)';
        } elseif ($httpCode === 0 || $curlError) {
            if (strpos($curlError, 'Could not resolve host') !== false) {
                $error_detail = ' (Не удалось подключиться к прокси. Проверьте URL: ' . $PROXY_URL . ')';
            } else {
                $error_detail = ' (Проблема с соединением: ' . $curlError . ')';
            }
        } elseif ($httpCode !== 200) {
            $error_detail = ' (HTTP код: ' . $httpCode . ' - прокси недоступен или файл не найден)';
        }
        return ['success' => true, 'message_id' => null, 'insert_id' => $submit_id, 'warning' => 'Релиз успешно сохранен в базу данных!' . $error_detail];
    }
}
