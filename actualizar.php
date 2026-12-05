<?php
declare(strict_types=1);

const NPOINT_URL = 'https://api.npoint.io/684b23c7a005886a7792';
const ARCHIVO_M3U_BASE = 'lista.m3u';
const ARCHIVO_M3U_FINAL = 'playlist.m3u';

// 1. Obtener el token fresco desde npoint.io
$jsonContent = file_get_contents(NPOINT_URL);
if ($jsonContent === false) {
    echo "Error al conectar con npoint.io\n";
    exit(1);
}

$data = json_decode($jsonContent, true);
$nuevoToken = $data['tokenFlow'] ?? null;

if (!$nuevoToken) {
    echo "No se encontró 'tokenFlow' en el JSON de npoint\n";
    exit(1);
}

// 2. Leer la lista M3U base
if (!file_exists(ARCHIVO_M3U_BASE)) {
    echo "No se encontró el archivo base lista.m3u\n";
    exit(1);
}

$m3uContent = file_get_contents(ARCHIVO_M3U_BASE);

// 3. Reemplazar el dominio+token viejo antes de /live por el nuevo de npoint
$m3uActualizado = preg_replace(
    '~https://edge-[^/\s]+?\.cvattv\.com\.ar/tok_ey[^/\s]+~',
    $nuevoToken,
    $m3uContent
);

// 4. Guardar la lista final
file_put_contents(ARCHIVO_M3U_FINAL, $m3uActualizado);
echo "Lista M3U actualizada con éxito: " . $nuevoToken . "\n";
