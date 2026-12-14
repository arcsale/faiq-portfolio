<?php
/**
 * Faiq Imran Portfolio — FAQs page.
 *
 * A separate page only. FAQ content does not appear on the home
 * page or any other page; visitors reach it only from the FAQs
 * link in the navbar.
 */

declare(strict_types=1);

$page_title       = 'FAQs';
$page_description = 'Common questions about Faiq Imran: his services, projects, free tools and how to hire him for your project.';
$page_breadcrumbs = [
    ['name' => 'Home', 'url' => '/index.php'],
    ['name' => 'FAQs', 'url' => '/faq.php'],
];

$faqs = [
    [
        'q' => 'Who is Faiq Imran?',
        'a' => 'Faiq Imran is a full stack developer from Jhang, Punjab, Pakistan. He works as a developer at Arcignite Solutions, where he builds websites, POS systems and business software for real businesses.',
    ],
    [
        'q' => 'What services does Faiq offer?',
        'a' => 'Three services: web development, AI automation and SEO. He builds modern websites, smart systems that save time, and helps businesses get found on Google.',
    ],
    [
        'q' => 'What projects has Faiq built?',
        'a' => 'His main projects are ArcSale, a POS system for shops, the Jhang Elite Club membership website, and two DecodeSlab projects: a frontend courses website and a backend API built with Node.js and Express. You can see all of them on the Projects page.',
    ],
    [
        'q' => 'What technologies does Faiq work with?',
        'a' => 'HTML, CSS, JavaScript, Node.js, Express, PHP, MySQL and MongoDB. You can see the full list with his skill levels in the Skills section of the home page.',
    ],
    [
        'q' => 'Are the free tools really free?',
        'a' => 'Yes. All 10 free tools and 3 free games on the Free Tools page are 100 percent free to use: YouTube video downloader, Facebook video downloader, Instagram downloader, TikTok video downloader, Video Clipper, QR code generator, PDF Converter, password generator, word counter, Select a Person, Flappy Bird, Tic-Tac-Toe and Teen Goti.',
    ],
    [
        'q' => 'Can Faiq build a POS system for my shop?',
        'a' => 'Yes. ArcSale is a POS system he built for shops like pharmacies, bakeries, marts, fast food places and salons. It handles billing, stock, barcodes, discounts and sales reports. Contact him to talk about your shop.',
    ],
    [
        'q' => 'How can I hire Faiq for my project?',
        'a' => 'Send him a message through the contact form on the Contact page, or message him on WhatsApp at 03188697700. Tell him what you need and he will get back to you.',
    ],
    [
        'q' => 'How do I contact Faiq?',
        'a' => 'WhatsApp: 03188697700. Email: faiqimran437@gmail.com. You can also find him on LinkedIn, or use the contact form on this website. His office is on Arsalan Street, Jhang, Punjab, Pakistan.',
    ],
    [
        'q' => 'Can I download Faiq\'s CV?',
        'a' => 'Yes. The Download CV button is in the hero section at the top of the home page and in the About section.',
    ],
    [
        'q' => 'Does Faiq work with clients outside Jhang?',
        'a' => 'Yes. He is based in Jhang, Punjab, but he builds websites and software for businesses anywhere. Contact him and tell him about your project.',
    ],
];

// FAQPage schema for search engines, built from the same content.
$faqEntities = [];
foreach ($faqs as $faq) {
    $faqEntities[] = [
        '@type' => 'Question',
        'name'  => $faq['q'],
        'acceptedAnswer' => [
            '@type' => 'Answer',
            'text'  => $faq['a'],
        ],
    ];
}
$page_schema_extra = [
    '@type'       => 'FAQPage',
    'mainEntity'  => $faqEntities,
];

require __DIR__ . '/includes/header.php';
?>

<section class="py-5">
    <div class="container">
        <h1 class="section-title text-center">Frequently Asked <span class="accent">Questions</span></h1>
        <p class="text-center section-lead mb-5">Answers to the questions people ask most about my work.</p>

        <div class="faq-list mx-auto">
            <?php foreach ($faqs as $i => $faq): ?>
                <div class="faq-item">
                    <h2 class="faq-question">
                        <button class="faq-toggle<?= $i === 0 ? '' : ' collapsed' ?>" type="button" data-bs-toggle="collapse" data-bs-target="#faqAnswer<?= $i ?>" aria-expanded="<?= $i === 0 ? 'true' : 'false' ?>" aria-controls="faqAnswer<?= $i ?>">
                            <span><?= e($faq['q']) ?></span>
                            <span class="faq-icon" aria-hidden="true">+</span>
                        </button>
                    </h2>
                    <div id="faqAnswer<?= $i ?>" class="collapse<?= $i === 0 ? ' show' : '' ?>" data-bs-parent=".faq-list">
                        <div class="faq-answer">
                            <p><?= e($faq['a']) ?></p>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>

        <div class="text-center mt-5">
            <p style="color:var(--silver);">Still have a question? Send me a message and I will answer it.</p>
            <a href="/contact.php" class="btn btn-emerald">Contact Me</a>
        </div>
    </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
