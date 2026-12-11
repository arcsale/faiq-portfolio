<?php
/**
 * Faiq Imran Portfolio — About page.
 */

declare(strict_types=1);

$page_title       = 'About';
$page_description = 'About Faiq Imran, a full stack developer at Arcignite Solutions from Jhang, Punjab. Websites, POS systems and business software.';
$page_breadcrumbs = [
    ['name' => 'Home', 'url' => '/index.php'],
    ['name' => 'About', 'url' => '/about.php'],
];
require __DIR__ . '/includes/header.php';

$aboutHeading = (string) settings_get('about_heading', 'About Me');
$aboutText    = (string) settings_get('about_text', '');
$aboutPhoto   = (string) settings_get('about_photo', '');
$cvPath       = (string) settings_get('cv_path', 'assets/cv/Faiq_Imran_CV_Enhanced.pdf');
$skills       = get_skills();
?>

<section class="py-5">
    <div class="container">
        <div class="row align-items-center g-5">
            <div class="col-md-5 text-center">
                <?php if ($aboutPhoto !== ''): ?>
                    <img class="about-photo" src="/<?= e(ltrim($aboutPhoto, '/')) ?>" alt="Photo of Faiq Imran">
                <?php else: ?>
                    <div class="about-photo-placeholder mx-auto">Faiq Imran</div>
                <?php endif; ?>
            </div>
            <div class="col-md-7">
                <h1 class="section-title"><?= e($aboutHeading) ?></h1>
                <?php if ($aboutText !== ''): ?>
                    <p class="mt-3 about-text" style="color:var(--silver);"><?= e($aboutText) ?></p>
                <?php endif; ?>
                <ul class="mt-3" style="color:var(--silver);">
                    <li><strong style="color:var(--ice);">Role:</strong> Full Stack Developer at Arcignite Solutions</li>
                    <li><strong style="color:var(--ice);">Based in:</strong> Jhang, Punjab, Pakistan</li>
                    <li><strong style="color:var(--ice);">Internship:</strong> Full Stack Development, DecodeSlab (remote)</li>
                </ul>
                <div class="d-flex flex-wrap gap-2 mt-4">
                    <?php if ($cvPath !== '' && is_file(__DIR__ . '/' . $cvPath)): ?>
                        <a href="/<?= e(ltrim($cvPath, '/')) ?>" class="btn btn-emerald" download>Download CV</a>
                    <?php endif; ?>
                    <a href="/projects.php" class="btn btn-outline-emerald">View My Projects</a>
                    <a href="/contact.php" class="btn btn-outline-emerald">Contact Me</a>
                </div>
            </div>
        </div>
    </div>
</section>

<?php if (!empty($skills)): ?>
<section class="py-5 section-light">
    <div class="container">
        <h2 class="section-title text-center mb-4">My <span class="accent">Skills</span></h2>
        <?php foreach (group_skills($skills) as $group): ?>
            <h3 class="skill-group-title"><?= e($group['label']) ?> <span class="skill-group-count"><?= count($group['skills']) ?> skills</span></h3>
            <div class="row g-3 mb-4">
                <?php foreach ($group['skills'] as $skill): ?>
                    <?php [$badgeText, $badgeBg, $badgeFg] = skill_badge($skill['name']); ?>
                    <?php $tagline = skill_tagline($skill['name']); ?>
                    <div class="col-12 col-md-6 col-lg-4">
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

<?php require __DIR__ . '/includes/footer.php'; ?>
