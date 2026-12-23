<?php
$url = 'https://api.npoint.io/684b23c7a005886a7792';
$template = 'fc.m3u';
$output = 'playlist.m3u';

$ch = curl_init($url);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_TIMEOUT, 15);
curl_setopt($ch, CURLOPT_USERAGENT, 'GitHub-Action-Updater');
$raw = curl_exec($ch);
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

if ($httpCode !== 200 || !$raw) {
    fwrite(STDERR, "Error al leer npoint (HTTP $httpCode)\n");
    exit(0);
}

$data = json_decode($raw, true);
if (json_last_error() !== JSON_ERROR_NONE || !is_array($data)) {
    fwrite(STDERR, "JSON inválido o incompleto\n");
    exit(0);
}

$nuevoToken = trim((string) ($data['tokenFlow'] ?? ''));
if ($nuevoToken === '' || strpos($nuevoToken, 'http') !== 0) {
    fwrite(STDERR, "tokenFlow vacío o inválido\n");
    exit(0);
}

$contenido = file_get_contents($template);
if ($contenido === false) {
    fwrite(STDERR, "No se pudo leer $template\n");
    exit(1);
}

$nuevoContenido = preg_replace(
    '#https://[^/\s"\']+\.cvattv\.com\.ar/tok_[^/\s"\'\]]+#',
    $nuevoToken,
    $contenido
);

if ($nuevoContenido === null || $nuevoContenido === $contenido) {
    echo "Sin cambios para aplicar en $template.\n";
    exit(0);
}

$actual = file_exists($output) ? file_get_contents($output) : '';
if ($actual !== $nuevoContenido) {
    file_put_contents($output, $nuevoContenido);
    echo "playlist.m3u actualizado con tokenFlow.\n";
} else {
    echo "playlist.m3u ya tenía el mismo tokenFlow.\n";
}
