<?php
/**
 * Faiq Imran Portfolio — Home page.
 *
 * Single scrolling page, exactly like the "Faiq Imran Portfolio
 * Preview": welcome screen (2 seconds), hero track slider
 * (banner-1, banner-2, HTML welcome slide with gallery tree),
 * then About, Skills, Projects, Services, Free Tools, Contact
 * and the footer. No separate Welcome section: the welcome
 * content lives in hero slide 3 only.
 *
 * Hero: 3 slides, crossfade only, no fixed overlay, no scrim.
 * Slides 1 and 2 are the first two active CMS banners (seeded as
 * the v2 banner images, which carry their text baked in); slide 3
 * is the HTML welcome slide. Dwell times 4500 / 3500 / 6500 ms.
 * The slider starts only after the welcome screen finishes
 * (see assets/js/main.js).
 *
 * The standalone pages (about.php, projects.php, services.php,
 * tools.php, contact.php, faq.php) still exist for direct links
 * and SEO; the home page is the preview's single page.
 */

declare(strict_types=1);

$page_title       = 'Home';
$page_description = 'Portfolio of Faiq Imran, a full stack developer from Jhang, Punjab. Websites, POS systems and business software, plus free online tools.';
$loadToolLibs     = true; // Home toolbox needs the PDF/QR browser libraries (see footer).
require __DIR__ . '/includes/header.php';

$banners  = get_banners();
$skills   = get_skills();
$projects = get_projects();
$services = get_services();
$tools    = get_tools();

$welcomeHeading  = (string) settings_get('welcome_heading', 'Welcome to My Portfolio');
$welcomeText     = (string) settings_get('welcome_text', '');
if ($welcomeText === '') {
    $welcomeText = 'Hi, I am Faiq Imran, a full stack developer from Jhang, Punjab. I build modern websites, POS systems and business software that help real businesses grow. Take a look at my work below.';
}
$aboutHeading    = (string) settings_get('about_heading', 'About Me');
$aboutText       = (string) settings_get('about_text', '');
$aboutPhoto      = (string) settings_get('about_photo', '');
$cvPath          = (string) settings_get('cv_path', 'assets/cv/Faiq_Imran_CV_Enhanced.pdf');
$contactEmail    = (string) settings_get('contact_email', '');
$contactWhatsapp = (string) settings_get('contact_whatsapp', '');
$officeAddress   = (string) settings_get('office_address', 'Arsalan Street, Jhang, Punjab, Pakistan');
$waNumber        = wa_number($contactWhatsapp);
$socials         = social_links();
$linkedinUrl     = $socials['LinkedIn'] ?? '';
$linkedinShort   = $linkedinUrl !== '' ? (string) preg_replace('#^https?://(www\.)?#', '', $linkedinUrl) : '';
$mapsUrl         = 'https://www.google.com/maps/search/?api=1&query=' . urlencode($officeAddress);
$captcha         = captcha_question();

/** Render one card ribbon (empty string when no ribbon text). */
$ribbon = static function (?string $text, ?string $color, bool $diagonal = false): string {
    if ($text === null || trim($text) === '') {
        return '';
    }
    $style = '';
    if ($color !== null && trim($color) !== '') {
        $style = ' style="background:' . e(trim($color)) . '"';
    }
    $class = $diagonal ? 'card-ribbon card-ribbon--diagonal' : 'card-ribbon';
    return '<div class="' . $class . '"' . $style . '>' . e($text) . '</div>';
};

/** Card image: the stored image, or a branded fallback block. */
$cardImage = static function (?string $path, string $alt, string $extraClass = ''): string {
    $class = 'fp-card-img' . ($extraClass !== '' ? ' ' . $extraClass : '');
    if ($path !== null && trim($path) !== '') {
        return '<img class="' . $class . '" src="/' . e(ltrim($path, '/')) . '" alt="' . e($alt) . '" loading="lazy">';
    }
    return '<div class="' . $class . ' d-flex align-items-center justify-content-center" style="background:linear-gradient(140deg,#1E293B,#0F172A);color:#6EE7B7;font-family:var(--font-head);font-size:1.4rem;">' . e($alt) . '</div>';
};

