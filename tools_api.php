<?php
/**
 * Faiq Imran Portfolio — Tools API.
 *
 * Actions:
 *   qr       GET  ?action=qr&text=...        → PNG QR code image (add &download=1 to force download)
 *   info     GET  ?action=info&platform=youtube|facebook|instagram|tiktok&url=...
 *                                        → JSON: video title, thumbnail and formats, or a friendly error
 *   download GET  ?action=download&platform=...&url=...&format=mp4
 *                                        → downloads the best MP4 video with yt-dlp
 *                                          and serves the file itself as an attachment
 *                                          (yt-dlp must be installed; ffmpeg is needed
 *                                          to merge video + audio formats)
 *
 * Notes:
 * - Video downloads need yt-dlp on the server. When it is missing, the
 *   API says so plainly instead of failing. YouTube links are checked
 *   with the public oEmbed endpoint so a title and thumbnail can still
 *   be shown even without yt-dlp.
 * - All URLs are validated against a host list per platform, and every
 *   shell value is escaped. No user input ever reaches the shell raw.
 */

declare(strict_types=1);

require __DIR__ . '/includes/config.php';

$action = trim((string) ($_GET['action'] ?? ''));

/** Send a JSON response and stop. */
function api_json(array $data, int $status = 200): void
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    exit;
}

/** Hosts allowed for each platform. */
function platform_hosts(string $platform): array
{
    return match ($platform) {
        'youtube'   => ['youtube.com', 'www.youtube.com', 'm.youtube.com', 'youtu.be', 'www.youtu.be'],
        'facebook'  => ['facebook.com', 'www.facebook.com', 'm.facebook.com', 'fb.watch', 'www.fb.watch'],
        'instagram' => ['instagram.com', 'www.instagram.com'],
        'tiktok'    => ['tiktok.com', 'www.tiktok.com', 'm.tiktok.com', 'vm.tiktok.com', 'vt.tiktok.com'],
        default     => [],
    };
}

/** Validate a video URL for the given platform. Returns the URL or ''. */
function valid_video_url(string $platform, string $url): string
{
    $url = trim($url);
    if ($url === '' || !filter_var($url, FILTER_VALIDATE_URL)) {
        return '';
    }
    $parts = parse_url($url);
    if (($parts['scheme'] ?? '') !== 'https' && ($parts['scheme'] ?? '') !== 'http') {
        return '';
    }
    $host = strtolower((string) ($parts['host'] ?? ''));
    if (!in_array($host, platform_hosts($platform), true)) {
        return '';
    }

    return $url;
}

/** Is yt-dlp installed on this server? */
function ytdlp_path(): string
{
    static $path = null;
    if ($path !== null) {
        return $path;
    }
    $which = trim((string) shell_exec('command -v yt-dlp 2>/dev/null'));
    $path  = ($which !== '' && is_executable($which)) ? $which : '';
    return $path;
}

