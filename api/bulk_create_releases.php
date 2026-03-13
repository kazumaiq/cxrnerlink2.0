<?php
require_once dirname(__DIR__) . '/config.php';
header('Content-Type: application/json; charset=utf-8');

// Проверка прав администратора
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isLoggedIn() || !isAdmin()) {
    echo json_encode(['success' => false, 'error' => 'Доступ запрещен']);
    exit;
}

$db = getDB();
$user_id = getUserId();

// Функция для создания slug из текста
function createSlug($text) {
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
    
    if (mb_strlen($text) > 50) {
        $text = mb_substr($text, 0, 50);
        $text = rtrim($text, '-');
    }
    
    return $text ?: 'release';
}

// Generate short ID (6 символов)
function generateShortId($db) {
    $chars = 'abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789';
    do {
        $short_id = '';
        for ($i = 0; $i < 6; $i++) {
            $short_id .= $chars[random_int(0, strlen($chars) - 1)];
        }
        $stmt = $db->prepare("SELECT release_id FROM releases WHERE short_id = ?");
        $stmt->bind_param("s", $short_id);
        $stmt->execute();
        $result = $stmt->get_result();
        $exists = $result->num_rows > 0;
        $stmt->close();
    } while ($exists);
    return $short_id;
}

// Данные релизов
$releases_data = [
    ['title' => 'VexRxge', 'artist' => 'NUCLEARLY', 'upc' => '5063287723685'],
    ['title' => 'Bumishen\'ka, ViRxSdz', 'artist' => 'ANXIETY FUNK', 'upc' => '3618022847441'],
    ['title' => 'SCARLET KING', 'artist' => 'TOMA SIN CONTROLE', 'upc' => '3618022874362'],
    ['title' => 'UMRU', 'artist' => 'NACHES', 'upc' => '3618023505357'],
    ['title' => 'DJ BARMALEYLEEE', 'artist' => 'BOUNCE', 'upc' => '5063287733462'],
    ['title' => 'GHUXKEYOROW, WERXD', 'artist' => 'ZETA', 'upc' => '3618023664597'],
    ['title' => 'NXPXLM', 'artist' => 'PRAVA PRAVA', 'upc' => '5063827308921'],
    ['title' => 'FOXMXNAXM', 'artist' => 'FORGOTTEN MEMORIES', 'upc' => '3618024203122'],
    ['title' => 'Kwazar?, shxtqate, shixwhy', 'artist' => 'INTERFERENCE', 'upc' => '5063287733479'],
    ['title' => 'Kwazar?', 'artist' => 'INSOMNIA', 'upc' => '5063287733455'],
    ['title' => 'BLXZVR', 'artist' => 'BAILE BAILE', 'upc' => '5063287746509'],
    ['title' => 'k1lløra', 'artist' => 'VELOCITY', 'upc' => '5063287731444'],
    ['title' => 'k1lløra, RxynOr', 'artist' => 'AMETHYST', 'upc' => '5063287731246'],
    ['title' => 'VVENTIX7', 'artist' => 'PRESMORALIX', 'upc' => '5063287754306'],
    ['title' => 'VVENTIX7', 'artist' => 'Proje7', 'upc' => '3618024461720'],
    ['title' => 'DrXer28', 'artist' => 'nxght', 'upc' => '5063287753309'],
    ['title' => 'RxynOr', 'artist' => 'IHXTELXVE II', 'upc' => '5063287745892'],
    ['title' => 'ViRxSdz, Bumishen\'ka', 'artist' => 'SLIDE STRUCTURE II', 'upc' => '3618024263782']
];

$created = [];
$errors = [];

// Проверяем наличие полей slug и short_id
$check_columns = $db->query("SHOW COLUMNS FROM releases LIKE 'slug'");
$has_slug = $check_columns->num_rows > 0;

