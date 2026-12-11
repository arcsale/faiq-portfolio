<?php
/**
 * Faiq Imran Portfolio — Home page.
 *
 * Order: welcome screen (2 seconds), hero slider, Welcome,
 * About, Skills, Projects, Services, Free Tools, Contact.
 *
 * Hero: rotating banner backgrounds (logo slide first, then the
 * active CMS banners) with one fixed overlay on top: logo,
 * greeting, heading, intro and three buttons (View Projects,
 * Contact Me, Download CV) that never move while the backgrounds
 * crossfade. Logo slide shows 1.5 seconds, other banners 2.5
 * seconds each; Emerald arrows and dots, pause on hover or
 * touch. The slider starts only after the welcome screen
 * finishes (see assets/js/main.js).
 */

declare(strict_types=1);

$page_title       = 'Home';
$page_description = 'Portfolio of Faiq Imran, a full stack developer from Jhang, Punjab. Websites, POS systems and business software, plus free online tools.';
require __DIR__ . '/includes/header.php';

$banners  = get_banners();
$skills   = get_skills();
$projects = get_projects();
$services = get_services();
$tools    = get_tools();

$welcomeHeading = (string) settings_get('welcome_heading', 'Welcome to My Portfolio');
$welcomeText    = (string) settings_get('welcome_text', '');
$aboutHeading   = (string) settings_get('about_heading', 'About Me');
$aboutText      = (string) settings_get('about_text', '');
$aboutPhoto     = (string) settings_get('about_photo', '');
$cvPath         = (string) settings_get('cv_path', 'assets/cv/Faiq_Imran_CV_Enhanced.pdf');
$contactEmail   = (string) settings_get('contact_email', '');
$contactWhatsapp = (string) settings_get('contact_whatsapp', '');
$waNumber       = wa_number($contactWhatsapp);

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

/** Card image: the stored image, or a branded fallback block. */
$cardImage = static function (?string $path, string $alt): string {
    if ($path !== null && trim($path) !== '') {
        return '<img class="fp-card-img" src="/' . e(ltrim($path, '/')) . '" alt="' . e($alt) . '" loading="lazy">';
    }
    return '<div class="fp-card-img d-flex align-items-center justify-content-center" style="background:linear-gradient(140deg,#1E293B,#0F172A);color:#6EE7B7;font-family:var(--font-head);font-size:1.4rem;">' . e($alt) . '</div>';
};
?>

<!-- Welcome screen: full screen, logo, name, title. Stays 2 seconds. -->
<div class="welcome-screen" id="welcomeScreen" role="status" aria-label="Welcome">
    <div class="welcome-logo"><img src="/assets/img/logo.webp" alt="Faiq Imran logo"></div>
    <div class="welcome-name">Welcome</div>
    <div class="welcome-name" style="margin-top:0;">Faiq Imran</div>
    <p class="welcome-title">Full Stack Developer at Arcignite Solutions</p>
    <div class="welcome-line" aria-hidden="true"></div>
</div>

<!-- Hero: rotating banner backgrounds with one fixed overlay.
     The overlay (logo, greeting, heading, intro, 3 buttons)
     never moves while the backgrounds crossfade behind it.
     Slide 1 is the logo slide (navy + emerald glow); the other
     slides are the active CMS banners. -->