/** Skill level label from the percentage (preview rule). */
$levelLabel = static function (int $pct): string {
    if ($pct >= 90) {
        return 'Expert';
    }
    if ($pct >= 85) {
        return 'Advanced';
    }
    return 'Proficient';
};

/** Hero photo slides: the first two active CMS banners, falling back
    to the v2 banner images. */
$bgBanners = array_values(array_filter($banners, static function ($b): bool {
    return !empty($b['photo_path']);
}));
$heroPhotos = array_slice(array_map(static function ($b): string {
    return '/' . ltrim((string) $b['photo_path'], '/');
}, $bgBanners), 0, 2);
foreach (['/assets/img/banner-1.webp', '/assets/img/banner-2.webp'] as $i => $def) {
    if (!isset($heroPhotos[$i])) {
        $heroPhotos[$i] = $def;
    }
}
$heroAlts = [
    'Faiq Imran, Full Stack Developer at Arcignite Solutions. I build modern websites, POS systems and business software that help businesses grow.',
    'I Build Websites That Work. From POS systems to membership websites, I turn ideas into real working software for real businesses.',
];

/** Welcome-slide gallery tree: five framed pictures. */
$projectsBySlug = [];
foreach ($projects as $p) {
    $projectsBySlug[(string) $p['slug']] = $p;
}
$webService = null;
foreach ($services as $s) {
    if (strtolower((string) $s['title']) === 'web development') {
        $webService = $s;
        break;
    }
}
$webCover = $webService !== null && !empty($webService['cover_path'])
    ? '/' . ltrim((string) $webService['cover_path'], '/')
    : '/assets/img/services/service-web.webp';

/** One tree frame: a link (section) or a button (project popup). */
$treeFrame = static function (string $img, string $label, string $href, ?string $projectSlug): string {
    $imgTag   = '<img src="' . e($img) . '" alt="" loading="lazy">';
    $labelTag = '<span class="hero-tree-label">' . e($label) . '</span>';
    if ($projectSlug !== null && $projectSlug !== '') {
        return '<button type="button" class="hero-tree-frame" data-project-modal="' . e($projectSlug) . '" aria-label="' . e($label) . ' - View Details">' . $imgTag . $labelTag . '</button>';
    }
    return '<a class="hero-tree-frame" href="' . e($href) . '">' . $imgTag . $labelTag . '</a>';
};

/** Project data for the detail popup (JS reads window.PROJECTS). */
$projectData = [];
foreach ($projects as $p) {
    $projectData[(string) $p['slug']] = [
        'title'       => (string) $p['title'],
        'cover'       => !empty($p['cover_path']) ? '/' . ltrim((string) $p['cover_path'], '/') : '',
        'description' => (string) ($p['description'] ?? $p['short_description'] ?? ''),
        'features'    => array_values(array_filter(array_map('trim', explode("\n", (string) ($p['features'] ?? ''))))),
        'tags'        => array_values(array_filter(array_map('trim', explode("\n", (string) ($p['tech_tags'] ?? ''))))),
        'live'        => (string) ($p['live_link'] ?? ''),
        'github'      => (string) ($p['github_link'] ?? ''),
    ];
}
$projectJson = json_encode($projectData, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE);
if ($projectJson === false) {
    $projectJson = '{}';
}
?>

<!-- Welcome screen: full screen, logo, name, title. Stays 2 seconds. -->
<div class="welcome-screen" id="welcomeScreen" role="status" aria-label="Welcome">
    <div class="welcome-logo"><img src="/assets/img/logo.webp" alt="Faiq Imran logo"></div>
    <div class="welcome-name">Welcome</div>
    <div class="welcome-name" style="margin-top:0;">Faiq Imran</div>
    <p class="welcome-title">Full Stack Developer at Arcignite Solutions</p>
    <div class="welcome-line" aria-hidden="true"></div>
</div>

