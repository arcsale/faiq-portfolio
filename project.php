<?php
/**
 * Faiq Imran Portfolio — Project detail page (?slug=).
 */

declare(strict_types=1);

require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/functions.php';

$slug = trim((string) ($_GET['slug'] ?? ''));
$project = $slug !== '' ? get_project_by_slug($slug) : null;

if ($project === null) {
    http_response_code(404);
    $page_title = 'Project Not Found';
    $page_robots = 'noindex, follow';
    require __DIR__ . '/includes/header.php';
    echo '<section class="py-5"><div class="container text-center">'
        . '<h1 class="section-title">Project Not Found</h1>'
        . '<p style="color:var(--silver);">Sorry, that project does not exist or is not available.</p>'
        . '<a href="/projects.php" class="btn btn-emerald mt-3">Back to Projects</a>'
        . '</div></section>';
    require __DIR__ . '/includes/footer.php';
    exit;
}

$page_title       = $project['title'];
$page_description = (string) ($project['short_description'] ?? $project['title'] . ', a project by Faiq Imran.');
if (!empty($project['cover_path'])) {
    $page_og_image = (string) $project['cover_path'];
}
$page_breadcrumbs = [
    ['name' => 'Home', 'url' => '/index.php'],
    ['name' => 'Projects', 'url' => '/projects.php'],
    ['name' => $project['title'], 'url' => '/project.php?slug=' . $project['slug']],
];

// CreativeWork schema for this project.
$projectSchema = [
    '@type'      => 'CreativeWork',
    'name'       => $project['title'],
    'url'        => SITE_URL . '/project.php?slug=' . $project['slug'],
    'author'     => ['@id' => SITE_URL . '/#faiq-imran'],
    'inLanguage' => 'en',
];
$projectDescription = trim((string) ($project['short_description'] ?? ''));
if ($projectDescription !== '') {
    $projectSchema['description'] = $projectDescription;
}
$page_schema_extra = $projectSchema;
require __DIR__ . '/includes/header.php';

$images = get_project_images((int) $project['id']);
$features = array_filter(array_map('trim', explode("\n", (string) ($project['features'] ?? ''))));
$tags = array_filter(array_map('trim', explode("\n", (string) ($project['tech_tags'] ?? ''))));
$others = array_filter(get_projects(), static function (array $p) use ($project): bool {
    return (int) $p['id'] !== (int) $project['id'];
});
$others = array_slice(array_values($others), 0, 3);
?>

<section class="py-5">
    <div class="container">
        <div class="row g-5">
            <div class="col-lg-7">
                <?php if (!empty($project['cover_path'])): ?>
                    <img class="img-fluid rounded" src="/<?= e(ltrim($project['cover_path'], '/')) ?>" alt="<?= e($project['title']) ?>" style="border:2px solid var(--emerald);width:100%;">
                <?php endif; ?>
                <?php if (!empty($images)): ?>
                    <div class="row g-3 mt-3">
                        <?php foreach ($images as $img): ?>
                            <div class="col-6">
                                <img class="img-fluid rounded" src="/<?= e(ltrim($img['image_path'], '/')) ?>" alt="<?= e($project['title']) ?> gallery image" loading="lazy" style="border:1px solid rgba(219,234,254,.15);width:100%;">
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
            <div class="col-lg-5">
                <?php if (!empty($project['ribbon_text'])): ?>
                    <span class="card-ribbon" style="position:static;display:inline-block;margin-bottom:12px;<?= !empty($project['ribbon_color']) ? 'background:' . e($project['ribbon_color']) : '' ?>"><?= e($project['ribbon_text']) ?></span>
                <?php endif; ?>
                <h1 class="section-title"><?= e($project['title']) ?></h1>
                <?php if (!empty($project['description'])): ?>
                    <p class="mt-3" style="color:var(--silver);"><?= nl2br(e($project['description'])) ?></p>
                <?php endif; ?>
                <?php if (!empty($features)): ?>
                    <h2 class="h4 mt-4" style="color:var(--ice);">Features</h2>
                    <ul style="color:var(--silver);">
                        <?php foreach ($features as $feature): ?>
                            <li><?= e($feature) ?></li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
                <?php if (!empty($tags)): ?>
                    <h2 class="h4 mt-4" style="color:var(--ice);">Technologies</h2>
                    <div class="tech-tags">
                        <?php foreach ($tags as $tag): ?>
                            <span class="tag"><?= e($tag) ?></span>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
                <div class="d-flex flex-wrap gap-2 mt-4">
                    <?php if (!empty($project['live_link'])): ?>
                        <a href="<?= e($project['live_link']) ?>" class="btn btn-emerald" target="_blank" rel="noopener">Live Demo</a>
                    <?php endif; ?>
                    <?php if (!empty($project['github_link'])): ?>
                        <a href="<?= e($project['github_link']) ?>" class="btn btn-outline-emerald" target="_blank" rel="noopener">GitHub</a>
                    <?php endif; ?>
                    <a href="/contact.php" class="btn btn-outline-emerald">Discuss a Project</a>
                </div>
            </div>
        </div>
    </div>
</section>

<?php if (!empty($others)): ?>
<section class="py-5 section-light">
    <div class="container">
        <h2 class="section-title text-center mb-4">More <span class="accent">Projects</span></h2>
        <div class="row g-4">
            <?php foreach ($others as $other): ?>
                <div class="col-md-6 col-lg-4">
                    <article class="fp-card">
                        <div class="fp-card-img-wrap">
                            <a href="/project.php?slug=<?= e($other['slug']) ?>" aria-label="<?= e($other['title']) ?>">
                                <?php if (!empty($other['cover_path'])): ?>
                                    <img class="fp-card-img" src="/<?= e(ltrim($other['cover_path'], '/')) ?>" alt="<?= e($other['title']) ?>" loading="lazy">
                                <?php else: ?>
                                    <div class="fp-card-img d-flex align-items-center justify-content-center" style="background:linear-gradient(140deg,#1E293B,#0F172A);color:#6EE7B7;font-family:var(--font-head);font-size:1.4rem;"><?= e($other['title']) ?></div>
                                <?php endif; ?>
                            </a>
                        </div>
                        <div class="fp-card-body">
                            <h3><?= e($other['title']) ?></h3>
                            <?php if (!empty($other['short_description'])): ?>
                                <p><?= e($other['short_description']) ?></p>
                            <?php endif; ?>
                            <div class="fp-card-actions">
                                <a href="/project.php?slug=<?= e($other['slug']) ?>" class="btn btn-emerald btn-sm">View Project</a>
                            </div>
                        </div>
                    </article>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>
<?php endif; ?>

<?php require __DIR__ . '/includes/footer.php'; ?>
