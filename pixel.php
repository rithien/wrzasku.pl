<?php
declare(strict_types=1);

/**
 * PixelStat - Lightweight Visitor Tracking Pixel
 * 
 * @version 1.0.0
 * @requires PHP 8.2+
 * @link https://github.com/mxmsmnv/pixelstat
 */

/* ============================================
   CONFIGURATION
   ============================================ */
$CFG = [
    /* --- Tracking Pixel --- */
    'pixel' => [
        'etag_prefix' => 'px-',
        'cache_headers' => [
            'Content-Type'  => 'image/gif',
            'Cache-Control' => 'no-store, no-cache, must-revalidate, max-age=0',
            'Pragma'        => 'no-cache',
            'Expires'       => '0',
        ],
    ],

    /* --- IP Detection Headers (in priority order) --- */
    'ip_headers' => [
        'HTTP_CF_CONNECTING_IP',  // CloudFlare
        'HTTP_X_FORWARDED_FOR',   // Standard proxy
        'HTTP_X_REAL_IP',         // Nginx
        'REMOTE_ADDR',            // Direct connection
    ],

    /* --- Caching Configuration --- */
    'cache' => [
        'enabled'    => true,
        'ttl_sec'    => 1800,              // 30 minutes duplicate prevention
        'ip_api_ttl' => 86400,             // 24 hours for IP geolocation cache
        'dir'        => sys_get_temp_dir(),
        'key_mode'   => 'ip_ua',           // 'ip' or 'ip_ua'
    ],

    /* --- Bot & Hosting Filter --- */
    'bot_filter' => [
        'ua_pattern'  => "/bot|crawl|spider|scraper|curl|wget|python|java|go-http/i",
        'isp_pattern' => "/microsoft|google|facebook|yandex|yahoo|powerhouse|sapinet|gmbh|cheapy|netcup|tencent|amazon|alibaba|limenet|aceville|critical|cogent|linode|geekyworks|web2object|hostpapa|digitalocean|ucloud|majestic|globalconnect|china|palo alto|cloudflare|ovh sas|hetzner|private|peg|server|nubes|ipxo|carinet|surf|choopa|kong|performive|digicel|sakura|quickpacket|lantek|centurylink|egi|selectel|chang|future|hosting|myloc|censys|akamai|sabotage|solution|octopus|quxlab|skeff|stift|ungmega|hengy|bsnl|kaspersky|godaddy|hostm247|vultr|ramnode|quadranet/i",
    ],

    /* --- IP Geolocation API (ip-api.com) --- */
    'ip_api' => [
        'url_tpl' => 'http://ip-api.com/json/%s?fields=%s',
        'fields'  => 'status,message,country,countryCode,region,regionName,city,zip,isp,org,hosting',
        'timeout' => 2,
    ],

    /* --- File Logging Configuration --- */
    'log' => [
        'file' => __DIR__ . '/visits.txt',
    ],

    /* --- Notifications (Discord) --- */
    'discord' => [
        'enabled'    => false,
        'token'      => 'TOKEN',
        'channel_id' => 'ID',
    ],
];

/* ============================================
   SEND 1x1 PIXEL AND DETACH
   ============================================ */
function sendPixelAndDetach(array $CFG): void {
    $gif = base64_decode('R0lGODlhAQABAIAAAP///wAAACH5BAEAAAAALAAAAAABAAEAAAICRAEAOw==', true);
    
    header('Content-Type: ' . $CFG['pixel']['cache_headers']['Content-Type']);
    header('Cache-Control: ' . $CFG['pixel']['cache_headers']['Cache-Control']);
    header('Pragma: ' . $CFG['pixel']['cache_headers']['Pragma']);
    header('Expires: ' . $CFG['pixel']['cache_headers']['Expires']);
    header('ETag: "' . $CFG['pixel']['etag_prefix'] . microtime(true) . '-' . mt_rand() . '"');
    header('Content-Length: ' . strlen($gif));
    
    echo $gif;

    // Detach from client connection to continue processing in background
    if (function_exists('fastcgi_finish_request')) {
        fastcgi_finish_request();
    } else {
        @ob_flush();
        @flush();
    }
}

sendPixelAndDetach($CFG);

/* ============================================
   UTILITY FUNCTIONS
   ============================================ */

/**
 * Extract client IP from various headers
 */
function clientIp(array $CFG): string {
    foreach ($CFG['ip_headers'] as $header) {
        if (!empty($_SERVER[$header])) {
            $value = $_SERVER[$header];
            
            // For X-Forwarded-For, take the first IP
            if ($header === 'HTTP_X_FORWARDED_FOR') {
                $value = trim(explode(',', $value)[0]);
            }
            
            return $value;
        }
    }
    
    return '0.0.0.0';
}

/**
 * Detect if visitor is a bot or from hosting provider
 */
function isBot(string $userAgent, ?string $isp, array $CFG): bool {
    $isUserAgentBot = (bool)preg_match($CFG['bot_filter']['ua_pattern'], $userAgent);
    $isIspBot = $isp && (bool)preg_match($CFG['bot_filter']['isp_pattern'], $isp);
    
    return $isUserAgentBot || $isIspBot;
}


/* ============================================
   DUPLICATE VISIT CACHE
   ============================================ */

/**
 * Generate cache key for visitor
 */
function cacheKey(string $ip, string $ua, array $CFG): string {
    $uaShort = substr($ua, 0, 160);
    $base = ($CFG['cache']['key_mode'] === 'ip') ? $ip : ($ip . '|' . $uaShort);
    
    return 'pixelstat_' . sha1($base);
}

