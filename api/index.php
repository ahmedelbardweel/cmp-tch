<?php

// Ensure writable temporary directories exist on Vercel's read-only filesystem
foreach (['/tmp/views', '/tmp/cache', '/tmp/sessions'] as $dir) {
    if (! is_dir($dir)) {
        @mkdir($dir, 0755, true);
    }
}

// Vercel runs this file as /api/index.php, so Laravel would take "/api" for the site's base folder
// and drop it from every API address. The site lives at the root.
$_SERVER['SCRIPT_NAME'] = $_SERVER['PHP_SELF'] = '/index.php';

// The version of PHP is nobody's business
header_remove('X-Powered-By');

require __DIR__ . '/../public/index.php';
