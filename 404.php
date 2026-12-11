<?php
/**
 * Faiq Imran Portfolio — 404 page.
 *
 * Served for missing URLs through "ErrorDocument 404 /404.php"
 * in .htaccess. The page is noindex so search engines never
 * list it.
 */

declare(strict_types=1);

$page_title       = 'Page Not Found';
$page_description = 'The page you are looking for does not exist on Faiq Imran\'s portfolio website.';
$page_robots      = 'noindex, follow';

http_response_code(404);
require __DIR__ . '/includes/header.php';
?>

<section class="py-5">
    <div class="container text-center">
        <h1 class="section-title">Page <span class="accent">Not Found</span></h1>
        <p class="section-lead mb-4">Sorry, the page you are looking for does not exist or was moved.</p>
        <div class="d-flex flex-wrap justify-content-center gap-3">
            <a href="/index.php" class="btn btn-emerald">Back to Home</a>
            <a href="/projects.php" class="btn btn-outline-light">View Projects</a>
            <a href="/tools.php" class="btn btn-outline-light">Free Tools</a>
            <a href="/contact.php" class="btn btn-outline-light">Contact Me</a>
        </div>
    </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
