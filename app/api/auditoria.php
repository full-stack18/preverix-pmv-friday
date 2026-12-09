<?php
declare(strict_types=1);

ini_set('display_errors', '0');
ini_set('display_startup_errors', '0');
header('Content-Type: application/json; charset=utf-8');

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'GET') {
    http_response_code(405);
    echo json_encode([
        'ok' => false,
        'error' => 'Método no permitido. Usa GET.',
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

$configPath = __DIR__ . '/../config.php';
if (!is_file($configPath)) {
    http_response_code(500);
    echo json_encode([
        'ok' => false,
        'error' => 'Configuración de base de datos no disponible.',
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
} catch (Throwable $e) {
    error_log('PREVERIX API auditoria DB error: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode([
        'ok' => false,
        'error' => 'No se pudo conectar con la base de datos.',
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

require_once __DIR__ . '/../includes/auditor.php';

$expedienteId = filter_input(INPUT_GET, 'expediente_id', FILTER_VALIDATE_INT);
if ($expedienteId === false || $expedienteId === null || $expedienteId < 1) {
    $expedienteId = 1;
}

try {
    $auditor = new AuditorVaciosPreverix();
    $resultado = $auditor->auditarMatriz($pdo, $expedienteId, false);

    echo json_encode([
        'ok' => true,
        'expediente_id' => $resultado['expediente_id'],
        'total_vacios' => $resultado['total_vacios'],
        'mensaje_cierre' => $resultado['mensaje_cierre'],
        'frase_cierre' => $resultado['frase_cierre'],
        'conteo_por_estado' => $resultado['conteo_por_estado'],
        'vacios' => $resultado['vacios'],
        'celdas' => $resultado['celdas'],
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
} catch (Throwable $e) {
    error_log('PREVERIX API auditoria error: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode([
        'ok' => false,
        'error' => 'Error al ejecutar la auditoría de vacíos.',
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
}
