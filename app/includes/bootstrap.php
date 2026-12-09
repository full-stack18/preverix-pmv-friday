<?php
declare(strict_types=1);

ini_set('display_errors', '0');
ini_set('display_startup_errors', '0');

set_exception_handler(static function (Throwable $e): void {
    error_log('PREVERIX error no controlado: ' . $e->getMessage());
    if (!headers_sent()) {
        http_response_code(500);
        header('Content-Type: text/plain; charset=utf-8');
    }
    exit('No se pudo completar la solicitud por un problema temporal con el servicio de datos.');
});

if (session_status() === PHP_SESSION_NONE) {
    @session_start();
}

$configPath = __DIR__ . '/../config.php';
if (!is_file($configPath)) {
    http_response_code(500);
    exit('Servicio no disponible: la configuración de base de datos no está disponible.');
}

$config = require $configPath;
$dsn = sprintf('mysql:host=%s;dbname=%s;charset=%s', $config['host'], $config['database'], $config['charset']);
try {
    $pdo = new PDO($dsn, $config['username'], $config['password'], [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);
} catch (PDOException $e) {
    error_log('PREVERIX fallo de conexión DB: ' . $e->getMessage());
    http_response_code(500);
    exit('No se pudo conectar con la base de datos. Verifique que el servicio esté disponible.');
}

if (empty($_SESSION['csrf'])) {
    $_SESSION['csrf'] = bin2hex(random_bytes(32));
}

function e(mixed $value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function safe_url(mixed $value): string
{
    $url = trim((string)$value);
    if ($url === '') {
        return '#';
    }
    $scheme = parse_url($url, PHP_URL_SCHEME);
    if ($scheme === null || in_array(strtolower($scheme), ['http', 'https'], true)) {
        return e($url);
    }
    return '#';
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf" value="' . e($_SESSION['csrf']) . '">';
}

function require_csrf(): void
{
    if (!hash_equals($_SESSION['csrf'] ?? '', (string)($_POST['csrf'] ?? ''))) {
        http_response_code(400);
        exit('La sesión del formulario venció. Recargue la página e intente otra vez.');
    }
}

function redirect_page(string $page, array $query = []): never
{
    $suffix = $query ? '&' . http_build_query($query) : '';
    header('Location: index.php?page=' . rawurlencode($page) . $suffix);
    exit;
}
