<?php
// crawler.php
header('Content-Type: application/json');

define('TMP_DIR', __DIR__ . '/tmp');
if (!is_dir(TMP_DIR)) {
    mkdir(TMP_DIR, 0755, true);
}

$action = $_GET['action'] ?? '';

if ($action === 'init') {
    $url = $_POST['url'] ?? '';
    $maxPages = (int) ($_POST['maxPages'] ?? 500);
    $maxDepth = (int) ($_POST['maxDepth'] ?? 5);

    if (empty($url) || !filter_var($url, FILTER_VALIDATE_URL)) {
        jsonResponse(false, [], "Valid URL is required.");
    }

    $parsedUrl = parse_url($url);
    $baseHost = $parsedUrl['host'] ?? '';

    if (empty($baseHost)) {
        jsonResponse(false, [], "Invalid URL format.");
    }

    $config = [
        'startUrl' => $url,
        'baseHost' => $baseHost,
        'maxPages' => $maxPages,
        'maxDepth' => $maxDepth,
        'scheme' => $parsedUrl['scheme'] ?? 'https'
    ];

    file_put_contents(TMP_DIR . '/debug.log', "INIT CALLED with config: " . json_encode($config) . "\n");

    // Initialize state files
    file_put_contents(TMP_DIR . '/config.json', json_encode($config));

    // queue format: array of {url, depth}
    $queue = [['url' => $url, 'depth' => 0]];
    file_put_contents(TMP_DIR . '/queue.json', json_encode($queue));

    // visited: map of url -> true
    $visited = [];
    file_put_contents(TMP_DIR . '/visited.json', json_encode($visited));

    // results: array of {url, depth}
    $results = [];
    file_put_contents(TMP_DIR . '/results.json', json_encode($results));

    jsonResponse(true);
} elseif ($action === 'process_chunk') {
    if (!file_exists(TMP_DIR . '/config.json')) {
        jsonResponse(false, [], "Crawler not initialized.");
    }

    $config = json_decode(file_get_contents(TMP_DIR . '/config.json'), true);
    $queue = json_decode(file_get_contents(TMP_DIR . '/queue.json'), true);
    $visited = json_decode(file_get_contents(TMP_DIR . '/visited.json'), true);
    $results = json_decode(file_get_contents(TMP_DIR . '/results.json'), true);

    if (empty($queue)) {
        jsonResponse(true, [
            'isFinished' => true,
            'stats' => getStats($queue, $visited, $results),
            'newLinks' => []
        ]);
    }

    // Process up to 5 links per chunk to avoid timeouts
    $chunkSize = 5;
    $processedCount = 0;
    $newResults = [];

    $ignoredExtensions = ['jpg', 'jpeg', 'png', 'gif', 'svg', 'pdf', 'zip', 'css', 'js', 'xml', 'json', 'mp4', 'mp3', 'woff', 'woff2', 'ttf', 'eot'];

    while (!empty($queue) && $processedCount < $chunkSize) {
        if (count($results) >= $config['maxPages']) {
            $queue = []; // Force finish
            break;
        }

        $currentItem = array_shift($queue);
        $currentUrl = $currentItem['url'];
        $currentDepth = $currentItem['depth'];

        // Normalize URL (remove fragment and trailing slash)
        $currentUrl = explode('#', $currentUrl)[0];
        $currentUrl = rtrim($currentUrl, '/');

        if (isset($visited[$currentUrl])) {
            continue;
        }

        $visited[$currentUrl] = true;
        $processedCount++;

        // Add to results
        $resultItem = ['url' => $currentUrl, 'depth' => $currentDepth];
        $results[] = $resultItem;
        $newResults[] = $resultItem;

        // Fetch and parse if not exceeding depth
        if ($currentDepth < $config['maxDepth']) {
            $html = fetchUrl($currentUrl);
            if ($html) {
                // Parse links
                $dom = new DOMDocument();
                // Suppress HTML5 parsing warnings
                @$dom->loadHTML('<?xml encoding="UTF-8">' . $html);
                $links = $dom->getElementsByTagName('a');

                foreach ($links as $link) {
                    if (!($link instanceof DOMElement))
                        continue;
                    $href = $link->getAttribute('href');
                    if (empty($href) || strpos($href, 'javascript:') === 0 || strpos($href, 'mailto:') === 0 || strpos($href, 'tel:') === 0) {
                        continue;
                    }

                    $absoluteUrl = makeAbsoluteUrl($href, $currentUrl, $config['scheme'], $config['baseHost']);
                    if (!$absoluteUrl)
                        continue;

                    // Strip trailing slash from discovered URLs for normalization
                    $absoluteUrl = rtrim($absoluteUrl, '/');

                    // Exclude extensions
                    $ext = strtolower(pathinfo(parse_url($absoluteUrl, PHP_URL_PATH), PATHINFO_EXTENSION));
                    if (in_array($ext, $ignoredExtensions)) {
                        continue;
                    }

                    // Check domain
                    $linkHost = parse_url($absoluteUrl, PHP_URL_HOST);
                    // Match example.com and www.example.com equally
                    $normalizeHost = function ($h) {
                        return str_replace('www.', '', $h);
                    };

                    if ($normalizeHost($linkHost) === $normalizeHost($config['baseHost'])) {
                        if (!isset($visited[$absoluteUrl])) {
                            // Check if already in queue
                            $inQueue = false;
                            foreach ($queue as $qItem) {
                                if ($qItem['url'] === $absoluteUrl) {
                                    $inQueue = true;
                                    break;
                                }
                            }
                            if (!$inQueue) {
                                $queue[] = ['url' => $absoluteUrl, 'depth' => $currentDepth + 1];
                            }
                        }
                    }
                }
            }
        }
    }

    // Save state
    file_put_contents(TMP_DIR . '/queue.json', json_encode(array_values($queue)));
    file_put_contents(TMP_DIR . '/visited.json', json_encode($visited));
    file_put_contents(TMP_DIR . '/results.json', json_encode($results));

    jsonResponse(true, [
        'isFinished' => empty($queue),
        'stats' => getStats($queue, $visited, $results, $currentItem['url'] ?? ''),
        'newLinks' => $newResults
    ]);
}

