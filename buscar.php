<?php
// buscar.php — Proxy hacia el contenedor de IA/Scraping (http://ia_backend:5000/buscar)
error_reporting(E_ALL);
ini_set('display_errors', '0');
set_time_limit(120);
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

$termino = isset($_POST['termino']) ? trim($_POST['termino']) : '';
if ($termino === '') {
    jsonError('El término de búsqueda no puede estar vacío.');
}
if (mb_strlen($termino) > 100) {
    jsonError('El término es demasiado largo (máx. 100 caracteres).');
}

$payload = json_encode(['termino' => $termino], JSON_UNESCAPED_UNICODE);

$ch = curl_init(IA_BACKEND_URL . '/buscar');
curl_setopt_array($ch, [
    CURLOPT_POST           => true,
    CURLOPT_POSTFIELDS     => $payload,
    CURLOPT_HTTPHEADER     => ['Content-Type: application/json'],
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_CONNECTTIMEOUT => 10,
    CURLOPT_TIMEOUT        => 110,
]);

$response = curl_exec($ch);
$curlErr  = curl_error($ch);
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

if ($response === false) {
    jsonError('No se pudo conectar con el servicio de búsqueda (ia_backend:5000).', $curlErr);
}

$resultado = json_decode($response, true);
if ($resultado === null) {
    jsonError('Respuesta no válida desde ia_backend (HTTP ' . $httpCode . ').', $response);
}

echo json_encode($resultado, JSON_UNESCAPED_UNICODE);
