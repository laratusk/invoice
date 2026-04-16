#!/usr/bin/env php
<?php

declare(strict_types=1);

/**
 * laratusk/invoice live-preview dev server
 *
 * Usage:
 *   composer dev
 *   php bin/dev.php
 *   php bin/dev.php 9876          # custom port
 */
$port = (int) ($argv[1] ?? 9876);
$host = 'localhost';
$url = "http://{$host}:{$port}";
$router = __DIR__.'/dev-server.php';

echo "\n";
echo "  laratusk/invoice — dev server\n";
echo "  ─────────────────────────────\n";
echo "  Local:   {$url}\n";
echo "  Edit blade files in resources/views/ — browser reloads automatically.\n";
echo "  Press Ctrl+C to stop.\n\n";

// Open browser
match (PHP_OS_FAMILY) {
    'Darwin' => exec("open {$url}"),
    'Linux' => exec("xdg-open {$url} 2>/dev/null"),
    'Windows' => exec("start {$url}"),
    default => null,
};

// Kill any leftover process already on this port
exec(sprintf('lsof -ti:%d 2>/dev/null | xargs kill -9 2>/dev/null', $port));

// Multiple workers: 1 for SSE connection, rest for /svg and / requests
putenv('PHP_CLI_SERVER_WORKERS=4');

// Start the built-in server (blocks until Ctrl+C)
passthru(
    sprintf('php -S %s:%d %s 2>/dev/null', $host, $port, escapeshellarg($router)),
    $code
);

// Signal-based exits (Ctrl+C = 130, SIGTERM = 143) are clean stops
exit($code >= 128 ? 0 : $code);
