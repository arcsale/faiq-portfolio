<?php
/**
 * Faiq Imran Portfolio — Video Clipper background worker (CLI only).
 *
 *   php scripts/clip_worker.php <job-id> fetch <base64-url>
 *   php scripts/clip_worker.php <job-id> clip
 *
 * fetch: download the video with yt-dlp (best MP4 up to 1280px on
 *        either side, so landscape is 720p-class and vertical reels
 *        stay sharp), normalise it to H.264/AAC MP4 when needed so
 *        every browser can preview it, then mark the job fetched.
 * clip:  split the fetched video into exact 10-second MP4 clips
 *        (one accurate ffmpeg cut per clip), make a
 *        thumbnail per clip, then mark the job done.
 *
 * Progress is written to the job's status.json for the browser to
 * poll. Every failure lands there too as a friendly message.
 */

declare(strict_types=1);

if (php_sapi_name() !== 'cli') {
    http_response_code(404);
    exit;
}

require dirname(__DIR__) . '/includes/clipper.php';

set_time_limit(0);
ignore_user_abort(true);

$jobId = (string) ($argv[1] ?? '');
$mode  = (string) ($argv[2] ?? '');
if (!clip_job_id_valid($jobId) || !in_array($mode, ['fetch', 'clip'], true)) {
    fwrite(STDERR, "Usage: clip_worker.php <job-id> fetch|clip [base64-url]\n");
    exit(1);
}
$dir = clip_job_dir($jobId);
if (!is_dir($dir)) {
    fwrite(STDERR, "Job folder missing.\n");
    exit(1);
}

/** Mark the job failed with a visitor-friendly message and stop. */
function clip_fail(string $dir, string $message, string $detail = ''): void
{
    if ($detail !== '') {
        error_log('clip_worker: ' . substr($detail, 0, 500));
        @file_put_contents($dir . '/worker.log', $detail . "\n", FILE_APPEND);
    }
    clip_status_write($dir, ['state' => 'error', 'error' => $message, 'percent' => null]);
    exit(0);
}

/** Path of a command-line tool, or '' when it is not installed. */
function clip_tool(string $name): string
{
    $which = trim((string) shell_exec('command -v ' . escapeshellarg($name) . ' 2>/dev/null'));
    return ($which !== '' && is_executable($which)) ? $which : '';
}

/**
 * Run a shell command, feeding each stdout line to $onLine (for
 * progress). Returns [exit code, all stdout, stderr tail].
 */
function clip_run(string $cmd, ?callable $onLine, int $deadlineSeconds): array
{
    $process = proc_open($cmd, [
        0 => ['file', '/dev/null', 'r'],
        1 => ['pipe', 'w'],
        2 => ['pipe', 'w'],
    ], $pipes);
    if (!is_resource($process)) {
        return [1, '', 'Could not start the command.'];
    }
    stream_set_blocking($pipes[1], false);
    stream_set_blocking($pipes[2], false);

    $stdout = '';
    $stderr = '';
    $buffer = '';
    $deadline = time() + $deadlineSeconds;
    $code = null;

    while (true) {
        $chunk = stream_get_contents($pipes[1]);
        if ($chunk !== false && $chunk !== '') {
            $stdout .= $chunk;
            $buffer .= $chunk;
            while (($pos = strpos($buffer, "\n")) !== false) {
                $line = substr($buffer, 0, $pos);
                $buffer = substr($buffer, $pos + 1);
                if ($onLine !== null) {
                    $onLine(trim($line));
                }
            }
        }
        $errChunk = stream_get_contents($pipes[2]);
        if ($errChunk !== false && $errChunk !== '') {
            $stderr = substr($stderr . $errChunk, -4000);
        }

        $status = proc_get_status($process);
        if (!$status['running']) {
            $code = (int) $status['exitcode'];
            // Drain whatever is left.
            $rest = stream_get_contents($pipes[1]);
            if ($rest !== false && $rest !== '') {
                $stdout .= $rest;
                $buffer .= $rest;
            }
            $errRest = stream_get_contents($pipes[2]);
            if ($errRest !== false && $errRest !== '') {
                $stderr = substr($stderr . $errRest, -4000);
            }
            break;
        }
        if (time() > $deadline) {
            proc_terminate($process, 9);
            $code = 124;
            $stderr .= "\nTimed out.";
            break;
        }
        usleep(100000);
    }
    if ($buffer !== '' && $onLine !== null) {
        $onLine(trim($buffer));
    }
    fclose($pipes[1]);
    fclose($pipes[2]);
    proc_close($process);
    return [$code ?? 1, $stdout, $stderr];
}

