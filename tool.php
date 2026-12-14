<?php
/**
 * Faiq Imran Portfolio — Single tool page (?slug=).
 * The tool UI is rendered per slug; client logic lives in assets/js/main.js.
 */

declare(strict_types=1);

require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/functions.php';

$slug = trim((string) ($_GET['slug'] ?? ''));
$tool = $slug !== '' ? get_tool_by_slug($slug) : null;

if ($tool === null) {
    http_response_code(404);
    $page_title = 'Tool Not Found';
    $page_robots = 'noindex, follow';
    require __DIR__ . '/includes/header.php';
    echo '<section class="py-5"><div class="container text-center">'
        . '<h1 class="section-title">Tool Not Found</h1>'
        . '<p style="color:var(--silver);">Sorry, that tool does not exist or is not available.</p>'
        . '<a href="/tools.php" class="btn btn-emerald mt-3">Back to Free Tools</a>'
        . '</div></section>';
    require __DIR__ . '/includes/footer.php';
    exit;
}

// SEO copy per tool: search title, meta description, how-to steps and FAQs.
// The title gets "| Faiq Imran" appended by the header. FAQPage schema is
// built from the same FAQs below the tool panel.
$toolSeo = [
    'youtube-downloader' => [
        'title' => 'YouTube Video Downloader – Free HD Download',
        'desc'  => 'Download YouTube videos free in HD quality. Paste the link, check the video and save it as an MP4. No watermark, no signup, works on mobile.',
        'how'   => 'How to download a YouTube video',
        'steps' => [
            'Copy the link of the YouTube video you want to save.',
            'Paste the link in the box above and tap Check Link.',
            'Tap Download MP4 and the video saves to your phone or computer.',
        ],
        'faqs' => [
            ['q' => 'Is the YouTube downloader free?', 'a' => 'Yes, it is 100 percent free. There is no signup, no limit on how many videos you check, and no watermark on the download.'],
            ['q' => 'What quality are the downloads?', 'a' => 'Videos download in HD quality up to 1080p when the video itself is available in HD.'],
            ['q' => 'Do I need to install anything?', 'a' => 'No. The downloader works in your browser on any phone or computer. The video saves to your Downloads folder.'],
        ],
    ],
    'facebook-downloader' => [
        'title' => 'Facebook Video Downloader – Free HD Download',
        'desc'  => 'Download Facebook videos free in HD. Paste the video link and save it as an MP4 file. No watermark, no signup, works on any phone.',
        'how'   => 'How to download a Facebook video',
        'steps' => [
            'Copy the link of the Facebook video.',
            'Paste it in the box above and tap Check Link.',
            'Tap Download MP4 to save the video.',
        ],
        'faqs' => [
            ['q' => 'Is the Facebook downloader free?', 'a' => 'Yes, it is completely free with no signup and no watermark.'],
            ['q' => 'Can I download private Facebook videos?', 'a' => 'No. Only videos that are public can be downloaded. Private videos need a login and cannot be fetched.'],
            ['q' => 'Where does the video save?', 'a' => 'It saves to the Downloads folder on your phone or computer, and you can move it to your gallery from there.'],
        ],
    ],
    'instagram-downloader' => [
        'title' => 'Instagram Video Downloader – Free, No Watermark',
        'desc'  => 'Download Instagram reels and videos free. Paste the link and save the video as MP4. No watermark, no login, no signup.',
        'how'   => 'How to download an Instagram reel',
        'steps' => [
            'Open the reel or video in Instagram and copy its link.',
            'Paste the link in the box above and tap Check Link.',
            'Tap Download MP4 to save it.',
        ],
        'faqs' => [
            ['q' => 'Is the Instagram downloader free?', 'a' => 'Yes, free with no login and no watermark.'],
            ['q' => 'Can I download reels?', 'a' => 'Yes. Paste the link of any public reel or video post and it will download as an MP4.'],
            ['q' => 'Do I need an Instagram account?', 'a' => 'No. You only need the link of a public post.'],
        ],
    ],
    'tiktok-downloader' => [
        'title' => 'TikTok Video Downloader – Free, No Watermark',
        'desc'  => 'Download TikTok videos free without watermark. Paste the video link and save it as an MP4. No login, no signup, works on mobile.',
        'how'   => 'How to download a TikTok video',
        'steps' => [
            'Copy the link of the TikTok video from the app or browser.',
            'Paste it in the box above and tap Check Link.',
            'Tap Download MP4 to save the video without watermark.',
        ],
        'faqs' => [
            ['q' => 'Is the TikTok downloader free?', 'a' => 'Yes, it is free, with no login and no watermark on the saved video.'],
            ['q' => 'Does it work with short TikTok links?', 'a' => 'Yes. Short links like vm.tiktok.com work the same as full links.'],
            ['q' => 'Can I download private TikTok videos?', 'a' => 'No. Only public videos can be downloaded.'],
        ],
    ],
    'qr-generator' => [
        'title' => 'Free QR Code Generator – Make QR Codes Online',
        'desc'  => 'Make a free QR code from any text or link in seconds. Choose the size and colour, then download it as a PNG. No signup needed.',
        'how'   => 'How to make a QR code',
        'steps' => [
            'Type your text or link in the box above.',
            'Pick a size and colour.',
            'Tap Make QR Code, then download the PNG image.',
        ],
        'faqs' => [
            ['q' => 'Is the QR generator free?', 'a' => 'Yes, completely free with no signup.'],
            ['q' => 'What can I put in a QR code?', 'a' => 'Any text, website link, phone number or message. Scan it with any phone camera to read it.'],
            ['q' => 'Can I print the QR code?', 'a' => 'Yes. Download the PNG and print it at any size. Larger sizes stay sharp when printed.'],
        ],
    ],
    'pdf-maker' => [
        'title' => 'PDF Converter – Free Image, Word & Text to PDF',
        'desc'  => 'Convert images, Word files and text to PDF free, or turn a PDF back into Word. Everything runs in your browser. No signup.',
        'how'   => 'How to convert a file to PDF',
        'steps' => [
            'Choose what to convert: text, images, a Word file or a PDF.',
            'Add your text or upload your file.',
            'Tap Download and your file is ready.',
        ],
        'faqs' => [
            ['q' => 'Is the PDF converter free?', 'a' => 'Yes, free with no signup and no file limit on the page.'],
            ['q' => 'Are my files uploaded anywhere?', 'a' => 'No. The conversion runs in your browser, so your files never leave your device.'],
            ['q' => 'Can I turn a PDF back into Word?', 'a' => 'Yes. Use the PDF to Word option to get a Word file of the PDF text.'],
        ],
    ],
    'password-generator' => [
        'title' => 'Free Password Generator – Strong Random Passwords',
        'desc'  => 'Generate a strong random password free. Choose the length and characters, copy it with one tap. Passwords never leave your browser.',
        'how'   => 'How to make a strong password',
        'steps' => [
            'Choose the password length with the slider.',
            'Pick which characters to include: letters, numbers and symbols.',
            'Tap Generate New Password, then copy it.',
        ],
        'faqs' => [
            ['q' => 'Is the password generator free?', 'a' => 'Yes, free with no signup.'],
            ['q' => 'Is my password sent to a server?', 'a' => 'No. The password is made in your browser only and is never sent or saved anywhere.'],
            ['q' => 'What makes a strong password?', 'a' => 'A long password with a mix of upper and lower case letters, numbers and symbols. 16 characters or more is a good start.'],
        ],
    ],
    'word-counter' => [
        'title' => 'Free Word Counter – Count Words & Characters Online',
        'desc'  => 'Count words, characters, sentences and reading time free as you type. Paste any text and see the counts instantly. No signup.',
        'how'   => 'How to count words',
        'steps' => [
            'Paste or type your text in the box above.',
            'The counts update instantly as you type.',
            'Check words, characters, sentences and reading time.',
        ],
        'faqs' => [
            ['q' => 'Is the word counter free?', 'a' => 'Yes, free with no signup.'],
            ['q' => 'Does it count characters without spaces?', 'a' => 'Yes. It shows characters with spaces and without spaces, plus words, sentences and reading time.'],
            ['q' => 'Is my text saved anywhere?', 'a' => 'No. Your text stays in your browser and is never sent to a server.'],
        ],
    ],
    'select-a-person' => [
        'title' => 'Select a Person – Random Name Picker Wheel Free',
        'desc'  => 'Pick a random person free with a spinning wheel. Add names, spin the wheel and it stops on one name. Perfect for deciding whose turn it is.',
        'how'   => 'How to pick a person with the wheel',
        'steps' => [
            'Write one name on each line in the box above.',
            'Tap Spin the Wheel and watch it spin.',
            'The wheel stops on one name. That person is picked.',
        ],
        'faqs' => [
            ['q' => 'Is the name picker free?', 'a' => 'Yes, free with no signup.'],
            ['q' => 'How many names can I add?', 'a' => 'Up to 12 names fit on the wheel. Add one name per line.'],
            ['q' => 'Is the pick really random?', 'a' => 'Yes. The wheel spins to a random name every time.'],
        ],
    ],
    'flappy-bird' => [
        'title' => 'Play Flappy Bird Online Free – No Download',
        'desc'  => 'Play Flappy Bird online free. Tap to flap through the pipes and beat your best score. No download, no signup, works on any phone.',
        'how'   => 'How to play Flappy Bird',
        'steps' => [
            'Tap Start Game.',
            'Tap the game or press Space to flap.',
            'Fly through the pipes to score. One hit and the game is over.',
        ],
        'faqs' => [
            ['q' => 'Is Flappy Bird free to play?', 'a' => 'Yes, free with no download and no signup.'],
            ['q' => 'How do I get a high score?', 'a' => 'Tap in short bursts to stay level with the gaps. Your best score is saved on your device.'],
            ['q' => 'Can I play on my phone?', 'a' => 'Yes. Just tap the screen to flap. It works on any phone, tablet or computer.'],
        ],
    ],
    'tic-tac-toe' => [
        'title' => 'Play Tic-Tac-Toe Online Free – Vs Computer or Friend',
        'desc'  => 'Play Tic-Tac-Toe online free against the computer or a friend. Simple, fast and free. No download, no signup.',
        'how'   => 'How to play Tic-Tac-Toe',
        'steps' => [
            'Choose Vs Computer or Vs Friend.',
            'Tap a square to place your X.',
            'Get three in a row to win.',
        ],
        'faqs' => [
            ['q' => 'Is Tic-Tac-Toe free?', 'a' => 'Yes, free with no download and no signup.'],
            ['q' => 'Can I play against a friend?', 'a' => 'Yes. Choose Vs Friend and take turns on the same phone.'],
            ['q' => 'How good is the computer?', 'a' => 'The computer blocks your winning moves and takes its own wins when it can, so it is a fair challenge.'],
        ],
    ],
    'teen-goti' => [
        'title' => 'Play Teen Goti Online Free – Three Pieces Board Game',
        'desc'  => 'Play Teen Goti online free, the classic Pakistani three pieces board game. Place your three pieces, move along the lines and make a straight line to win. Vs computer or a friend, no download.',
        'how'   => 'How to play Teen Goti',
        'steps' => [
            'Choose Vs Computer or Vs Friend.',
            'Take turns placing your three pieces on empty points.',
            'Then move one piece at a time along a line to an empty point.',
            'The first player to make a straight line of three pieces wins.',
        ],
        'faqs' => [
            ['q' => 'Is Teen Goti free to play?', 'a' => 'Yes, free with no download and no signup.'],
            ['q' => 'Can I play against a friend?', 'a' => 'Yes. Choose Vs Friend and take turns on the same phone.'],
            ['q' => 'What happens if nobody wins?', 'a' => 'If 30 moves pass in the moving phase without a line of three, the game is a draw.'],
        ],
    ],
    'video-clipper' => [
        'title' => 'Video Clipper – Split Video into 10 Second Clips Free',
        'desc'  => 'Split any video into 10-second clips free. Paste a video link, preview it, make the clips and download one clip or all clips together. No signup.',
        'how'   => 'How to clip a video into 10-second parts',
        'steps' => [
            'Paste the link of the video you want to clip and tap Fetch Video.',
            'The video appears on the page. Check it, then tap Make 10-Second Clips.',
            'Download any single clip, or tap Download All to get every clip in one ZIP file.',
        ],
        'faqs' => [
            ['q' => 'Is the video clipper free?', 'a' => 'Yes, it is 100 percent free with no signup and no watermark on the clips.'],
            ['q' => 'How long can the video be?', 'a' => 'Videos up to 30 minutes long can be clipped. A 30-minute video makes 180 clips of 10 seconds each.'],
            ['q' => 'Which video links work?', 'a' => 'Links from YouTube, Facebook, Instagram, TikTok and most other video sites, plus direct links to video files. The video must be public.'],
        ],
    ],
];

