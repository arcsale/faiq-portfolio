<?php
/**
 * Faiq Imran Portfolio — Free tools listing page.
 */

declare(strict_types=1);

require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/functions.php';

$page_title       = 'Free Online Tools & Games – Video Downloaders, QR, PDF & More';
$page_description = '12 free online tools and games: YouTube, Facebook, Instagram and TikTok video downloaders, a video clipper that splits videos into 10-second clips, QR generator, PDF converter, password generator, word counter, name picker wheel, Flappy Bird and Tic-Tac-Toe. No signup.';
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
        <p class="text-center section-lead mb-5">Free tools for everyday tasks. Download videos, make QR codes, convert files, count words, pick a name or play a game. No sign up needed.</p>

        <?php if (empty($tools)): ?>
            <p class="text-center" style="color:var(--silver);">No tools to show yet. Please check back soon.</p>
        <?php else: ?>
            <div class="row g-4">
                <?php foreach ($tools as $tool): ?>
                    <div class="col-md-6 col-lg-4">
                        <article class="fp-card">
                            <div class="fp-card-img-wrap">
                                <?php if (!empty($tool['ribbon_text'])): ?>
                                    <div class="card-ribbon"<?= !empty($tool['ribbon_color']) ? ' style="background:' . e($tool['ribbon_color']) . '"' : '' ?>><?= e($tool['ribbon_text']) ?></div>
                                <?php endif; ?>
                                <?php if (!empty($tool['cover_path'])): ?>
                                    <img class="fp-card-img" src="/<?= e(ltrim($tool['cover_path'], '/')) ?>" alt="<?= e($tool['title']) ?>" loading="lazy">
                                <?php else: ?>
                                    <div class="fp-card-img d-flex align-items-center justify-content-center" style="background:linear-gradient(140deg,#1E293B,#0F172A);color:#6EE7B7;font-family:var(--font-head);font-size:1.4rem;"><?= e($tool['title']) ?></div>
                                <?php endif; ?>
                            </div>
                            <div class="fp-card-body">
                                <h3><?= e($tool['title']) ?></h3>
                                <?php if (!empty($tool['description'])): ?>
                                    <p><?= e($tool['description']) ?></p>
                                <?php endif; ?>
                                <div class="fp-card-actions">
                                    <a href="/tool.php?slug=<?= e($tool['slug']) ?>" class="btn btn-emerald btn-sm">Open Tool</a>
                                </div>
                            </div>
                        </article>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
