<?php
require_once dirname(__DIR__) . '/config.php';
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET');
header('Access-Control-Allow-Headers: Content-Type');

$upc = $_GET['upc'] ?? '';
$artist = $_GET['artist'] ?? '';
$title = $_GET['title'] ?? '';

if (empty($upc) && (empty($artist) || empty($title))) {
    echo json_encode(['success' => false, 'error' => 'UPC code or artist+title is required']);
    exit;
}

// Используем MusicBrainz API для получения обложки
// MusicBrainz возвращает release-group, из которого можно получить обложку через Cover Art Archive

try {
    // Шаг 1: Получаем release из MusicBrainz по UPC
    // Пробуем разные варианты запроса
    $mb_urls = [
        "https://musicbrainz.org/ws/2/release?query=barcode:" . urlencode($upc) . "&fmt=json&limit=1",
        "https://musicbrainz.org/ws/2/release?query=barcode:\"" . urlencode($upc) . "\"&fmt=json&limit=1",
        "https://musicbrainz.org/ws/2/release?query=catno:" . urlencode($upc) . "&fmt=json&limit=1"
    ];
    
    $release = null;
    $release_id = null;
    $mb_data = null;
    
    foreach ($mb_urls as $mb_url) {
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $mb_url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_USERAGENT, 'CXRNER MUSIC/1.0 (https://cxrnerlink.ct.ws)');
        curl_setopt($ch, CURLOPT_TIMEOUT, 10);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
        curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, false);
        
        $mb_response = curl_exec($ch);
        $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curl_error = curl_error($ch);
        curl_close($ch);
        
        if ($http_code === 200 && $mb_response) {
            $mb_data = json_decode($mb_response, true);
            
            if (json_last_error() === JSON_ERROR_NONE && !empty($mb_data['releases']) && !empty($mb_data['releases'][0])) {
                $release = $mb_data['releases'][0];
                $release_id = $release['id'] ?? '';
                if ($release_id) {
                    break; // Нашли релиз, выходим из цикла
                }
            }
        }
    }
    
    // Если не нашли через MusicBrainz, пробуем альтернативные источники
    if (empty($release_id)) {
        error_log("No releases found in MusicBrainz for UPC: $upc, trying alternative sources");
        
        // Пробуем получить обложку через iTunes API
        // iTunes API не поддерживает прямой поиск по UPC, но можем попробовать
        $itunes_urls = [
            "https://itunes.apple.com/search?term=" . urlencode($upc) . "&entity=album&limit=5",
            "https://itunes.apple.com/lookup?upc=" . urlencode($upc) . "&entity=album"
        ];
        
        foreach ($itunes_urls as $itunes_url) {
            $ch = curl_init();
            curl_setopt($ch, CURLOPT_URL, $itunes_url);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_TIMEOUT, 10);
            curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
            curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, false);
            
            $itunes_response = curl_exec($ch);
            $itunes_http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);
            
            if ($itunes_http_code === 200 && $itunes_response) {
                $itunes_data = json_decode($itunes_response, true);
                
                if (!empty($itunes_data['results']) && is_array($itunes_data['results'])) {
                    // Ищем результат с совпадающим UPC
                    foreach ($itunes_data['results'] as $itunes_result) {
                        // Проверяем UPC в разных полях
                        $result_upc = $itunes_result['upc'] ?? $itunes_result['wrapperType'] ?? '';
                        
                        // Если это альбом или трек с обложкой
                        if (($itunes_result['wrapperType'] === 'collection' || $itunes_result['wrapperType'] === 'track') && 
                            isset($itunes_result['artworkUrl100'])) {
                            
                            $cover_url = $itunes_result['artworkUrl100'] ?? $itunes_result['artworkUrl60'] ?? null;
                            
                            if ($cover_url) {
                                // Увеличиваем размер обложки (100x100 -> 1000x1000)
                                $cover_url = str_replace('100x100', '1000x1000', $cover_url);
                                $cover_url = str_replace('60x60', '1000x1000', $cover_url);
                                
                                $artist_name = $itunes_result['artistName'] ?? '';
                                $release_title = $itunes_result['collectionName'] ?? $itunes_result['trackName'] ?? '';
                                
                                error_log("Found cover via iTunes API for UPC: $upc");
                                
                                echo json_encode([
                                    'success' => true,
                                    'cover_url' => $cover_url,
                                    'artist' => $artist_name,
                                    'title' => $release_title,
                                    'source' => 'itunes'
                                ], JSON_UNESCAPED_UNICODE);
                                exit;
                            }
                        }
                    }
                }
            }
        }
        
        // Если и iTunes не помог, пробуем поиск по артисту и названию (если они указаны)
        if (!empty($artist) && !empty($title)) {
            error_log("Trying to find cover by artist and title: $artist - $title");
            
            // Пробуем iTunes API по артисту и названию
            $search_query = urlencode($artist . ' ' . $title);
            $itunes_search_url = "https://itunes.apple.com/search?term=" . $search_query . "&entity=album&limit=5";
            
            $ch = curl_init();
            curl_setopt($ch, CURLOPT_URL, $itunes_search_url);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_TIMEOUT, 10);
            curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
            curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, false);
            
            $itunes_response = curl_exec($ch);
            $itunes_http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);
            
            if ($itunes_http_code === 200 && $itunes_response) {
                $itunes_data = json_decode($itunes_response, true);
                
                if (!empty($itunes_data['results']) && is_array($itunes_data['results'])) {
                    // Берем первый результат (обычно самый релевантный)
                    $itunes_result = $itunes_data['results'][0];
                    $cover_url = $itunes_result['artworkUrl100'] ?? $itunes_result['artworkUrl60'] ?? null;
                    
                    if ($cover_url) {
                        // Увеличиваем размер обложки
                        $cover_url = str_replace('100x100', '1000x1000', $cover_url);
                        $cover_url = str_replace('60x60', '1000x1000', $cover_url);
                        
                        $found_artist = $itunes_result['artistName'] ?? $artist;
                        $found_title = $itunes_result['collectionName'] ?? $itunes_result['trackName'] ?? $title;
                        
                        error_log("Found cover via iTunes search by artist/title");
                        
                        echo json_encode([
                            'success' => true,
                            'cover_url' => $cover_url,
                            'artist' => $found_artist,
                            'title' => $found_title,
                            'source' => 'itunes_search'
                        ], JSON_UNESCAPED_UNICODE);
                        exit;
                    }
                }
            }
            
            // Пробуем Last.fm API
            $lastfm_api_key = 'YOUR_LASTFM_API_KEY'; // Можно добавить в config.php
            if (!empty($lastfm_api_key) && $lastfm_api_key !== 'YOUR_LASTFM_API_KEY') {
                $lastfm_url = "http://ws.audioscrobbler.com/2.0/?method=album.search&album=" . urlencode($title) . "&artist=" . urlencode($artist) . "&api_key=" . $lastfm_api_key . "&format=json&limit=1";
                
                $ch = curl_init();
                curl_setopt($ch, CURLOPT_URL, $lastfm_url);
                curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
                curl_setopt($ch, CURLOPT_TIMEOUT, 10);
                curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
                curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, false);
                
                $lastfm_response = curl_exec($ch);
                $lastfm_http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
                curl_close($ch);
                
                if ($lastfm_http_code === 200 && $lastfm_response) {
                    $lastfm_data = json_decode($lastfm_response, true);
                    if (!empty($lastfm_data['results']['albummatches']['album'][0]['image'])) {
                        $images = $lastfm_data['results']['albummatches']['album'][0]['image'];
                        // Берем самое большое изображение
                        $cover_url = null;
                        foreach (array_reverse($images) as $img) {
                            if (!empty($img['#text'])) {
                                $cover_url = $img['#text'];
                                break;
                            }
                        }
                        
                        if ($cover_url) {
                            echo json_encode([
                                'success' => true,
                                'cover_url' => $cover_url,
                                'artist' => $artist,
                                'title' => $title,
                                'source' => 'lastfm'
                            ], JSON_UNESCAPED_UNICODE);
                            exit;
                        }
                    }
                }
            }
        }
        
        // Если ничего не помогло, возвращаем ошибку
        echo json_encode([
            'success' => false, 
            'error' => 'Release not found in MusicBrainz or iTunes for UPC: ' . $upc,
            'suggestion' => !empty($artist) && !empty($title) 
                ? 'Попробуйте загрузить обложку вручную' 
                : 'Попробуйте ввести артиста и название, или загрузить обложку самостоятельно'
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }
    
    // Шаг 2: Получаем обложку из Cover Art Archive
    // Пробуем два варианта URL
    $cover_art_urls = [
        "https://coverartarchive.org/release/" . $release_id,
        "https://coverartarchive.org/release/" . $release_id . "/front"
    ];
    
    $cover_response = null;
    $http_code = 0;
    $curl_error = '';
    
    foreach ($cover_art_urls as $cover_art_url) {
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $cover_art_url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_USERAGENT, 'CXRNER MUSIC/1.0 (https://cxrnerlink.ct.ws)');
        curl_setopt($ch, CURLOPT_TIMEOUT, 10);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
        curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, false);
        curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
        curl_setopt($ch, CURLOPT_MAXREDIRS, 3);
        
        $cover_response = curl_exec($ch);
        $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curl_error = curl_error($ch);
        curl_close($ch);
        
        // Если получили успешный ответ, выходим из цикла
        if ($http_code === 200 && $cover_response) {
            break;
        }
        
        // Если это был запрос на /front и получили редирект, пробуем получить JSON
        if ($http_code === 302 || $http_code === 301) {
            // Пробуем получить JSON метаданные
            $meta_url = "https://coverartarchive.org/release/" . $release_id;
            $ch = curl_init();
            curl_setopt($ch, CURLOPT_URL, $meta_url);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_USERAGENT, 'CXRNER MUSIC/1.0 (https://cxrnerlink.ct.ws)');
            curl_setopt($ch, CURLOPT_TIMEOUT, 10);
            curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
            curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, false);
            curl_setopt($ch, CURLOPT_HTTPHEADER, ['Accept: application/json']);
            
            $cover_response = curl_exec($ch);
            $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            $curl_error = curl_error($ch);
            curl_close($ch);
            
            if ($http_code === 200 && $cover_response) {
                break;
            }
        }
    }
    
    // Извлекаем артиста и название из MusicBrainz
    $artist_name = '';
    if (!empty($release['artist-credit']) && is_array($release['artist-credit']) && !empty($release['artist-credit'][0])) {
        $artist_name = $release['artist-credit'][0]['name'] ?? '';
    }
    $release_title = $release['title'] ?? '';
    
    error_log("Cover Art Archive request. Release ID: $release_id, HTTP code: $http_code");
    
    if ($http_code !== 200 || !$cover_response) {
        error_log("Cover Art Archive error. HTTP code: $http_code, Error: $curl_error");
        // Возвращаем данные даже без обложки
        echo json_encode([
            'success' => true,
            'cover_url' => null,
            'artist' => $artist_name,
            'title' => $release_title,
            'error' => 'Cover art not found in Cover Art Archive'
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }
    
    $cover_data = json_decode($cover_response, true);
    
    if (json_last_error() !== JSON_ERROR_NONE) {
        error_log("Cover Art Archive JSON decode error: " . json_last_error_msg());
        echo json_encode([
            'success' => true,
            'cover_url' => null,
            'artist' => $artist_name,
            'title' => $release_title,
            'error' => 'Failed to parse cover art response'
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }
    
    // Ищем обложку (front)
    $cover_url = null;
    if (!empty($cover_data['images']) && is_array($cover_data['images'])) {
        error_log("Found " . count($cover_data['images']) . " images in Cover Art Archive");
        foreach ($cover_data['images'] as $image) {
            if (isset($image['front']) && $image['front'] === true) {
                $cover_url = $image['image'] ?? ($image['thumbnails']['large'] ?? ($image['thumbnails']['small'] ?? null));
                error_log("Found front cover: " . $cover_url);
                break;
            }
        }
        
        // Если front не найден, берем первую доступную
        if (!$cover_url && !empty($cover_data['images'][0])) {
            $first_image = $cover_data['images'][0];
            $cover_url = $first_image['image'] ?? ($first_image['thumbnails']['large'] ?? ($first_image['thumbnails']['small'] ?? null));
            error_log("Using first available image: " . $cover_url);
        }
    } else {
        error_log("No images found in Cover Art Archive response");
    }
    
    echo json_encode([
        'success' => true,
        'cover_url' => $cover_url,
        'artist' => $artist_name,
        'title' => $release_title
    ], JSON_UNESCAPED_UNICODE);
    
} catch (Exception $e) {
    error_log("Error getting cover by UPC: " . $e->getMessage());
    echo json_encode(['success' => false, 'error' => 'Error: ' . $e->getMessage()], JSON_UNESCAPED_UNICODE);
}
?>

