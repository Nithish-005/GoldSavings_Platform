<?php
// scrape_rates.php
function scrapeMetalRates() {
    $url = 'https://mjbma.com/';
    
    // Initialize cURL
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
    curl_setopt($ch, CURLOPT_USERAGENT, 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/91.0.4472.124 Safari/537.36');
    curl_setopt($ch, CURLOPT_TIMEOUT, 30);
    curl_setopt($ch, CURLOPT_REFERER, 'https://www.google.com');
    
    $html = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $effectiveUrl = curl_getinfo($ch, CURLINFO_EFFECTIVE_URL);
    curl_close($ch);
    
    // Debug information
    $debug_info = [
        'http_code' => $httpCode,
        'effective_url' => $effectiveUrl,
        'html_length' => strlen($html),
        'timestamp' => date('Y-m-d H:i:s')
    ];
    
    if ($httpCode !== 200 || !$html) {
        return [
            'error' => 'Failed to fetch data from source website',
            'debug' => $debug_info
        ];
    }
    
    // Save HTML for analysis (temporary debugging)
    file_put_contents('debug_html.html', $html);
    
    // Try multiple parsing methods
    $rates = parseRatesAdvanced($html);
    
    $rates['debug'] = $debug_info;
    $rates['last_updated'] = date('Y-m-d H:i:s');
    $rates['source'] = 'MJBMA';
    
    return $rates;
}

function parseRatesAdvanced($html) {
    $rates = [];
    
    // Method 1: Direct regex patterns from your screenshot
    $patterns = [
        // Based on your screenshot: "Gold22Ct10860" and "Silver153.00"
        '/Gold22Ct\s*(\d{4,5})/i',
        '/Silver\s*(\d+\.?\d*)/i',
        '/Gold\s*22Ct\s*(\d{4,5})/i',
        '/22Ct\s*Gold\s*(\d{4,5})/i',
        
        // More general patterns
        '/Gold.*?(\d{4,5})/i',
        '/Silver.*?(\d+\.?\d*)/i',
        
        // Table-like structures
        '/<td[^>]*>.*?Gold.*?<\/td>\s*<td[^>]*>(\d+)<\/td>/is',
        '/<td[^>]*>.*?Silver.*?<\/td>\s*<td[^>]*>(\d+\.?\d*)<\/td>/is',
        
        // Div structures
        '/<div[^>]*>.*?Gold.*?(\d{4,5}).*?<\/div>/is',
        '/<div[^>]*>.*?Silver.*?(\d+\.?\d*).*?<\/div>/is'
    ];
    
    foreach ($patterns as $pattern) {
        if (preg_match($pattern, $html, $matches)) {
            if (stripos($pattern, 'gold') !== false && empty($rates['gold'])) {
                $rates['gold'] = $matches[1];
            } elseif (stripos($pattern, 'silver') !== false && empty($rates['silver'])) {
                $rates['silver'] = $matches[1];
            }
        }
    }
    
    // Method 2: DOM parsing if available
    if (class_exists('DOMDocument') && (empty($rates['gold']) || empty($rates['silver']))) {
        $dom_rates = parseWithDOM($html);
        if (!empty($dom_rates['gold']) && empty($rates['gold'])) {
            $rates['gold'] = $dom_rates['gold'];
        }
        if (!empty($dom_rates['silver']) && empty($rates['silver'])) {
            $rates['silver'] = $dom_rates['silver'];
        }
    }
    
    // Method 3: Look for specific number patterns in context
    if (empty($rates['gold'])) {
        // Gold rates are typically 4-5 digit numbers
        if (preg_match_all('/(\d{4,5})/', $html, $all_matches)) {
            // Filter plausible gold rates (typically > 1000)
            foreach ($all_matches[1] as $number) {
                if ($number > 1000 && $number < 99999) {
                    // Check if this number appears near gold-related text
                    $context = substr($html, max(0, strpos($html, $number) - 50), 100);
                    if (stripos($context, 'gold') !== false || stripos($context, '22') !== false) {
                        $rates['gold'] = $number;
                        break;
                    }
                }
            }
        }
    }
    
    if (empty($rates['silver'])) {
        // Silver rates are typically 100-200 with decimals
        if (preg_match_all('/(\d{2,3}\.\d{2})/', $html, $all_matches)) {
            foreach ($all_matches[1] as $number) {
                $float_val = floatval($number);
                if ($float_val > 50 && $float_val < 500) {
                    $context = substr($html, max(0, strpos($html, $number) - 50), 100);
                    if (stripos($context, 'silver') !== false) {
                        $rates['silver'] = $number;
                        break;
                    }
                }
            }
        }
    }
    
    return $rates;
}

function parseWithDOM($html) {
    $rates = [];
    
    try {
        $dom = new DOMDocument();
        libxml_use_internal_errors(true);
        $dom->loadHTML($html);
        libxml_clear_errors();
        
        $xpath = new DOMXPath($dom);
        
        // Look for gold rate in various elements
        $gold_queries = [
            "//*[contains(translate(text(), 'GOLD', 'gold'), 'gold')]",
            "//*[contains(translate(text(), '22CT', '22ct'), '22ct')]",
            "//*[contains(text(), 'Gold22Ct')]",
            "//td[contains(., 'Gold')]",
            "//div[contains(., 'Gold')]",
            "//span[contains(., 'Gold')]"
        ];
        
        foreach ($gold_queries as $query) {
            $nodes = $xpath->query($query);
            foreach ($nodes as $node) {
                $text = $node->textContent;
                if (preg_match('/(\d{4,5})/', $text, $matches)) {
                    $rates['gold'] = $matches[1];
                    break 2;
                }
            }
        }
        
        // Look for silver rate
        $silver_queries = [
            "//*[contains(translate(text(), 'SILVER', 'silver'), 'silver')]",
            "//td[contains(., 'Silver')]",
            "//div[contains(., 'Silver')]",
            "//span[contains(., 'Silver')]"
        ];
        
        foreach ($silver_queries as $query) {
            $nodes = $xpath->query($query);
            foreach ($nodes as $node) {
                $text = $node->textContent;
                if (preg_match('/(\d+\.?\d*)/', $text, $matches)) {
                    $rates['silver'] = $matches[1];
                    break 2;
                }
            }
        }
        
    } catch (Exception $e) {
        // DOM parsing failed, continue with other methods
    }
    
    return $rates;
}

// Cache function with fallback
function getCachedRates() {
    $cacheFile = 'metal_rates_cache.json';
    $cacheTime = 3600; // 1 hour
    
    if (file_exists($cacheFile) && (time() - filemtime($cacheFile)) < $cacheTime) {
        $cached = json_decode(file_get_contents($cacheFile), true);
        // Only use cache if it has actual rates
        if (!empty($cached['gold']) && !empty($cached['silver'])) {
            return $cached;
        }
    }
    
    $rates = scrapeMetalRates();
    
    // Comprehensive fallback rates
    if (empty($rates['gold']) || empty($rates['silver'])) {
        $rates = [
            'gold' => '10860',
            'silver' => '153.00',
            'last_updated' => date('Y-m-d H:i:s'),
            'source' => 'Fallback (Default Rates)',
            'is_fallback' => true,
            'note' => 'Using fallback rates - website structure may have changed'
        ];
    }
    
    file_put_contents($cacheFile, json_encode($rates));
    return $rates;
}

// Handle AJAX request
if (isset($_GET['action']) && $_GET['action'] === 'get_rates') {
    header('Content-Type: application/json');
    $rates = getCachedRates();
    echo json_encode($rates);
    exit;
}

// Debug endpoint
if (isset($_GET['debug'])) {
    $rates = scrapeMetalRates();
    echo "<pre>";
    echo "DEBUG INFORMATION:\n";
    echo "==================\n";
    print_r($rates);
    echo "</pre>";
    
    if (file_exists('debug_html.html')) {
        echo "<h3>Saved HTML (first 1000 chars):</h3>";
        echo "<pre>" . htmlspecialchars(substr(file_get_contents('debug_html.html'), 0, 1000)) . "</pre>";
    }
}
?>