<?php
require_once dirname(__DIR__) . '/config.php';
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST');
header('Access-Control-Allow-Headers: Content-Type');

// Проверка сессии
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isLoggedIn()) {
    echo json_encode(['success' => false, 'error' => 'Not authenticated']);
    exit;
}

$data = json_decode(file_get_contents('php://input'), true);

if (!$data || !isset($data['artist']) || !isset($data['title'])) {
    echo json_encode(['success' => false, 'error' => 'Invalid data']);
    exit;
}

$db = getDB();
$user_id = getUserId();

// Функция для создания slug из текста
function createSlug($text) {
    // Транслитерация русских букв
    $translit = [
        'а' => 'a', 'б' => 'b', 'в' => 'v', 'г' => 'g', 'д' => 'd', 'е' => 'e', 'ё' => 'yo',
        'ж' => 'zh', 'з' => 'z', 'и' => 'i', 'й' => 'y', 'к' => 'k', 'л' => 'l', 'м' => 'm',
        'н' => 'n', 'о' => 'o', 'п' => 'p', 'р' => 'r', 'с' => 's', 'т' => 't', 'у' => 'u',
        'ф' => 'f', 'х' => 'h', 'ц' => 'ts', 'ч' => 'ch', 'ш' => 'sh', 'щ' => 'sch', 'ъ' => '',
        'ы' => 'y', 'ь' => '', 'э' => 'e', 'ю' => 'yu', 'я' => 'ya',
        'А' => 'A', 'Б' => 'B', 'В' => 'V', 'Г' => 'G', 'Д' => 'D', 'Е' => 'E', 'Ё' => 'Yo',
        'Ж' => 'Zh', 'З' => 'Z', 'И' => 'I', 'Й' => 'Y', 'К' => 'K', 'Л' => 'L', 'М' => 'M',
        'Н' => 'N', 'О' => 'O', 'П' => 'P', 'Р' => 'R', 'С' => 'S', 'Т' => 'T', 'У' => 'U',
        'Ф' => 'F', 'Х' => 'H', 'Ц' => 'Ts', 'Ч' => 'Ch', 'Ш' => 'Sh', 'Щ' => 'Sch', 'Ъ' => '',
        'Ы' => 'Y', 'Ь' => '', 'Э' => 'E', 'Ю' => 'Yu', 'Я' => 'Ya'
    ];
    
    $text = strtr($text, $translit);
    $text = mb_strtolower($text, 'UTF-8');
    $text = preg_replace('/[^a-z0-9\s-]/', '', $text);
    $text = preg_replace('/[\s-]+/', '-', $text);
    $text = trim($text, '-');
    
    // Ограничиваем длину
    if (mb_strlen($text) > 50) {
        $text = mb_substr($text, 0, 50);
        $text = rtrim($text, '-');
    }
    
    return $text ?: 'release';
}

// Generate unique release ID (для обратной совместимости)
$release_id = 'cxrner_' . time() . '_' . bin2hex(random_bytes(4));

// Generate short ID (6 символов)
function generateShortId($db) {
    $chars = 'abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789';
    do {
        $short_id = '';
        for ($i = 0; $i < 6; $i++) {
            $short_id .= $chars[random_int(0, strlen($chars) - 1)];
        }
        // Проверяем уникальность
        $stmt = $db->prepare("SELECT release_id FROM releases WHERE short_id = ?");
        $stmt->bind_param("s", $short_id);
        $stmt->execute();
        $result = $stmt->get_result();
        $exists = $result->num_rows > 0;
        $stmt->close();
    } while ($exists);
    return $short_id;
}

$short_id = generateShortId($db);

// Создаем slug из названия релиза
$slug_base = createSlug($data['title']);
$slug = $slug_base;

// Проверяем уникальность slug
$counter = 1;
$stmt = $db->prepare("SELECT release_id FROM releases WHERE slug = ?");
do {
    $stmt->bind_param("s", $slug);
    $stmt->execute();
    $result = $stmt->get_result();
    $exists = $result->num_rows > 0;
    if ($exists) {
        $slug = $slug_base . '-' . $counter;
        $counter++;
    }
} while ($exists);
$stmt->close();