// ---------------------------------------------------------------------
// QR code image (server fallback when the qrcodejs CDN is unavailable).
//   size  = output size in pixels (the UI sends 128 / 256 / 512)
//   color = module colour as a 6-digit hex value, with or without '#'
// phpqrcode is monochrome, so the colour is applied afterwards with GD
// and the image is scaled to the exact requested pixel size.
// ---------------------------------------------------------------------
if ($action === 'qr') {
    $text = trim((string) ($_GET['text'] ?? ''));
    if ($text === '' || mb_strlen($text) > 500) {
        http_response_code(400);
        exit('Missing or too long text.');
    }
    $download = ($_GET['download'] ?? '') === '1';
    // Requested output size in pixels (64–1024, default 256).
    $px = (int) ($_GET['size'] ?? 256);
    $px = max(64, min(1024, $px));
    // Requested module colour as hex; anything invalid falls back to black.
    $colorHex = ltrim(trim((string) ($_GET['color'] ?? '')), '#');
    if (!preg_match('/^[0-9a-fA-F]{6}$/', $colorHex)) {
        $colorHex = '000000';
    }
    $cr = hexdec(substr($colorHex, 0, 2));
    $cg = hexdec(substr($colorHex, 2, 2));
    $cb = hexdec(substr($colorHex, 4, 2));

    $tmpFile = sys_get_temp_dir() . '/fp_qr_' . bin2hex(random_bytes(8)) . '.png';
    require_once __DIR__ . '/vendor/phpqrcode/qrlib.php';
    QRcode::png($text, $tmpFile, QR_ECLEVEL_M, 8, 2);
    if (!is_file($tmpFile)) {
        http_response_code(500);
        exit('Could not create the QR code.');
    }
    $src = @imagecreatefrompng($tmpFile);
    @unlink($tmpFile);
    if ($src === false) {
        http_response_code(500);
        exit('Could not create the QR code.');
    }
    if (!imageistruecolor($src)) {
        imagepalettetotruecolor($src);
    }
    // Recolour the dark modules to the requested colour.
    $dark = imagecolorallocate($src, $cr, $cg, $cb);
    $w = imagesx($src);
    $h = imagesy($src);
    for ($y = 0; $y < $h; $y++) {
        for ($x = 0; $x < $w; $x++) {
            $c = imagecolorat($src, $x, $y);
            if ((($c >> 16) & 0xFF) < 128 && (($c >> 8) & 0xFF) < 128 && ($c & 0xFF) < 128) {
                imagesetpixel($src, $x, $y, $dark);
            }
        }
    }
    // Scale to the exact requested pixel size. Nearest neighbour keeps
    // the modules crisp instead of blurring the edges.
    $out = imagescale($src, $px, $px, IMG_NEAREST_NEIGHBOUR);
    imagedestroy($src);
    if ($out === false) {
        http_response_code(500);
        exit('Could not create the QR code.');
    }
    header('Content-Type: image/png');
    header('Cache-Control: no-store');
    if ($download) {
        header('Content-Disposition: attachment; filename="qr-code.png"');
    }
    imagepng($out);
    imagedestroy($out);
    exit;
}

