<?php

/*
 * PHP built-in server router for Untasked Fly images.
 * Returning false for real files under public/ lets Vite assets load; everything
 * else goes through Laravel. Do not pass public/index.php as the -S router —
 * that script never returns false, so /build/assets/* becomes HTML and the
 * browser shows a blank Inertia shell.
 */
$publicPath = dirname(__DIR__).'/public';

$uri = urldecode(parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?? '/');

$file = realpath($publicPath.$uri);
if ($file !== false && str_starts_with($file, $publicPath.'/') && is_file($file)) {
    return false;
}

require_once $publicPath.'/index.php';
