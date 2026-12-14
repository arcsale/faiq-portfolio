<?php
/**
 * Faiq Imran Portfolio — Video Clipper shared helpers.
 *
 * Used by tools_api.php (web actions) and scripts/clip_worker.php
 * (background fetch + clipping). A clip job lives in its own folder
 * under the system temp dir:
 *
 *   fp_clip_<id>/status.json   job state the browser polls
 *   fp_clip_<id>/source.mp4    the fetched video (preview)
 *   fp_clip_<id>/clip-001.mp4  10-second clips
 *   fp_clip_<id>/thumb-001.jpg clip thumbnails
 *
 * Jobs are swept after a few hours, so nothing is kept forever.
 */

declare(strict_types=1);

const CLIP_SECONDS      = 10;          // length of every clip
const CLIP_MAX_DURATION = 1800;        // longest video accepted (30 minutes)
const CLIP_MAX_BYTES    = 500 * 1024 * 1024;
const CLIP_JOB_TTL      = 6 * 3600;    // clip folders live this long
const CLIP_MAX_ACTIVE   = 2;           // fetch/clip jobs running at once

/** Job ids are 16 lowercase hex characters, nothing else. */
function clip_job_id_valid(string $id): bool
{
    return (bool) preg_match('/^[a-f0-9]{16}$/', $id);
}

function clip_job_dir(string $id): string
{
    return sys_get_temp_dir() . '/fp_clip_' . $id;
}

/** Read a job's status, or null when the job does not exist. */
function clip_status_read(string $dir): ?array
{
    $raw = @file_get_contents($dir . '/status.json');
    if ($raw === false) {
        return null;
    }
    $data = json_decode($raw, true);
    return is_array($data) ? $data : null;
}

/**
 * Merge fields into a job's status and write it back atomically, so a
 * poll never reads a half-written file.
 */
function clip_status_write(string $dir, array $fields): void
{
    $status = clip_status_read($dir) ?? [];
    $status = array_merge($status, $fields);
    $status['updated'] = time();
    $tmp = $dir . '/status.json.tmp';
    file_put_contents($tmp, json_encode($status, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));
    rename($tmp, $dir . '/status.json');
}

/** Delete clip job folders older than the TTL. */
function clip_sweep(): void
{
    $cutoff = time() - CLIP_JOB_TTL;
    foreach (glob(sys_get_temp_dir() . '/fp_clip_*') ?: [] as $dir) {
        if (!is_dir($dir) || filemtime($dir) >= $cutoff) {
            continue;
        }
        foreach (glob($dir . '/*') ?: [] as $file) {
            @unlink($file);
        }
        @rmdir($dir);
    }
}

/** How many jobs are fetching or clipping right now. */
function clip_active_count(): int
{
    $count = 0;
    foreach (glob(sys_get_temp_dir() . '/fp_clip_*') ?: [] as $dir) {
        if (!is_dir($dir)) {
            continue;
        }
        $status = clip_status_read($dir);
        if ($status === null) {
            continue;
        }
        $state = (string) ($status['state'] ?? '');
        if (($state === 'fetching' || $state === 'clipping' || $state === 'queued')
            && time() - (int) ($status['updated'] ?? 0) < 180) {
            $count++;
        }
    }
    return $count;
}

/**
 * Validate a visitor-supplied video link. Any public http(s) link is
 * accepted (yt-dlp knows most video sites and direct media files),
 * but localhost and private/reserved addresses are refused so the
 * server can never be pointed at its own network.
 * Returns the URL, or '' when it is not acceptable.
 */
