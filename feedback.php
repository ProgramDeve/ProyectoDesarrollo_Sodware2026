<?php
// feedback.php — Proxy hacia el contenedor de IA (http://ia_backend:5000/feedback)
error_reporting(E_ALL);
ini_set('display_errors', '0');
header('Content-Type: application/json; charset=utf-8');

const IA_BACKEND_URL = 'http://ia_backend:5000';

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !isset($_FILES['imagen_feedback']) || $_FILES['imagen_feedback']['error'] !== UPLOAD_ERR_OK) {
    echo json_encode(['error' => 'Petición inválida o imagen no recibida'], JSON_UNESCAPED_UNICODE);
    exit;
}

$clase = isset($_POST['clase']) ? trim($_POST['clase']) : 'desconocido';
$mime  = mime_content_type($_FILES['imagen_feedback']['tmp_name']) ?: 'image/jpeg';

$cfile = new CURLFile(
    $_FILES['imagen_feedback']['tmp_name'],
    $mime,
    $_FILES['imagen_feedback']['name'] ?: 'feedback.jpg'
);

$ch = curl_init(IA_BACKEND_URL . '/feedback');
curl_setopt_array($ch, [
    CURLOPT_POST           => true,
    CURLOPT_POSTFIELDS     => [
        'imagen_feedback' => $cfile,
        'clase'           => $clase,
    ],
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_CONNECTTIMEOUT => 10,
    CURLOPT_TIMEOUT        => 30,
]);

$response = curl_exec($ch);
$curlErr  = curl_error($ch);
curl_close($ch);

if ($response === false) {
    echo json_encode(['error' => 'No se pudo conectar con ia_backend:5000', 'detalle' => $curlErr], JSON_UNESCAPED_UNICODE);
    exit;
}

$resultado = json_decode($response, true);
if ($resultado === null) {
    echo json_encode(['error' => 'Respuesta inválida de ia_backend'], JSON_UNESCAPED_UNICODE);
    exit;
}

echo json_encode($resultado, JSON_UNESCAPED_UNICODE);
