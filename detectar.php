<?php
// detectar.php — Proxy hacia el contenedor de IA (http://ia_backend:5000/detectar)
error_reporting(E_ALL);
ini_set('display_errors', '0');
header('Content-Type: application/json; charset=utf-8');

const IA_BACKEND_URL = 'http://ia_backend:5000';

function jsonError($msg, $detalle = null, $http = 200) {
    http_response_code($http);
    echo json_encode(['error' => $msg, 'detalle' => $detalle], JSON_UNESCAPED_UNICODE);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonError('Método no permitido. Usa POST.', null, 405);
}

if (!isset($_FILES['imagen']) || $_FILES['imagen']['error'] !== UPLOAD_ERR_OK) {
    $codigos = [
        UPLOAD_ERR_INI_SIZE   => 'El archivo excede upload_max_filesize en php.ini.',
        UPLOAD_ERR_FORM_SIZE  => 'El archivo excede MAX_FILE_SIZE del formulario.',
        UPLOAD_ERR_PARTIAL    => 'La subida se interrumpió.',
        UPLOAD_ERR_NO_FILE    => 'No se subió ningún archivo.',
        UPLOAD_ERR_NO_TMP_DIR => 'No existe la carpeta temporal de PHP.',
        UPLOAD_ERR_CANT_WRITE => 'No se pudo escribir el archivo en disco.',
        UPLOAD_ERR_EXTENSION  => 'Una extensión de PHP bloqueó la subida.',
    ];
    $err = $_FILES['imagen']['error'] ?? UPLOAD_ERR_NO_FILE;
    jsonError('No se recibió una imagen válida.', $codigos[$err] ?? ('Código: ' . $err));
}

$mime = mime_content_type($_FILES['imagen']['tmp_name']);
$permitidos = ['image/jpeg', 'image/png', 'image/webp', 'application/octet-stream'];
if (!in_array($mime, $permitidos, true)) {
    jsonError('Formato de imagen no soportado.', 'Detectado: ' . $mime . '. Usa JPG, PNG, JFIF o WEBP.');
}

$cfile = new CURLFile(
    $_FILES['imagen']['tmp_name'],
    $mime,
    $_FILES['imagen']['name'] ?: 'captura.jpg'
);

$ch = curl_init(IA_BACKEND_URL . '/detectar');
curl_setopt_array($ch, [
    CURLOPT_POST           => true,
    CURLOPT_POSTFIELDS     => ['imagen' => $cfile],
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_CONNECTTIMEOUT => 10,
    CURLOPT_TIMEOUT        => 60,
]);

$response = curl_exec($ch);
$curlErr  = curl_error($ch);
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

if ($response === false) {
    jsonError('No se pudo conectar con el servicio de IA (ia_backend:5000).', $curlErr);
}

$resultado = json_decode($response, true);
if ($resultado === null) {
    jsonError('Respuesta no válida desde ia_backend (HTTP ' . $httpCode . ').', $response);
}

echo json_encode($resultado, JSON_UNESCAPED_UNICODE);
