<?php

declare(strict_types=1);
use Laratusk\Invoice\Invoice;
use Laratusk\Invoice\InvoiceServiceProvider;
use Orchestra\Testbench\Foundation\Application;

/**
 * laratusk/invoice — live preview router
 * Used by: php -S localhost:PORT bin/dev-server.php
 */

require dirname(__DIR__).'/vendor/autoload.php';

$uri = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?? '/';

// ── /events — SSE stream, fires "reload" when any view file changes ──────────
if ($uri === '/events') {
    set_time_limit(0);
    header('Content-Type: text/event-stream');
    header('Cache-Control: no-cache');
    header('X-Accel-Buffering: no');

    @ob_end_clean();

    $last = viewsMtime();
    echo ": connected\n\n";
    flush();

    while (! connection_aborted()) {
        sleep(1);
        $mtime = viewsMtime();
        if ($mtime !== $last) {
            $last = $mtime;
            echo "event: reload\ndata: {$mtime}\n\n";
        } else {
            echo ": ping\n\n";
        }
        flush();
    }
    exit;
}

// ── /svg — bootstrap app and render sample invoice ───────────────────────────
if ($uri === '/svg') {
    header('Content-Type: image/svg+xml; charset=utf-8');
    header('Cache-Control: no-store');

    try {
        Application::create(
            options: [
                'extra' => [
                    'providers' => [
                        InvoiceServiceProvider::class,
                    ],
                ],
            ],
        );

        /** @var Invoice $invoice */
        $invoice = require __DIR__.'/dev-invoice.php';
        echo $invoice->toSvg();
    } catch (Throwable $e) {
        echo errorSvg($e);
    }

    exit;
}

// ── / — HTML shell with live-reload JS ───────────────────────────────────────
header('Content-Type: text/html; charset=utf-8');
echo htmlShell();
exit;

// ─── Helpers ─────────────────────────────────────────────────────────────────

function viewsMtime(): int
{
    $mtime = 0;
    $paths = [
        dirname(__DIR__).'/resources/views',
        __DIR__.'/dev-invoice.php',
    ];

    foreach ($paths as $path) {
        if (is_file($path)) {
            $mtime = max($mtime, filemtime($path));

            continue;
        }
        /** @var SplFileInfo $file */
        foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($path)) as $file) {
            if ($file->isFile()) {
                $mtime = max($mtime, $file->getMTime());
            }
        }
    }

    return $mtime;
}

function errorSvg(Throwable $e): string
{
    $msg = htmlspecialchars($e->getMessage(), ENT_XML1);
    $loc = htmlspecialchars(basename($e->getFile()).':'.$e->getLine(), ENT_XML1);
    $type = htmlspecialchars(get_class($e), ENT_XML1);

    return <<<SVG
<?xml version="1.0" encoding="UTF-8"?>
<svg xmlns="http://www.w3.org/2000/svg" width="595" height="240" font-family="monospace">
  <rect width="595" height="240" fill="#fff5f5"/>
  <rect x="0" y="0" width="595" height="4" fill="#ef4444"/>
  <text x="20" y="36" font-size="13" fill="#dc2626" font-weight="bold">Render error — {$type}</text>
  <text x="20" y="60" font-size="11" fill="#dc2626">{$msg}</text>
  <text x="20" y="82" font-size="10" fill="#9ca3af">{$loc}</text>
  <text x="20" y="112" font-size="9" fill="#6b7280">Fix the template and save — the preview will reload automatically.</text>
</svg>
SVG;
}

function htmlShell(): string
{
    return <<<'HTML'
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>laratusk/invoice — dev</title>
<style>
  *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
  html, body { height: 100%; background: #f1f5f9; font-family: system-ui, -apple-system, sans-serif; }
  body { display: flex; flex-direction: column; }

  header {
    background: #0f172a; color: #f8fafc;
    padding: 11px 20px; display: flex; align-items: center; gap: 10px;
    font-size: 13px; flex-shrink: 0;
  }
  header strong { font-weight: 600; letter-spacing: .01em; }
  .badge {
    font-size: 11px; background: #1e293b; color: #94a3b8;
    padding: 2px 8px; border-radius: 4px;
  }
  #status { margin-left: auto; font-size: 11px; color: #64748b; }
  .dot {
    width: 7px; height: 7px; border-radius: 50%;
    background: #22c55e; transition: background .3s;
  }
  .dot.error { background: #ef4444; }
  .dot.loading { background: #f59e0b; }

  #btn-print {
    margin-left: 12px;
    background: #1e293b; color: #94a3b8; border: 1px solid #334155;
    padding: 4px 12px; border-radius: 4px; font-size: 11px;
    cursor: pointer; transition: background .15s, color .15s;
  }
  #btn-print:hover { background: #334155; color: #f1f5f9; }

  main {
    flex: 1; overflow: auto;
    display: flex; align-items: flex-start; justify-content: center;
    padding: 32px 24px;
  }
  #invoice {
    background: white; border-radius: 4px;
    box-shadow: 0 2px 8px rgba(0,0,0,.08), 0 8px 32px rgba(0,0,0,.06);
    transition: opacity .15s;
  }
  #invoice.reloading { opacity: .5; }
  #invoice svg { display: block; }

  @media print {
    @page { size: A4; margin: 0; }
    header, main > *:not(#invoice) { display: none; }
    body { background: white; }
    main { padding: 0; display: block; }
    #invoice { box-shadow: none; border-radius: 0; }
    #invoice svg { width: 210mm; height: 297mm; }
  }
</style>
</head>
<body>
<header>
  <strong>laratusk/invoice</strong>
  <span class="badge">dev</span>
  <span id="status">connecting…</span>
  <span class="dot loading" id="dot"></span>
  <button id="btn-print" onclick="window.print()">Print / Save PDF</button>
</header>
<main>
  <div id="invoice"></div>
</main>
<script>
const invoice = document.getElementById('invoice');
const dot     = document.getElementById('dot');
const status  = document.getElementById('status');

let reloading = false;

async function loadSvg() {
  if (reloading) return;
  reloading = true;
  invoice.classList.add('reloading');
  dot.className = 'dot loading';
  status.textContent = 'reloading…';

  try {
    const res = await fetch('/svg?' + Date.now());
    const svg = await res.text();
    invoice.innerHTML = svg;
    const isError = svg.includes('Render error');
    dot.className = isError ? 'dot error' : 'dot';
    status.textContent = isError ? 'error' : 'live';
  } catch {
    dot.className = 'dot error';
    status.textContent = 'error';
  }

  invoice.classList.remove('reloading');
  reloading = false;
}

function connect() {
  const es = new EventSource('/events');

  es.addEventListener('reload', () => loadSvg());

  es.onopen = () => {
    dot.className = 'dot';
    status.textContent = 'live';
  };

  es.onerror = () => {
    dot.className = 'dot error';
    status.textContent = 'reconnecting…';
    es.close();
    setTimeout(connect, 2000);
  };
}

loadSvg().then(() => connect());
</script>
</body>
</html>
HTML;
}