/** Probe a media file with ffprobe. Returns decoded JSON or null. */
function clip_probe(string $ffprobe, string $file): ?array
{
    $cmd = escapeshellarg($ffprobe)
        . ' -v error -show_entries format=duration -show_entries stream=codec_type,codec_name,width,height'
        . ' -of json ' . escapeshellarg($file) . ' 2>/dev/null';
    $out = shell_exec($cmd);
    $data = $out !== null ? json_decode($out, true) : null;
    return is_array($data) ? $data : null;
}

$ffmpeg  = clip_tool('ffmpeg');
$ffprobe = clip_tool('ffprobe');
if ($ffmpeg === '' || $ffprobe === '') {
    clip_fail($dir, 'The clipper is not set up on this server yet (ffmpeg is missing).');
}

// ---------------------------------------------------------------------
// FETCH: download the video from the visitor's link.
// ---------------------------------------------------------------------
if ($mode === 'fetch') {
    $url = base64_decode((string) ($argv[3] ?? ''), true);
    if ($url === false || clip_valid_url($url) === '') {
        clip_fail($dir, 'Please paste a valid video link (starting with http:// or https://).');
    }
    $ytdlp = clip_tool('yt-dlp');
    if ($ytdlp === '') {
        clip_fail($dir, 'The clipper is not set up on this server yet (yt-dlp is missing).');
    }

    clip_status_write($dir, ['state' => 'fetching', 'percent' => null, 'error' => null]);

    // First read the video info: title, length, live or not.
    [$code, $out, $err] = clip_run(
        'timeout 60 ' . escapeshellarg($ytdlp)
        . ' --no-playlist --dump-single-json --no-warnings --no-progress '
        . escapeshellarg($url),
        null,
        90
    );
    $info = $code === 0 ? json_decode(trim($out), true) : null;
    if (!is_array($info) || empty($info['title'])) {
        clip_fail($dir, 'That video could not be read. It may be private, removed, or the platform may be blocking downloads.', $err);
    }
    if (!empty($info['is_live'])) {
        clip_fail($dir, 'That is a live stream. Please use a finished video so it can be clipped.');
    }
    $knownDuration = isset($info['duration']) && is_numeric($info['duration']) ? (float) $info['duration'] : 0.0;
    if ($knownDuration > CLIP_MAX_DURATION) {
        clip_fail($dir, 'That video is longer than 30 minutes. Please use a shorter video (up to 30 minutes) so the clips stay quick to make.');
    }
    $title = trim((string) $info['title']);

    // Download the best MP4 up to 1280px on either side: landscape
    // comes out 720p-class, vertical reels 720x1280. Small enough to
    // clip fast and download quickly, sharp enough for social media.
    $selector = 'bv*[ext=mp4][width<=1280][height<=1280]+ba[ext=m4a]'
        . '/b[ext=mp4][width<=1280][height<=1280]'
        . '/bv*[width<=1280][height<=1280]+ba/b';
    $lastWrite = 0;
    [$code, , $err] = clip_run(
        'timeout 600 ' . escapeshellarg($ytdlp)
        . ' --no-playlist --no-warnings --newline'
        . ' --max-filesize ' . (int) (CLIP_MAX_BYTES / 1024 / 1024) . 'M'
        . ' -f ' . escapeshellarg($selector)
        . ' --merge-output-format mp4'
        . ' -o ' . escapeshellarg($dir . '/source.%(ext)s') . ' '
        . escapeshellarg($url),
        static function (string $line) use ($dir, &$lastWrite): void {
            if (preg_match('/\[download\]\s+(\d+(?:\.\d+)?)%/', $line, $m)
                && time() - $lastWrite >= 1) {
                $lastWrite = time();
                clip_status_write($dir, ['percent' => (int) round((float) $m[1])]);
            }
        },
        660
    );
    $files = array_values(array_filter(
        glob($dir . '/source.*') ?: [],
        static fn(string $f): bool => is_file($f)
            && !str_ends_with($f, '.part')
            && !str_ends_with($f, '.ytdl')
            && basename($f) !== 'source.mp4.tmp'
    ));
    if ($code !== 0 || $files === []) {
        clip_fail($dir, 'That video could not be downloaded. It may be private, removed, too large, or the platform may be blocking downloads.', $err);
    }
    $downloaded = $files[0];

    // Inspect what actually arrived.
    $probe = clip_probe($ffprobe, $downloaded);
    $duration = (float) ($probe['format']['duration'] ?? 0);
    $vcodec = '';
    $acodec = '';
    $width = 0;
    $height = 0;
    foreach (($probe['streams'] ?? []) as $stream) {
        if (($stream['codec_type'] ?? '') === 'video' && $vcodec === '') {
            $vcodec = (string) ($stream['codec_name'] ?? '');
            $width  = (int) ($stream['width'] ?? 0);
            $height = (int) ($stream['height'] ?? 0);
        }
        if (($stream['codec_type'] ?? '') === 'audio' && $acodec === '') {
            $acodec = (string) ($stream['codec_name'] ?? '');
        }
    }
    if ($vcodec === '' || $duration <= 0) {
        @unlink($downloaded);
        clip_fail($dir, 'That link does not contain a video that can be clipped.');
    }
    if ($duration > CLIP_MAX_DURATION + 5) {
        @unlink($downloaded);
        clip_fail($dir, 'That video is longer than 30 minutes. Please use a shorter video (up to 30 minutes) so the clips stay quick to make.');
    }

    // Normalise to H.264/AAC MP4 when needed, so the preview plays
    // in every browser and clipping is one clean pass.
    $source = $dir . '/source.mp4';
    $ext = strtolower(pathinfo($downloaded, PATHINFO_EXTENSION));
    $needsNormalise = $ext !== 'mp4'
        || $vcodec !== 'h264'
        || ($acodec !== '' && !in_array($acodec, ['aac', 'mp3'], true));
    if ($needsNormalise) {
        $normalised = $dir . '/source_norm.mp4';
        [$code, , $err] = clip_run(
            'timeout 900 ' . escapeshellarg($ffmpeg)
            . ' -hide_banner -loglevel error -nostdin -y'
            . ' -i ' . escapeshellarg($downloaded)
            . ' -map 0:v:0 -map 0:a?'
            . ' -vf ' . escapeshellarg('scale=trunc(iw/2)*2:trunc(ih/2)*2')
            . ' -c:v libx264 -preset veryfast -crf 23 -pix_fmt yuv420p'
            . ' -c:a aac -b:a 128k -movflags +faststart '
            . escapeshellarg($normalised),
            null,
            960
        );
        if ($code !== 0 || !is_file($normalised)) {
            clip_fail($dir, 'That video format could not be prepared for clipping. Please try another link.', $err);
        }
        @unlink($downloaded);
        rename($normalised, $source);
        $probe = clip_probe($ffprobe, $source);
        $duration = (float) ($probe['format']['duration'] ?? $duration);
        foreach (($probe['streams'] ?? []) as $stream) {
            if (($stream['codec_type'] ?? '') === 'video') {
                $width  = (int) ($stream['width'] ?? $width);
                $height = (int) ($stream['height'] ?? $height);
                break;
            }
        }
    } elseif ($downloaded !== $source) {
        rename($downloaded, $source);
    }

    clip_status_write($dir, [
        'state'    => 'fetched',
        'percent'  => null,
        'title'    => $title,
        'duration' => round($duration, 2),
        'width'    => $width,
        'height'   => $height,
        'size'     => (int) filesize($source),
        'clips'    => null,
        'count'    => null,
    ]);
    exit(0);
}

