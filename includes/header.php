<?php
/**
 * Faiq Imran Portfolio — Public layout header.
 *
 * Expects $page_title (optional) to be set before including.
 * Optional per-page SEO overrides:
 *   $page_description — meta description (defaults to SEO setting)
 *   $page_canonical   — canonical URL (defaults to SITE_URL + path)
 *   $page_og_image    — per-page Open Graph / Twitter image path, relative
 *                        to the site root (defaults to the site logo)
 *   $page_breadcrumbs — [['name' => ..., 'url' => ...], ...] for JSON-LD
 *   $page_schema_extra — one extra schema object added to the JSON-LD graph
 *   $page_robots      — robots meta (default "index, follow")
 *
 * Navbar links point to the home-page sections (About, Skills,
 * Services) or to their own pages (Projects, Free Tools, Contact).
 * Mobile navigation is a right-side slide-in drawer.
 */
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/functions.php';
require_once __DIR__ . '/csrf.php';

$siteTitle = settings_get('site_title', 'Faiq Imran');
$seoTitle  = settings_get('seo_title', 'Faiq Imran | Full Stack Developer at Arcignite Solutions');
$pageTitle = ($page_title ?? '') !== '' ? $page_title . ' | Faiq Imran' : $seoTitle;
$current   = basename($_SERVER['SCRIPT_NAME'] ?? '');

$defaultDescription = (string) settings_get(
    'seo_description',
    'Portfolio of Faiq Imran, a full stack developer from Jhang, Punjab. Websites, POS systems and business software, plus free online tools.'
);
$pageDescription = trim((string) ($page_description ?? ''));
if ($pageDescription === '') {
    $pageDescription = $defaultDescription;
}

// Canonical: SITE_URL + clean path (no query string).
$canonicalPath = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
if (!is_string($canonicalPath) || $canonicalPath === '') {
    $canonicalPath = '/index.php';
}
if ($canonicalPath === '/') {
    $canonicalPath = '/index.php';
}
$pageCanonical = trim((string) ($page_canonical ?? ''));
if ($pageCanonical === '') {
    $pageCanonical = SITE_URL . $canonicalPath;
}

$pageRobots = trim((string) ($page_robots ?? 'index, follow'));
$logoPath   = trim((string) settings_get('logo_path', ''));
$logoUrl    = $logoPath !== '' ? '/' . ltrim($logoPath, '/') : '/assets/img/logo.webp';
$ogImagePath = trim((string) ($page_og_image ?? ''));
$ogImage    = $ogImagePath !== '' ? SITE_URL . '/' . ltrim($ogImagePath, '/') : SITE_URL . $logoUrl;
$contactEmail = (string) settings_get('contact_email', 'faiqimran437@gmail.com');
$contactPhone = (string) settings_get('contact_phone', '03188697700');
$officeAddress = (string) settings_get('office_address', 'Arsalan Street, Jhang, Punjab, Pakistan');
$socials = social_links();

// JSON-LD: Person schema for Faiq Imran on every page.
$jsonLd = [
    '@context' => 'https://schema.org',
    '@graph'   => [
        [
            '@type'       => 'Person',
            '@id'         => SITE_URL . '/#faiq-imran',
            'name'        => 'Faiq Imran',
            'url'         => SITE_URL,
            'image'       => $ogImage,
            'jobTitle'    => 'Full Stack Developer at Arcignite Solutions',
            'worksFor'    => [
                '@type' => 'Organization',
                'name'  => 'Arcignite Solutions',
                'url'   => 'https://arcignite.com/',
            ],
            'email'       => $contactEmail,
            'telephone'   => $contactPhone,
            'address'     => [
                '@type'           => 'PostalAddress',
                'addressLocality' => 'Jhang',
                'addressRegion'   => 'Punjab',
                'addressCountry'  => 'PK',
            ],
            'sameAs' => array_values($socials),
        ],
        [
            '@type' => 'WebSite',
            '@id'   => SITE_URL . '/#website',
            'url'   => SITE_URL,
            'name'  => 'Faiq Imran',
            'author' => ['@id' => SITE_URL . '/#faiq-imran'],
        ],
    ],
];

if (!empty($page_breadcrumbs) && is_array($page_breadcrumbs)) {
    $items = [];
    $pos   = 1;
    foreach ($page_breadcrumbs as $crumb) {
        $items[] = [
            '@type'    => 'ListItem',
            'position' => $pos++,
            'name'     => (string) ($crumb['name'] ?? ''),
            'item'     => SITE_URL . (string) ($crumb['url'] ?? '/'),
        ];
    }
    $jsonLd['@graph'][] = [
        '@type'           => 'BreadcrumbList',
        'itemListElement' => $items,
    ];
}

if (!empty($page_schema_extra) && is_array($page_schema_extra)) {
    if (isset($page_schema_extra[0]) && is_array($page_schema_extra[0])) {
        foreach ($page_schema_extra as $node) {
            $jsonLd['@graph'][] = $node;
        }
    } else {
        $jsonLd['@graph'][] = $page_schema_extra;
    }
}

