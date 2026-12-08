<?php
declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode([
        'ok' => false,
        'error' => 'Método no permitido. Usa POST.',
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

$rawBody = file_get_contents('php://input');
if ($rawBody === false || trim($rawBody) === '') {
    http_response_code(400);
    echo json_encode([
        'ok' => false,
        'error' => 'El cuerpo de la petición JSON está vacío.',
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

try {
    $payload = json_decode($rawBody, true, 512, JSON_THROW_ON_ERROR);
} catch (JsonException $e) {
    http_response_code(400);
    echo json_encode([
        'ok' => false,
        'error' => 'JSON inválido: ' . $e->getMessage(),
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

if (!is_array($payload) || array_is_list($payload)) {
    http_response_code(400);
    echo json_encode([
        'ok' => false,
        'error' => 'El cuerpo debe ser un objeto JSON con resumen, total_vacios y detalle.',
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

if (!isset($payload['resumen']) || !is_string($payload['resumen'])) {
    http_response_code(400);
    echo json_encode([
        'ok' => false,
        'error' => 'El campo resumen es obligatorio y debe ser texto.',
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

$resumenBruto = trim($payload['resumen']);
if ($resumenBruto === '' || mb_strlen($resumenBruto, 'UTF-8') > 1000) {
    http_response_code(400);
    echo json_encode([
        'ok' => false,
        'error' => 'El campo resumen no puede estar vacío ni exceder los 1000 caracteres.',
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

// Neutralizar cualquier bloque <script>/<style> y etiquetas HTML para guardar texto plano puro
$sinBloquesPeligrosos = preg_replace('/<(script|style)\b[^>]*>.*?<\/\1>/is', '', $resumenBruto) ?? $resumenBruto;
$resumenPlano = trim(strip_tags(html_entity_decode($sinBloquesPeligrosos, ENT_QUOTES | ENT_HTML5, 'UTF-8')));
$resumenPlano = trim(strip_tags($resumenPlano));

if ($resumenPlano === '' || mb_strlen($resumenPlano, 'UTF-8') > 1000) {
    http_response_code(400);
    echo json_encode([
        'ok' => false,
        'error' => 'El campo resumen quedó vacío tras neutralizar HTML/scripts o excede los 1000 caracteres.',
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

if (!array_key_exists('total_vacios', $payload) || filter_var($payload['total_vacios'], FILTER_VALIDATE_INT) === false) {
    http_response_code(400);
    echo json_encode([
        'ok' => false,
        'error' => 'El campo total_vacios es obligatorio y debe ser un número entero.',
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

$totalVacios = (int)$payload['total_vacios'];
if ($totalVacios < 0) {
    http_response_code(400);
    echo json_encode([
        'ok' => false,
        'error' => 'El campo total_vacios no puede ser negativo.',
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

$detalleRaw = $payload['detalle'] ?? ($payload['detalle_json'] ?? null);
if ($detalleRaw === null) {
    http_response_code(400);
    echo json_encode([
        'ok' => false,
        'error' => 'El campo detalle es obligatorio.',
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

if (is_string($detalleRaw)) {
    try {
        $detalleDecodificado = json_decode($detalleRaw, true, 512, JSON_THROW_ON_ERROR);
        $detalleJson = json_encode($detalleDecodificado, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    } catch (JsonException) {
        $detalleJson = json_encode(['texto' => strip_tags($detalleRaw)], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }
} else {
    $detalleJson = json_encode($detalleRaw, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
}

if ($detalleJson === false) {
    http_response_code(400);
    echo json_encode([
        'ok' => false,
        'error' => 'No se pudo serializar detalle a JSON válido.',
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

$origenRaw = trim(strip_tags((string)($payload['origen'] ?? 'n8n')));
$origen = $origenRaw !== '' ? mb_substr($origenRaw, 0, 50, 'UTF-8') : 'n8n';

$configPath = __DIR__ . '/../config.php';
if (!is_file($configPath)) {
    http_response_code(500);
    echo json_encode([
        'ok' => false,
        'error' => 'Falta app/config.php para conectar con la base de datos.',
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

$config = require $configPath;
$dsn = sprintf('mysql:host=%s;dbname=%s;charset=%s', $config['host'], $config['database'], $config['charset']);

try {
    $pdo = new PDO($dsn, $config['username'], $config['password'], [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);

    $stmt = $pdo->prepare(
        'INSERT INTO informe_auditoria (total_vacios, resumen, detalle_json, origen)
         VALUES (?, ?, ?, ?)'
    );
    $stmt->execute([$totalVacios, $resumenPlano, $detalleJson, $origen]);

    echo json_encode([
        'ok' => true,
        'id' => (int)$pdo->lastInsertId(),
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode([
        'ok' => false,
        'error' => 'No se pudo persistir el informe de auditoría en la base de datos.',
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
}
