<?php
header('Content-Type: application/json');

// --- 1. Zabezpieczenie przez autoryzację domeny (CORS / Referer) ---
$allowed_domains = ['wrzasku.pl', 'www.wrzasku.pl', 'localhost', '127.0.0.1'];

$origin = isset($_SERVER['HTTP_ORIGIN']) ? parse_url($_SERVER['HTTP_ORIGIN'], PHP_URL_HOST) : '';
$referer = isset($_SERVER['HTTP_REFERER']) ? parse_url($_SERVER['HTTP_REFERER'], PHP_URL_HOST) : '';
$request_domain = $origin ?: $referer;

if (!$request_domain || !in_array(strtolower($request_domain), $allowed_domains)) {
    http_response_code(403);
    echo json_encode(['error' => '403 Forbidden', 'message' => 'Unauthorized access.']);
    exit;
}

// Zezwól na CORS dla autoryzowanej domeny (opcjonalne, ale dobra praktyka)
header('Access-Control-Allow-Origin: ' . (isset($_SERVER['HTTP_ORIGIN']) ? $_SERVER['HTTP_ORIGIN'] : '*'));

// --- 2. Filtrowanie i walidacja zmiennych $_GET ---
$limit_input = filter_input(INPUT_GET, 'limit', FILTER_VALIDATE_INT);
$offset_input = filter_input(INPUT_GET, 'offset', FILTER_VALIDATE_INT);

$limit = ($limit_input === false || $limit_input === null) ? 10 : $limit_input;
$offset = ($offset_input === false || $offset_input === null) ? 0 : $offset_input;

// Ogranicz do zaufanych wartości numerycznych, zabezpieczając API przed dziwnymi offsetami
$limit = max(1, min(200, $limit));
$offset = max(0, min(10000, $offset));

$url = "https://www.pathofexile.com/api/ladders/Grupowe%20Wrzaski%20III%20(PL78627)?limit={$limit}&offset={$offset}";
//$url = "https://www.pathofexile.com/api/ladders/Nostash%20NoParty%20Trade%20(PL406)?limit={$limit}&offset={$offset}";

// Initialize cURL session
$ch = curl_init();
curl_setopt($ch, CURLOPT_URL, $url);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
// Set a User-Agent to avoid being blocked
curl_setopt($ch, CURLOPT_USERAGENT, 'WrzaskuLeague-Client/1.0');
// Disable SSL verification if needed on local environments, but generally better to leave enabled
// curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false); 

$response = curl_exec($ch);
$httpcode = curl_getinfo($ch, CURLINFO_HTTP_CODE);

if(curl_errno($ch)){
    http_response_code(500);
    echo json_encode(['error' => 'Failed to connect to PoE API', 'details' => curl_error($ch)]);
} else {
    http_response_code($httpcode);
    echo $response;
}
curl_close($ch);
?>