/**
 * Check if visitor was seen recently
 */
function cacheSeenRecently(string $key, array $CFG): bool {
    $file = $CFG['cache']['dir'] . '/' . $key;
    
    if (is_file($file)) {
        $age = time() - @filemtime($file);
        
        if ($age < $CFG['cache']['ttl_sec']) {
            return true;
        }
        
        @unlink($file);
    }
    
    return false;
}

/**
 * Mark visitor as seen
 */
function cacheMarkSeen(string $key, array $CFG): void {
    $file = $CFG['cache']['dir'] . '/' . $key;
    @touch($file);
    @chmod($file, 0666);
}

/* ============================================
   IP GEOLOCATION CACHE
   ============================================ */

/**
 * Get IP geolocation data with caching
 */
function getLocationInfo(string $ip, array $CFG): array {
    $cacheFile = $CFG['cache']['dir'] . '/pixelstat_ip_cache.json';
    $cacheDuration = $CFG['cache']['ip_api_ttl'];
    
    // Load existing cache
    $cache = file_exists($cacheFile) 
        ? json_decode(file_get_contents($cacheFile), true) ?? []
        : [];
    
    // Clean expired entries
    $currentTime = time();
    $cache = array_filter($cache, function($entry) use ($currentTime, $cacheDuration) {
        return ($currentTime - ($entry['timestamp'] ?? 0)) < $cacheDuration;
    });
    
    // Return cached data if available
    if (isset($cache[$ip]['data'])) {
        return $cache[$ip]['data'];
    }

    // Fetch fresh data from ip-api
    $context = stream_context_create([
        'http' => [
            'timeout' => $CFG['ip_api']['timeout'],
            'ignore_errors' => true,
        ]
    ]);
    
    $url = sprintf($CFG['ip_api']['url_tpl'], $ip, $CFG['ip_api']['fields']);
    $response = @file_get_contents($url, false, $context);
    
    $data = [];
    if ($response) {
        $json = json_decode($response, true);
        if (is_array($json) && ($json['status'] ?? '') === 'success') {
            $data = $json;
        }
    }
    
    // Update cache
    $cache[$ip] = [
        'timestamp' => $currentTime,
        'data' => $data
    ];
    
    @file_put_contents($cacheFile, json_encode($cache, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));
    
    return $data;
}

/* ============================================
   MAIN TRACKING LOGIC
   ============================================ */

// Collect visitor data
$browser = $_SERVER['HTTP_USER_AGENT'] ?? '';
$ip = clientIp($CFG);

// Skip invalid IPs
if (empty($ip) || $ip === '0.0.0.0' || !filter_var($ip, FILTER_VALIDATE_IP)) {
    exit;
}

// Get geolocation data
$locationInfo = getLocationInfo($ip, $CFG);

// Parse location fields
$countryCode = $locationInfo['countryCode'] ?? null;
$countryName = $locationInfo['country'] ?? null;
$regionCode  = $locationInfo['region'] ?? null;
$regionName  = $locationInfo['regionName'] ?? null;
$city        = $locationInfo['city'] ?? null;
$zip         = $locationInfo['zip'] ?? null;
$isp         = $locationInfo['isp'] ?? null;
$org         = $locationInfo['org'] ?? null;
$hosting     = (bool)($locationInfo['hosting'] ?? false);

// Extract US state abbreviation
$stateAbbr = null;
if ($countryCode === 'US' && $regionCode) {
    $stateAbbr = strtoupper(substr($regionCode, 0, 2));
}

// Check duplicate visit cache
$skipWriteAndPush = false;

if ($CFG['cache']['enabled']) {
    $cacheKey = cacheKey($ip, $browser, $CFG);
    
    if (cacheSeenRecently($cacheKey, $CFG)) {
        $skipWriteAndPush = true;
    } else {
        cacheMarkSeen($cacheKey, $CFG);
    }
}

/* ============================================
   FILE LOGGING
   ============================================ */

if (!$skipWriteAndPush && !isBot($browser, $isp, $CFG) && !$hosting) {
    $date = date('Y-m-d H:i:s');
    $country = $countryName ?: $countryCode;
    $region = $stateAbbr ?: ($regionName ?: $regionCode);
    
    $logEntry = sprintf(
        "[%s] IP: %s | Country: %s | Region: %s | City: %s | ISP: %s | Org: %s | Browser: %s" . PHP_EOL,
        $date,
        $ip,
        ($country ?: 'Unknown'),
        ($region ?: 'Unknown'),
        ($city ?: 'Unknown'),
        ($isp ?: 'Unknown'),
        ($org ?: 'Unknown'),
        $browser
    );
    
    @file_put_contents($CFG['log']['file'], $logEntry, FILE_APPEND | LOCK_EX);
}

/* ============================================
   DISCORD NOTIFICATION
   ============================================ */

if ($CFG['discord']['enabled'] && !$skipWriteAndPush && !isBot($browser, $isp, $CFG) && !$hosting) {
    // Ograniczenie wiadomości zgodnie z życzeniem użytkownika
    $message = sprintf(
        "Date: %s\nIP: %s\nCountry: %s\nCity: %s",
        date('Y-m-d H:i:s'),
        $ip,
        ($countryName ?: $countryCode ?: 'Unknown'),
        ($city ?: 'Unknown')
    );

    // Send discord notification
    require_once __DIR__ . '/discord.php';
    $discord = new Discord($CFG['discord']['token'], $CFG['discord']['channel_id']);
    $discord->sendMessage($message);
}