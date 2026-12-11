<?php
/**
 * Faiq Imran Portfolio — CSRF protection.
 *
 * One token per session, validated with hash_equals on POST.
 */

declare(strict_types=1);

/**
 * Return the session CSRF token, creating it if needed.
 *
 * @return string
 */
function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['csrf_token'];
}

/**
 * Return the hidden form field carrying the CSRF token.
 *
 * @return string
 */
function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="'
        . htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8') . '">';
}

/**
 * Validate the submitted CSRF token.
 * Dies with a 403 page when the token is missing or invalid.
 *
 * The page is written in plain words with a link back to the form:
 * a bare "403 — Forbidden" tells a visitor nothing, and the usual
 * cause is harmless — the page was loaded a while ago (or the site
 * redeployed) so the session holding the token is gone. Opening
 * the form again gives it a fresh token.
 *
 * @return void
 */
function csrf_check(): void
{
    $submitted = $_POST['csrf_token'] ?? '';
    $expected  = $_SESSION['csrf_token'] ?? '';

    if ($expected === '' || !hash_equals($expected, (string) $submitted)) {
        http_response_code(403);
        $back    = '/index.php';
        $referer = (string) ($_SERVER['HTTP_REFERER'] ?? '');
        if ($referer !== '') {
            $parts = parse_url($referer);
            $host  = (string) ($_SERVER['HTTP_HOST'] ?? '');
            if (!empty($parts['host']) && $parts['host'] === $host && !empty($parts['path'])) {
                $back = $parts['path'] . (isset($parts['query']) ? '?' . $parts['query'] : '');
            }
        }
        echo '<!DOCTYPE html><html lang="en"><head><meta charset="utf-8">'
            . '<meta name="viewport" content="width=device-width, initial-scale=1">'
            . '<title>Please reload and try again</title>'
            . '<style>body{font-family:system-ui,-apple-system,sans-serif;max-width:560px;margin:10vh auto;padding:0 20px;color:#0F172A;line-height:1.6}h1{font-size:22px}a{display:inline-block;margin-top:16px;padding:10px 18px;background:#10B981;color:#fff;text-decoration:none;border-radius:8px}</style></head><body>'
            . '<h1>Please reload the page and try again</h1>'
            . '<p>Your form could not be sent because the page was loaded a while ago, or the site was updated while you were filling it in. Nothing is broken — just open the form again and send your message.</p>'
            . '<a href="' . htmlspecialchars($back, ENT_QUOTES, 'UTF-8') . '">Back to the form</a>'
            . '</body></html>';
        exit;
    }
}
