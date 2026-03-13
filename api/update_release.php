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

if (!$data || !isset($data['release_id']) || !isset($data['artist']) || !isset($data['title'])) {
    echo json_encode(['success' => false, 'error' => 'Invalid data']);
    exit;
}

$db = getDB();
$user_id = getUserId();

// Проверяем, что релиз принадлежит пользователю
$stmt = $db->prepare("SELECT release_id FROM releases WHERE release_id = ? AND user_id = ?");
$stmt->bind_param("si", $data['release_id'], $user_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    echo json_encode(['success' => false, 'error' => 'Release not found or access denied']);
    $stmt->close();
    exit;
}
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
            if (count($image_parts) >= 2) {
                $image_type = explode(';', explode('/', $image_parts[0])[1])[0];
                
                if (in_array($image_type, ['jpeg', 'jpg', 'png', 'gif', 'webp'])) {
                    $decoded_data = base64_decode($image_parts[1], true);
                    if ($decoded_data !== false) {
                        $filename = $data['release_id'] . '.' . $image_type;
                        $filepath = UPLOAD_DIR . $filename;
                        
                        // Убедимся, что папка существует
                        if (!file_exists(UPLOAD_DIR)) {
                            mkdir(UPLOAD_DIR, 0755, true);
                        }
                        
                        if (file_put_contents($filepath, $decoded_data)) {
                            $cover_image = SITE_URL . '/uploads/' . $filename;
                        }
                    }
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
                $filename = $data['release_id'] . '.' . strtolower($extension);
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
    }
}

// Prepare platform links
$platform_links = json_encode($data['platformLinks'] ?? []);

// Update release
try {
    $upc = $data['upc'] ?? '';
    
    if ($cover_image) {
        // Обновляем с новой обложкой
        $stmt = $db->prepare("UPDATE releases SET artist = ?, title = ?, upc = ?, cover_image = ?, platform_links = ? WHERE release_id = ? AND user_id = ?");
        $stmt->bind_param("ssssssi", $data['artist'], $data['title'], $upc, $cover_image, $platform_links, $data['release_id'], $user_id);
    } else {
        // Обновляем без изменения обложки
        $stmt = $db->prepare("UPDATE releases SET artist = ?, title = ?, upc = ?, platform_links = ? WHERE release_id = ? AND user_id = ?");
        $stmt->bind_param("sssssi", $data['artist'], $data['title'], $upc, $platform_links, $data['release_id'], $user_id);
    }
    
    if ($stmt->execute()) {
        echo json_encode(['success' => true, 'message' => 'Release updated successfully'], JSON_UNESCAPED_UNICODE);
    } else {
        throw new Exception('Execute failed: ' . $stmt->error);
    }
    
    $stmt->close();
} catch (Exception $e) {
    error_log("Database error: " . $e->getMessage());
    echo json_encode(['success' => false, 'error' => 'Ошибка базы данных: ' . $e->getMessage()], JSON_UNESCAPED_UNICODE);
}
?>