function getStats($queue, $visited, $results, $currentUrl = '')
{
    return [
        'queueSize' => count($queue),
        'crawled' => count($visited),
        'discovered' => count($results),
        'currentUrl' => $currentUrl
    ];
}

function jsonResponse($success, $data = [], $error = '')
{
    echo json_encode(array_merge(['success' => $success, 'error' => $error], $data));
    exit;
}

function fetchUrl($url)
{
    if (function_exists('curl_init')) {
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
        curl_setopt($ch, CURLOPT_MAXREDIRS, 3);
        curl_setopt($ch, CURLOPT_TIMEOUT, 10);
        curl_setopt($ch, CURLOPT_USERAGENT, 'ProSitemapGen Crawler Bot/1.0');
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
        curl_setopt($ch, CURLOPT_ENCODING, ""); // Handle gzip
        $html = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $error = curl_error($ch);
        curl_close($ch);

        file_put_contents(TMP_DIR . '/debug.log', "FetchUrl $url -> Code: $httpCode, Error: $error\n", FILE_APPEND);

        if ($httpCode >= 200 && $httpCode < 300) {
            return $html;
        }
        return false;
    } else {
        $context = stream_context_create([
            'http' => [
                'method' => 'GET',
                'header' => "User-Agent: ProSitemapGen Crawler Bot/1.0\r\nAccept-Encoding: gzip\r\n",
                'timeout' => 10,
                'ignore_errors' => true
            ],
            'ssl' => [
                'verify_peer' => false,
                'verify_peer_name' => false
            ]
        ]);
        $html = @file_get_contents($url, false, $context);

        // Handle gzip decoding if returning compressed string
        if ($html && !empty($http_response_header)) {
            $is_gzipped = false;
            foreach ($http_response_header as $header) {
                if (stripos($header, 'Content-Encoding: gzip') !== false) {
                    $is_gzipped = true;
                    break;
                }
                if (preg_match('{HTTP\/\S*\s(\d{3})}', $header, $match)) {
                    $status = $match[1];
                    if ($status < 200 || $status >= 300)
                        return false;
                }
            }
            if ($is_gzipped && function_exists('gzdecode')) {
                $html = @gzdecode($html);
            }
            file_put_contents(TMP_DIR . '/debug.log', "FetchUrl (FGC) $url -> SUCCESS\n", FILE_APPEND);
            return $html;
        }
        $error = error_get_last();
        file_put_contents(TMP_DIR . '/debug.log', "FetchUrl (FGC) $url -> Error: " . json_encode($error) . "\n", FILE_APPEND);
        return false;
    }
}

function makeAbsoluteUrl($href, $currentUrl, $defaultScheme, $baseHost)
{
    $href = trim($href);
    if (empty($href) || $href === '#')
        return false;

    $href = explode('#', $href)[0];
    if (empty($href))
        return false;

    if (preg_match('#^https?://#i', $href)) {
        return $href;
    }

    if (strpos($href, '//') === 0) {
        return $defaultScheme . ':' . $href;
    }

    $parsedCurrent = parse_url($currentUrl);
    $currentPath = isset($parsedCurrent['path']) ? $parsedCurrent['path'] : '/';
    $currentScheme = isset($parsedCurrent['scheme']) ? $parsedCurrent['scheme'] : $defaultScheme;
    $currentHost = isset($parsedCurrent['host']) ? $parsedCurrent['host'] : $baseHost;

    $base = $currentScheme . '://' . $currentHost;

    if (strpos($href, '/') === 0) {
        return $base . $href;
    }

    $dir = dirname($currentPath);
    if ($dir === '/' || $dir === '\\')
        $dir = '';

    $path = $dir . '/' . $href;
    $path = str_replace(array('/', '\\'), '/', $path);
    $parts = explode('/', $path);
    $absolute = array();
    foreach ($parts as $part) {
        if ($part == '.' || $part == '')
            continue;
        if ($part == '..') {
            array_pop($absolute);
        } else {
            $absolute[] = $part;
        }
    }

    return $base . '/' . implode('/', $absolute);
}