$page_title       = $toolSeo[$tool['slug']]['title'] ?? $tool['title'];
$page_description = $toolSeo[$tool['slug']]['desc'] ?? (string) ($tool['description'] ?? $tool['title'] . ', a free tool by Faiq Imran.');
if (!empty($tool['cover_path'])) {
    $page_og_image = (string) $tool['cover_path'];
}
$page_breadcrumbs = [
    ['name' => 'Home', 'url' => '/index.php'],
    ['name' => 'Free Tools', 'url' => '/tools.php'],
    ['name' => $tool['title'], 'url' => '/tool.php?slug=' . $tool['slug']],
];

// WebApplication schema: every tool is free, so the offer price is 0.
$toolSchema = [
    '@type'               => 'WebApplication',
    'name'                => $tool['title'],
    'url'                 => SITE_URL . '/tool.php?slug=' . $tool['slug'],
    'author'              => ['@id' => SITE_URL . '/#faiq-imran'],
    'applicationCategory' => 'UtilitiesApplication',
    'operatingSystem'     => 'Any',
    'offers'              => [
        '@type'         => 'Offer',
        'price'         => 0,
        'priceCurrency' => 'USD',
    ],
];
$toolDescription = trim((string) ($tool['description'] ?? ''));
if ($toolDescription !== '') {
    $toolSchema['description'] = $toolDescription;
}
if (isset($toolSeo[$tool['slug']])) {
    $faqItems = [];
    foreach ($toolSeo[$tool['slug']]['faqs'] as $faq) {
        $faqItems[] = ['@type' => 'Question', 'name' => $faq['q'], 'acceptedAnswer' => ['@type' => 'Answer', 'text' => $faq['a']]];
    }
    $page_schema_extra = [$toolSchema, ['@type' => 'FAQPage', 'mainEntity' => $faqItems]];
} else {
    $page_schema_extra = $toolSchema;
}
require __DIR__ . '/includes/header.php';

