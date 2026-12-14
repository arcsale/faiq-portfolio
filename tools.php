<?php
/**
 * Faiq Imran Portfolio — Free tools listing page.
 */

declare(strict_types=1);

require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/functions.php';

$page_title       = 'Free Online Tools & Games – Video Downloaders, QR, PDF & More';
$page_description = '10 free online tools and 3 free games: YouTube, Facebook, Instagram and TikTok video downloaders, a video clipper that splits videos into 10-second clips, QR generator, PDF converter, password generator, word counter, name picker wheel, Flappy Bird, Tic-Tac-Toe and Teen Goti. No signup.';
$page_breadcrumbs = [
    ['name' => 'Home', 'url' => '/index.php'],
    ['name' => 'Free Tools', 'url' => '/tools.php'],
];

// ItemList schema for search engines, built from the same tools.
$tools = get_tools();
$toolItems = [];
$pos = 1;
foreach ($tools as $tool) {
    $toolItems[] = [
        '@type'    => 'ListItem',
        'position' => $pos++,
        'name'     => (string) $tool['title'],
        'url'      => SITE_URL . '/tool.php?slug=' . (string) $tool['slug'],
    ];
}
if (!empty($toolItems)) {
    $page_schema_extra = [
        '@type'           => 'ItemList',
        'itemListElement' => $toolItems,
    ];
}
require __DIR__ . '/includes/header.php';
?>

<section class="py-5">
    <div class="container">
        <h1 class="section-title text-center">Free <span class="accent">Tools</span></h1>
        <p class="text-center section-lead mb-5">10 free tools for everyday tasks and 3 free games. Download videos, make QR codes, convert files, count words, pick a name or play Flappy Bird, Tic-Tac-Toe and Teen Goti. No sign up needed.</p>

        <?php if (empty($tools)): ?>
            <p class="text-center" style="color:var(--silver);">No tools to show yet. Please check back soon.</p>
        <?php else: ?>
            <?php require_once __DIR__ . '/includes/tool-carousel.php'; ?>
            <?= fp_tools_browser($tools, false) ?>
        <?php endif; ?>
    </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
