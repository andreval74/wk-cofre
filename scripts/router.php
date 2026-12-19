<?php
/**
 * Roteador do servidor embutido do PHP (apenas desenvolvimento).
 * Reproduz o comportamento do .htaccess: arquivos estáticos são servidos
 * direto, a raiz entrega a landing page e o resto vai para a aplicação.
 *
 * Uso: php -S 127.0.0.1:8123 -t . scripts/router.php
 */
declare(strict_types=1);

$root = dirname(__DIR__);
$uri  = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';

// Pastas internas bloqueadas (mesma regra do .htaccess)
if (preg_match('#^/(config|storage|src|views|scripts)(/|$)#', $uri) || preg_match('#/(master\.key|vault\.json|security\.json)$#', $uri)) {
    http_response_code(403);
    header('Content-Type: text/plain; charset=utf-8');
    echo '403 Forbidden';
    return true;
}

// Arquivos reais (css, js, imagens, login.html, ...)
$arquivo = $root . str_replace('/', DIRECTORY_SEPARATOR, $uri);
if ($uri !== '/' && is_file($arquivo)) {
    return false;
}

// Raiz -> landing page
if ($uri === '/') {
    header('Content-Type: text/html; charset=utf-8');
    readfile($root . '/index.html');
    return true;
}

// Demais rotas -> aplicação
require $root . '/public/index.php';
