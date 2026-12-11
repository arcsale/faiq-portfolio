<?php
/**
 * Generate the branded seed cover images used on project, service
 * and tool cards (800x450 JPG). Run once after install:
 *
 *   php scripts/seed-covers.php
 *
 * The admin can replace any cover from the CMS afterwards.
 */

declare(strict_types=1);

$outDir = __DIR__ . '/../assets/img/covers';
if (!is_dir($outDir) && !mkdir($outDir, 0755, true) && !is_dir($outDir)) {
    fwrite(STDERR, "Could not create $outDir\n");
    exit(1);
}

$serif = '/usr/share/fonts/truetype/dejavu/DejaVuSerif-Bold.ttf';
$sans  = '/usr/share/fonts/truetype/dejavu/DejaVuSans.ttf';

$covers = [
    'arcsale.jpg'            => ['ArcSale', 'Multi-Tenant POS System'],
    'jhang-elite-club.jpg'   => ['Jhang Elite Club', 'Membership Discount Club'],
    'decodeslab-task-1.jpg'  => ['DecodeSlab Task 1', 'Frontend Courses Website'],
    'decodeslab-task-2.jpg'  => ['DecodeSlab Task 2', 'Backend API — Node.js + Express'],
    'service-web.jpg'        => ['Web Development', 'Modern Websites That Work'],
    'service-ai.jpg'         => ['AI Automation', 'Smart Tools That Save Time'],
    'service-seo.jpg'        => ['SEO', 'Get Found on Google'],
    'tool-youtube.jpg'       => ['YouTube Downloader', 'Save Videos in Your Quality'],
    'tool-facebook.jpg'      => ['Facebook Downloader', 'Save Videos in HD or SD'],
    'tool-instagram.jpg'     => ['Instagram Downloader', 'Save Posts and Reels'],
    'tool-qr.jpg'            => ['QR Code Generator', 'Text or Link to QR in Seconds'],
    'tool-pdf.jpg'           => ['PDF Converter', 'Text and Images to PDF'],
    'tool-password.jpg'      => ['Password Generator', 'Strong Random Passwords'],
    'tool-word.jpg'          => ['Word Counter', 'Words, Characters and Reading Time'],
];

/**
 * Draw one cover image.
 */
function draw_cover(string $path, string $title, string $subtitle, string $serif, string $sans): void
{
    $w = 800;
    $h = 450;
    $img = imagecreatetruecolor($w, $h);

    // Midnight gradient: dark top-left to slightly lighter bottom-right.
    for ($y = 0; $y < $h; $y++) {
        $t = $y / $h;
        $r = (int) round(15 + 10 * $t);
        $g = (int) round(23 + 16 * $t);
        $b = (int) round(42 + 26 * $t);
        $c = imagecolorallocate($img, $r, $g, $b);
        imageline($img, 0, $y, $w, $y, $c);
    }

    // Soft emerald glow circle, bottom right.
    $glow = imagecolorallocatealpha($img, 16, 185, 129, 105);
    imagefilledellipse($img, 700, 400, 420, 420, $glow);
    $glow2 = imagecolorallocatealpha($img, 16, 185, 129, 115);
    imagefilledellipse($img, 700, 400, 260, 260, $glow2);

    // Thin emerald frame.
    $emerald = imagecolorallocate($img, 16, 185, 129);
    imagerectangle($img, 10, 10, $w - 11, $h - 11, $emerald);

    // "FI" monogram, top left.
    $ice = imagecolorallocate($img, 219, 234, 254);
    imagettftext($img, 34, 0, 40, 78, $ice, $serif, 'FI');
    imageline($img, 40, 92, 96, 92, $emerald);

    // Title (wrap to fit 720px, max 3 lines).
    $size = 44;
    $lines = [];
    $words = explode(' ', $title);
    $line = '';
    foreach ($words as $word) {
        $test = $line === '' ? $word : $line . ' ' . $word;
        $box = imagettfbbox($size, 0, $serif, $test);
        if (($box[2] - $box[0]) > 700 && $line !== '') {
            $lines[] = $line;
            $line = $word;
        } else {
            $line = $test;
        }
    }
    $lines[] = $line;
    if (count($lines) > 2) {
        $size = 36;
        $lines = [];
        $line = '';
        foreach ($words as $word) {
            $test = $line === '' ? $word : $line . ' ' . $word;
            $box = imagettfbbox($size, 0, $serif, $test);
            if (($box[2] - $box[0]) > 700 && $line !== '') {
                $lines[] = $line;
                $line = $word;
            } else {
                $line = $test;
            }
        }
        $lines[] = $line;
    }

    $y = 250;
    foreach ($lines as $l) {
        imagettftext($img, $size, 0, 40, $y, $ice, $serif, $l);
        $y += $size + 14;
    }

    // Subtitle in emerald.
    $mint = imagecolorallocate($img, 110, 231, 183);
    imagettftext($img, 22, 0, 42, $y + 18, $mint, $sans, $subtitle);

    // Bottom-left small credit line.
    $silver = imagecolorallocate($img, 148, 163, 184);
    imagettftext($img, 16, 0, 42, $h - 34, $silver, $sans, 'Faiq Imran  |  Full Stack Developer');

    imagejpeg($img, $path, 88);
    imagedestroy($img);
    echo 'Wrote ' . $path . PHP_EOL;
}

foreach ($covers as $file => [$title, $subtitle]) {
    draw_cover($outDir . '/' . $file, $title, $subtitle, $serif, $sans);
}

echo "Done.\n";
