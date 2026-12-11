<?php
/**
 * Faiq Imran Portfolio — Dynamic sitemap.
 * Served as /sitemap.xml through the .htaccess rewrite.
 * URLs are built from SITE_URL, so no domain is hardcoded.
 */

declare(strict_types=1);

require __DIR__ . '/includes/config.php';
require __DIR__ . '/includes/db.php';
require __DIR__ . '/includes/functions.php';

$base = SITE_URL;

$urls = [
    ['loc' => $base . '/index.php', 'freq' => 'weekly', 'prio' => '1.0'],
    ['loc' => $base . '/about.php', 'freq' => 'monthly', 'prio' => '0.8'],
    ['loc' => $base . '/projects.php', 'freq' => 'weekly', 'prio' => '0.8'],
    ['loc' => $base . '/services.php', 'freq' => 'monthly', 'prio' => '0.8'],
    ['loc' => $base . '/tools.php', 'freq' => 'weekly', 'prio' => '0.8'],
    ['loc' => $base . '/faq.php', 'freq' => 'monthly', 'prio' => '0.7'],
    ['loc' => $base . '/contact.php', 'freq' => 'monthly', 'prio' => '0.7'],
];

foreach (get_projects() as $project) {
    $urls[] = ['loc' => $base . '/project.php?slug=' . urlencode($project['slug']), 'freq' => 'monthly', 'prio' => '0.6'];
}
foreach (get_tools() as $tool) {
    $urls[] = ['loc' => $base . '/tool.php?slug=' . urlencode($tool['slug']), 'freq' => 'monthly', 'prio' => '0.6'];
}

header('Content-Type: application/xml; charset=utf-8');
echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
echo '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";
foreach ($urls as $u) {
    echo '  <url><loc>' . e($u['loc']) . '</loc><changefreq>' . $u['freq'] . '</changefreq><priority>' . $u['prio'] . '</priority></url>' . "\n";
}
echo '</urlset>' . "\n";
