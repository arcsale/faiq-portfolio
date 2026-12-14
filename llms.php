<?php
/**
 * Faiq Imran Portfolio — llms.txt for AI crawlers and assistants.
 *
 * Served as /llms.txt through the .htaccess rewrite.
 * URLs are built from SITE_URL, so no domain is hardcoded.
 * Format follows https://llmstxt.org/ : H1 title, a blockquote
 * summary, then sections of markdown links with descriptions.
 */

declare(strict_types=1);

require __DIR__ . '/includes/config.php';
require __DIR__ . '/includes/db.php';
require __DIR__ . '/includes/functions.php';

$base = SITE_URL;

$out = [];
$out[] = '# Faiq Imran';
$out[] = '';
$out[] = '> Portfolio of Faiq Imran, a full stack developer from Jhang, Punjab, Pakistan. '
    . 'He works as a developer at Arcignite Solutions, building websites, POS systems and '
    . 'business software for real businesses, plus free online tools.';
$out[] = '';
$out[] = '## Pages';
$out[] = '';
$out[] = '- [Home](' . $base . '/index.php): Portfolio home page with hero, about, skills, projects, services, free tools and contact.';
$out[] = '- [About](' . $base . '/about.php): About Faiq Imran, his background and his CV.';
$out[] = '- [Projects](' . $base . '/projects.php): Projects by Faiq Imran, including ArcSale POS and the Jhang Elite Club website.';
$out[] = '- [Services](' . $base . '/services.php): Services by Faiq Imran: web development, AI automation and SEO.';
$out[] = '- [Free Tools](' . $base . '/tools.php): 10 free online tools and 3 free games: video downloaders, a video clipper that splits videos into 10-second clips, QR generator, PDF Converter, password generator, word counter, Select a Person, Flappy Bird, Tic-Tac-Toe and Teen Goti.';
$out[] = '- [FAQs](' . $base . '/faq.php): Common questions about Faiq Imran, his services, projects and free tools.';
$out[] = '- [Contact](' . $base . '/contact.php): Contact Faiq Imran about a project, by form, WhatsApp or email.';
$out[] = '';

$services = get_services();
if (!empty($services)) {
    $out[] = '## Services';
    $out[] = '';
    foreach ($services as $service) {
        $line = '- [' . $service['title'] . '](' . $base . '/contact.php?service=' . urlencode((string) $service['title']) . ')';
        $description = trim((string) ($service['description'] ?? ''));
        if ($description !== '') {
            $line .= ': ' . $description;
        }
        $out[] = $line;
    }
    $out[] = '';
}

$projects = get_projects();
if (!empty($projects)) {
    $out[] = '## Projects';
    $out[] = '';
    foreach ($projects as $project) {
        $line = '- [' . $project['title'] . '](' . $base . '/project.php?slug=' . urlencode((string) $project['slug']) . ')';
        $description = trim((string) ($project['short_description'] ?? ''));
        if ($description !== '') {
            $line .= ': ' . $description;
        }
        $out[] = $line;
    }
    $out[] = '';
}

$tools = get_tools();
if (!empty($tools)) {
    $out[] = '## Free Tools';
    $out[] = '';
    foreach ($tools as $tool) {
        $line = '- [' . $tool['title'] . '](' . $base . '/tool.php?slug=' . urlencode((string) $tool['slug']) . ')';
        $description = trim((string) ($tool['description'] ?? ''));
        if ($description !== '') {
            $line .= ': ' . $description;
        }
        $out[] = $line;
    }
    $out[] = '';
}

$out[] = '## Contact';
$out[] = '';
$out[] = '- WhatsApp / Phone: 03188697700';
$out[] = '- Email: faiqimran437@gmail.com';
$out[] = '- LinkedIn: https://www.linkedin.com/in/faiq-imran-8987a5430';
$out[] = '- Office: Arsalan Street, Jhang, Punjab, Pakistan';
$out[] = '';

header('Content-Type: text/plain; charset=utf-8');
echo implode("\n", $out);
