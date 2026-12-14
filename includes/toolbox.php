<?php
/**
 * Faiq Imran Portfolio — Inline tool workspace for the home page.
 *
 * Opens under the Free Tools grid when a card's "Open Tool" button
 * is clicked (see assets/js/main.js). Same forms as tool.php, so
 * the same handlers in main.js wire them up; the real tool
 * backends (video download, QR, PDF, password, word counter) are
 * unchanged. The PDF Converter shows the preview's three tabs
 * (Image to PDF, Word to PDF, PDF to Word); Text to PDF stays on
 * the tool.php page only.
 *
 * Expects $tools (from index.php) in scope.
 */

$toolBySlug = [];
foreach ($tools as $t) {
    $toolBySlug[(string) $t['slug']] = $t;
}
$toolTitle = static function (string $slug, string $fallback) use ($toolBySlug): string {
    return (string) ($toolBySlug[$slug]['title'] ?? $fallback);
};
$toolDesc = static function (string $slug, string $fallback) use ($toolBySlug): string {
    return (string) ($toolBySlug[$slug]['description'] ?? $fallback);
};
$downloaderSlugs = ['youtube-downloader', 'facebook-downloader', 'instagram-downloader', 'tiktok-downloader'];
$hasDownloader = false;
foreach ($downloaderSlugs as $slug) {
    if (isset($toolBySlug[$slug])) {
        $hasDownloader = true;
        break;
    }
}
?>
<div class="toolbox" id="toolbox" hidden>
    <?php if ($hasDownloader): ?>
        <div class="toolbox-panel" id="toolbox-downloader" data-tool-panel="downloader" hidden>
            <h3 id="dlTitle"><?= e($toolTitle('youtube-downloader', 'YouTube Video Downloader')) ?></h3>
            <p id="dlIntro"><?= e($toolDesc('youtube-downloader', 'Paste a video link below. The tool will check the link and show one Download MP4 button.')) ?></p>
            <form id="dlForm" data-platform="youtube">
                <div class="mb-3">
                    <label class="form-label" for="dlUrl" id="dlLabel">Video link</label>
                    <input type="url" class="form-control" id="dlUrl" placeholder="https://www.youtube.com/watch?v=..." required>
                </div>
                <button type="submit" class="btn btn-emerald" id="dlSubmit">Fetch Video</button>
                <p id="dlStatus" class="mt-3 mb-0" style="color:var(--silver);" role="status"></p>
            </form>
            <div id="dlResult" class="mt-3"></div>
            <p class="mt-4 mb-0" style="color:var(--silver);font-size:.9rem;">Note: downloads only work for videos the platform allows. Some videos are blocked by the platform itself, and in that case the tool will say so.</p>
        </div>
    <?php endif; ?>

    <?php if (isset($toolBySlug['video-clipper'])): ?>
        <div class="toolbox-panel" id="toolbox-video-clipper" data-tool-panel="video-clipper" hidden>
            <h3><?= e($toolTitle('video-clipper', 'Video Clipper')) ?></h3>
            <p><?= e($toolDesc('video-clipper', 'Paste any video link, preview it, and split it into 10-second clips with a smooth zoom effect and English subtitles when the video has them.')) ?></p>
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
        </div>
    <?php endif; ?>

    <?php if (isset($toolBySlug['qr-generator'])): ?>
        <div class="toolbox-panel" id="toolbox-qr-generator" data-tool-panel="qr-generator" hidden>
            <h3><?= e($toolTitle('qr-generator', 'QR Code Generator')) ?></h3>
            <p><?= e($toolDesc('qr-generator', 'Type any text or link and get a QR code you can download as a PNG image.')) ?></p>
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
                <button type="submit" class="btn btn-emerald mt-3">Make QR Code</button>
            </form>
            <div id="qrPreview" class="mt-4 text-center">
                <p class="text-muted mb-0">Type some text or a link above to see the QR code here.</p>
            </div>
            <div class="text-center mt-3">
                <a id="qrDownload" class="btn btn-outline-emerald" href="#" download="qr-code.png" style="display:none;">Download PNG</a>
            </div>
        </div>
    <?php endif; ?>

    <?php if (isset($toolBySlug['pdf-maker'])): ?>
        <div class="toolbox-panel" id="toolbox-pdf-maker" data-tool-panel="pdf-maker" hidden>
            <h3><?= e($toolTitle('pdf-maker', 'PDF Converter')) ?></h3>
            <p><?= e($toolDesc('pdf-maker', 'Convert files to PDF, or a PDF back to Word, right in your browser. Nothing is uploaded to our server.')) ?></p>
            <div class="tool-tabs" role="tablist" aria-label="PDF Converter options">
                <button type="button" class="tool-tab active" data-pdf-tab="img" role="tab" aria-selected="true">Image to PDF</button>
                <button type="button" class="tool-tab" data-pdf-tab="word" role="tab" aria-selected="false">Word to PDF</button>
                <button type="button" class="tool-tab" data-pdf-tab="pdfword" role="tab" aria-selected="false">PDF to Word</button>
            </div>
            <div class="tool-tab-panel" id="pdfTabImg" role="tabpanel">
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
            </div>
            <div class="tool-tab-panel" id="pdfTabWord" role="tabpanel" hidden>
                <p style="color:var(--silver);">Upload a Word file (.docx) and get a PDF of its text. The text is converted, so complex formatting may simplify.</p>
                <form id="wordForm">
                    <div class="mb-3">
                        <label class="form-label" for="wordFile">Choose a Word file</label>
                        <input type="file" class="form-control" id="wordFile" accept=".docx,.doc">
                    </div>
                    <button type="submit" class="btn btn-emerald">Download PDF</button>
                    <p id="wordStatus" class="mt-3 mb-0" style="color:var(--silver);" role="status"></p>
                </form>
            </div>
            <div class="tool-tab-panel" id="pdfTabPdfWord" role="tabpanel" hidden>
                <p style="color:var(--silver);">Upload a PDF and get a Word file (.docx) of its text. The text is converted, so complex formatting may simplify.</p>
                <form id="pdfWordForm">
                    <div class="mb-3">
                        <label class="form-label" for="pdfWordFile">Choose a PDF file</label>
                        <input type="file" class="form-control" id="pdfWordFile" accept=".pdf">
                    </div>
                    <button type="submit" class="btn btn-emerald">Download Word File</button>
                    <p id="pdfWordStatus" class="mt-3 mb-0" style="color:var(--silver);" role="status"></p>
                </form>
            </div>
        </div>
    <?php endif; ?>

    <?php if (isset($toolBySlug['password-generator'])): ?>
        <div class="toolbox-panel" id="toolbox-password-generator" data-tool-panel="password-generator" hidden>
            <h3><?= e($toolTitle('password-generator', 'Password Generator')) ?></h3>
            <p><?= e($toolDesc('password-generator', 'Generate a strong random password. It is made in your browser only and never sent to our server.')) ?></p>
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
        </div>
    <?php endif; ?>

    <?php if (isset($toolBySlug['word-counter'])): ?>
        <div class="toolbox-panel" id="toolbox-word-counter" data-tool-panel="word-counter" hidden>
            <h3><?= e($toolTitle('word-counter', 'Word Counter')) ?></h3>
            <p><?= e($toolDesc('word-counter', 'Paste your text below and see the word count instantly. Your text never leaves your browser.')) ?></p>
            <div class="mb-3">
                <label class="form-label" for="wcInput">Your text</label>
                <textarea class="form-control" id="wcInput" rows="8" placeholder="Type or paste your text here..."></textarea>
            </div>
            <div class="row g-3 text-center">
                <div class="col-6 col-md-4"><div class="stat-card"><div class="stat-num" id="wcWords">0</div><div class="stat-label">Words</div></div></div>
                <div class="col-6 col-md-4"><div class="stat-card"><div class="stat-num" id="wcChars">0</div><div class="stat-label">Characters</div></div></div>
                <div class="col-6 col-md-4"><div class="stat-card"><div class="stat-num" id="wcNoSpaces">0</div><div class="stat-label">No spaces</div></div></div>
                <div class="col-6 col-md-4"><div class="stat-card"><div class="stat-num" id="wcSentences">0</div><div class="stat-label">Sentences</div></div></div>
                <div class="col-6 col-md-4"><div class="stat-card"><div class="stat-num" id="wcReading">Less than 1 min</div><div class="stat-label">Reading time</div></div></div>
            </div>
        </div>
    <?php endif; ?>
    <?php if (isset($toolBySlug['select-a-person'])): ?>
        <div class="toolbox-panel" id="toolbox-select-a-person" data-tool-panel="select-a-person" hidden>
            <h3><?= e($toolTitle('select-a-person', 'Select a Person')) ?></h3>
            <p><?= e($toolDesc('select-a-person', 'Write one name on each line, then spin the wheel.')) ?></p>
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
        </div>
    <?php endif; ?>
    <?php if (isset($toolBySlug['flappy-bird'])): ?>
        <div class="toolbox-panel" id="toolbox-flappy-bird" data-tool-panel="flappy-bird" hidden>
            <h3><?= e($toolTitle('flappy-bird', 'Flappy Bird')) ?></h3>
            <p><?= e($toolDesc('flappy-bird', 'Tap to flap and fly through the pipes.')) ?></p>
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
        </div>
    <?php endif; ?>

    <?php if (isset($toolBySlug['tic-tac-toe'])): ?>
        <div class="toolbox-panel" id="toolbox-tic-tac-toe" data-tool-panel="tic-tac-toe" hidden>
            <h3><?= e($toolTitle('tic-tac-toe', 'Tic-Tac-Toe')) ?></h3>
            <p><?= e($toolDesc('tic-tac-toe', 'Play X and O against the computer or a friend.')) ?></p>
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
        </div>
    <?php endif; ?>

    <?php if (isset($toolBySlug['teen-goti'])): ?>
        <div class="toolbox-panel" id="toolbox-teen-goti" data-tool-panel="teen-goti" hidden>
            <h3><?= e($toolTitle('teen-goti', 'Teen Goti')) ?></h3>
            <p><?= e($toolDesc('teen-goti', 'Play Teen Goti, the classic three pieces board game, against the computer or a friend.')) ?></p>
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
        </div>
    <?php endif; ?>
</div>
