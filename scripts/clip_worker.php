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
 *        every browser can preview it, grab the English captions
 *        when the video has them, then mark the job fetched.
 *        YouTube refuses some videos for some player clients from
 *        server addresses, so several client strategies are tried
 *        in order until one works, for both the info read and the
 *        download itself.
 * clip:  split the fetched video into exact 10-second MP4 clips
 *        (one accurate ffmpeg cut per clip), with a smooth slow
 *        zoom and the English subtitles burned in (the spoken word
 *        highlighted in real time when word timings are available),
 *        make a thumbnail per clip, then mark the job done.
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
 * Run a shell command, feeding each output line to $onLine (for
 * progress; yt-dlp writes progress to stdout, but stderr lines are
 * fed too so progress is never missed). Returns
 * [exit code, all stdout, stderr tail].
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
    $errBuffer = '';
    $deadline = time() + $deadlineSeconds;
    $code = null;

    $feed = static function (string $chunk, string &$buf) use ($onLine): void {
        $buf .= $chunk;
        while (($pos = strpos($buf, "\n")) !== false) {
            $line = substr($buf, 0, $pos);
            $buf = substr($buf, $pos + 1);
            if ($onLine !== null) {
                $onLine(trim($line));
            }
        }
    };

    while (true) {
        $chunk = stream_get_contents($pipes[1]);
        if ($chunk !== false && $chunk !== '') {
            $stdout .= $chunk;
            $feed($chunk, $buffer);
        }
        $errChunk = stream_get_contents($pipes[2]);
        if ($errChunk !== false && $errChunk !== '') {
            $stderr = substr($stderr . $errChunk, -8000);
            $feed($errChunk, $errBuffer);
        }

        $status = proc_get_status($process);
        if (!$status['running']) {
            $code = (int) $status['exitcode'];
            // Drain whatever is left.
            $rest = stream_get_contents($pipes[1]);
            if ($rest !== false && $rest !== '') {
                $stdout .= $rest;
                $feed($rest, $buffer);
            }
            $errRest = stream_get_contents($pipes[2]);
            if ($errRest !== false && $errRest !== '') {
                $stderr = substr($stderr . $errRest, -8000);
                $feed($errRest, $errBuffer);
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
    if ($errBuffer !== '' && $onLine !== null) {
        $onLine(trim($errBuffer));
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
        . ' -v error -show_entries format=duration'
        . ' -show_entries stream=codec_type,codec_name,width,height,avg_frame_rate,r_frame_rate'
        . ' -of json ' . escapeshellarg($file) . ' 2>/dev/null';
    $out = shell_exec($cmd);
    $data = $out !== null ? json_decode($out, true) : null;
    return is_array($data) ? $data : null;
}

/**
 * Pull the useful facts out of an ffprobe result:
 * [duration, video codec, audio codec, width, height, fps fraction, fps number]
 */
function clip_probe_facts(?array $probe): array
{
    $duration = (float) ($probe['format']['duration'] ?? 0);
    $vcodec = '';
    $acodec = '';
    $width = 0;
    $height = 0;
    $fpsFraction = '';
    $fps = 0.0;
    foreach (($probe['streams'] ?? []) as $stream) {
        if (($stream['codec_type'] ?? '') === 'video' && $vcodec === '') {
            $vcodec = (string) ($stream['codec_name'] ?? '');
            $width  = (int) ($stream['width'] ?? 0);
            $height = (int) ($stream['height'] ?? 0);
            foreach (['avg_frame_rate', 'r_frame_rate'] as $key) {
                $rate = (string) ($stream[$key] ?? '');
                if (preg_match('#^(\d+)/(\d+)$#', $rate, $m) && (int) $m[2] > 0) {
                    $value = (int) $m[1] / (int) $m[2];
                    if ($value > 1 && $value < 240) {
                        $fpsFraction = $rate;
                        $fps = $value;
                        break;
                    }
                }
            }
        }
        if (($stream['codec_type'] ?? '') === 'audio' && $acodec === '') {
            $acodec = (string) ($stream['codec_name'] ?? '');
        }
    }
    return [$duration, $vcodec, $acodec, $width, $height, $fpsFraction, $fps];
}

/** True when the link points at YouTube (any of its hostnames). */
function clip_is_youtube(string $url): bool
{
    $host = strtolower((string) (parse_url($url, PHP_URL_HOST) ?? ''));
    return $host === 'youtu.be'
        || str_ends_with($host, '.youtube.com')
        || $host === 'youtube.com'
        || str_ends_with($host, '.youtube-nocookie.com')
        || $host === 'youtube-nocookie.com';
}

/**
 * yt-dlp argument sets to try, in order. YouTube serves different
 * formats (or refuses outright) depending on which player client
 * asks, and from a server address some clients get blocked for
 * some videos while others work. Trying several clients in turn
 * makes fetching work for far more videos. Other sites get the
 * plain attempt plus one retry.
 *
 * @return array<int,array{name:string,args:string}>
 */
function clip_strategies(string $url): array
{
    if (!clip_is_youtube($url)) {
        return [
            ['name' => 'default', 'args' => ''],
            ['name' => 'retry',   'args' => ''],
        ];
    }
    $strategies = [['name' => 'default', 'args' => '']];
    foreach (['tv', 'android', 'ios', 'web_safari', 'mweb'] as $client) {
        $strategies[] = [
            'name' => $client,
            'args' => ' --extractor-args ' . escapeshellarg('youtube:player_client=' . $client . ',web'),
        ];
    }
    // Last resort for videos every client is bot-blocked on (this
    // happens for some videos from server addresses): present a
    // proof-of-origin token from the local bgutil POT server. The
    // plugin is only loaded for these attempts, so the normal
    // strategies above can never be affected by it, and the POT
    // attempts are skipped entirely when the plugin or the local
    // server is not available.
    $pluginDir = (string) (getenv('CLIP_YTDLP_PLUGIN_DIR') ?: '/usr/local/share/yt-dlp/plugins');
    if (is_file($pluginDir . '/bgutil-ytdlp-pot-provider.zip') && clip_pot_server_up()) {
        $potArgs = ' --plugin-dirs ' . escapeshellarg($pluginDir)
            . ' --extractor-args ' . escapeshellarg('youtubepot-bgutilhttp:base_url=http://127.0.0.1:4416');
        $strategies[] = ['name' => 'pot', 'args' => $potArgs, 'infoTimeout' => 90];
        $strategies[] = [
            'name' => 'pot-legacy',
            'args' => $potArgs . ' --extractor-args '
                . escapeshellarg('youtubepot-bgutilhttp:base_url=http://127.0.0.1:4416;disable_innertube=1'),
            'infoTimeout' => 90,
        ];
    }
    return $strategies;
}

/** True when the local bgutil POT server answers on 127.0.0.1:4416. */
function clip_pot_server_up(): bool
{
    $socket = @fsockopen('127.0.0.1', 4416, $errno, $errstr, 1);
    if ($socket === false) {
        return false;
    }
    fclose($socket);
    return true;
}

/**
 * Turn yt-dlp's error output into an honest, friendly message.
 * Only falls back to the generic wording when nothing matches, so
 * a public video that the platform blocks is never called private.
 */
function clip_error_message(string $stderr, string $fallback): string
{
    $patterns = [
        '/Private video/i'
            => 'That video is private, so it cannot be fetched. Please use a public video link.',
        '/confirm your age|age.restricted|inappropriate for some users/i'
            => 'That video is age restricted, so the platform will not let our server fetch it. Please try another video link.',
        '/login required|please log in|rate-limit reached|requested content is not available|empty media response/i'
            => 'That platform is asking for a login before it shows that video, so our server cannot fetch it. Please try a public video link.',
        '/Sign in to confirm|not a bot/i'
            => 'The platform is blocking our server from fetching that video right now. Please try again in a little while, or use another video link.',
        '/available in your country|blocked it in your country|geo.?restrict/i'
            => 'That video is blocked in the country our server is in, so it cannot be fetched. Please try another video link.',
        '/Video unavailable|has been removed|no longer available|account associated with this video has been terminated/i'
            => 'That video is unavailable or has been removed. Please check the link, or try another video.',
        '/This live event will begin|live stream recording is not available/i'
            => 'That is a live stream. Please use a finished video so it can be clipped.',
        '/No video formats found|page needs to be reloaded|Requested format is not available|HTTP Error 403/i'
            => 'The platform is blocking our server from fetching that video right now. Please try again in a little while, or use another video link.',
        '/Unsupported URL/i'
            => 'That link is not a supported video link. Please paste a link to a video page, for example a YouTube watch link.',
        '/HTTP Error 404/i'
            => 'That link could not be found. Please check the link and try again.',
    ];
    foreach ($patterns as $pattern => $message) {
        if (preg_match($pattern, $stderr)) {
            return $message;
        }
    }
    return $fallback;
}

/** Clean one caption text fragment for display. */
function clip_sub_clean(string $text): string
{
    $text = str_replace(['♪', '♫'], '', $text);
    $text = preg_replace('/\s+/u', ' ', $text) ?? $text;
    return trim($text);
}

/**
 * Parse a caption file (YouTube json3 or SRT) into cues:
 *   [ ['start'=>float, 'end'=>float, 'text'=>string,
 *      'words'=>[ ['w'=>string,'t'=>float], ... ] or null], ... ]
 * Word timings are kept when the file has them (auto captions do),
 * which is what makes the real-time word highlighting possible.
 * Rolling auto-caption duplicates are cleaned up.
 */
function clip_parse_subs(string $path): array
{
    $raw = @file_get_contents($path);
    if ($raw === false || trim($raw) === '') {
        return [];
    }
    $ext = strtolower(pathinfo($path, PATHINFO_EXTENSION));

    if ($ext === 'json3') {
        $data = json_decode($raw, true);
        $events = is_array($data['events'] ?? null) ? $data['events'] : [];
        $hasWordTiming = false;
        foreach ($events as $event) {
            foreach (($event['segs'] ?? []) as $seg) {
                if (isset($seg['tOffsetMs']) && (int) $seg['tOffsetMs'] > 0) {
                    $hasWordTiming = true;
                    break 2;
                }
            }
        }

        if ($hasWordTiming) {
            // Build one clean word stream. Rolling auto captions
            // repeat the same words in later events at (almost)
            // the same time, so duplicates are dropped by word
            // plus half-second time bucket.
            $words = [];
            $seen = [];
            foreach ($events as $event) {
                $eventStart = ((float) ($event['tStartMs'] ?? 0)) / 1000;
                foreach (($event['segs'] ?? []) as $seg) {
                    $text = clip_sub_clean((string) ($seg['utf8'] ?? ''));
                    if ($text === '' || preg_match('/^\[.*\]$/', $text)) {
                        continue;
                    }
                    $segStart = $eventStart + ((float) ($seg['tOffsetMs'] ?? 0)) / 1000;
                    $parts = preg_split('/\s+/u', $text) ?: [];
                    foreach ($parts as $i => $word) {
                        $t = $segStart + $i * 0.28;
                        $key = mb_strtolower($word) . '@' . (int) round($t * 2);
                        if (isset($seen[$key])) {
                            continue;
                        }
                        $seen[$key] = true;
                        $words[] = ['w' => $word, 't' => $t];
                    }
                }
            }
            usort($words, static fn(array $a, array $b): int => $a['t'] <=> $b['t']);

            // Group words into short, readable cues.
            $cues = [];
            $current = [];
            $flush = static function () use (&$cues, &$current): void {
                if ($current === []) {
                    return;
                }
                $cues[] = [
                    'start' => $current[0]['t'],
                    'end'   => $current[count($current) - 1]['t'] + 0.6,
                    'text'  => implode(' ', array_column($current, 'w')),
                    'words' => $current,
                ];
                $current = [];
            };
            foreach ($words as $word) {
                if ($current !== []) {
                    $prev = $current[count($current) - 1];
                    $chars = mb_strlen(implode(' ', array_column($current, 'w')));
                    $gap = $word['t'] - $prev['t'];
                    $sentenceEnd = (bool) preg_match('/[.!?]$/', $prev['w']);
                    if (count($current) >= 7
                        || $chars >= 42
                        || $gap > 0.9
                        || ($sentenceEnd && count($current) >= 3)
                        || ($word['t'] - $current[0]['t'] > 3.2)) {
                        $flush();
                    }
                }
                $current[] = $word;
            }
            $flush();
            // A cue ends when the next one starts, if that is sooner.
            for ($i = 0; $i + 1 < count($cues); $i++) {
                if ($cues[$i]['end'] > $cues[$i + 1]['start']) {
                    $cues[$i]['end'] = max($cues[$i]['start'] + 0.4, $cues[$i + 1]['start']);
                }
            }
            return $cues;
        }

        // Line-level json3 (manual subtitles).
        $lines = [];
        foreach ($events as $event) {
            $text = '';
            foreach (($event['segs'] ?? []) as $seg) {
                $text .= (string) ($seg['utf8'] ?? '');
            }
            $text = clip_sub_clean($text);
            if ($text === '' || preg_match('/^\[.*\]$/', $text)) {
                continue;
            }
            $start = ((float) ($event['tStartMs'] ?? 0)) / 1000;
            $dur = isset($event['dDurationMs']) ? ((float) $event['dDurationMs']) / 1000 : 2.0;
            $lines[] = ['start' => $start, 'end' => $start + max(0.6, $dur), 'text' => $text, 'words' => null];
        }
        return clip_dedupe_lines($lines);
    }

    if ($ext === 'srt') {
        $lines = [];
        $blocks = preg_split('/\R\R+/', trim($raw)) ?: [];
        foreach ($blocks as $block) {
            $rows = preg_split('/\R/', trim($block)) ?: [];
            $timeRow = null;
            $textRows = [];
            foreach ($rows as $row) {
                if (preg_match('/(\d+):(\d+):(\d+)[,.](\d+)\s*-->\s*(\d+):(\d+):(\d+)[,.](\d+)/', $row, $m)) {
                    $timeRow = $m;
                } elseif ($timeRow !== null) {
                    $textRows[] = $row;
                }
            }
            if ($timeRow === null) {
                continue;
            }
            $text = clip_sub_clean(strip_tags(implode(' ', $textRows)));
            if ($text === '' || preg_match('/^\[.*\]$/', $text)) {
                continue;
            }
            $start = (int) $timeRow[1] * 3600 + (int) $timeRow[2] * 60 + (int) $timeRow[3] + (int) $timeRow[4] / 1000;
            $end = (int) $timeRow[5] * 3600 + (int) $timeRow[6] * 60 + (int) $timeRow[7] + (int) $timeRow[8] / 1000;
            $lines[] = ['start' => (float) $start, 'end' => (float) max($end, $start + 0.6), 'text' => $text, 'words' => null];
        }
        return clip_dedupe_lines($lines);
    }

    return [];
}

/** Remove rolling-caption repeats from line-level cues. */
function clip_dedupe_lines(array $lines): array
{
    $out = [];
    foreach ($lines as $line) {
        $prev = $out[count($out) - 1] ?? null;
        if ($prev !== null) {
            if ($line['text'] === $prev['text']) {
                $out[count($out) - 1]['end'] = max($prev['end'], $line['end']);
                continue;
            }
            if (str_starts_with($line['text'], $prev['text'] . ' ')) {
                $line['text'] = trim(substr($line['text'], strlen($prev['text']) + 1));
                if ($line['text'] === '') {
                    continue;
                }
            } elseif (str_starts_with($prev['text'], $line['text'] . ' ')) {
                continue;
            }
        }
        $out[] = $line;
    }
    return $out;
}

/**
 * Choose the best English caption file in the job folder.
 * Manual English subtitles first (cleanest text), then the auto
 * track (which carries word timings for highlighting), json3
 * before srt. Returns the path or ''.
 */
function clip_pick_subs(string $dir): string
{
    $files = glob($dir . '/subs.*') ?: [];
    $rank = static function (string $file): ?int {
        $name = basename($file);
        if (!preg_match('/^subs\.(.+)\.(json3|srt)$/', $name, $m)) {
            return null;
        }
        $lang = $m[1];
        $isJson = $m[2] === 'json3';
        $manual = in_array($lang, ['en', 'en-US', 'en-GB'], true);
        $auto = in_array($lang, ['en-orig', 'en-en'], true);
        if (!$manual && !$auto) {
            return null; // translated tracks and other languages
        }
        // Lower is better.
        return ($manual ? 0 : 10) + ($isJson ? 0 : 5);
    };
    $best = '';
    $bestRank = PHP_INT_MAX;
    foreach ($files as $file) {
        $r = $rank($file);
        if ($r !== null && $r < $bestRank && filesize($file) > 0) {
            $bestRank = $r;
            $best = $file;
        }
    }
    return $best;
}

/** ASS timestamp: H:MM:SS.cc */
function clip_ass_time(float $seconds): string
{
    $seconds = max(0.0, $seconds);
    $h = (int) floor($seconds / 3600);
    $m = (int) floor(($seconds - $h * 3600) / 60);
    $s = $seconds - $h * 3600 - $m * 60;
    return sprintf('%d:%02d:%05.2f', $h, $m, $s);
}

/** Escape text for an ASS dialogue line. */
function clip_ass_escape(string $text): string
{
    return str_replace(['{', '}', '\\'], ['(', ')', '/'], $text);
}

/**
 * Build the ASS subtitle file for one clip: professional short
 * form style (bold white text, thick black outline, bottom
 * centre), times offset to the clip start. When word timings
 * exist, each word is highlighted in emerald exactly while it is
 * spoken, so the viewer's eye is pointed at the current word in
 * real time. Returns '' when no cue falls inside the clip.
 */
function clip_build_ass(array $cues, float $clipStart, float $length, int $width, int $height): string
{
    $clipEnd = $clipStart + $length;
    $fontSize = (int) round(min($height * 0.052, $width * 0.075));
    $fontSize = max(16, $fontSize);
    $outline = max(2, (int) round($fontSize / 11));
    // Safe bottom margin; vertical clips sit higher so platform
    // buttons and captions do not cover the text.
    $marginV = (int) round($height * ($height > $width ? 0.10 : 0.08));
    $marginLR = (int) round($width * 0.05);
    $maxChars = (int) max(18, min(42, floor(($width * 0.9) / ($fontSize * 0.52))));

    $dialogues = [];
    foreach ($cues as $cue) {
        if ($cue['end'] <= $clipStart || $cue['start'] >= $clipEnd) {
            continue;
        }
        $words = $cue['words'] ?? null;
        if (is_array($words) && $words !== []) {
            // Wrap the cue's words into lines once, so the layout
            // stays identical while the highlight moves.
            $lines = [];
            $line = [];
            $lineChars = 0;
            foreach ($words as $wi => $word) {
                $wlen = mb_strlen($word['w']);
                if ($line !== [] && $lineChars + 1 + $wlen > $maxChars && count($lines) < 1) {
                    $lines[] = $line;
                    $line = [];
                    $lineChars = 0;
                }
                $line[] = $wi;
                $lineChars += ($lineChars > 0 ? 1 : 0) + $wlen;
            }
            if ($line !== []) {
                $lines[] = $line;
            }
            $render = static function (?int $highlight) use ($words, $lines): string {
                $outLines = [];
                foreach ($lines as $lineWords) {
                    $parts = [];
                    foreach ($lineWords as $wi) {
                        $text = clip_ass_escape($words[$wi]['w']);
                        if ($highlight === $wi) {
                            $text = '{\\c&H81B910&}' . $text . '{\\c&HFFFFFF&}';
                        }
                        $parts[] = $text;
                    }
                    $outLines[] = implode(' ', $parts);
                }
                return implode('\\N', $outLines);
            };
            // One dialogue per word interval, plus a plain lead-in
            // when the cue starts before its first word.
            $intervals = [];
            if ($cue['start'] < $words[0]['t'] - 0.05) {
                $intervals[] = [$cue['start'], $words[0]['t'], null];
            }
            foreach ($words as $wi => $word) {
                $until = $words[$wi + 1]['t'] ?? $cue['end'];
                $intervals[] = [$word['t'], max($until, $word['t'] + 0.08), $wi];
            }
            foreach ($intervals as [$from, $to, $highlight]) {
                $fromLocal = max(0.0, $from - $clipStart);
                $toLocal = min($length, $to - $clipStart);
                if ($toLocal - $fromLocal < 0.03) {
                    continue;
                }
                $dialogues[] = 'Dialogue: 0,' . clip_ass_time($fromLocal) . ',' . clip_ass_time($toLocal)
                    . ',Default,,0,0,0,,' . $render($highlight);
            }
        } else {
            $fromLocal = max(0.0, $cue['start'] - $clipStart);
            $toLocal = min($length, $cue['end'] - $clipStart);
            if ($toLocal - $fromLocal < 0.1) {
                continue;
            }
            $wrapped = wordwrap(clip_ass_escape($cue['text']), $maxChars, "\n", false);
            $text = str_replace("\n", '\\N', $wrapped);
            $dialogues[] = 'Dialogue: 0,' . clip_ass_time($fromLocal) . ',' . clip_ass_time($toLocal)
                . ',Default,,0,0,0,,' . $text;
        }
    }
    if ($dialogues === []) {
        return '';
    }

    return "[Script Info]\n"
        . "Title: Video Clipper subtitles\n"
        . "ScriptType: v4.00+\n"
        . 'PlayResX: ' . $width . "\n"
        . 'PlayResY: ' . $height . "\n"
        . "WrapStyle: 0\n"
        . "ScaledBorderAndShadow: yes\n"
        . "\n[V4+ Styles]\n"
        . "Format: Name, Fontname, Fontsize, PrimaryColour, SecondaryColour, OutlineColour, BackColour, Bold, Italic, Underline, StrikeOut, ScaleX, ScaleY, Spacing, Angle, BorderStyle, Outline, Shadow, Alignment, MarginL, MarginR, MarginV, Encoding\n"
        . 'Style: Default,DejaVu Sans,' . $fontSize
        . ',&H00FFFFFF,&H0081B910,&H00000000,&H80000000,-1,0,0,0,100,100,0,0,1,'
        . $outline . ',1,2,' . $marginLR . ',' . $marginLR . ',' . $marginV . ",1\n"
        . "\n[Events]\n"
        . "Format: Layer, Start, End, Style, Name, MarginL, MarginR, MarginV, Effect, Text\n"
        . implode("\n", $dialogues) . "\n";
}

/** True when this ffmpeg can burn ASS subtitles (libass present). */
function clip_has_ass_filter(string $ffmpeg): bool
{
    $out = (string) shell_exec(escapeshellarg($ffmpeg) . ' -hide_banner -filters 2>/dev/null');
    return (bool) preg_match('/\bass\s+V->V/', $out);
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
    $strategies = clip_strategies($url);
    // PYTHONUNBUFFERED keeps yt-dlp progress lines flowing through
    // the pipe instead of arriving in one burst at the end.
    $base = 'env PYTHONUNBUFFERED=1 timeout %d ' . escapeshellarg($ytdlp)
        . ' --no-playlist --no-warnings --socket-timeout 30 --extractor-retries 2';

    // First read the video info: title, length, live or not. Try
    // each client strategy in turn; a refusal for one client does
    // not mean the video is gone.
    $info = null;
    $infoStrategy = 0;
    $allErr = '';
    foreach ($strategies as $i => $strategy) {
        // Keep the job marked active during a long retry chain.
        clip_status_write($dir, ['state' => 'fetching']);
        $infoTimeout = (int) ($strategy['infoTimeout'] ?? 45);
        [$code, $out, $err] = clip_run(
            sprintf($base, $infoTimeout) . $strategy['args'] . ' --dump-single-json --no-progress '
            . escapeshellarg($url),
            null,
            $infoTimeout + 15
        );
        $allErr .= "\n[" . $strategy['name'] . '] ' . $err;
        $decoded = $code === 0 ? json_decode(trim($out), true) : null;
        if (is_array($decoded) && !empty($decoded['title'])) {
            $info = $decoded;
            $infoStrategy = $i;
            break;
        }
    }
    if ($info === null) {
        clip_fail(
            $dir,
            clip_error_message($allErr, 'That video could not be read. Please check the link, or try another video.'),
            $allErr
        );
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
    // Start with the client that read the info; if the download is
    // refused, keep trying the remaining clients.
    // H.264 first: it previews everywhere and skips the slow
    // normalise re-encode that AV1/VP9 picks would need.
    $selector = 'bv*[ext=mp4][vcodec^=avc1][width<=1280][height<=1280]+ba[ext=m4a]'
        . '/bv*[ext=mp4][width<=1280][height<=1280]+ba[ext=m4a]'
        . '/b[ext=mp4][width<=1280][height<=1280]'
        . '/bv*[width<=1280][height<=1280]+ba/b';
    $downloaded = '';
    $usedStrategy = $infoStrategy;
    $downloadDeadline = time() + 900;
    for ($i = $infoStrategy; $i < count($strategies); $i++) {
        $budget = $downloadDeadline - time();
        if ($budget < 30) {
            break;
        }
        foreach (glob($dir . '/source.*') ?: [] as $stale) {
            @unlink($stale);
        }
        clip_status_write($dir, ['percent' => 0]);
        $lastWrite = 0;
        $bestPercent = 0;
        [$code, , $err] = clip_run(
            sprintf($base, min(600, $budget)) . $strategies[$i]['args']
            . ' --newline --progress'
            . ' --max-filesize ' . (int) (CLIP_MAX_BYTES / 1024 / 1024) . 'M'
            . ' -f ' . escapeshellarg($selector)
            . ' --merge-output-format mp4'
            . ' -o ' . escapeshellarg($dir . '/source.%(ext)s') . ' '
            . escapeshellarg($url),
            static function (string $line) use ($dir, &$lastWrite, &$bestPercent): void {
                // Video and audio download as separate streams and
                // each reports its own percent; keep the shown
                // number moving forward only.
                if (preg_match('/\[download\]\s+(\d+(?:\.\d+)?)%/', $line, $m)) {
                    $percent = (int) round((float) $m[1]);
                    if ($percent > $bestPercent && time() - $lastWrite >= 1) {
                        $bestPercent = $percent;
                        $lastWrite = time();
                        clip_status_write($dir, ['percent' => $percent]);
                    }
                }
            },
            min(660, $budget + 30)
        );
        $allErr .= "\n[download " . $strategies[$i]['name'] . '] ' . $err;
        $files = array_values(array_filter(
            glob($dir . '/source.*') ?: [],
            static fn(string $f): bool => is_file($f)
                && !str_ends_with($f, '.part')
                && !str_ends_with($f, '.ytdl')
                && basename($f) !== 'source.mp4.tmp'
        ));
        if ($code === 0 && $files !== []) {
            $downloaded = $files[0];
            $usedStrategy = $i;
            break;
        }
    }
    if ($downloaded === '') {
        clip_fail(
            $dir,
            clip_error_message($allErr, 'That video could not be downloaded. It may be too large, or the platform may be blocking downloads. Please try another video link.'),
            $allErr
        );
    }

    // Inspect what actually arrived.
    [$duration, $vcodec, $acodec, $width, $height, $fpsFraction, $fps]
        = clip_probe_facts(clip_probe($ffprobe, $downloaded));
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
        [$duration2, , , $width2, $height2, $fpsFraction2, $fps2]
            = clip_probe_facts(clip_probe($ffprobe, $source));
        $duration = $duration2 > 0 ? $duration2 : $duration;
        $width = $width2 > 0 ? $width2 : $width;
        $height = $height2 > 0 ? $height2 : $height;
        $fpsFraction = $fpsFraction2 !== '' ? $fpsFraction2 : $fpsFraction;
        $fps = $fps2 > 0 ? $fps2 : $fps;
    } elseif ($downloaded !== $source) {
        rename($downloaded, $source);
    }

    // English captions, when the video has them, so the clips can
    // carry burned-in subtitles. Best effort only: a caption
    // failure never fails the job. Only the real English tracks
    // are requested (en, en-orig); asking for en.* also pulls
    // auto-translated tracks and can trigger rate limiting.
    foreach (glob($dir . '/subs.*') ?: [] as $stale) {
        @unlink($stale);
    }
    clip_run(
        sprintf($base, max(60, (int) ($strategies[$usedStrategy]['infoTimeout'] ?? 60))) . $strategies[$usedStrategy]['args']
        . ' --skip-download --write-subs --write-auto-subs'
        . ' --sub-langs ' . escapeshellarg('en,en-orig')
        . ' --sub-format ' . escapeshellarg('json3/srt/best')
        . ' -o ' . escapeshellarg($dir . '/subs.%(ext)s') . ' '
        . escapeshellarg($url),
        null,
        75
    );
    $subsFile = clip_pick_subs($dir);
    $hasSubtitles = $subsFile !== '' && clip_parse_subs($subsFile) !== [];

    clip_status_write($dir, [
        'state'     => 'fetched',
        'percent'   => null,
        'title'     => $title,
        'duration'  => round($duration, 2),
        'width'     => $width,
        'height'    => $height,
        'fps'       => $fpsFraction,
        'size'      => (int) filesize($source),
        'subtitles' => $hasSubtitles,
        'clips'     => null,
        'count'     => null,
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
$width = (int) ($status['width'] ?? 0);
$height = (int) ($status['height'] ?? 0);
$fpsFraction = (string) ($status['fps'] ?? '');
$fps = 0.0;
if (preg_match('#^(\d+)/(\d+)$#', $fpsFraction, $m) && (int) $m[2] > 0) {
    $fps = (int) $m[1] / (int) $m[2];
}
if ($duration <= 0 || $width <= 0 || $height <= 0 || $fps <= 0) {
    [$probeDuration, , , $probeWidth, $probeHeight, $probeFpsFraction, $probeFps]
        = clip_probe_facts(clip_probe($ffprobe, $source));
    $duration = $duration > 0 ? $duration : $probeDuration;
    $width = $width > 0 ? $width : $probeWidth;
    $height = $height > 0 ? $probeHeight : $height;
    if ($fps <= 0) {
        $fpsFraction = $probeFpsFraction;
        $fps = $probeFps;
    }
}
if ($duration <= 0) {
    clip_fail($dir, 'This clip session has expired. Please fetch the video again.');
}
if ($fps <= 0 || $fps > 120) {
    $fps = 30.0;
    $fpsFraction = '30/1';
}
$width -= $width % 2;
$height -= $height % 2;

// Visitor choices from the checkboxes (both on unless unticked).
$optSubtitles = ($status['optSubtitles'] ?? true) !== false;
$optZoom = ($status['optZoom'] ?? true) !== false;
$cues = [];
if ($optSubtitles && clip_has_ass_filter($ffmpeg)) {
    $subsFile = clip_pick_subs($dir);
    if ($subsFile !== '') {
        $cues = clip_parse_subs($subsFile);
    }
}

foreach (glob($dir . '/clip-*.mp4') ?: [] as $old) {
    @unlink($old);
}
foreach (glob($dir . '/thumb-*.jpg') ?: [] as $old) {
    @unlink($old);
}
foreach (glob($dir . '/clip-*.ass') ?: [] as $old) {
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
// keyframe maths and produced uneven clips.) The slow zoom
// alternates direction per clip, and subtitles are burned after
// the zoom so the text stays sharp and still.
$clipFiles = [];
$start = 0.0;
foreach ($lengths as $index => $length) {
    $file = $dir . '/' . sprintf('clip-%03d.mp4', $index);
    $filters = ['scale=trunc(iw/2)*2:trunc(ih/2)*2'];
    if ($optZoom && $width > 0 && $height > 0) {
        $frames = max(1, (int) round($length * $fps));
        $zoomExpr = $index % 2 === 0
            ? 'min(1+0.12*in/' . $frames . ',1.12)'
            : 'max(1.12-0.12*in/' . $frames . ',1.0)';
        $filters = [
            'scale=' . ($width * 2) . ':' . ($height * 2) . ':flags=lanczos',
            'zoompan=z=' . "'" . $zoomExpr . "'"
                . ":x='iw/2-(iw/zoom/2)':y='ih/2-(ih/zoom/2)'"
                . ':d=1:s=' . $width . 'x' . $height . ':fps=' . $fpsFraction,
            'setsar=1',
        ];
    }
    if ($cues !== [] && $width > 0 && $height > 0) {
        $ass = clip_build_ass($cues, $start, $length, $width, $height);
        if ($ass !== '') {
            $assPath = $dir . '/' . sprintf('clip-%03d.ass', $index);
            file_put_contents($assPath, $ass);
            $filters[] = 'ass=' . $assPath;
        }
    }
    $filters[] = 'format=yuv420p';
    [$code, , $err] = clip_run(
        'timeout 600 ' . escapeshellarg($ffmpeg)
        . ' -hide_banner -loglevel error -nostdin -y'
        . ' -ss ' . escapeshellarg(number_format($start, 3, '.', ''))
        . ' -i ' . escapeshellarg($source)
        . ' -t ' . escapeshellarg(number_format($length, 3, '.', ''))
        . ' -map 0:v:0 -map 0:a?'
        . ' -vf ' . escapeshellarg(implode(',', $filters))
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

// A thumbnail for every clip, taken from the finished clip itself
// (zoom and subtitles included), so the list shows what downloads.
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