<!-- Hero: 3-slide track (banner-1, banner-2, HTML welcome slide),
     crossfade only. No overlay, no scrim: the banner images show
     whole. The CTA glass bar sits over the bottom of the banner on
     desktop and becomes a full-width grid under it on phones. -->
<section class="hero" id="home" aria-label="Featured">
    <div class="hero-slider" id="heroSlider">
        <div class="hero-track">
            <div class="hero-slide hero-slide-img active">
                <img src="<?= e($heroPhotos[0]) ?>" alt="<?= e($heroAlts[0]) ?>">
            </div>
            <div class="hero-slide hero-slide-img" aria-hidden="true">
                <img src="<?= e($heroPhotos[1]) ?>" alt="<?= e($heroAlts[1]) ?>" loading="lazy">
            </div>
            <div class="hero-slide hero-slide-welcome" aria-hidden="true">
                <div class="hero-welcome-inner">
                    <div class="hero-welcome-logo"><img src="/assets/img/logo.webp" alt="Faiq Imran logo"></div>
                    <p class="hero-greeting">Assalamualaikum, and welcome</p>
                    <h1><?= e($welcomeHeading) ?></h1>
                    <div class="hero-divider" aria-hidden="true"></div>
                    <p class="hero-intro"><?= e($welcomeText) ?></p>
                </div>
                <div class="hero-tree" aria-label="Gallery">
                    <svg viewBox="0 0 300 600" preserveAspectRatio="xMidYMax slice" aria-hidden="true">
                        <path d="M150 600 C148 480 152 420 150 340 C148 260 150 200 150 120" stroke="#8B5E34" stroke-width="14" fill="none" stroke-linecap="round"/>
                        <path d="M150 380 C120 340 90 320 60 300" stroke="#8B5E34" stroke-width="9" fill="none" stroke-linecap="round"/>
                        <path d="M150 380 C180 340 210 320 240 300" stroke="#8B5E34" stroke-width="9" fill="none" stroke-linecap="round"/>
                        <path d="M150 280 C125 250 105 230 85 210" stroke="#8B5E34" stroke-width="7" fill="none" stroke-linecap="round"/>
                        <path d="M150 280 C175 250 195 230 215 210" stroke="#8B5E34" stroke-width="7" fill="none" stroke-linecap="round"/>
                        <path d="M150 190 C135 165 125 150 115 130" stroke="#8B5E34" stroke-width="6" fill="none" stroke-linecap="round"/>
                        <path d="M150 190 C165 165 175 150 185 130" stroke="#8B5E34" stroke-width="6" fill="none" stroke-linecap="round"/>
                        <circle cx="60" cy="300" r="5" fill="#FDE68A"/>
                        <circle cx="240" cy="300" r="5" fill="#6EE7B7"/>
                        <circle cx="85" cy="210" r="5" fill="#FDE68A"/>
                        <circle cx="215" cy="210" r="5" fill="#6EE7B7"/>
                        <circle cx="115" cy="130" r="5" fill="#FDE68A"/>
                        <circle cx="185" cy="130" r="5" fill="#6EE7B7"/>
                        <circle cx="150" cy="118" r="6" fill="#FDE68A"/>
                    </svg>
                    <div class="hero-tree-col">
                        <?= $treeFrame('/assets/img/gallery-suit.jpg', 'About Me', '#about', null) ?>
                        <?php if (isset($projectsBySlug['jhang-elite-club'])): ?>
                            <?= $treeFrame('/' . ltrim((string) $projectsBySlug['jhang-elite-club']['cover_path'], '/'), 'Jhang Elite Club', '', 'jhang-elite-club') ?>
                        <?php endif; ?>
                        <?= $treeFrame($webCover, 'Web Development', '#services', null) ?>
                    </div>
                    <div class="hero-tree-col">
                        <?php if (isset($projectsBySlug['arcsale'])): ?>
                            <?= $treeFrame('/' . ltrim((string) $projectsBySlug['arcsale']['cover_path'], '/'), 'ArcSale', '', 'arcsale') ?>
                        <?php endif; ?>
                        <?php if (isset($projectsBySlug['decodeslab-task-1'])): ?>
                            <?= $treeFrame('/' . ltrim((string) $projectsBySlug['decodeslab-task-1']['cover_path'], '/'), 'DecodeSlab Task 1', '', 'decodeslab-task-1') ?>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
        <button type="button" class="hero-arrow hero-prev" aria-label="Previous banner">&#8249;</button>
        <button type="button" class="hero-arrow hero-next" aria-label="Next banner">&#8250;</button>
        <div class="hero-dots"></div>
    </div>
    <div class="hero-cta-bar">
        <a href="#projects" class="btn btn-emerald">View Projects</a>
        <a href="#contact" class="btn btn-outline-emerald">Contact Me</a>
        <?php if ($cvPath !== '' && is_file(__DIR__ . '/' . $cvPath)): ?>
            <a href="/<?= e(ltrim($cvPath, '/')) ?>" class="btn btn-outline-ice" download>Download CV</a>
        <?php endif; ?>
    </div>
