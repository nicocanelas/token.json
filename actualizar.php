<?php
declare(strict_types=1);

const PASTEBIN_URL = 'https://pastebin.com/jyGzF2Eb';
const ARCHIVO_JSON = 'token.json';

$url = str_replace('pastebin.com/', 'pastebin.com/raw/', PASTEBIN_URL);
$m3uContent = file_get_contents($url);

if ($m3uContent === false) {
    echo "Error al leer Pastebin\n";
    exit(1);
}

$regex = '~https://edge-[^/\s]+?\.cvattv\.com\.ar/tok_ey\S+~';
if (preg_match($regex, $m3uContent, $matches)) {
    $token = $matches[0];
    if (($posLive = strpos($token, '/live')) !== false) {
        $token = substr($token, 0, $posLive);
    }
    $payload = ['tokenFlow' => $token];
    file_put_contents(ARCHIVO_JSON, json_encode($payload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));
    echo "Token actualizado: " . $token . "\n";
} else {
    echo "No se encontró el token\n";
    exit(1);
}