function clip_valid_url(string $url): string
{
    $url = trim($url);
    if ($url === '' || strlen($url) > 2048 || !filter_var($url, FILTER_VALIDATE_URL)) {
        return '';
    }
    $parts = parse_url($url);
    $scheme = strtolower((string) ($parts['scheme'] ?? ''));
    if ($scheme !== 'https' && $scheme !== 'http') {
        return '';
    }
    $host = strtolower((string) ($parts['host'] ?? ''));
    if ($host === '' || $host === 'localhost' || str_ends_with($host, '.local') || str_ends_with($host, '.internal')) {
        return '';
    }
    // IP literal: must be a public address.
    if (filter_var($host, FILTER_VALIDATE_IP)) {
        return filter_var($host, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)
            ? $url : '';
    }
    // Host name: when it resolves, every address must be public.
    $ips = @gethostbynamel($host);
    if (is_array($ips)) {
        foreach ($ips as $ip) {
            if (!filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)) {
                return '';
            }
        }
    }
    return $url;
}

/**
 * Which known platform a link belongs to: 'youtube', 'tiktok',
 * 'instagram', or null for anything else. Used to check the link
 * against the platform the visitor selected in the clipper.
 */
function clip_platform_of_url(string $url): ?string
{
    $host = strtolower((string) (parse_url($url, PHP_URL_HOST) ?? ''));
    if ($host === 'youtu.be' || $host === 'youtube.com' || str_ends_with($host, '.youtube.com')
        || $host === 'youtube-nocookie.com' || str_ends_with($host, '.youtube-nocookie.com')) {
        return 'youtube';
    }
    if ($host === 'tiktok.com' || str_ends_with($host, '.tiktok.com')) {
        return 'tiktok';
    }
    if ($host === 'instagram.com' || str_ends_with($host, '.instagram.com')) {
        return 'instagram';
    }
    return null;
}

/**
 * User-facing file name for clip number $n of $total, for example
 * Part-01.mp4, or Part-101.mp4 when there are 100 or more parts.
 */
function clip_part_name(int $n, int $total): string
{
    $width = max(2, strlen((string) max(1, $total)));
    return 'Part-' . str_pad((string) $n, $width, '0', STR_PAD_LEFT) . '.mp4';
}

/**
 * Start the background worker for a job. Mode is 'fetch' (download
 * the video from the link) or 'clip' (split the fetched video).
 * The URL travels base64-encoded so no shell quoting can break it.
 */
function clip_spawn(string $id, string $mode, string $url = ''): void
{
    $php = (PHP_BINARY !== '' && str_contains(basename(PHP_BINARY), 'php')) ? PHP_BINARY : 'php';
    $worker = dirname(__DIR__) . '/scripts/clip_worker.php';
    $cmd = 'nohup ' . escapeshellarg($php) . ' ' . escapeshellarg($worker)
        . ' ' . escapeshellarg($id) . ' ' . escapeshellarg($mode);
    if ($url !== '') {
        $cmd .= ' ' . escapeshellarg(base64_encode($url));
    }
    $cmd .= ' >> ' . escapeshellarg(clip_job_dir($id) . '/worker.log') . ' 2>&1 &';
    exec($cmd);
}

/**
 * Stream a file to the browser. Inline files (the preview player)
 * honour HTTP Range so seeking works; downloads are sent whole in
 * chunks with no time limit, so a slow phone connection still gets
 * the complete file.
 */