<?php
$bgBanners = array_values(array_filter($banners, static function ($b): bool {
    return !empty($b['photo_path']);
}));
$totalSlides = 1 + count($bgBanners);
?>
<section class="hero-slider" aria-label="Featured">
    <div class="hero-slide hero-slide-logo active">
        <figure class="hero-gallery-frame hero-gallery-left">
            <img src="/assets/img/gallery-suit.jpg" alt="" loading="lazy">
        </figure>
        <figure class="hero-gallery-frame hero-gallery-right-top">
            <img src="/assets/img/gallery-bench.jpg" alt="" loading="lazy">
        </figure>
        <figure class="hero-gallery-frame hero-gallery-right-bottom">
            <img src="/assets/img/gallery-avatar.jpg" alt="" loading="lazy">
        </figure>
        <?php
        // Welcome-slide project frames: the same four projects as
        // the cards below, each linking to its detail page exactly
        // like the cards do. Position is fixed per slug, so the
        // layout never depends on the database order.
        $galleryProjects = [
            'arcsale'           => 'hero-gallery-left-top',
            'jhang-elite-club'  => 'hero-gallery-left-bottom',
            'decodeslab-task-1' => 'hero-gallery-right-topmost',
            'decodeslab-task-2' => 'hero-gallery-right-bottommost',
        ];
        $projectsBySlug = [];
        foreach ($projects as $p) {
            $projectsBySlug[(string) $p['slug']] = $p;
        }
        foreach ($galleryProjects as $slug => $posClass):
            $gp = $projectsBySlug[$slug] ?? null;
            if ($gp === null || empty($gp['cover_path'])) {
                continue;
            }
        ?>
        <a class="hero-gallery-frame hero-gallery-project <?= $posClass ?>" href="/project.php?slug=<?= e($gp['slug']) ?>" aria-label="<?= e($gp['title']) ?> - View Project">
            <img src="/<?= e(ltrim((string) $gp['cover_path'], '/')) ?>" alt="" loading="lazy">
        </a>
        <?php endforeach; ?>
    </div>
    <?php foreach ($bgBanners as $i => $banner): ?>
        <div class="hero-slide hero-slide-bg" aria-hidden="true">
            <img src="/<?= e(ltrim($banner['photo_path'], '/')) ?>" alt=""<?= $i > 0 ? ' loading="lazy"' : '' ?>>
        </div>
    <?php endforeach; ?>
    <div class="hero-scrim" aria-hidden="true"></div>
    <div class="hero-overlay">
        <div class="hero-overlay-logo"><img src="/assets/img/logo.webp" alt="Faiq Imran logo"></div>
        <p class="hero-greeting">Assalamualaikum, and welcome</p>
        <h1><?= e($welcomeHeading) ?></h1>
        <div class="hero-divider" aria-hidden="true"></div>
        <p class="hero-intro">I am Faiq Imran, a full stack developer from Jhang, Punjab. I build modern websites, POS systems and business software that help real businesses grow. Take a look at my work below.</p>
    </div>
    <?php if ($totalSlides > 1): ?>
        <button type="button" class="hero-arrow hero-prev" aria-label="Previous banner">&#8249;</button>
        <button type="button" class="hero-arrow hero-next" aria-label="Next banner">&#8250;</button>
        <div class="hero-dots"></div>
    <?php endif; ?>
</section>

<!-- CTA bar: sits below the banner, never overlapping it. The
     buttons are centred here, clear of the fixed chat button
     (bottom-left) and scroll button (bottom-right). -->
<div class="hero-cta-bar">
    <a href="/projects.php" class="btn btn-emerald">View Projects</a>
    <a href="/contact.php" class="btn btn-outline-emerald">Contact Me</a>
    <?php if ($cvPath !== '' && is_file(__DIR__ . '/' . $cvPath)): ?>
        <a href="/<?= e(ltrim($cvPath, '/')) ?>" class="btn btn-outline-ice" download>Download CV</a>
    <?php endif; ?>
</div>

<!-- Welcome section -->
<section class="py-5">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-lg-8 text-center reveal">
                <h2 class="section-title"><?= e($welcomeHeading) ?></h2>
                <?php if ($welcomeText !== ''): ?>
                    <p class="lead mt-3" style="color:var(--silver);"><?= e($welcomeText) ?></p>
                <?php endif; ?>
            </div>
        </div>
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
                <div class="d-flex flex-wrap gap-2 mt-4">
                    <?php if ($cvPath !== '' && is_file(__DIR__ . '/' . $cvPath)): ?>
                        <a href="/<?= e(ltrim($cvPath, '/')) ?>" class="btn btn-emerald" download>Download CV</a>
                    <?php endif; ?>
                    <a href="/contact.php" class="btn btn-midnight">Contact Me</a>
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
        <?php foreach (group_skills($skills) as $group): ?>
            <h3 class="skill-group-title"><?= e($group['label']) ?> <span class="skill-group-count"><?= count($group['skills']) ?> skills</span></h3>
            <div class="row g-3 mb-4">
                <?php foreach ($group['skills'] as $skill): ?>
                    <?php [$badgeText, $badgeBg, $badgeFg] = skill_badge($skill['name']); ?>
                    <?php $tagline = skill_tagline($skill['name']); ?>
                    <div class="col-12 col-md-6 col-lg-4 reveal">
                        <div class="skill-card">
                            <?php if (!empty($skill['icon_path'])): ?>
                                <img class="skill-icon" src="/<?= e(ltrim($skill['icon_path'], '/')) ?>" alt="<?= e($skill['name']) ?> icon" loading="lazy">
                            <?php else: ?>
                                <span class="skill-badge" style="background:<?= e($badgeBg) ?>;color:<?= e($badgeFg) ?>"><?= e($badgeText) ?></span>
                            <?php endif; ?>
                            <div class="skill-body">
                                <div class="skill-head">
                                    <h3><?= e($skill['name']) ?></h3>
                                    <?php if ((int) $skill['level_percent'] > 0): ?>
                                        <span class="skill-pct"><?= (int) $skill['level_percent'] ?>%</span>
                                    <?php endif; ?>
                                </div>
                                <?php if ($tagline !== ''): ?>
                                    <p class="skill-tag"><?= e($tagline) ?></p>
                                <?php endif; ?>
                                <?php if ((int) $skill['level_percent'] > 0): ?>
                                    <div class="skill-bar" role="img" aria-label="<?= e($skill['name']) ?> skill level <?= (int) $skill['level_percent'] ?> percent">
                                        <span style="width:<?= (int) $skill['level_percent'] ?>%"></span>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endforeach; ?>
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
                <div class="col-md-6 col-lg-3 reveal">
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
        <div class="text-center mt-4">
            <a href="/projects.php" class="btn btn-midnight">View All Projects</a>
        </div>
    </div>
