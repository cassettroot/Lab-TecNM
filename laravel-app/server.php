<?php

/**
 * Router para el servidor de desarrollo PHP / Laravel (`php artisan serve`).
 * Sirve archivos estáticos desde `laravel-app/public` y desde `../static`
 * manteniendo compatibilidad 100% con `/static/...`, `/js/...`, `/vendor/...`, etc.
 */

$uri = urldecode(parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/');

$publicFile = __DIR__ . '/public' . $uri;
if ($uri !== '/' && is_file($publicFile)) {
    return false;
}

$staticDir = realpath(__DIR__ . '/../static') ?: (__DIR__ . '/../static');

$candidatePath = null;
if (str_starts_with($uri, '/static/')) {
    $rel = substr($uri, strlen('/static/'));
    $candidatePath = $staticDir . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $rel);
} elseif (
    str_starts_with($uri, '/js/') ||
    str_starts_with($uri, '/css/') ||
    str_starts_with($uri, '/vendor/') ||
    str_starts_with($uri, '/fonts/') ||
    str_starts_with($uri, '/img/') ||
    str_starts_with($uri, '/uploads/') ||
    in_array($uri, ['/styles.css', '/favicon.ico'], true)
) {
    $rel = $uri === '/styles.css' ? 'css/estilos.css' : ($uri === '/css/styles.css' ? 'css/estilos.css' : ltrim($uri, '/'));
    $candidatePath = $staticDir . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $rel);
}

if ($candidatePath !== null) {
    $realCandidate = realpath($candidatePath);
    if ($realCandidate !== false && str_starts_with($realCandidate, $staticDir) && is_file($realCandidate)) {
        $ext = strtolower((string) pathinfo($realCandidate, PATHINFO_EXTENSION));
        $mimeMap = [
            'css' => 'text/css; charset=utf-8',
            'js' => 'application/javascript; charset=utf-8',
            'json' => 'application/json; charset=utf-8',
            'html' => 'text/html; charset=utf-8',
            'svg' => 'image/svg+xml',
            'png' => 'image/png',
            'jpg' => 'image/jpeg',
            'jpeg' => 'image/jpeg',
            'webp' => 'image/webp',
            'gif' => 'image/gif',
            'ico' => 'image/x-icon',
            'pdf' => 'application/pdf',
            'woff' => 'font/woff',
            'woff2' => 'font/woff2',
            'ttf' => 'font/ttf',
        ];
        $mtime = @filemtime($realCandidate) ?: 0;
        $size = (int) (@filesize($realCandidate) ?: 0);
        $etag = sprintf('"%x-%x"', $mtime, $size);

        $isLongCached = str_starts_with($uri, '/vendor/')
            || str_starts_with($uri, '/static/vendor/')
            || str_starts_with($uri, '/fonts/')
            || str_starts_with($uri, '/static/fonts/')
            || str_starts_with($uri, '/img/')
            || str_starts_with($uri, '/static/img/')
            || str_starts_with($uri, '/uploads/')
            || str_starts_with($uri, '/static/uploads/');

        $cacheControl = $isLongCached ? 'public, max-age=86400' : 'public, no-cache';
        header('Cache-Control: ' . $cacheControl);
        header('ETag: ' . $etag);
        if ($mtime > 0) {
            header('Last-Modified: ' . gmdate('D, d M Y H:i:s', $mtime) . ' GMT');
        }
        header('X-Content-Type-Options: nosniff');

        $ifNoneMatch = trim((string) ($_SERVER['HTTP_IF_NONE_MATCH'] ?? ''));
        if ($ifNoneMatch !== '' && ($ifNoneMatch === $etag || $ifNoneMatch === 'W/' . $etag)) {
            http_response_code(304);
            return true;
        }

        $mime = $mimeMap[$ext] ?? (@mime_content_type($realCandidate) ?: 'application/octet-stream');
        header('Content-Type: ' . $mime);
        header('Content-Length: ' . $size);
        readfile($realCandidate);
        return true;
    }
}

require_once __DIR__ . '/public/index.php';
