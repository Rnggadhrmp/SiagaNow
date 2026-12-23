<?php

// Only requests from this laptop and the tethering phone may enter Laravel.
$host = getenv('SIAGANOW_WIFI');
$phone = getenv('SIAGANOW_PHONE');
$path = rawurldecode(parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH) ?: '/');
if (PHP_SAPI !== 'cli-server' || ! $host || ! $phone
    || ($_SERVER['HTTP_HOST'] ?? '') !== $host.':8000'
    || ! in_array($_SERVER['REMOTE_ADDR'] ?? '', [$host, $phone], true)
    || ! str_starts_with($path, '/') || str_contains($path, '\\')
    || preg_match('~(?:^|/)\.|\x00~', $path)) {
    http_response_code(403);
    exit;
}

// Manual installation over the same restricted hotspot listener. Never
// substitute a subsequent ordinary release for the verified exhibition APK.
if ($path === '/SiagaNow.apk') {
    $apk = dirname(__DIR__, 3).'/SiagaNowMobile/build/app/outputs/flutter-apk/app-release.apk';
    if (! in_array($_SERVER['REQUEST_METHOD'], ['GET', 'HEAD'], true)
        || ! is_file($apk)
        || hash_file('sha256', $apk) !== '850d3a3bca49f9beb38c492c6818abf5e0402b1c4a80ad1aa22f89f382402850') {
        http_response_code(404);
        exit;
    }
    header('Content-Type: application/vnd.android.package-archive');
    header('Content-Disposition: attachment; filename="SiagaNow.apk"');
    header('Cache-Control: private, no-store');
    header('Content-Length: '.filesize($apk));
    if ($_SERVER['REQUEST_METHOD'] === 'GET') {
        readfile($apk);
    }
    exit;
}

// Only serve explicitly public assets. Never expose storage/app/private.
if (preg_match('~^/(?:build/|images/|css/|js/|favicon|apple-touch-icon|siaganow-guides\.js$|robots\.txt$)~', $path)
    && ! preg_match('/\.php/i', $path) && is_file(__DIR__.'/../../public'.$path)) {
    return false;
}
if (str_starts_with($path, '/storage/')) {
    $root = realpath(__DIR__.'/../../storage/app/public');
    $file = $root ? realpath($root.'/'.substr($path, 9)) : false;
    if (! $file || ! str_starts_with($file, $root.DIRECTORY_SEPARATOR) || ! is_file($file)
        || ! in_array($type = mime_content_type($file), ['image/jpeg', 'image/png', 'image/webp', 'image/gif'], true)) {
        http_response_code(404);
        exit;
    }
    header('X-Content-Type-Options: nosniff');
    header('Content-Type: '.$type);
    readfile($file);
    exit;
}

define('SIAGANOW_EXHIBITION_ROUTER', true);
require __DIR__.'/../../public/index.php';
