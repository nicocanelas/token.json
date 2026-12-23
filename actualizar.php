<?php
$url = 'https://api.npoint.io/e3487c9f19048fbf0b5c';
$template = 'fc.m3u';
$output = 'playlist.m3u';

// 1. Descargar el JSON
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

$items = json_decode($raw, true);
if (json_last_error() !== JSON_ERROR_NONE || !is_array($items) || empty($items)) {
    fwrite(STDERR, "JSON incompleto o inválido (" . json_last_error_msg() . ")\n");
    exit(0);
}

// 2. Tomar el último elemento del array y limpiar restos
$ultimo = end($items);
if (!is_string($ultimo)) {
    fwrite(STDERR, "El último elemento no es un string\n");
    exit(0);
}

$nuevoToken = trim($ultimo, " \t\n\r\0\x0B[]\"'");

// 3. Validación básica de URL y estructura JWT
if (strpos($nuevoToken, 'http') !== 0 || strpos($nuevoToken, '/tok_') === false) {
    fwrite(STDERR, "Token inválido o sin /tok_\n");
    exit(0);
}

$tokPart = substr($nuevoToken, strpos($nuevoToken, '/tok_') + 5);
$tokPart = preg_split('#[/?\s]#', $tokPart)[0];
$jwtParts = explode('.', $tokPart);
if (count($jwtParts) !== 3 || strlen($jwtParts[2]) < 20) {
    fwrite(STDERR, "Token truncado o firma incompleta\n");
    exit(0);
}

echo "Último token tomado: " . substr($nuevoToken, 0, 70) . "...\n";

// 4. Reemplazar en fc.m3u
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
    echo "No hubo coincidencias para reemplazar en $template.\n";
    exit(0);
}

// 5. Guardar solo si cambió
$actual = file_exists($output) ? file_get_contents($output) : '';
if ($actual !== $nuevoContenido) {
    file_put_contents($output, $nuevoContenido);
    echo "playlist.m3u actualizado correctamente.\n";
} else {
    echo "playlist.m3u ya tenía este último token.\n";
}