// ---------------------------------------------------------------------
// Video link info.
// ---------------------------------------------------------------------
if ($action === 'info') {
    $platform = trim((string) ($_GET['platform'] ?? ''));
    $url      = valid_video_url($platform, (string) ($_GET['url'] ?? ''));
    if ($url === '') {
        api_json(['ok' => false, 'error' => 'Please paste a valid ' . $platform . ' video link.'], 400);
    }

    $ytdlp = ytdlp_path();
    if ($ytdlp !== '') {
        $cmd = 'timeout 25 ' . escapeshellarg($ytdlp)
            . ' --no-playlist --dump-single-json --no-warnings --no-progress '
            . escapeshellarg($url) . ' 2>/dev/null';
        $out = shell_exec($cmd);
        $data = $out !== null ? json_decode($out, true) : null;
        if (is_array($data) && !empty($data['title'])) {
            $formats = [];
            foreach (($data['formats'] ?? []) as $f) {
                if (empty($f['format_id']) || empty($f['ext'])) {
                    continue;
                }
                $id = (string) $f['format_id'];
                // Skip formats yt-dlp cannot download with the
                // video+audio selector: YouTube's SABR default
                // formats (233/234) and storyboard thumbnails
                // (sb*). Listing them only offers the visitor a
                // download that fails with a 502.
                if ($id === '233' || $id === '234' || str_starts_with($id, 'sb')) {
                    continue;
                }
                $label = ($f['format_note'] ?? $f['ext'] ?? '') . ' ' . ($f['ext'] ?? '');
                $label = trim($label);
                if (($f['height'] ?? 0) > 0) {
                    $label = $f['height'] . 'p ' . ($f['ext'] ?? '');
                }
                $formats[] = ['id' => (string) $f['format_id'], 'label' => $label !== '' ? $label : (string) $f['format_id']];
            }
            // Keep the list short: best format per height, plus audio-only.
            $seen = [];
            $formats = array_values(array_filter($formats, static function (array $f) use (&$seen): bool {
                if (isset($seen[$f['label']])) {
                    return false;
                }
                $seen[$f['label']] = true;
                return true;
            }));
            $formats = array_slice($formats, 0, 12);
            api_json([
                'ok'        => true,
                'title'     => (string) $data['title'],
                'thumbnail' => (string) ($data['thumbnail'] ?? ''),
                'formats'   => $formats,
                'has_ytdlp' => true,
            ]);
        }
        api_json(['ok' => false, 'error' => 'That video could not be read. It may be private, removed, or the platform may be blocking downloads.']);
    }

    // No yt-dlp: YouTube links can still be checked with oEmbed.
    if ($platform === 'youtube') {
        $oembed = 'https://www.youtube.com/oembed?url=' . urlencode($url) . '&format=json';
        // Honour the egress proxy when one is set (VMs behind a proxy
        // need it). cURL handles proxy auth; file_get_contents is the
        // fallback for servers without the curl extension.
        $body = false;
        if (function_exists('curl_init')) {
            $ch = curl_init($oembed);
            curl_setopt_array($ch, [
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_TIMEOUT        => 10,
                CURLOPT_USERAGENT      => 'Mozilla/5.0',
                CURLOPT_FOLLOWLOCATION => true,
                CURLOPT_MAXREDIRS      => 3,
            ]);
            $proxyUrl = getenv('https_proxy') ?: getenv('HTTPS_PROXY') ?: getenv('http_proxy') ?: getenv('HTTP_PROXY') ?: '';
            if ($proxyUrl !== '') {
                curl_setopt($ch, CURLOPT_PROXY, $proxyUrl);
            }
            $body = curl_exec($ch);
            curl_close($ch);
        } else {
            $ctx = stream_context_create(['http' => ['timeout' => 10, 'header' => "User-Agent: Mozilla/5.0\r\n"]]);
            $body = @file_get_contents($oembed, false, $ctx);
        }
        $data = $body !== false ? json_decode($body, true) : null;
        if (is_array($data) && !empty($data['title'])) {
            api_json([
                'ok'        => true,
                'title'     => (string) $data['title'],
                'thumbnail' => (string) ($data['thumbnail_url'] ?? ''),
                'formats'   => [],
                'has_ytdlp' => false,
            ]);
        }
        api_json(['ok' => false, 'error' => 'That YouTube link could not be checked. It may be private, removed, or wrong.']);
    }

    api_json(['ok' => false, 'error' => 'Video downloads are not set up on this server yet (yt-dlp is missing). The link itself looks fine, but no download can be offered right now.']);
}