function clip_stream_file(string $path, string $mime, ?string $downloadName): void
{
    $size = (int) filesize($path);
    header('Content-Type: ' . $mime);
    header('Cache-Control: no-store');
    if ($downloadName !== null) {
        header('Content-Disposition: attachment; filename="' . $downloadName . '"');
    }

    $start = 0;
    $end   = $size - 1;
    $range = (string) ($_SERVER['HTTP_RANGE'] ?? '');
    if ($downloadName === null && $size > 0 && preg_match('/^bytes=(\d*)-(\d*)$/', trim($range), $m)) {
        if ($m[1] === '' && $m[2] !== '') {
            $start = max(0, $size - (int) $m[2]);          // suffix range
        } else {
            $start = (int) $m[1];
            $end   = $m[2] === '' ? $size - 1 : min((int) $m[2], $size - 1);
        }
        if ($start > $end || $start >= $size) {
            http_response_code(416);
            header('Content-Range: bytes */' . $size);
            exit;
        }
        http_response_code(206);
        header('Content-Range: bytes ' . $start . '-' . $end . '/' . $size);
    }
    header('Accept-Ranges: bytes');
    header('Content-Length: ' . (string) ($end - $start + 1));

    set_time_limit(0);
    ignore_user_abort($downloadName !== null);
    while (ob_get_level() > 0) {
        ob_end_clean();
    }
    $handle = fopen($path, 'rb');
    if ($handle === false) {
        http_response_code(500);
        exit('The file could not be read. Please try again.');
    }
    fseek($handle, $start);
    $remaining = $end - $start + 1;
    while ($remaining > 0 && !feof($handle)) {
        $chunk = fread($handle, (int) min(1024 * 1024, $remaining));
        if ($chunk === false || $chunk === '') {
            break;
        }
        echo $chunk;
        flush();
        $remaining -= strlen($chunk);
    }
    fclose($handle);
    exit;
}

/**
 * Stream several files as one ZIP download ("Download All").
 * Entries are stored without compression (video files do not shrink
 * anyway), which keeps this fast and avoids needing the zip
 * extension on the server. Sizes and CRCs are known up front, so an
 * exact Content-Length is sent and the download completes cleanly.
 *
 * @param array<string,string> $files entry name => file path
 */
function clip_stream_zip(array $files, string $zipName): void
{
    $entries = [];
    $total   = 22; // end-of-central-directory record
    foreach ($files as $name => $path) {
        $size = (int) filesize($path);
        $crc  = (int) hexdec((string) hash_file('crc32b', $path));
        $entries[] = ['name' => $name, 'path' => $path, 'size' => $size, 'crc' => $crc, 'offset' => 0];
        $total += 30 + strlen($name) + $size;   // local header + data
        $total += 46 + strlen($name);           // central directory entry
    }

    header('Content-Type: application/zip');
    header('Content-Disposition: attachment; filename="' . $zipName . '"');
    header('Content-Length: ' . (string) $total);
    header('Cache-Control: no-store');
    set_time_limit(0);
    ignore_user_abort(true);
    while (ob_get_level() > 0) {
        ob_end_clean();
    }

    // DOS date/time for the ZIP headers.
    $now  = time();
    $dosTime = (int) ((date('H', $now) << 11) | (date('i', $now) << 5) | (int) (date('s', $now) / 2));
    $dosDate = (int) (((date('Y', $now) - 1980) << 9) | (date('n', $now) << 5) | date('j', $now));

    $offset = 0;
    foreach ($entries as $i => $entry) {
        $entries[$i]['offset'] = $offset;
        $header = pack('VvvvvvVVVvv',
            0x04034b50, 20, 0x0800, 0, $dosTime, $dosDate,
            $entry['crc'], $entry['size'], $entry['size'],
            strlen($entry['name']), 0
        ) . $entry['name'];
        echo $header;
        $offset += strlen($header);

        $handle = fopen($entry['path'], 'rb');
        if ($handle !== false) {
            while (!feof($handle)) {
                $chunk = fread($handle, 1024 * 1024);
                if ($chunk === false || $chunk === '') {
                    break;
                }
                echo $chunk;
                flush();
            }
            fclose($handle);
        }
        $offset += $entry['size'];
    }

    $cdStart = $offset;
    foreach ($entries as $entry) {
        $record = pack('VvvvvvvVVVvvvvvVV',
            0x02014b50, 20, 20, 0x0800, 0, $dosTime, $dosDate,
            $entry['crc'], $entry['size'], $entry['size'],
            strlen($entry['name']), 0, 0, 0, 0, 0, $entry['offset']
        ) . $entry['name'];
        echo $record;
        $offset += strlen($record);
    }

    echo pack('VvvvvVVv',
        0x06054b50, 0, 0, count($entries), count($entries),
        $offset - $cdStart, $cdStart, 0
    );
    flush();
    exit;
}