// ---------------------------------------------------------------------
// CLIP: split the fetched video into exact 10-second clips.
// ---------------------------------------------------------------------
$status = clip_status_read($dir);
$source = $dir . '/source.mp4';
if (!is_file($source)) {
    clip_fail($dir, 'This clip session has expired. Please fetch the video again.');
}
$duration = (float) ($status['duration'] ?? 0);
if ($duration <= 0) {
    $probe = clip_probe($ffprobe, $source);
    $duration = (float) ($probe['format']['duration'] ?? 0);
}
if ($duration <= 0) {
    clip_fail($dir, 'This clip session has expired. Please fetch the video again.');
}

foreach (glob($dir . '/clip-*.mp4') ?: [] as $old) {
    @unlink($old);
}
foreach (glob($dir . '/thumb-*.jpg') ?: [] as $old) {
    @unlink($old);
}

clip_status_write($dir, ['state' => 'clipping', 'percent' => 0, 'error' => null]);

// Clip lengths: exact 10-second pieces. A tiny leftover under half
// a second (container rounding) joins the last clip instead of
// becoming a broken sliver of a clip.
$lengths = [];
$remaining = $duration;
while ($remaining > 0.5) {
    $lengths[] = min((float) CLIP_SECONDS, $remaining);
    $remaining -= CLIP_SECONDS;
}
if ($remaining > 0 && $lengths !== []) {
    $lengths[count($lengths) - 1] += $remaining;
}
if ($lengths === []) {
    $lengths = [$duration];
}

