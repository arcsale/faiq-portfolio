<?php
/**
 * Faiq Imran Portfolio — Dynamic robots.txt.
 * Served as /robots.txt through the .htaccess rewrite.
 * The sitemap URL is built from SITE_URL, so no domain is hardcoded.
 */

declare(strict_types=1);

require __DIR__ . '/includes/config.php';

header('Content-Type: text/plain; charset=utf-8');
echo "User-agent: *\n";
echo "Allow: /\n";
echo "Disallow: /admin/\n";
echo "Disallow: /uploads/\n";
echo "Disallow: /includes/\n";
echo "Disallow: /vendor/\n";
echo "\n";
echo 'Sitemap: ' . SITE_URL . "/sitemap.xml\n";