</section>

<!-- About section -->
<section class="py-5 section-light" id="about">
    <div class="container">
        <div class="row align-items-center g-5">
            <div class="col-md-5 text-center reveal">
                <?php if ($aboutPhoto !== ''): ?>
                    <img class="about-photo" src="/<?= e(ltrim($aboutPhoto, '/')) ?>" alt="Photo of Faiq Imran">
                <?php else: ?>
                    <div class="about-photo-placeholder mx-auto">Faiq Imran</div>
                <?php endif; ?>
            </div>
            <div class="col-md-7 reveal">
                <h2 class="section-title"><?= e($aboutHeading) ?></h2>
                <?php if ($aboutText !== ''): ?>
                    <p class="mt-3 about-text"><?= e($aboutText) ?></p>
                <?php endif; ?>
                <div class="about-facts">
                    <div class="about-fact"><strong>Role</strong><span>Full Stack Developer at Arcignite Solutions</span></div>
                    <div class="about-fact"><strong>Location</strong><span>Jhang, Punjab, Pakistan</span></div>
                    <div class="about-fact"><strong>Office</strong><span><?= e($officeAddress) ?></span></div>
                    <?php if ($contactEmail !== ''): ?>
                        <div class="about-fact"><strong>Email</strong><a href="mailto:<?= e($contactEmail) ?>"><?= e($contactEmail) ?></a></div>
                    <?php endif; ?>
                    <?php if ($contactWhatsapp !== ''): ?>
                        <div class="about-fact"><strong>WhatsApp</strong><a href="https://wa.me/<?= e($waNumber) ?>" target="_blank" rel="noopener"><?= e($contactWhatsapp) ?></a></div>
                    <?php endif; ?>
                    <?php if ($linkedinUrl !== ''): ?>
                        <div class="about-fact"><strong>LinkedIn</strong><a href="<?= e($linkedinUrl) ?>" target="_blank" rel="noopener"><?= e($linkedinShort !== '' ? $linkedinShort : 'Faiq Imran') ?></a></div>
                    <?php endif; ?>
                </div>
                <div class="d-flex flex-wrap gap-2 mt-4">
                    <?php if ($cvPath !== '' && is_file(__DIR__ . '/' . $cvPath)): ?>
                        <a href="/<?= e(ltrim($cvPath, '/')) ?>" class="btn btn-emerald" download>Download CV</a>
                    <?php endif; ?>
                    <a href="#projects" class="btn btn-midnight">See My Work</a>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Skills section -->
