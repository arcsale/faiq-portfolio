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

$page_title       = $tool['title'];
$page_description = (string) ($tool['description'] ?? $tool['title'] . ', a free tool by Faiq Imran.');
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
$page_schema_extra = $toolSchema;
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
                <p style="color:var(--silver);">Write one name on each line, then tap Pick a Person. The tool chooses one at random — perfect for deciding whose turn it is.</p>
                <form id="pickForm">
                    <div class="mb-3">
                        <label class="form-label" for="pickNames">Names (one per line)</label>
                        <textarea class="form-control" id="pickNames" rows="8" placeholder="Ahmed&#10;Sara&#10;Bilal&#10;Fatima"></textarea>
                    </div>
                    <button type="submit" class="btn btn-emerald" id="pickSubmit">Pick a Person</button>
                    <button type="button" class="btn btn-outline-emerald" id="pickClear">Clear</button>
                    <p id="pickStatus" class="mt-3 mb-0" style="color:var(--silver);" role="status"></p>
                </form>
                <div id="pickResult" class="mt-4 text-center" hidden>
                    <p class="mb-1" style="color:var(--silver);">Selected person</p>
                    <div id="pickName" class="section-title" style="font-size:2.2rem;"></div>
                </div>
                <p class="mt-4 mb-0" style="color:var(--silver);font-size:.9rem;">Tip: add at least two names. The pick is random every time.</p>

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

        <div class="text-center mt-4">
            <a href="/tools.php" class="btn btn-outline-emerald">Back to Free Tools</a>
        </div>
    </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