$platforms = [
    'youtube-downloader'   => ['platform' => 'youtube', 'label' => 'YouTube video', 'placeholder' => 'https://www.youtube.com/watch?v=...'],
    'facebook-downloader'  => ['platform' => 'facebook', 'label' => 'Facebook video', 'placeholder' => 'https://www.facebook.com/...'],
    'instagram-downloader' => ['platform' => 'instagram', 'label' => 'Instagram video', 'placeholder' => 'https://www.instagram.com/reel/...'],
    'tiktok-downloader'    => ['platform' => 'tiktok', 'label' => 'TikTok video', 'placeholder' => 'https://www.tiktok.com/@username/video/...'],
];
?>

<section class="py-5">
    <div class="container" style="max-width:860px;">
        <h1 class="section-title text-center"><?= e($tool['title']) ?></h1>
        <?php if (!empty($tool['description'])): ?>
            <p class="text-center section-lead mb-4"><?= e($tool['description']) ?></p>
        <?php endif; ?>

        <div class="tool-panel">
            <?php if (isset($platforms[$tool['slug']])): ?>
                <?php $p = $platforms[$tool['slug']]; ?>
                <p style="color:var(--silver);">Paste a <?= e($p['label']) ?> link below. The tool will check the link and show one Download MP4 button.</p>
                <form id="dlForm" data-platform="<?= e($p['platform']) ?>">
                    <div class="mb-3">
                        <label class="form-label" for="dlUrl">Video link</label>
                        <input type="url" class="form-control" id="dlUrl" placeholder="<?= e($p['placeholder']) ?>" required>
                    </div>
                    <button type="submit" class="btn btn-emerald" id="dlSubmit">Check Link</button>
                    <p id="dlStatus" class="mt-3 mb-0" style="color:var(--silver);" role="status"></p>
                </form>
                <div id="dlResult" class="mt-3"></div>
                <p class="mt-4 mb-0" style="color:var(--silver);font-size:.9rem;">Note: downloads only work for videos the platform allows. Some videos are blocked by the platform itself, and in that case the tool will say so.</p>

            <?php elseif ($tool['slug'] === 'video-clipper'): ?>
                <p style="color:var(--silver);">Paste any video link below. The video will appear here, then one tap splits it into 10-second clips with a smooth zoom effect and English subtitles when the video has them. Download clips one by one or all together.</p>
                <form id="clipForm">
                <div class="mb-3">
                    <span class="form-label d-block">Platform</span>
                    <div class="d-flex flex-wrap gap-2" role="group" aria-label="Choose platform">
                        <button type="button" class="tool-tab clip-platform active" data-clip-platform="youtube" aria-pressed="true">YouTube</button>
                        <button type="button" class="tool-tab clip-platform" data-clip-platform="tiktok" aria-pressed="false">TikTok</button>
                        <button type="button" class="tool-tab clip-platform" data-clip-platform="instagram" aria-pressed="false">Instagram</button>
                        <button type="button" class="tool-tab clip-platform" data-clip-platform="other" aria-pressed="false">Other Link</button>
                    </div>
                </div>
                    <div class="mb-3">
                        <label class="form-label" for="clipUrl">Video link</label>
                        <input type="url" class="form-control" id="clipUrl" placeholder="https://www.youtube.com/watch?v=..." required>
                    </div>
                    <button type="submit" class="btn btn-emerald" id="clipSubmit">Fetch Video</button>
                    <p id="clipStatus" class="mt-3 mb-0" style="color:var(--silver);" role="status"></p>
                </form>
                <div id="clipPreview" class="mt-3"></div>
                <div id="clipResult" class="mt-3"></div>
                <p class="mt-4 mb-0" style="color:var(--silver);font-size:.9rem;">Note: videos up to 30 minutes can be clipped, and the video must be public. Clips stay available for a few hours, so download them soon after making them.</p>

            <?php elseif ($tool['slug'] === 'qr-generator'): ?>
                <p style="color:var(--silver);">Type any text or link and get a QR code you can download as a PNG image.</p>
                <form id="qrForm">
                    <div class="mb-3">
                        <label class="form-label" for="qrText">Text or link</label>
                        <input type="text" class="form-control" id="qrText" placeholder="https://example.com" autocomplete="off">
                    </div>
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label" for="qrSize">Size</label>
                            <select class="form-select" id="qrSize">
                                <option value="200">Small (200)</option>
                                <option value="300" selected>Medium (300)</option>
                                <option value="420">Large (420)</option>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label" for="qrColor">Colour</label>
                            <input type="color" class="form-control form-control-color w-100" id="qrColor" value="#0F172A">
                        </div>
                    </div>
                    <button type="submit" class="btn btn-emerald mt-3">Generate QR Code</button>
                </form>
                <div id="qrPreview" class="mt-4 text-center">
                    <p class="text-muted mb-0">Type some text or a link above to see the QR code here.</p>
                </div>
                <div class="text-center mt-3">
                    <a id="qrDownload" class="btn btn-outline-emerald" href="#" download="qr-code.png" style="display:none;">Download QR Code</a>
                </div>

            <?php elseif ($tool['slug'] === 'password-generator'): ?>
                <p style="color:var(--silver);">Generate a strong random password. It is made in your browser only and never sent to our server.</p>
                <form id="pwForm">
                    <div class="mb-3">
                        <label class="form-label" for="pwOutput">Your password</label>
                        <div class="input-group">
                            <input type="text" class="form-control" id="pwOutput" readonly>
                            <button type="button" class="btn btn-outline-emerald" id="pwCopy">Copy</button>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="pwLength">Length: <span id="pwLengthVal">16</span></label>
                        <input type="range" class="form-range" id="pwLength" min="8" max="64" value="16">
                    </div>
                    <div class="row g-2">
                        <div class="col-6 col-md-3"><div class="form-check"><input class="form-check-input" type="checkbox" id="pwUpper" checked><label class="form-check-label" for="pwUpper">A-Z</label></div></div>
                        <div class="col-6 col-md-3"><div class="form-check"><input class="form-check-input" type="checkbox" id="pwLower" checked><label class="form-check-label" for="pwLower">a-z</label></div></div>
                        <div class="col-6 col-md-3"><div class="form-check"><input class="form-check-input" type="checkbox" id="pwNumbers" checked><label class="form-check-label" for="pwNumbers">0-9</label></div></div>
                        <div class="col-6 col-md-3"><div class="form-check"><input class="form-check-input" type="checkbox" id="pwSymbols" checked><label class="form-check-label" for="pwSymbols">Symbols</label></div></div>
                    </div>
                    <button type="submit" class="btn btn-emerald mt-3">Generate New Password</button>
                    <div class="mt-3">
                        <div class="d-flex justify-content-between"><span id="pwStrengthLabel" style="color:var(--silver);">Strong password</span></div>
                        <div class="skill-bar mt-1"><span id="pwStrengthBar" style="width:80%;"></span></div>
                    </div>
                </form>

            <?php elseif ($tool['slug'] === 'word-counter'): ?>
                <p style="color:var(--silver);">Paste your text below and see the word count instantly. Your text never leaves your browser.</p>
                <div class="mb-3">
                    <label class="form-label" for="wcInput">Your text</label>
                    <textarea class="form-control" id="wcInput" rows="8" placeholder="Type or paste your text here..."></textarea>
                </div>
                <div class="row g-3 text-center">
                    <div class="col-6 col-md-4"><div class="stat-card"><div class="stat-num" id="wcWords">0</div><div class="stat-label">Words</div></div></div>
                    <div class="col-6 col-md-4"><div class="stat-card"><div class="stat-num" id="wcChars">0</div><div class="stat-label">Characters</div></div></div>
                    <div class="col-6 col-md-4"><div class="stat-card"><div class="stat-num" id="wcSentences">0</div><div class="stat-label">Sentences</div></div></div>
                    <div class="col-6 col-md-4"><div class="stat-card"><div class="stat-num" id="wcNoSpaces">0</div><div class="stat-label">No spaces</div></div></div>
                    <div class="col-6 col-md-4"><div class="stat-card"><div class="stat-num" id="wcReading">Less than 1 min</div><div class="stat-label">Reading time</div></div></div>
                </div>

            <?php elseif ($tool['slug'] === 'select-a-person'): ?>
                <p style="color:var(--silver);">Write one name on each line, then spin the wheel. It stops on one name — perfect for deciding whose turn it is.</p>
                <form id="pickForm">
                    <div class="mb-3">
                        <label class="form-label" for="pickNames">Names (one per line)</label>
                        <textarea class="form-control" id="pickNames" rows="8" placeholder="Ahmed&#10;Sara&#10;Bilal&#10;Fatima"></textarea>
                    </div>
                    <button type="submit" class="btn btn-emerald" id="pickSubmit">Spin the Wheel</button>
                    <button type="button" class="btn btn-outline-emerald" id="pickClear">Clear</button>
                    <p id="pickStatus" class="mt-3 mb-0" style="color:var(--silver);" role="status"></p>
                </form>
                <div class="text-center mt-4">
                    <div style="width:0;height:0;border-left:14px solid transparent;border-right:14px solid transparent;border-top:22px solid #10B981;margin:0 auto -4px;position:relative;z-index:1;"></div>