<?php if (!empty($skills)): ?>
<section class="py-5" id="skills">
    <div class="container">
        <h2 class="section-title text-center mb-2">My <span class="accent">Skills</span></h2>
        <p class="text-center section-lead mb-5">The tools and technologies I use every day to build real software.</p>
        <div class="skill-filters" role="group" aria-label="Filter skills">
            <button type="button" class="skill-filter active" data-filter="all" aria-pressed="true">All Skills</button>
            <button type="button" class="skill-filter" data-filter="Frontend" aria-pressed="false">Frontend</button>
            <button type="button" class="skill-filter" data-filter="Backend" aria-pressed="false">Backend</button>
            <button type="button" class="skill-filter" data-filter="Database" aria-pressed="false">Database</button>
        </div>
        <div class="skills-grid">
            <?php foreach ($skills as $skill): ?>
                <?php [$badgeText, $badgeBg, $badgeFg] = skill_badge($skill['name']); ?>
                <?php $pct = (int) $skill['level_percent']; ?>
                <div class="skill-card reveal" data-category="<?= e((string) ($skill['category'] ?? '')) ?>">
                    <?php if (!empty($skill['icon_path'])): ?>
                        <img class="skill-icon" src="/<?= e(ltrim($skill['icon_path'], '/')) ?>" alt="<?= e($skill['name']) ?> icon" loading="lazy">
                    <?php else: ?>
                        <span class="skill-badge" style="background:<?= e($badgeBg) ?>;color:<?= e($badgeFg) ?>"><?= e($badgeText) ?></span>
                    <?php endif; ?>
                    <div class="skill-body">
                        <div class="skill-head">
                            <h3><?= e($skill['name']) ?></h3>
                            <?php if ($pct > 0): ?>
                                <span class="skill-pct"><?= $pct ?>%</span>
                            <?php endif; ?>
                        </div>
                        <div class="skill-meta">
                            <span class="skill-chip"><?= e((string) ($skill['category'] ?? '')) ?></span>
                            <?php if ($pct > 0): ?>
                                <span class="skill-level"><?= e($levelLabel($pct)) ?></span>
                            <?php endif; ?>
                        </div>
                        <?php if ($pct > 0): ?>
                            <div class="skill-bar" role="img" aria-label="<?= e($skill['name']) ?> skill level <?= $pct ?> percent">
                                <span style="width:<?= $pct ?>%"></span>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>
<?php endif; ?>

<!-- Projects section -->
<?php if (!empty($projects)): ?>
<section class="py-5 section-light" id="projects">
    <div class="container">
        <h2 class="section-title text-center mb-2">My <span class="accent">Projects</span></h2>
        <p class="text-center section-lead mb-5">Real work I have built and shipped.</p>
        <div class="row g-4">
            <?php foreach ($projects as $project): ?>
                <div class="col-md-6 reveal">
                    <article class="fp-card">
                        <div class="fp-card-img-wrap">
                            <?= $ribbon($project['ribbon_text'] ?? null, $project['ribbon_color'] ?? null) ?>
                            <a href="/project.php?slug=<?= e($project['slug']) ?>" aria-label="<?= e($project['title']) ?>">
                                <?= $cardImage($project['cover_path'] ?? null, $project['title']) ?>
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
                                <button type="button" class="btn btn-emerald btn-sm" data-project-modal="<?= e($project['slug']) ?>">View Details</button>
                                <?php if (!empty($project['live_link'])): ?>
                                    <a href="<?= e($project['live_link']) ?>" class="btn btn-outline-emerald btn-sm" target="_blank" rel="noopener">Live Demo</a>
                                <?php endif; ?>
                            </div>
                        </div>
                    </article>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>
<?php endif; ?>

<!-- Services section -->
<?php if (!empty($services)): ?>
<section class="py-5 section-blue" id="services">
    <div class="container">
        <h2 class="section-title text-center mb-2">My <span class="accent">Services</span></h2>
        <p class="text-center section-lead mb-5">What I can build for your business.</p>
        <div class="row g-4">
            <?php foreach ($services as $service): ?>
                <div class="col-md-6 col-lg-4 reveal">
                    <article class="fp-card">
                        <div class="fp-card-img-wrap">
                            <?= $ribbon($service['ribbon_text'] ?? null, $service['ribbon_color'] ?? null) ?>
                            <?= $cardImage($service['cover_path'] ?? null, $service['title'], 'fp-card-img--service') ?>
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
                                <ul class="service-features">
                                    <?php foreach ($features as $feature): ?>
                                        <li><?= e($feature) ?></li>
                                    <?php endforeach; ?>
                                </ul>
                            <?php endif; ?>
                            <div class="fp-card-actions">
                                <a href="#contact" class="btn btn-emerald btn-sm">Get This Service</a>
                            </div>
                        </div>
                    </article>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>