</section>
<?php endif; ?>

<!-- Services section -->
<?php if (!empty($services)): ?>
<section class="py-5" id="services">
    <div class="container">
        <h2 class="section-title text-center mb-2">My <span class="accent">Services</span></h2>
        <p class="text-center section-lead mb-5">What I can build for your business.</p>
        <div class="row g-4">
            <?php foreach ($services as $service): ?>
                <div class="col-md-6 col-lg-4 reveal">
                    <article class="fp-card">
                        <div class="fp-card-img-wrap">
                            <?= $ribbon($service['ribbon_text'] ?? null, $service['ribbon_color'] ?? null) ?>
                            <?= $cardImage($service['cover_path'] ?? null, $service['title']) ?>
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
    </div>
</section>
<?php endif; ?>

<!-- Free Tools section -->
<?php if (!empty($tools)): ?>
<section class="py-5 section-light" id="tools">
    <div class="container">
        <h2 class="section-title text-center mb-2">Free <span class="accent">Tools</span></h2>
        <p class="text-center section-lead mb-5">Free online tools. No sign up, just open and use.</p>
        <div class="row g-4">
            <?php foreach ($tools as $tool): ?>
                <div class="col-md-6 col-lg-3 reveal">
                    <article class="fp-card">
                        <div class="fp-card-img-wrap">
                            <?= $ribbon($tool['ribbon_text'] ?? null, $tool['ribbon_color'] ?? null) ?>
                            <a href="/tool.php?slug=<?= e($tool['slug']) ?>" aria-label="<?= e($tool['title']) ?>">
                                <?= $cardImage($tool['cover_path'] ?? null, $tool['title']) ?>
                            </a>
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
        <div class="text-center mt-4">
            <a href="/tools.php" class="btn btn-midnight">View All Tools</a>
        </div>
    </div>
</section>
<?php endif; ?>

<!-- Contact teaser -->
<section class="py-5" id="contact">
    <div class="container">
        <div class="form-card text-center reveal">
            <h2 class="section-title">Have a Project in Mind?</h2>
            <p class="mt-3" style="color:var(--silver);">Tell me about your idea and I will get back to you.</p>
            <div class="d-flex flex-wrap justify-content-center gap-2 mt-3">
                <a href="/contact.php" class="btn btn-emerald btn-lg">Contact Me</a>
                <?php if ($waNumber !== ''): ?>
                    <a href="https://wa.me/<?= e($waNumber) ?>" class="btn btn-outline-emerald btn-lg" target="_blank" rel="noopener"><svg class="btn-icon" viewBox="0 0 24 24" fill="currentColor" role="img" aria-label="WhatsApp"><path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 01-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 01-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 012.893 6.994c-.003 5.45-4.437 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0012.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 005.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893a11.821 11.821 0 00-3.48-8.413Z"/></svg>WhatsApp</a>
                <?php endif; ?>
                <?php if ($contactEmail !== ''): ?>
                    <a href="mailto:<?= e($contactEmail) ?>" class="btn btn-outline-emerald btn-lg"><svg class="btn-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" role="img" aria-label="Email"><rect x="2" y="4" width="20" height="16" rx="2" ry="2"/><path d="m22 7-10 6L2 7"/></svg>Email Me</a>
                <?php endif; ?>
            </div>
        </div>
    </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
