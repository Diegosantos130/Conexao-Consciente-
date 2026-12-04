<?php
declare(strict_types=1);

/*
 * Entrada adicional do portal Conexão Consciente.
 * O front controller original (public/index.php) permanece intacto.
 */
$base = dirname(dirname(str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '/portal.php')));
$base = rtrim($base, '/');
if (!defined('BASE_URL')) {
    define('BASE_URL', $base === '/' ? '' : $base);
}

spl_autoload_register(static function (string $class): void {
    if (strncmp($class, 'App\\', 4) !== 0) {
        return;
    }
    $file = __DIR__ . '/../app/' . str_replace('\\', '/', substr($class, 4)) . '.php';
    if (is_file($file)) {
        require $file;
    }
});

require __DIR__ . '/../app/helpers.php';

session_name('conexao_consciente');
if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => BASE_URL !== '' ? BASE_URL : '/',
        'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

$route = trim((string) ($_GET['r'] ?? 'home/index'), '/');
$parts = explode('/', $route);
$controllerName = $parts[0] ?? 'home';
$method = $parts[1] ?? 'index';
$params = array_slice($parts, 2);

if (!preg_match('/^[a-zA-Z][a-zA-Z0-9]*$/', $controllerName)
    || !preg_match('/^[a-zA-Z][a-zA-Z0-9]*$/', $method)) {
    http_response_code(404);
    exit('Página não encontrada.');
}

$controllerClass = 'App\\Controllers\\' . ucfirst($controllerName) . 'Controller';
if (!class_exists($controllerClass) || !method_exists($controllerClass, $method)) {
    http_response_code(404);
    exit('Página não encontrada.');
}

$reflection = new ReflectionMethod($controllerClass, $method);
if (!$reflection->isPublic() || $reflection->isStatic()) {
    http_response_code(404);
    exit('Página não encontrada.');
}

try {
    (new $controllerClass())->$method(...$params);
} catch (Throwable $exception) {
    error_log('[Conexão Consciente] ' . $exception->getMessage());
    http_response_code(500);
    $message = 'Não foi possível concluir a operação. Verifique a configuração do banco de dados e a migração do portal.';
    $httpHost = strtolower((string) ($_SERVER['HTTP_HOST'] ?? ''));
    $httpHost = preg_replace('/:\d+$/', '', $httpHost);
    $remoteAddress = (string) ($_SERVER['REMOTE_ADDR'] ?? '');
    $isLocalRequest = in_array($httpHost, ['localhost', '127.0.0.1', '::1'], true)
        || in_array($remoteAddress, ['127.0.0.1', '::1'], true);
    if ($isLocalRequest || (($_ENV['APP_DEBUG'] ?? '') === 'true')) {
        $message .= ' Detalhe técnico: ' . $exception->getMessage();
        $message .= ' Diagnóstico: ' . url('diagnostico.php');
    }
    echo '<!doctype html><html lang="pt-BR"><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Erro</title><body style="font-family:Arial,sans-serif;background:#f7f4fb;padding:3rem;color:#392657"><h1>O portal encontrou um problema</h1><p>' . htmlspecialchars($message, ENT_QUOTES, 'UTF-8') . '</p><p><a href="' . htmlspecialchars(url('portal.php'), ENT_QUOTES, 'UTF-8') . '">Voltar ao início</a></p></body></html>';
}