<?php endif; ?>

<!-- Free Tools section -->
<?php if (!empty($tools)): ?>
<section class="py-5" id="tools">
    <div class="container">
        <h2 class="section-title text-center mb-2">Free <span class="accent">Tools</span></h2>
        <p class="text-center section-lead mb-5">Free online tools. No sign up, just open and use.</p>
        <div class="tools-grid">
            <?php foreach ($tools as $tool): ?>
                <article class="fp-card reveal">
                    <div class="fp-card-img-wrap">
                        <?= $ribbon($tool['ribbon_text'] ?? null, $tool['ribbon_color'] ?? null, true) ?>
                        <?= $cardImage($tool['cover_path'] ?? null, $tool['title']) ?>
                    </div>
                    <div class="fp-card-body">
                        <h3><?= e($tool['title']) ?></h3>
                        <?php if (!empty($tool['description'])): ?>
                            <p><?= e($tool['description']) ?></p>
                        <?php endif; ?>
                        <div class="fp-card-actions">
                            <button type="button" class="btn btn-emerald btn-sm" data-tool="<?= e($tool['slug']) ?>">Open Tool</button>
                        </div>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
        <?php require __DIR__ . '/includes/toolbox.php'; ?>
    </div>
</section>
<?php endif; ?>

<!-- Contact section -->
<section class="py-5 section-light" id="contact">
    <div class="container">
        <h2 class="section-title text-center mb-2">Contact <span class="accent">Me</span></h2>
        <p class="text-center section-lead mb-5">Have a project in mind, or a question? Send me a message and I will reply as soon as I can.</p>
        <div class="contact-grid">
            <div class="contact-cards reveal">
                <?php if ($contactWhatsapp !== ''): ?>
                    <a class="contact-card" href="https://wa.me/<?= e($waNumber) ?>" target="_blank" rel="noopener">
                        <span class="contact-card-icon contact-card-icon-whatsapp" aria-hidden="true">
                            <svg viewBox="0 0 24 24" fill="currentColor" role="img" aria-label="WhatsApp"><path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 01-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 01-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 012.893 6.994c-.003 5.45-4.437 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0012.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 005.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893a11.821 11.821 0 00-3.48-8.413Z"/></svg>
                        </span>
                        <span class="contact-card-text"><strong>WhatsApp</strong><span><?= e($contactWhatsapp) ?></span></span>
                    </a>
                <?php endif; ?>
                <?php if ($contactEmail !== ''): ?>
                    <a class="contact-card" href="mailto:<?= e($contactEmail) ?>">
                        <span class="contact-card-icon contact-card-icon-email" aria-hidden="true">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" role="img" aria-label="Email"><rect x="2" y="4" width="20" height="16" rx="2" ry="2"/><path d="m22 7-10 6L2 7"/></svg>
                        </span>
                        <span class="contact-card-text"><strong>Email Us</strong><span><?= e($contactEmail) ?></span></span>
                    </a>
                <?php endif; ?>
                <?php if ($linkedinUrl !== ''): ?>
                    <a class="contact-card" href="<?= e($linkedinUrl) ?>" target="_blank" rel="noopener">
                        <span class="contact-card-icon contact-card-icon-linkedin" aria-hidden="true">
                            <svg viewBox="0 0 24 24" fill="currentColor" role="img" aria-label="LinkedIn"><path d="M20.447 20.452h-3.554v-5.569c0-1.328-.027-3.037-1.852-3.037-1.853 0-2.136 1.445-2.136 2.939v5.667H9.351V9h3.414v1.561h.046c.477-.9 1.637-1.85 3.37-1.85 3.601 0 4.267 2.37 4.267 5.455v6.286zM5.337 7.433c-1.144 0-2.063-.926-2.063-2.065 0-1.138.92-2.063 2.063-2.063 1.14 0 2.064.925 2.064 2.063 0 1.139-.925 2.065-2.064 2.065zm1.782 13.019H3.555V9h3.564v11.452zM22.225 0H1.771C.792 0 0 .774 0 1.729v20.542C0 23.227.792 24 1.771 24h20.451C23.2 24 24 23.227 24 22.271V1.729C24 .774 23.2 0 22.225 0z"/></svg>
                        </span>
                        <span class="contact-card-text"><strong>LinkedIn</strong><span><?= e($linkedinShort) ?></span></span>
                    </a>
                <?php endif; ?>
                <a class="contact-card" href="<?= e($mapsUrl) ?>" target="_blank" rel="noopener">
                    <span class="contact-card-icon contact-card-icon-office" aria-hidden="true">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" role="img" aria-label="Office"><path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/><polyline points="9 22 9 12 15 12 15 22"/></svg>
                    </span>
                    <span class="contact-card-text"><strong>Office</strong><span><?= e($officeAddress) ?></span></span>
                </a>
            </div>
            <form method="post" action="/contact.php" class="form-card reveal" id="homeContactForm" data-min-delay="2500">
                <?= csrf_field() ?>
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label" for="hName">Your name *</label>
                        <input type="text" class="form-control" id="hName" name="name" maxlength="100" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="hEmail">Your email *</label>
                        <input type="email" class="form-control" id="hEmail" name="email" maxlength="150" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="hPhone">Phone (optional)</label>
                        <input type="tel" class="form-control" id="hPhone" name="phone" maxlength="20">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="hSubject">Subject *</label>
                        <input type="text" class="form-control" id="hSubject" name="subject" maxlength="150" required>
                    </div>
                    <div class="col-12">
                        <label class="form-label" for="hMessage">Message *</label>
                        <textarea class="form-control" id="hMessage" name="message" rows="5" required></textarea>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="hCaptcha">What is <?= e($captcha) ?>? *</label>
                        <input type="text" class="form-control" id="hCaptcha" name="captcha" inputmode="numeric" autocomplete="off" required>
                    </div>
                    <!-- Honeypot: hidden from people, bots fill it in. -->
                    <div class="col-12" style="position:absolute;left:-9999px;" aria-hidden="true">
                        <label for="hWebsite">Website</label>
                        <input type="text" id="hWebsite" name="website" tabindex="-1" autocomplete="off">
                    </div>
                    <div class="col-12">
                        <div class="d-flex flex-wrap gap-2">
                            <button type="submit" class="btn btn-emerald">Send Message</button>
                            <button type="button" class="btn btn-outline-emerald" id="waSend" data-wa="<?= e($waNumber) ?>">Send on WhatsApp</button>
                        </div>
                        <p class="contact-form-note" id="homeFormNote" role="status"></p>
                    </div>
                </div>
            </form>
        </div>
    </div>
</section>

<!-- Project detail popup: filled from window.PROJECTS by main.js. -->
<div class="project-modal" id="projectModal" role="dialog" aria-modal="true" aria-labelledby="projectModalTitle" hidden>
    <div class="project-modal-scrim" data-modal-close></div>
    <div class="project-modal-sheet">
        <button type="button" class="project-modal-close" data-modal-close aria-label="Close">&times;</button>
        <img class="project-modal-banner" id="projectModalBanner" src="" alt="">
        <div class="project-modal-body">
            <h3 id="projectModalTitle"></h3>
            <p id="projectModalDesc"></p>
            <ul class="project-modal-features" id="projectModalFeatures"></ul>
            <div class="tech-tags" id="projectModalTags"></div>
            <div class="project-modal-actions">
                <a href="#" class="btn btn-emerald" id="projectModalLive" target="_blank" rel="noopener">Live Demo</a>
                <a href="#" class="btn btn-outline-emerald" id="projectModalGithub" target="_blank" rel="noopener">GitHub</a>
            </div>
        </div>
    </div>
</div>
<script>
window.PROJECTS = <?= $projectJson ?>;
</script>

<?php require __DIR__ . '/includes/footer.php'; ?>
