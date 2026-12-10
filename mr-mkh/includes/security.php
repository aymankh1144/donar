<?php
/**
 * Security, session, CSRF, sanitization, and rate-limiting helpers.
 */

function sessionBootstrap(): void {
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }
    $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (($_SERVER['SERVER_PORT'] ?? null) === 443)
        || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');

    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'domain'   => '',
        'secure'   => $isHttps,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

function csrfToken(): string {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function verifyCsrf(?string $token): bool {
    if (empty($_SESSION['csrf_token']) || !is_string($token) || $token === '') {
        return false;
    }
    return hash_equals($_SESSION['csrf_token'], $token);
}

function clientIp(): string {
    return (string)($_SERVER['REMOTE_ADDR'] ?? '0.0.0.0');
}

function rateLimitExceeded(PDO $db, string $scope, int $maxAttempts, int $windowSeconds): bool {
    $ip = clientIp();
    $db->prepare("DELETE FROM rate_limits WHERE ts < ?")->execute([time() - $windowSeconds]);
    $st = $db->prepare("SELECT COUNT(*) FROM rate_limits WHERE scope = ? AND ip = ?");
    $st->execute([$scope, $ip]);
    return (int)$st->fetchColumn() >= $maxAttempts;
}

function recordRateLimitFailure(PDO $db, string $scope): void {
    $db->prepare("INSERT INTO rate_limits (scope, ip, ts) VALUES (?, ?, ?)")
       ->execute([$scope, clientIp(), time()]);
}

function safeColor(string $color, string $default = '#ffffff'): string {
    $color = trim($color);
    return preg_match('/^#([0-9a-fA-F]{3}|[0-9a-fA-F]{6})$/', $color) ? $color : $default;
}

function safeUrl(string $url, bool $allowTelMail = true): string {
    $url = trim(preg_replace('/[\x00-\x1F\x7F]/u', '', $url) ?? '');
    if ($url === '') {
        return '';
    }
    $lower = strtolower($url);
    if (str_starts_with($lower, 'javascript:') || str_starts_with($lower, 'data:') || str_starts_with($lower, 'vbscript:')) {
        return '';
    }
    if (str_starts_with($lower, 'http://') || str_starts_with($lower, 'https://')) {
        return filter_var($url, FILTER_VALIDATE_URL) ? $url : '';
    }
    if ($allowTelMail && str_starts_with($lower, 'tel:')) {
        $num = substr($url, 4);
        return preg_match('/^[+\d\s().-]{3,25}$/', $num) ? 'tel:' . trim($num) : '';
    }
    if ($allowTelMail && str_starts_with($lower, 'mailto:')) {
        $mail = substr($url, 7);
        return filter_var($mail, FILTER_VALIDATE_EMAIL) ? 'mailto:' . $mail : '';
    }
    // Reject any other explicit scheme (e.g. file:, ftp:)
    if (preg_match('/^[a-z][a-z0-9+.-]*:/i', $url)) {
        return '';
    }
    $candidate = 'https://' . ltrim($url, '/');
    return filter_var($candidate, FILTER_VALIDATE_URL) ? $candidate : '';
}

/**
 * Strip unsafe elements/attributes from SVG markup so stored or uploaded SVGs cannot execute scripts.
 */
function sanitizeSvg(string $raw): string {
    $raw = trim($raw);
    if ($raw === '' || stripos($raw, '<svg') === false) {
        return '';
    }
    // Strip XML processing instructions / DOCTYPE / CDATA before parsing
    $raw = preg_replace('/<\?(?:xml|php).*?\?>/is', '', $raw) ?? '';
    $raw = preg_replace('/<!DOCTYPE[^>]*>/is', '', $raw) ?? '';
    if (!class_exists('DOMDocument')) {
        return '';
    }

    $dom = new DOMDocument('1.0', 'UTF-8');
    $prevErrors = libxml_use_internal_errors(true);
    $loaded = $dom->loadXML(
        '<?xml version="1.0" encoding="UTF-8"?>' . $raw,
        LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING
    );
    libxml_clear_errors();
    libxml_use_internal_errors($prevErrors);

    if (!$loaded || !$dom->documentElement || strtolower($dom->documentElement->localName) !== 'svg') {
        return '';
    }

    $allowedTags = [
        'svg', 'g', 'path', 'circle', 'rect', 'line', 'polyline', 'polygon',
        'ellipse', 'defs', 'lineargradient', 'radialgradient', 'stop', 'title',
    ];
    $allowedAttrs = [
        'xmlns', 'viewbox', 'width', 'height', 'fill', 'stroke', 'stroke-width',
        'stroke-linecap', 'stroke-linejoin', 'stroke-miterlimit', 'stroke-dasharray',
        'stroke-dashoffset', 'fill-rule', 'clip-rule', 'opacity', 'fill-opacity',
        'stroke-opacity', 'd', 'cx', 'cy', 'r', 'rx', 'ry', 'x', 'y', 'x1', 'y1',
        'x2', 'y2', 'points', 'transform', 'offset', 'stop-color', 'stop-opacity',
        'gradientunits', 'gradienttransform', 'id', 'class', 'aria-hidden', 'role',
        'focusable',
    ];

    $cleanNode = function (DOMElement $el) use (&$cleanNode, $allowedTags, $allowedAttrs): void {
        $children = [];
        foreach ($el->childNodes as $child) {
            $children[] = $child;
        }
        foreach ($children as $child) {
            if ($child instanceof DOMElement) {
                if (!in_array(strtolower($child->localName), $allowedTags, true)) {
                    $el->removeChild($child);
                    continue;
                }
                $cleanNode($child);
            } elseif (!($child instanceof DOMText)) {
                $el->removeChild($child);
            }
        }

        $attrNames = [];
        foreach ($el->attributes as $attr) {
            $attrNames[] = $attr->nodeName;
        }
        foreach ($attrNames as $name) {
            $lower = strtolower($name);
            $val   = $el->getAttribute($name);
            if (str_starts_with($lower, 'on') || !in_array($lower, $allowedAttrs, true)) {
                $el->removeAttribute($name);
                continue;
            }
            if (preg_match('/javascript:|expression\s*\(|url\s*\(/i', $val)) {
                $el->removeAttribute($name);
            }
        }
    };

    $root = $dom->documentElement;
    $cleanNode($root);
    if (!$root->hasAttribute('xmlns')) {
        $root->setAttribute('xmlns', 'http://www.w3.org/2000/svg');
    }

    $out = $dom->saveXML($root);
    return is_string($out) ? trim($out) : '';
}