<div style="position:relative;display:inline-block;max-width:360px;width:100%;">
                        <canvas id="pickWheel" width="360" height="360" style="width:100%;height:auto;display:block;"></canvas>
                        <img src="/assets/img/logo.webp" alt="Faiq Imran logo" style="position:absolute;top:50%;left:50%;transform:translate(-50%,-50%);width:56px;height:56px;border-radius:50%;object-fit:cover;border:2px solid #10B981;pointer-events:none;">
                    </div>
                </div>
                <div id="pickResult" class="mt-4 text-center" hidden>
                    <p class="mb-1" style="color:var(--silver);">Selected person</p>
                    <div id="pickName" class="section-title" style="font-size:2.2rem;"></div>
                </div>
                <p class="mt-4 mb-0" style="color:var(--silver);font-size:.9rem;">Tip: add at least two names (maximum 12 on the wheel). The spin is random every time.</p>

            <?php elseif ($tool['slug'] === 'flappy-bird'): ?>
                <p style="color:var(--silver);">Tap the game, press Space, or tap the Flap button to fly. Pass through the pipes to score. One hit and it is over.</p>
                <div class="text-center">
                    <div class="flappy-wrap"><canvas id="flappyCanvas" width="400" height="520" style="max-width:400px;width:100%;height:auto;border-radius:12px;background:#0F172A;touch-action:none;display:block;"></canvas><button type="button" class="btn btn-emerald flappy-overlay-btn" id="flappyOverlayBtn">Start Game</button></div>
                </div>
                <div class="d-flex justify-content-center gap-3 mt-3">
                    <div class="stat-card" style="min-width:110px;"><div class="stat-num" id="flappyScore">0</div><div class="stat-label">Score</div></div>
                    <div class="stat-card" style="min-width:110px;"><div class="stat-num" id="flappyBest">0</div><div class="stat-label">Best</div></div>
                </div>
                <div class="text-center mt-3">
                    <button type="button" class="btn btn-emerald" id="flappyStart">Start Game</button>
                    <button type="button" class="btn btn-outline-emerald" id="flappyFlap">Flap</button>
                    <button type="button" class="btn btn-outline-emerald game-sound-btn">Sound: On</button>
                </div>
                <p id="flappyStatus" class="mt-3 mb-0 text-center" style="color:var(--silver);" role="status">Tap Start, then tap the game or press Space to flap.</p>

            <?php elseif ($tool['slug'] === 'tic-tac-toe'): ?>
                <p style="color:var(--silver);">You are X. Play against the computer or a friend on the same phone.</p>
                <div class="text-center mb-3">
                    <button type="button" class="btn btn-emerald btn-sm" id="tttModeCpu">Vs Computer</button>
                    <button type="button" class="btn btn-outline-emerald btn-sm" id="tttModeFriend">Vs Friend</button>
                </div>
                <div id="tttBoard" style="display:grid;grid-template-columns:repeat(3,1fr);gap:8px;max-width:300px;margin:0 auto;">
                    <button type="button" class="ttt-cell btn btn-outline-emerald" data-cell="0" style="aspect-ratio:1;font-size:2.4rem;font-weight:700;"></button>
                    <button type="button" class="ttt-cell btn btn-outline-emerald" data-cell="1" style="aspect-ratio:1;font-size:2.4rem;font-weight:700;"></button>
                    <button type="button" class="ttt-cell btn btn-outline-emerald" data-cell="2" style="aspect-ratio:1;font-size:2.4rem;font-weight:700;"></button>
                    <button type="button" class="ttt-cell btn btn-outline-emerald" data-cell="3" style="aspect-ratio:1;font-size:2.4rem;font-weight:700;"></button>
                    <button type="button" class="ttt-cell btn btn-outline-emerald" data-cell="4" style="aspect-ratio:1;font-size:2.4rem;font-weight:700;"></button>
                    <button type="button" class="ttt-cell btn btn-outline-emerald" data-cell="5" style="aspect-ratio:1;font-size:2.4rem;font-weight:700;"></button>
                    <button type="button" class="ttt-cell btn btn-outline-emerald" data-cell="6" style="aspect-ratio:1;font-size:2.4rem;font-weight:700;"></button>
                    <button type="button" class="ttt-cell btn btn-outline-emerald" data-cell="7" style="aspect-ratio:1;font-size:2.4rem;font-weight:700;"></button>
                    <button type="button" class="ttt-cell btn btn-outline-emerald" data-cell="8" style="aspect-ratio:1;font-size:2.4rem;font-weight:700;"></button>
                </div>
                <p id="tttStatus" class="mt-3 mb-0 text-center" style="color:var(--silver);" role="status">Your turn (X).</p>
                <div class="d-flex justify-content-center gap-3 mt-3">
                    <div class="stat-card" style="min-width:90px;"><div class="stat-num" id="tttScoreX">0</div><div class="stat-label">X Wins</div></div>
                    <div class="stat-card" style="min-width:90px;"><div class="stat-num" id="tttScoreO">0</div><div class="stat-label">O Wins</div></div>
                    <div class="stat-card" style="min-width:90px;"><div class="stat-num" id="tttScoreD">0</div><div class="stat-label">Draws</div></div>
                </div>
                <div class="text-center mt-3"><button type="button" class="btn btn-emerald" id="tttRestart">New Game</button> <button type="button" class="btn btn-outline-emerald game-sound-btn">Sound: On</button></div>

            <?php elseif ($tool['slug'] === 'teen-goti'): ?>
                <p style="color:var(--silver);">Place your three pieces, then move them along the lines. First to make a straight line of three wins. If 30 moves pass without a winner, it is a draw.</p>
                <div class="text-center mb-3">
                    <button type="button" class="btn btn-emerald btn-sm" id="gotiModeCpu">Vs Computer</button>
                    <button type="button" class="btn btn-outline-emerald btn-sm" id="gotiModeFriend">Vs Friend</button>
                </div>
                <div class="text-center">
                    <canvas id="gotiCanvas" width="400" height="400" style="max-width:400px;width:100%;height:auto;border-radius:12px;background:#0F172A;touch-action:none;"></canvas>
                </div>
                <p id="gotiStatus" class="mt-3 mb-0 text-center" style="color:var(--silver);" role="status">Your turn. Place a piece.</p>
                <div class="d-flex justify-content-center gap-3 mt-3">
                    <div class="stat-card" style="min-width:90px;"><div class="stat-num" id="gotiScoreA">0</div><div class="stat-label" id="gotiLabelA">You</div></div>
                    <div class="stat-card" style="min-width:90px;"><div class="stat-num" id="gotiScoreB">0</div><div class="stat-label" id="gotiLabelB">Computer</div></div>
                    <div class="stat-card" style="min-width:90px;"><div class="stat-num" id="gotiScoreD">0</div><div class="stat-label">Draws</div></div>
                </div>
                <div class="text-center mt-3"><button type="button" class="btn btn-emerald" id="gotiRestart">New Game</button> <button type="button" class="btn btn-outline-emerald game-sound-btn">Sound: On</button></div>

            <?php elseif ($tool['slug'] === 'pdf-maker'): ?>
                <p style="color:var(--silver);">Convert files to PDF, or a PDF back to Word, right in your browser. Four ways to use it: type text, add images, upload a Word file, or turn a PDF into a Word file. Nothing is uploaded to our server.</p>
                <h2 class="h4 mt-4" style="color:var(--ice);">Text to PDF</h2>
                <form id="pdfTextForm">
                    <div class="mb-3">
                        <label class="form-label" for="pdfTitle">Title</label>
                        <input type="text" class="form-control" id="pdfTitle" placeholder="My document">
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="pdfText">Text</label>
                        <textarea class="form-control" id="pdfText" rows="8" placeholder="Write your text here..."></textarea>
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="pdfSize">Page size</label>
                        <select class="form-select" id="pdfSize">
                            <option value="a4" selected>A4</option>
                            <option value="letter">Letter</option>
                        </select>
                    </div>
                    <button type="submit" class="btn btn-emerald">Download PDF</button>
                    <p id="pdfStatus" class="mt-3 mb-0" style="color:var(--silver);" role="status"></p>
                </form>
                <hr class="my-4">
                <h2 class="h4" style="color:var(--ice);">Image to PDF</h2>
                <form id="pdfImgForm">
                    <div class="mb-3">
                        <label class="form-label" for="pdfImages">Choose images</label>
                        <input type="file" class="form-control" id="pdfImages" accept="image/*" multiple>
                    </div>
                    <div id="pdfImgPreview" class="mb-3 d-flex flex-wrap gap-2"></div>
                    <div class="mb-3">
                        <label class="form-label" for="pdfImgSize">Page size</label>
                        <select class="form-select" id="pdfImgSize">
                            <option value="a4" selected>A4</option>
                            <option value="letter">Letter</option>
                        </select>
                    </div>
                    <button type="submit" class="btn btn-emerald">Download PDF</button>
                    <p id="pdfImgStatus" class="mt-3 mb-0" style="color:var(--silver);" role="status"></p>
                </form>
                <hr class="my-4">
                <h2 class="h4" style="color:var(--ice);">Word to PDF</h2>
                <p style="color:var(--silver);">Upload a Word file (.docx) and get a PDF of its text. The text is converted, so complex formatting may simplify.</p>
                <form id="wordForm">
                    <div class="mb-3">
                        <label class="form-label" for="wordFile">Choose a Word file</label>
                        <input type="file" class="form-control" id="wordFile" accept=".docx,.doc">
                    </div>
                    <button type="submit" class="btn btn-emerald">Download PDF</button>
                    <p id="wordStatus" class="mt-3 mb-0" style="color:var(--silver);" role="status"></p>
                </form>
                <hr class="my-4">
                <h2 class="h4" style="color:var(--ice);">PDF to Word</h2>
                <p style="color:var(--silver);">Upload a PDF and get a Word file (.docx) of its text. The text is converted, so complex formatting may simplify.</p>
                <form id="pdfWordForm">
                    <div class="mb-3">
                        <label class="form-label" for="pdfWordFile">Choose a PDF file</label>
                        <input type="file" class="form-control" id="pdfWordFile" accept=".pdf">
                    </div>
                    <button type="submit" class="btn btn-emerald">Download Word File</button>
                    <p id="pdfWordStatus" class="mt-3 mb-0" style="color:var(--silver);" role="status"></p>
                </form>

            <?php else: ?>
                <p style="color:var(--silver);">This tool is not ready yet. Please check back soon.</p>
            <?php endif; ?>
        </div>

        <?php if (isset($toolSeo[$tool['slug']])): ?>
            <?php $seo = $toolSeo[$tool['slug']]; ?>
            <section class="mt-5">
                <h2 class="h4" style="color:var(--ice);"><?= e($seo['how']) ?></h2>
                <ol style="color:var(--silver);">
                    <?php foreach ($seo['steps'] as $step): ?>
                        <li class="mb-1"><?= e($step) ?></li>
                    <?php endforeach; ?>
                </ol>
                <h2 class="h4 mt-4" style="color:var(--ice);">Frequently asked questions</h2>
                <?php foreach ($seo['faqs'] as $faq): ?>
                    <h3 class="h6 mt-3" style="color:var(--ice);"><?= e($faq['q']) ?></h3>
                    <p style="color:var(--silver);"><?= e($faq['a']) ?></p>
                <?php endforeach; ?>
            </section>
        <?php endif; ?>

        <div class="text-center mt-4">
            <a href="/tools.php" class="btn btn-outline-emerald">Back to Free Tools</a>
        </div>
    </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
