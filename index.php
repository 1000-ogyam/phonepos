<?php

$uri = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
$prefix = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? ''));
$prefix = $prefix === '/' ? '' : rtrim($prefix, '/');

if ($prefix !== '' && str_starts_with($uri, $prefix)) {
    $uri = substr($uri, strlen($prefix)) ?: '/';
}

$relative = ltrim(rawurldecode($uri), '/');
$extension = strtolower(pathinfo($relative, PATHINFO_EXTENSION));
$blocked = ['php', 'phar', 'env', 'ini', 'log'];

if ($relative !== '' && ! str_contains($relative, '..') && ! in_array($extension, $blocked, true)) {
    $publicFile = __DIR__.'/zento-pos/public/'.$relative;

    if (is_file($publicFile)) {
        $types = [
            'css' => 'text/css',
            'js' => 'application/javascript',
            'mjs' => 'application/javascript',
            'json' => 'application/json',
            'map' => 'application/json',
            'svg' => 'image/svg+xml',
            'png' => 'image/png',
            'jpg' => 'image/jpeg',
            'jpeg' => 'image/jpeg',
            'webp' => 'image/webp',
            'gif' => 'image/gif',
            'ico' => 'image/x-icon',
            'woff' => 'font/woff',
            'woff2' => 'font/woff2',
            'ttf' => 'font/ttf',
            'pdf' => 'application/pdf',
            'txt' => 'text/plain',
            'webmanifest' => 'application/manifest+json',
        ];

        header('Content-Type: '.($types[$extension] ?? 'application/octet-stream'));
        header('Content-Length: '.filesize($publicFile));
        readfile($publicFile);
        exit;
    }
}

require __DIR__.'/zento-pos/public/index.php';
