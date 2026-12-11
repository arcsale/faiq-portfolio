<?php
/**
 * Faiq Imran Portfolio — Services page.
 */

declare(strict_types=1);

require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/functions.php';

$page_title       = 'Services';
$page_description = 'Services by Faiq Imran: web development, AI automation and SEO for businesses in Jhang and beyond.';
$page_breadcrumbs = [
    ['name' => 'Home', 'url' => '/index.php'],
    ['name' => 'Services', 'url' => '/services.php'],
];

// ItemList schema for search engines, built from the same services.
// Each item is a Service object with its provider and area served.
// Each service links to the contact form, the same destination as
// the "Get This Service" button on its card.
$services = get_services();
$serviceItems = [];
$pos = 1;
foreach ($services as $service) {
    $serviceObj = [
        '@type'      => 'Service',
        'name'       => (string) $service['title'],
        'provider'   => ['@id' => SITE_URL . '/#faiq-imran'],
        'areaServed' => [
            ['@type' => 'City', 'name' => 'Jhang'],
            ['@type' => 'State', 'name' => 'Punjab'],
            ['@type' => 'Country', 'name' => 'Pakistan'],
        ],
        'url' => SITE_URL . '/contact.php?service=' . urlencode((string) $service['title']),
    ];
    $serviceDescription = trim((string) ($service['description'] ?? ''));
    if ($serviceDescription !== '') {
        $serviceObj['description'] = $serviceDescription;
    }
    $serviceItems[] = [
        '@type'    => 'ListItem',
        'position' => $pos++,
        'item'     => $serviceObj,
    ];
}
if (!empty($serviceItems)) {
    $page_schema_extra = [
        '@type'           => 'ItemList',
        'itemListElement' => $serviceItems,
    ];
}
require __DIR__ . '/includes/header.php';
?>

<section class="py-5">
    <div class="container">
        <h1 class="section-title text-center">My <span class="accent">Services</span></h1>
        <p class="text-center section-lead mb-5">What I can build for your business.</p>

        <?php if (empty($services)): ?>
            <p class="text-center" style="color:var(--silver);">No services to show yet. Please check back soon.</p>
        <?php else: ?>
            <div class="row g-4">
                <?php foreach ($services as $service): ?>
                    <div class="col-md-6 col-lg-4">
                        <article class="fp-card">
                            <div class="fp-card-img-wrap">
                                <?php if (!empty($service['ribbon_text'])): ?>
                                    <div class="card-ribbon"<?= !empty($service['ribbon_color']) ? ' style="background:' . e($service['ribbon_color']) . '"' : '' ?>><?= e($service['ribbon_text']) ?></div>
                                <?php endif; ?>
                                <?php if (!empty($service['cover_path'])): ?>
                                    <img class="fp-card-img" src="/<?= e(ltrim($service['cover_path'], '/')) ?>" alt="<?= e($service['title']) ?>" loading="lazy">
                                <?php else: ?>
                                    <div class="fp-card-img d-flex align-items-center justify-content-center" style="background:linear-gradient(140deg,#1E293B,#0F172A);color:#6EE7B7;font-family:var(--font-head);font-size:1.4rem;"><?= e($service['title']) ?></div>
                                <?php endif; ?>
                            </div>
                            <div class="fp-card-body">
                                <h3><?= e($service['title']) ?></h3>
                                <?php if (!empty($service['description'])): ?>
                                    <p><?= e($service['description']) ?></p>
                                <?php endif; ?>
                                <?php
                                $features = array_filter(array_map('trim', explode("\n", (string) ($service['features'] ?? ''))));
                                if (!empty($features)):
                                ?>
                                    <ul class="mb-3" style="color:var(--silver);padding-left:20px;">
                                        <?php foreach ($features as $feature): ?>
                                            <li><?= e($feature) ?></li>
                                        <?php endforeach; ?>
                                    </ul>
                                <?php endif; ?>
                                <div class="fp-card-actions">
                                    <a href="/contact.php?service=<?= e(urlencode($service['title'])) ?>" class="btn btn-emerald btn-sm">Get This Service</a>
                                </div>
                            </div>
                        </article>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <div class="text-center mt-5">
            <p style="color:var(--silver);">Not sure what you need? Tell me about your business and I will suggest the right option.</p>
            <a href="/contact.php" class="btn btn-emerald">Contact Me</a>
        </div>
    </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
