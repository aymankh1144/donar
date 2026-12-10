<?php
/**
 * Built-in PHP dev server router for local testing and HTTP integration tests.
 * Mirrors mr-mkh/.htaccess security rules.
 */

$uri = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);

if (preg_match('#^/mr-mkh/admin/?$#', $uri)) {
    header('Location: /mr-mkh/admin/login.php', true, 302);
    exit;
}

if (
    preg_match('#^/mr-mkh/(data|includes|tests)/#', $uri) ||
    preg_match('#\.(db|sqlite|sql|log|env|ini|sh|bak)$#i', $uri)
) {
    http_response_code(403);
    echo '403 Forbidden';
    exit;
}

if (preg_match('#^/mr-mkh/assets/icons/.*\.svg$#i', $uri)) {
    $root = realpath(__DIR__ . '/../../');
    $file = $root ? realpath($root . $uri) : false;
    if ($file && $root && str_starts_with($file, $root) && is_file($file)) {
        header('Content-Type: image/svg+xml; charset=utf-8');
        header("Content-Security-Policy: default-src 'none'; style-src 'unsafe-inline'");
        header('X-Content-Type-Options: nosniff');
        readfile($file);
        exit;
    }
}

return false;