$jsonLdText = json_encode($jsonLd, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
if ($jsonLdText === false) {
    $jsonLdText = '';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($pageTitle) ?></title>
    <meta name="description" content="<?= e($pageDescription) ?>">
    <meta name="robots" content="<?= e($pageRobots) ?>">
    <link rel="canonical" href="<?= e($pageCanonical) ?>">
    <meta name="theme-color" content="#0F172A">
    <link rel="icon" type="image/webp" href="<?= e($logoUrl) ?>">
    <meta property="og:type" content="website">
    <meta property="og:site_name" content="Faiq Imran">
    <meta property="og:title" content="<?= e($pageTitle) ?>">
    <meta property="og:description" content="<?= e($pageDescription) ?>">
    <meta property="og:url" content="<?= e($pageCanonical) ?>">
    <meta property="og:image" content="<?= e($ogImage) ?>">
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="<?= e($pageTitle) ?>">
    <meta name="twitter:description" content="<?= e($pageDescription) ?>">
    <meta name="twitter:image" content="<?= e($ogImage) ?>">
    <?php if ($jsonLdText !== ''): ?>
    <script type="application/ld+json"><?= $jsonLdText ?></script>
    <?php endif; ?>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH" crossorigin="anonymous">
    <link rel="stylesheet" href="/assets/css/style.css">
</head>
<body>
<header>
    <nav class="navbar navbar-expand-lg navbar-dark fp-navbar fixed-top" id="mainNavbar">
        <div class="container">
            <a class="navbar-brand d-flex align-items-center" href="/index.php">
                <span class="logo-circle"><img src="<?= e($logoUrl) ?>" alt="Faiq Imran logo" width="44" height="44"></span>
                <span class="brand-stack"><span class="brand-text">Faiq Imran</span><span class="brand-sub">Full Stack Developer</span></span>
            </a>
            <button class="navbar-toggler" type="button" id="drawerOpenBtn" aria-controls="mobileDrawer" aria-expanded="false" aria-label="Open navigation menu">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="mainNav">
                <ul class="navbar-nav ms-auto mb-2 mb-lg-0">
                    <li class="nav-item"><a class="nav-link<?= $current === 'index.php' ? ' active' : '' ?>" href="/index.php">Home</a></li>
                    <li class="nav-item"><a class="nav-link" href="/index.php#about">About</a></li>
                    <li class="nav-item"><a class="nav-link" href="/index.php#skills">Skills</a></li>
                    <li class="nav-item"><a class="nav-link<?= in_array($current, ['projects.php', 'project.php'], true) ? ' active' : '' ?>" href="/projects.php">Projects</a></li>
                    <li class="nav-item"><a class="nav-link" href="/index.php#services">Services</a></li>
                    <li class="nav-item"><a class="nav-link<?= in_array($current, ['tools.php', 'tool.php'], true) ? ' active' : '' ?>" href="/tools.php">Free Tools</a></li>
                    <li class="nav-item"><a class="nav-link<?= $current === 'faq.php' ? ' active' : '' ?>" href="/faq.php">FAQs</a></li>
                    <li class="nav-item"><a class="nav-link<?= $current === 'contact.php' ? ' active' : '' ?>" href="/contact.php">Contact</a></li>
                </ul>
                <a href="/index.php#contact" class="btn btn-emerald ms-lg-3">Hire Me</a>
            </div>
        </div>
    </nav>
</header>

<!-- Mobile drawer: right-side slide-in menu (phone only). -->
<div class="fp-drawer-backdrop" id="drawerBackdrop" hidden></div>
<aside class="fp-drawer" id="mobileDrawer" aria-label="Navigation menu" aria-hidden="true">
    <div class="fp-drawer-head">
        <span class="fp-drawer-title">Faiq Imran</span>
        <button type="button" class="fp-drawer-close" id="drawerCloseBtn" aria-label="Close navigation menu">&times;</button>
    </div>
    <nav class="fp-drawer-nav">
        <a href="/index.php"<?= $current === 'index.php' ? ' class="active"' : '' ?>>Home</a>
        <a href="/index.php#about">About</a>
        <a href="/index.php#skills">Skills</a>
        <a href="/projects.php"<?= in_array($current, ['projects.php', 'project.php'], true) ? ' class="active"' : '' ?>>Projects</a>
        <a href="/index.php#services">Services</a>
        <a href="/tools.php"<?= in_array($current, ['tools.php', 'tool.php'], true) ? ' class="active"' : '' ?>>Free Tools</a>
        <a href="/faq.php"<?= $current === 'faq.php' ? ' class="active"' : '' ?>>FAQs</a>
        <a href="/contact.php"<?= $current === 'contact.php' ? ' class="active"' : '' ?>>Contact</a>
        <?php
        $drawerCv = (string) settings_get('cv_path', 'assets/cv/Faiq_Imran_CV_Enhanced.pdf');
        if ($drawerCv !== '' && is_file(__DIR__ . '/../' . $drawerCv)):
        ?>
            <a href="/<?= e(ltrim($drawerCv, '/')) ?>" download>Download CV</a>
        <?php endif; ?>
        <a href="/index.php#contact" class="btn btn-emerald mt-3">Hire Me</a>
    </nav>
</aside>

<main class="fp-main">
