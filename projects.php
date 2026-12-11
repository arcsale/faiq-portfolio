<?php
/**
 * Faiq Imran Portfolio — All projects page.
 */

declare(strict_types=1);

require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/functions.php';

$page_title       = 'Projects';
$page_description = 'Projects by Faiq Imran: ArcSale multi-tenant POS, Jhang Elite Club website, and DecodeSlab Task 1 and Task 2.';
$page_breadcrumbs = [
    ['name' => 'Home', 'url' => '/index.php'],
    ['name' => 'Projects', 'url' => '/projects.php'],
];

// ItemList schema for search engines, built from the same projects.
$projects = get_projects();
$projectItems = [];
$pos = 1;
foreach ($projects as $project) {
    $projectItems[] = [
        '@type'    => 'ListItem',
        'position' => $pos++,
        'name'     => (string) $project['title'],
        'url'      => SITE_URL . '/project.php?slug=' . (string) $project['slug'],
    ];
}
if (!empty($projectItems)) {
    $page_schema_extra = [
        '@type'           => 'ItemList',
        'itemListElement' => $projectItems,
    ];
}
require __DIR__ . '/includes/header.php';

/** Render one card ribbon (empty string when no ribbon text). */
$ribbon = static function (?string $text, ?string $color): string {
    if ($text === null || trim($text) === '') {
        return '';
    }
    $style = '';
    if ($color !== null && trim($color) !== '') {
        $style = ' style="background:' . e(trim($color)) . '"';
    }
    return '<div class="card-ribbon"' . $style . '>' . e($text) . '</div>';
};
?>

<section class="py-5">
    <div class="container">
        <h1 class="section-title text-center">My <span class="accent">Projects</span></h1>
        <p class="text-center section-lead mb-5">Real work I have built and shipped.</p>

        <?php if (empty($projects)): ?>
            <p class="text-center" style="color:var(--silver);">No projects to show yet. Please check back soon.</p>
        <?php else: ?>
            <div class="row g-4">
                <?php foreach ($projects as $project): ?>
                    <div class="col-md-6 col-lg-4">
                        <article class="fp-card">
                            <div class="fp-card-img-wrap">
                                <?= $ribbon($project['ribbon_text'] ?? null, $project['ribbon_color'] ?? null) ?>
                                <a href="/project.php?slug=<?= e($project['slug']) ?>" aria-label="<?= e($project['title']) ?>">
                                    <?php if (!empty($project['cover_path'])): ?>
                                        <img class="fp-card-img" src="/<?= e(ltrim($project['cover_path'], '/')) ?>" alt="<?= e($project['title']) ?>" loading="lazy">
                                    <?php else: ?>
                                        <div class="fp-card-img d-flex align-items-center justify-content-center" style="background:linear-gradient(140deg,#1E293B,#0F172A);color:#6EE7B7;font-family:var(--font-head);font-size:1.4rem;"><?= e($project['title']) ?></div>
                                    <?php endif; ?>
                                </a>
                            </div>
                            <div class="fp-card-body">
                                <h3><?= e($project['title']) ?></h3>
                                <?php if (!empty($project['short_description'])): ?>
                                    <p><?= e($project['short_description']) ?></p>
                                <?php endif; ?>
                                <?php
                                $tags = array_filter(array_map('trim', explode("\n", (string) ($project['tech_tags'] ?? ''))));
                                if (!empty($tags)):
                                ?>
                                    <div class="tech-tags">
                                        <?php foreach ($tags as $tag): ?>
                                            <span class="tag"><?= e($tag) ?></span>
                                        <?php endforeach; ?>
                                    </div>
                                <?php endif; ?>
                                <div class="fp-card-actions">
                                    <a href="/project.php?slug=<?= e($project['slug']) ?>" class="btn btn-emerald btn-sm">View Project</a>
                                    <?php if (!empty($project['live_link'])): ?>
                                        <a href="<?= e($project['live_link']) ?>" class="btn btn-outline-emerald btn-sm" target="_blank" rel="noopener">Live Demo</a>
                                    <?php endif; ?>
                                    <?php if (!empty($project['github_link'])): ?>
                                        <a href="<?= e($project['github_link']) ?>" class="btn btn-outline-emerald btn-sm" target="_blank" rel="noopener">GitHub</a>
                                    <?php endif; ?>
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