// Handle cover image upload
$cover_image = null;
if (!empty($data['coverImage'])) {
    try {
        // Проверяем, это base64 или URL
        if (strpos($data['coverImage'], 'data:image') === 0) {
            // Base64 image
            $image_data = $data['coverImage'];
            $image_parts = explode(',', $image_data);
            if (count($image_parts) < 2) {
                throw new Exception('Invalid image data');
            }
            
            $image_type = explode(';', explode('/', $image_parts[0])[1])[0];
            
            if (in_array($image_type, ['jpeg', 'jpg', 'png', 'gif', 'webp'])) {
                $decoded_data = base64_decode($image_parts[1], true);
                if ($decoded_data === false) {
                    throw new Exception('Failed to decode image');
                }
                
                $filename = $release_id . '.' . $image_type;
                $filepath = UPLOAD_DIR . $filename;
                
                // Убедимся, что папка существует
                if (!file_exists(UPLOAD_DIR)) {
                    mkdir(UPLOAD_DIR, 0755, true);
                }
                
                if (file_put_contents($filepath, $decoded_data)) {
                    $cover_image = SITE_URL . '/uploads/' . $filename;
                } else {
                    error_log("Failed to save image to: " . $filepath);
                }
            }
        } elseif (filter_var($data['coverImage'], FILTER_VALIDATE_URL)) {
            // URL image - скачиваем и сохраняем локально
            $image_url = $data['coverImage'];
            
            // Определяем расширение из URL
            $url_path = parse_url($image_url, PHP_URL_PATH);
            $extension = pathinfo($url_path, PATHINFO_EXTENSION);
            
            // Если расширение не определено, пробуем определить по Content-Type
            if (empty($extension) || !in_array(strtolower($extension), ['jpg', 'jpeg', 'png', 'gif', 'webp'])) {
                $ch = curl_init();
                curl_setopt($ch, CURLOPT_URL, $image_url);
                curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
                curl_setopt($ch, CURLOPT_HEADER, true);
                curl_setopt($ch, CURLOPT_NOBODY, true);
                curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
                curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
                curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, false);
                curl_setopt($ch, CURLOPT_TIMEOUT, 10);
                curl_setopt($ch, CURLOPT_USERAGENT, 'CXRNER MUSIC/1.0');
                
                $headers = curl_exec($ch);
                $content_type = curl_getinfo($ch, CURLINFO_CONTENT_TYPE);
                curl_close($ch);
                
                // Определяем расширение по Content-Type
                if (strpos($content_type, 'image/jpeg') !== false || strpos($content_type, 'image/jpg') !== false) {
                    $extension = 'jpg';
                } elseif (strpos($content_type, 'image/png') !== false) {
                    $extension = 'png';
                } elseif (strpos($content_type, 'image/gif') !== false) {
                    $extension = 'gif';
                } elseif (strpos($content_type, 'image/webp') !== false) {
                    $extension = 'webp';
                } else {
                    $extension = 'jpg'; // По умолчанию
                }
            }
            
            // Скачиваем изображение
            $ch = curl_init();
            curl_setopt($ch, CURLOPT_URL, $image_url);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
            curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
            curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, false);
            curl_setopt($ch, CURLOPT_TIMEOUT, 30);
            curl_setopt($ch, CURLOPT_USERAGENT, 'CXRNER MUSIC/1.0');
            
            $image_data = curl_exec($ch);
            $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);
            
            if ($http_code === 200 && $image_data) {
                $filename = $release_id . '.' . strtolower($extension);
                $filepath = UPLOAD_DIR . $filename;
                
                // Убедимся, что папка существует
                if (!file_exists(UPLOAD_DIR)) {
                    mkdir(UPLOAD_DIR, 0755, true);
                }
                
                if (file_put_contents($filepath, $image_data)) {
                    $cover_image = SITE_URL . '/uploads/' . $filename;
                    error_log("Successfully downloaded and saved cover image from URL: $image_url");
                } else {
                    error_log("Failed to save downloaded image to: " . $filepath);
                }
            } else {
                error_log("Failed to download image from URL: $image_url, HTTP code: $http_code");
            }
        }
    } catch (Exception $e) {
        error_log("Image upload error: " . $e->getMessage());
        // Продолжаем без обложки
    }
}

// Prepare platform links
$platform_links = json_encode($data['platformLinks'] ?? []);

// Insert release
try {
    // Проверяем, есть ли поля slug и short_id в таблице
    $check_columns = $db->query("SHOW COLUMNS FROM releases LIKE 'slug'");
    $has_slug = $check_columns->num_rows > 0;
    
    if ($has_slug) {
        $stmt = $db->prepare("INSERT INTO releases (release_id, slug, short_id, user_id, artist, title, upc, cover_image, platform_links) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
        if (!$stmt) {
            throw new Exception('Prepare failed: ' . $db->error);
        }
        $stmt->bind_param("sssisssss", $release_id, $slug, $short_id, $user_id, $data['artist'], $data['title'], $upc, $cover_image_value, $platform_links);
    } else {
        // Обратная совместимость
        $stmt = $db->prepare("INSERT INTO releases (release_id, user_id, artist, title, upc, cover_image, platform_links) VALUES (?, ?, ?, ?, ?, ?, ?)");
        if (!$stmt) {
            throw new Exception('Prepare failed: ' . $db->error);
        }
        $stmt->bind_param("sisssss", $release_id, $user_id, $data['artist'], $data['title'], $upc, $cover_image_value, $platform_links);
    }
    
    $upc = $data['upc'] ?? '';
    $cover_image_value = $cover_image ?? null;
    
    // Логируем для отладки
    error_log("Saving release. Release ID: $release_id, Cover image: " . ($cover_image_value ?? 'NULL'));
    
    if ($stmt->execute()) {
        $response = ['success' => true, 'release_id' => $release_id];
        if ($has_slug) {
            $response['slug'] = $slug;
            $response['short_id'] = $short_id;
        }
        if ($cover_image_value) {
            $response['cover_image'] = $cover_image_value;
        }
        echo json_encode($response, JSON_UNESCAPED_UNICODE);
    } else {
        error_log("Failed to execute INSERT: " . $stmt->error);
        throw new Exception('Execute failed: ' . $stmt->error);
    }
    
    $stmt->close();
} catch (Exception $e) {
    error_log("Database error: " . $e->getMessage());
    echo json_encode(['success' => false, 'error' => 'Ошибка базы данных: ' . $e->getMessage()], JSON_UNESCAPED_UNICODE);
}
?>

