<?php
declare(strict_types=1);

// PHP's local HTTP server does not read Apache .htaccess rules.
$root = dirname(__DIR__);
$path = rawurldecode(explode('?', $_SERVER['REQUEST_URI'] ?? '/', 2)[0]);
$deny = static function (int $status): bool {
    http_response_code($status);
    header('Content-Type: text/plain; charset=utf-8');
    echo $status === 403 ? 'Forbidden' : 'Not found';
    return true;
};
if (!str_starts_with($path, '/') || preg_match('/[\x00-\x1f\x7f\\\\]/', $path)) {
    return $deny(403);
}
foreach (explode('/', $path) as $segment) {
    if (str_starts_with($segment, '.')) {
        return $deny(403);
    }
}
if (preg_match('~^/(?:database|scripts|includes|vendor|tests|docs|cron|download)(?:/|$)~i', $path)
    || preg_match('~^/(?:env|config\.php|composer\.(?:json|lock)|VERSION|AGENTS\.md|README\.md)$~i', $path)) {
    return $deny(403);
}
if (preg_match('~^/html(?:/|$)~i', $path)
    && !preg_match('~^/html/(?:index|about-programme|manuals|learning_modules|tournaments)\.html$~D', $path)) {
    return $deny(403);
}
if (str_ends_with($path, '/')) {
    $path .= 'index.php';
}
$target = realpath($root . $path);
if ($target === false || !is_file($target)) {
    return $deny(404);
}
if ($target !== $root . $path || !str_starts_with($target, $root . DIRECTORY_SEPARATOR)) {
    return $deny(403);
}
$extension = strtolower(pathinfo($target, PATHINFO_EXTENSION));
if ($extension === 'php') {
    if (preg_match('~^/(?:uploads|assets|html)/~i', $path)) {
        return $deny(403);
    }
    return false;
}
// Do not serve configuration, database exports, private snapshots or backups.
if (!in_array($extension, ['html', 'css', 'js', 'mjs', 'png', 'jpg', 'jpeg', 'gif', 'webp', 'avif', 'svg', 'ico', 'woff', 'woff2', 'ttf', 'otf', 'pdf', 'mp4', 'webm', 'mp3', 'wav', 'txt', 'xml'], true)) {
    return $deny(403);
}
if (in_array($extension, ['txt', 'xml'], true) && !in_array($path, ['/robots.txt', '/sitemap.xml'], true)) {
    return $deny(403);
}
return false;