foreach ($releases_data as $index => $release_data) {
    try {
        // Generate unique release ID
        $release_id = 'cxrner_' . time() . '_' . bin2hex(random_bytes(4)) . '_' . $index;
        
        // Generate short ID
        $short_id = generateShortId($db);
        
        // Create slug
        $slug_base = createSlug($release_data['title']);
        $slug = $slug_base;
        
        // Check slug uniqueness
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
        
        // Try to get cover image and platform links by UPC
        $cover_image = null;
        $platform_links = [];
        
        if (!empty($release_data['upc'])) {
            try {
                $upc = trim($release_data['upc']);
                
                // Получаем прямые ссылки на платформы через наш API
                $platform_links_url = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? "https" : "http") . 
                                      "://" . $_SERVER['HTTP_HOST'] . 
                                      dirname(dirname($_SERVER['SCRIPT_NAME'])) . 
                                      "/api/get_platform_links_by_upc.php?upc=" . urlencode($upc);
                
                $ch = curl_init();
                curl_setopt($ch, CURLOPT_URL, $platform_links_url);
                curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
                curl_setopt($ch, CURLOPT_TIMEOUT, 10);
                curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
                curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, false);
                
                $links_response = curl_exec($ch);
                $links_http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
                curl_close($ch);
                
                if ($links_http_code === 200 && $links_response) {
                    $links_data = json_decode($links_response, true);
                    if (!empty($links_data['success']) && !empty($links_data['platform_links'])) {
                        $platform_links = $links_data['platform_links'];
                    }
                }
                
                // Получаем обложку через MusicBrainz
                $mb_url = "https://musicbrainz.org/ws/2/release/?query=barcode:$upc&fmt=json";
                
                $ch = curl_init();
                curl_setopt($ch, CURLOPT_URL, $mb_url);
                curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
                curl_setopt($ch, CURLOPT_USERAGENT, 'CXRNER MUSIC/1.0');
                curl_setopt($ch, CURLOPT_TIMEOUT, 5);
                curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
                
                $mb_response = curl_exec($ch);
                $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
                curl_close($ch);
                
                if ($http_code === 200 && $mb_response) {
                    $mb_data = json_decode($mb_response, true);
                    if (!empty($mb_data['releases']) && !empty($mb_data['releases'][0])) {
                        $mb_release = $mb_data['releases'][0];
                        $mbid = $mb_release['id'] ?? null;
                        
                        if ($mbid) {
                            $cover_art_url = "https://coverartarchive.org/release/$mbid/front-250";
                            
                            // Проверяем доступность обложки
                            $ch = curl_init();
                            curl_setopt($ch, CURLOPT_URL, $cover_art_url);
                            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
                            curl_setopt($ch, CURLOPT_NOBODY, true);
                            curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
                            curl_setopt($ch, CURLOPT_TIMEOUT, 5);
                            curl_setopt($ch, CURLOPT_USERAGENT, 'CXRNER MUSIC/1.0');
                            
                            curl_exec($ch);
                            $cover_http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
                            curl_close($ch);
                            
                            if ($cover_http_code === 200) {
                                $cover_image = $cover_art_url;
                            }
                        }
                    }
                }
            } catch (Exception $e) {
                // Продолжаем без обложки и ссылок
                error_log("Error fetching data for UPC {$release_data['upc']}: " . $e->getMessage());
            }
        }
        
        // Platform links (JSON)
        $platform_links_json = json_encode($platform_links);
        
        // Insert release
        if ($has_slug) {
            $stmt = $db->prepare("INSERT INTO releases (release_id, slug, short_id, user_id, artist, title, upc, cover_image, platform_links) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
            $stmt->bind_param("sssisssss", $release_id, $slug, $short_id, $user_id, $release_data['artist'], $release_data['title'], $release_data['upc'], $cover_image, $platform_links_json);
        } else {
            $stmt = $db->prepare("INSERT INTO releases (release_id, user_id, artist, title, upc, cover_image, platform_links) VALUES (?, ?, ?, ?, ?, ?, ?)");
            $stmt->bind_param("sisssss", $release_id, $user_id, $release_data['artist'], $release_data['title'], $release_data['upc'], $cover_image, $platform_links_json);
        }
        
        if ($stmt->execute()) {
            $created[] = [
                'title' => $release_data['title'],
                'artist' => $release_data['artist'],
                'release_id' => $release_id,
                'slug' => $has_slug ? $slug : null,
                'short_id' => $has_slug ? $short_id : null,
                'cover_image' => $cover_image
            ];
        } else {
            $errors[] = [
                'title' => $release_data['title'],
                'error' => $stmt->error
            ];
        }
        
        $stmt->close();
        
        // Небольшая задержка между запросами
        usleep(100000); // 0.1 секунды
        
    } catch (Exception $e) {
        $errors[] = [
            'title' => $release_data['title'],
            'error' => $e->getMessage()
        ];
    }
}

echo json_encode([
    'success' => true,
    'created' => count($created),
    'errors' => count($errors),
    'releases' => $created,
    'error_list' => $errors
], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
?>