// Make each clip on its own with an accurate seek and re-encode,
// so every clip is exactly 10 seconds, starts clean and plays
// anywhere. (The segment muxer was tried first; it cuts on its own
// keyframe maths and produced uneven clips.)
$clipFiles = [];
$start = 0.0;
foreach ($lengths as $index => $length) {
    $file = $dir . '/' . sprintf('clip-%03d.mp4', $index);
    [$code, , $err] = clip_run(
        'timeout 600 ' . escapeshellarg($ffmpeg)
        . ' -hide_banner -loglevel error -nostdin -y'
        . ' -ss ' . escapeshellarg(number_format($start, 3, '.', ''))
        . ' -i ' . escapeshellarg($source)
        . ' -t ' . escapeshellarg(number_format($length, 3, '.', ''))
        . ' -map 0:v:0 -map 0:a?'
        . ' -vf ' . escapeshellarg('scale=trunc(iw/2)*2:trunc(ih/2)*2')
        . ' -c:v libx264 -preset veryfast -crf 23 -pix_fmt yuv420p'
        . ' -c:a aac -b:a 128k -movflags +faststart '
        . escapeshellarg($file),
        null,
        660
    );
    if ($code !== 0 || !is_file($file) || filesize($file) === 0) {
        clip_fail($dir, 'The clips could not be made from that video. Please fetch it again and retry.', $err);
    }
    $clipFiles[] = $file;
    $start += $length;
    clip_status_write($dir, [
        'percent' => (int) min(99, floor(($index + 1) / count($lengths) * 100)),
    ]);
}

// A thumbnail for every clip, so the list is easy to browse.
$clips = [];
foreach ($clipFiles as $index => $file) {
    $n = $index + 1;
    $thumb = $dir . '/' . sprintf('thumb-%03d.jpg', $index);
    foreach (['0.5', '0'] as $seek) {
        [$thumbCode] = clip_run(
            'timeout 30 ' . escapeshellarg($ffmpeg)
            . ' -hide_banner -loglevel error -nostdin -y'
            . ' -ss ' . $seek . ' -i ' . escapeshellarg($file)
            . ' -frames:v 1 -vf ' . escapeshellarg('scale=480:-2') . ' -q:v 4 '
            . escapeshellarg($thumb),
            null,
            40
        );
        if ($thumbCode === 0 && is_file($thumb)) {
            break;
        }
    }
    $clipStart = array_sum(array_slice($lengths, 0, $index));
    $clips[] = [
        'n'     => $n,
        'file'  => sprintf('clip-%03d', $index),
        'thumb' => is_file($thumb) ? sprintf('thumb-%03d', $index) : null,
        'size'  => (int) filesize($file),
        'start' => (int) round($clipStart),
        'end'   => (int) round($clipStart + $lengths[$index]),
    ];
}

clip_status_write($dir, [
    'state'   => 'done',
    'percent' => 100,
    'clips'   => $clips,
    'count'   => count($clips),
]);
exit(0);