// ---------------------------------------------------------------------
// Video download: fetch the video with yt-dlp and serve the file
// itself as a download (Content-Disposition: attachment), so it lands
// in the phone's Downloads and can be saved to the gallery from there.
// ---------------------------------------------------------------------
if ($action === 'download') {
    $platform = trim((string) ($_GET['platform'] ?? ''));
    $url      = valid_video_url($platform, (string) ($_GET['url'] ?? ''));
    $format   = trim((string) ($_GET['format'] ?? ''));
    if ($url === '' || !preg_match('/^[a-z0-9][a-z0-9\-_]*$/i', $format)) {
        http_response_code(400);
        exit('Bad request.');
    }
    $ytdlp = ytdlp_path();
    if ($ytdlp === '') {
        http_response_code(503);
        exit('Video downloads are not set up on this server yet.');
    }
    // A real download can take a while; give it up to 10 minutes.
    set_time_limit(600);

    $tmpDir = sys_get_temp_dir() . '/fp_dl_' . bin2hex(random_bytes(8));
    if (!mkdir($tmpDir, 0700, true)) {
        http_response_code(500);
        exit('The download could not be started. Please try again.');
    }
    // One button, one download: format=mp4 means the best MP4 video
    // with the best audio merged in (ffmpeg), so the visitor never has
    // to pick a quality and never hits a format yt-dlp cannot fetch.
    // Merged files come out as MP4 for phone compatibility.
    if ($format === 'mp4') {
        // Best MP4 up to Full HD (1080p): the highest quality the
        // platform serves in MP4, with the best audio merged in
        // (ffmpeg). Files are bigger than 720p, so very long videos
        // can take a while; the 10-minute fetch limit still applies.
        $selector = 'bv*[ext=mp4][height<=1080]+ba[ext=m4a]/b[ext=mp4][height<=1080]/bv*[height<=1080]+ba/b';
    } else {
        // Pick the chosen format. If it is video-only, the best audio
        // track is merged in (ffmpeg). Combined and audio-only formats
        // are used as they are.
        $selector = 'bv[format_id="' . $format . '"]+ba/b[format_id="' . $format . '"]';
    }
    $cmd = 'timeout 600 ' . escapeshellarg($ytdlp)
        . ' --no-playlist --no-warnings --no-progress'
        . ' --max-filesize 500M'
        . ' -f ' . escapeshellarg($selector)
        . ' --merge-output-format mp4'
        . ' -o ' . escapeshellarg($tmpDir . '/fp_dl.%(ext)s') . ' '
        . escapeshellarg($url) . ' 2>' . escapeshellarg($tmpDir . '/err.log');
    exec($cmd, $outLines, $code);
    $files = array_values(array_filter(
        glob($tmpDir . '/fp_dl.*') ?: [],
        static fn(string $f): bool => !str_ends_with($f, '.part') && is_file($f)
    ));
    if ($code !== 0 || $files === []) {
        $err = @file_get_contents($tmpDir . '/err.log');
        if ($err !== false && trim($err) !== '') {
            error_log('yt-dlp download failed: ' . substr(trim($err), 0, 300));
        }
        foreach (glob($tmpDir . '/*') ?: [] as $f) { @unlink($f); }
        @rmdir($tmpDir);
        http_response_code(502);
        exit('That video could not be downloaded. It may be private, removed, or the platform may be blocking downloads.');
    }
    $file = $files[0];
    $ext  = strtolower(pathinfo($file, PATHINFO_EXTENSION));
    $mime = match ($ext) {
        'mp4', 'm4v' => 'video/mp4',
        'webm'       => 'video/webm',
        'mkv'        => 'video/x-matroska',
        'mov'        => 'video/quicktime',
        'avi'        => 'video/x-msvideo',
        'm4a'        => 'audio/mp4',
        'mp3'        => 'audio/mpeg',
        'opus'       => 'audio/opus',
        'ogg', 'oga' => 'audio/ogg',
        'wav'        => 'audio/wav',
        default      => 'application/octet-stream',
    };
    $name = basename($file);
    $name = preg_replace('/[^A-Za-z0-9._\- ]+/', '_', $name) ?? 'video';
    $name = trim($name, '._');
    if ($name === '' || $name === $ext) {
        $name = 'video.' . $ext;
    }
    if (strlen($name) > 120) {
        $name = substr($name, 0, 110) . '.' . $ext;
    }
    $size = filesize($file);
    header('Content-Type: ' . $mime);
    header('Content-Disposition: attachment; filename="' . $name . '"');
    header('Content-Length: ' . (string) $size);
    header('Cache-Control: no-store');
    // The 10-minute limit set above covers fetching the video. Serving
    // the file to a slow phone connection needs its own budget, or PHP
    // stops mid-file and the phone gets a partial download. Stream the
    // file in chunks with no time limit so it always finishes.
    set_time_limit(0);
    ignore_user_abort(true);
    while (ob_get_level() > 0) { ob_end_clean(); }
    $handle = fopen($file, 'rb');
    if ($handle === false) {
        readfile($file);
    } else {
        while (!feof($handle)) {
            echo fread($handle, 8 * 1024 * 1024);
            flush();
        }
        fclose($handle);
    }
    @unlink($file);
    @unlink($tmpDir . '/err.log');
    @rmdir($tmpDir);
    exit;
}

api_json(['ok' => false, 'error' => 'Unknown action.'], 400);
