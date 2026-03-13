<?php
require_once dirname(__DIR__) . '/config.php';
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET');
header('Access-Control-Allow-Headers: Content-Type');

$upc = $_GET['upc'] ?? '';

if (empty($upc)) {
    echo json_encode(['success' => false, 'error' => 'UPC code is required']);
    exit;
}

// Используем MusicBrainz API для получения прямых ссылок на платформы
try {
    $platform_links = [];
    
    // Получаем release из MusicBrainz по UPC с расширенными данными
    $mb_url = "https://musicbrainz.org/ws/2/release?query=barcode:" . urlencode($upc) . "&fmt=json&limit=1&inc=url-rels+release-groups";
    
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $mb_url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_USERAGENT, 'CXRNER MUSIC/1.0 (https://cxrnerlink.ct.ws)');
    curl_setopt($ch, CURLOPT_TIMEOUT, 10);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
    curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, false);
    
    $mb_response = curl_exec($ch);
    $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    
    if ($http_code === 200 && $mb_response) {
        $mb_data = json_decode($mb_response, true);
        
        if (!empty($mb_data['releases']) && !empty($mb_data['releases'][0])) {
            $release = $mb_data['releases'][0];
            
            // Извлекаем ссылки на платформы из relations
            if (!empty($release['relations'])) {
                foreach ($release['relations'] as $relation) {
                    $type = strtolower($relation['type'] ?? '');
                    $url = $relation['url']['resource'] ?? '';
                    
                    if (empty($url)) continue;
                    
                    // Улучшенный маппинг типов MusicBrainz на наши ключи платформ
                    if (strpos($type, 'spotify') !== false || strpos($type, 'open') !== false) {
                        // Проверяем, что это прямая ссылка на трек/альбом, а не поиск
                        if (strpos($url, '/search') === false && preg_match('/\/album\/|\/track\/|\/artist\//', $url)) {
                            $platform_links['spotify'] = $url;
                        }
                    } elseif (strpos($type, 'apple') !== false || strpos($type, 'itunes') !== false) {
                        // Проверяем, что это прямая ссылка, а не поиск
                        if (strpos($url, '/search') === false && preg_match('/\/album\/|\/song\/|\/artist\//', $url)) {
                            $platform_links['apple'] = $url;
                        }
                    } elseif (strpos($type, 'yandex') !== false) {
                        // Яндекс Музыка - принимаем любую ссылку, которая НЕ является поисковой
                        // Прямые ссылки: /album/{id}, /track/{id}, /artist/{id}
                        // Поисковые ссылки: /search?text=
                        if (strpos($url, '/search') === false && 
                            (preg_match('/\/album\/|\/track\/|\/artist\/|\/album\?|\/track\?/', $url) || 
                             preg_match('/music\.yandex\.(ru|com)\/[0-9]/', $url))) {
                            $platform_links['yandex'] = $url;
                        }
                    } elseif (strpos($type, 'vk') !== false) {
                        // VK Музыка - проверяем формат прямой ссылки, исключаем поиск
                        if (strpos($url, '/search') === false && strpos($url, '?q=') === false && 
                            preg_match('/\/audio|\/album/', $url)) {
                            $platform_links['vk'] = $url;
                        }
                    } elseif (strpos($type, 'youtube') !== false) {
                        // YouTube Music - проверяем формат прямой ссылки, исключаем поиск
                        if (strpos($url, '/search') === false && strpos($url, '?q=') === false && 
                            preg_match('/\/watch|\/playlist|\/channel/', $url)) {
                            $platform_links['youtube'] = $url;
                        }
                    } elseif (strpos($type, 'deezer') !== false) {
                        if (strpos($url, '/search') === false && preg_match('/\/album\/|\/track\/|\/artist\//', $url)) {
                            $platform_links['deezer'] = $url;
                        }
                    } elseif (strpos($type, 'soundcloud') !== false) {
                        if (strpos($url, '/search') === false && preg_match('/\/tracks\/|\/sets\/|\/users\//', $url)) {
                            $platform_links['soundcloud'] = $url;
                        }
                    } elseif (strpos($type, 'tidal') !== false) {
                        if (strpos($url, '/search') === false && preg_match('/\/album\/|\/track\/|\/artist\//', $url)) {
                            $platform_links['tidal'] = $url;
                        }
                    } elseif (strpos($type, 'amazon') !== false) {
                        if (strpos($url, '/search') === false && preg_match('/\/dp\/|\/gp\/product\//', $url)) {
                            $platform_links['amazon'] = $url;
                        }
                    }
                }
            }
            
            // Также проверяем URL-ы напрямую из url-relation-list
            if (!empty($release['url-relation-list'])) {
                foreach ($release['url-relation-list'] as $url_rel) {
                    $type = strtolower($url_rel['type'] ?? '');
                    $url = $url_rel['target'] ?? '';
                    
                    if (empty($url)) continue;
                    
                    // Определяем платформу по домену и проверяем формат прямой ссылки
                    if ((strpos($url, 'open.spotify.com') !== false || strpos($url, 'spotify.com') !== false) && 
                        strpos($url, '/search') === false && 
                        preg_match('/\/album\/|\/track\/|\/artist\//', $url) && 
                        !isset($platform_links['spotify'])) {
                        $platform_links['spotify'] = $url;
                    } elseif (strpos($url, 'music.apple.com') !== false && 
                              strpos($url, '/search') === false && 
                              preg_match('/\/album\/|\/song\/|\/artist\//', $url) && 
                              !isset($platform_links['apple'])) {
                        $platform_links['apple'] = $url;
                    } elseif ((strpos($url, 'music.yandex.ru') !== false || strpos($url, 'music.yandex.com') !== false) && 
                              strpos($url, '/search') === false && 
                              (preg_match('/\/album\/|\/track\/|\/artist\/|\/album\?|\/track\?/', $url) || 
                               preg_match('/music\.yandex\.(ru|com)\/[0-9]/', $url)) && 
                              !isset($platform_links['yandex'])) {
                        $platform_links['yandex'] = $url;
                    } elseif ((strpos($url, 'vk.com/music') !== false || strpos($url, 'vk.com/audio') !== false) && 
                              strpos($url, '/search') === false && strpos($url, '?q=') === false && 
                              preg_match('/\/audio|\/album/', $url) && 
                              !isset($platform_links['vk'])) {
                        $platform_links['vk'] = $url;
                    } elseif ((strpos($url, 'music.youtube.com') !== false || strpos($url, 'youtube.com') !== false) && 
                              strpos($url, '/search') === false && strpos($url, '?q=') === false && 
                              preg_match('/\/watch|\/playlist/', $url) && 
                              !isset($platform_links['youtube'])) {
                        $platform_links['youtube'] = $url;
                    } elseif (strpos($url, 'deezer.com') !== false && 
                              strpos($url, '/search') === false && 
                              preg_match('/\/album\/|\/track\/|\/artist\//', $url) && 
                              !isset($platform_links['deezer'])) {
                        $platform_links['deezer'] = $url;
                    } elseif (strpos($url, 'soundcloud.com') !== false && 
                              strpos($url, '/search') === false && 
                              preg_match('/\/tracks\/|\/sets\//', $url) && 
                              !isset($platform_links['soundcloud'])) {
                        $platform_links['soundcloud'] = $url;
                    } elseif (strpos($url, 'tidal.com') !== false && 
                              strpos($url, '/search') === false && 
                              preg_match('/\/album\/|\/track\/|\/artist\//', $url) && 
                              !isset($platform_links['tidal'])) {
                        $platform_links['tidal'] = $url;
                    } elseif ((strpos($url, 'music.amazon.com') !== false || strpos($url, 'amazon.com/music') !== false) && 
                              strpos($url, '/search') === false && 
                              preg_match('/\/dp\/|\/gp\/product\//', $url) && 
                              !isset($platform_links['amazon'])) {
                        $platform_links['amazon'] = $url;
                    } elseif (strpos($url, 'zvuk.com') !== false && 
                              preg_match('/\/album\/|\/track\/|\/artist\//', $url) && 
                              !isset($platform_links['zvuk'])) {
                        $platform_links['zvuk'] = $url;
                    }
                }
            }
            
            // Дополнительно: получаем прямые ссылки через release-group relations
            if (!empty($release['release-group']['relations'])) {
                foreach ($release['release-group']['relations'] as $relation) {
                    $type = strtolower($relation['type'] ?? '');
                    $url = $relation['url']['resource'] ?? '';
                    
                    if (empty($url)) continue;
                    
                    // Применяем ту же логику для release-group relations
                    if (strpos($type, 'spotify') !== false && preg_match('/\/album\/|\/track\/|\/artist\//', $url) && !isset($platform_links['spotify'])) {
                        $platform_links['spotify'] = $url;
                    } elseif (strpos($type, 'apple') !== false && preg_match('/\/album\/|\/song\/|\/artist\//', $url) && !isset($platform_links['apple'])) {
                        $platform_links['apple'] = $url;
                    } elseif (strpos($type, 'yandex') !== false && 
                              strpos($url, '/search') === false && 
                              (preg_match('/\/album\/|\/track\/|\/artist\/|\/album\?|\/track\?/', $url) || 
                               preg_match('/music\.yandex\.(ru|com)\/[0-9]/', $url)) && 
                              !isset($platform_links['yandex'])) {
                        $platform_links['yandex'] = $url;
                    }
                }
            }
        }
    }
    
    // Если не нашли прямые ссылки, возвращаем пустой массив (не поисковые ссылки)
    // Поисковые ссылки будут сгенерированы на фронтенде, если прямые не найдены
    
    // Логируем для отладки
    error_log("Platform links for UPC $upc: " . json_encode($platform_links, JSON_UNESCAPED_UNICODE));
    
    echo json_encode([
        'success' => true,
        'platform_links' => $platform_links
    ], JSON_UNESCAPED_UNICODE);
    
} catch (Exception $e) {
    error_log("Error getting platform links by UPC: " . $e->getMessage());
    echo json_encode([
        'success' => false, 
        'error' => 'Error: ' . $e->getMessage(),
        'platform_links' => []
    ], JSON_UNESCAPED_UNICODE);
}
?>

