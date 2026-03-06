<?php
// sitemap-generator.php
define('TMP_DIR', __DIR__ . '/tmp');

$action = $_GET['action'] ?? '';

if (!in_array($action, ['generate_xml', 'generate_csv'])) {
    die("Invalid action.");
}

$resultsFile = TMP_DIR . '/results.json';
if (!file_exists($resultsFile)) {
    die("No crawl results found. Please crawl a website first.");
}

$results = json_decode(file_get_contents($resultsFile), true);
if (empty($results)) {
    die("No URLs found in the current crawl session.");
}

function getPriorityAndFreq($depth)
{
    if ($depth === 0) {
        return ['priority' => '1.0', 'changefreq' => 'daily'];
    } elseif ($depth === 1) {
        return ['priority' => '0.8', 'changefreq' => 'weekly'];
    } else {
        return ['priority' => '0.6', 'changefreq' => 'monthly'];
    }
}

if ($action === 'generate_xml') {
    $chunks = array_chunk($results, 50000);
    $totalChunks = count($chunks);

    if ($totalChunks === 1) {
        // Stream single sitemap
        header('Content-Type: text/xml; charset=utf-8');
        header('Content-Disposition: attachment; filename="sitemap.xml"');

        echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
        echo '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";

        $date = date('Y-m-d');
        foreach ($chunks[0] as $item) {
            $pf = getPriorityAndFreq($item['depth']);
            echo "  <url>\n";
            echo "    <loc>" . htmlspecialchars($item['url']) . "</loc>\n";
            echo "    <lastmod>{$date}</lastmod>\n";
            echo "    <changefreq>{$pf['changefreq']}</changefreq>\n";
            echo "    <priority>{$pf['priority']}</priority>\n";
            echo "  </url>\n";
        }
        echo '</urlset>';
        exit;
    } else {
        // Generate Zip File with Index and sub-sitemaps
        $zipFile = TMP_DIR . '/sitemaps.zip';
        $zip = new ZipArchive();
        if ($zip->open($zipFile, ZipArchive::CREATE | ZipArchive::OVERWRITE) === TRUE) {
            // Create Index
            $indexXml = '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
            $indexXml .= '<sitemapindex xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";

            $config = json_decode(file_get_contents(TMP_DIR . '/config.json'), true);
            $baseUrl = $config['startUrl'] ?? 'http://example.com';
            $parsed = parse_url($baseUrl);
            $basePath = rtrim($parsed['scheme'] . '://' . $parsed['host'] . (isset($parsed['path']) ? dirname($parsed['path']) : ''), '/\\') . '/';
            $date = date('Y-m-d');

            for ($i = 0; $i < $totalChunks; $i++) {
                $fileNum = $i + 1;
                $fileName = "sitemap_$fileNum.xml";

                $indexXml .= "  <sitemap>\n";
                $indexXml .= "    <loc>" . htmlspecialchars($basePath . $fileName) . "</loc>\n";
                $indexXml .= "    <lastmod>{$date}</lastmod>\n";
                $indexXml .= "  </sitemap>\n";

                // Create sub sitemap
                $subXml = '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
                $subXml .= '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";

                foreach ($chunks[$i] as $item) {
                    $pf = getPriorityAndFreq($item['depth']);
                    $subXml .= "  <url>\n";
                    $subXml .= "    <loc>" . htmlspecialchars($item['url']) . "</loc>\n";
                    $subXml .= "    <lastmod>{$date}</lastmod>\n";
                    $subXml .= "    <changefreq>{$pf['changefreq']}</changefreq>\n";
                    $subXml .= "    <priority>{$pf['priority']}</priority>\n";
                    $subXml .= "  </url>\n";
                }
                $subXml .= '</urlset>';

                $zip->addFromString($fileName, $subXml);
            }
            $indexXml .= '</sitemapindex>';
            $zip->addFromString('sitemap.xml', $indexXml);
            $zip->close();

            header('Content-Type: application/zip');
            header('Content-Disposition: attachment; filename="sitemaps.zip"');
            header('Content-Length: ' . filesize($zipFile));
            readfile($zipFile);
            exit;
        } else {
            die("Failed to create ZIP file for large sitemap.");
        }
    }
} elseif ($action === 'generate_csv') {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="urls.csv"');

    $output = fopen('php://output', 'w');
    fputcsv($output, ['URL', 'Depth', 'Priority', 'Change Frequency', 'Last Modified']);

    $date = date('Y-m-d');
    foreach ($results as $item) {
        $pf = getPriorityAndFreq($item['depth']);
        fputcsv($output, [
            $item['url'],
            $item['depth'],
            $pf['priority'],
            $pf['changefreq'],
            $date
        ]);
    }
    fclose($output);
    exit;
}
