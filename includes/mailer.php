<?php
/**
 * Faiq Imran Portfolio — Email sending.
 *
 * When a Resend API key is configured in Admin Settings, mail goes
 * through the Resend HTTPS API (port 443). That is the working route
 * on Railway Free/Trial/Hobby plans, where outbound SMTP is blocked.
 * Otherwise PHPMailer is used: SMTP when configured in Admin
 * Settings (host, port, user, password, encryption), falling back
 * to the server mail transport (PHP mail()). When PHPMailer is not
 * installed at all, plain PHP mail() is used instead.
 *
 * Every function returns an array with ok (bool), error (string)
 * and transport (string), so the caller can report honestly what
 * happened instead of guessing. A failed email must never break
 * the contact form: the message is always saved in the CMS inbox.
 */

declare(strict_types=1);

require_once __DIR__ . '/functions.php';

/**
 * Load the PHPMailer classes when they are available.
 *
 * Tries the Composer autoloader first, then the manual vendor copy.
 *
 * @return bool True when PHPMailer is available.
 */
function mailer_load_phpmailer(): bool
{
    if (class_exists('PHPMailer\\PHPMailer\\PHPMailer')) {
        return true;
    }

    $autoload = BASE_PATH . '/vendor/autoload.php';

    if (is_file($autoload)) {
        require_once $autoload;
    }

    if (class_exists('PHPMailer\\PHPMailer\\PHPMailer')) {
        return true;
    }

    $base = BASE_PATH . '/vendor/phpmailer/phpmailer/src/';

    foreach (['Exception.php', 'SMTP.php', 'PHPMailer.php'] as $file) {
        if (is_file($base . $file)) {
            require_once $base . $file;
        }
    }

    return class_exists('PHPMailer\\PHPMailer\\PHPMailer');
}

/**
 * Read an SMTP setting, with optional per-call overrides.
 *
 * Overrides let the Admin Settings test-email button try the values
 * just typed into the form without saving them first.
 *
 * @param string $key      Setting key.
 * @param mixed  $default  Value when neither override nor setting exists.
 * @param array  $overrides Values that win over the stored settings.
 * @return mixed
 */
function mailer_setting(string $key, $default, array $overrides = [])
{
    if (array_key_exists($key, $overrides)) {
        return $overrides[$key];
    }

    return settings_get($key, $default);
}

/**
 * Send one email.
 *
 * @param string      $to            Recipient email address.
 * @param string      $subject       Email subject.
 * @param string      $textBody      Plain text body.
 * @param string|null $htmlBody      HTML body (plain text is used when null).
 * @param array       $smtpOverrides SMTP setting values that win over the
 *                                   stored settings (test email only).
 * @return array{ok: bool, error: string, transport: string}
 */
function send_email(string $to, string $subject, string $textBody, ?string $htmlBody = null, array $smtpOverrides = []): array
{
    $to = trim($to);

    if ($to === '' || filter_var($to, FILTER_VALIDATE_EMAIL) === false) {
        return ['ok' => false, 'error' => 'The recipient email address is not valid.', 'transport' => 'none'];
    }

    $fromEmail = trim((string) mailer_setting('smtp_from_email', '', $smtpOverrides));
    if ($fromEmail === '') {
        $fromEmail = trim((string) settings_get('contact_email', ''));
    }
    $fromName = trim((string) mailer_setting('smtp_from_name', '', $smtpOverrides));
    if ($fromName === '') {
        $fromName = 'Faiq Imran';
    }

    $smtpHost = trim((string) mailer_setting('smtp_host', '', $smtpOverrides));

    // --- Resend HTTPS API: works where outbound SMTP is blocked. ---
    $resendKey = trim((string) mailer_setting('resend_api_key', '', $smtpOverrides));
    if ($resendKey !== '') {
        $resendFrom = trim((string) mailer_setting('resend_from_email', 'onboarding@resend.dev', $smtpOverrides));
        if ($resendFrom === '') {
            $resendFrom = 'onboarding@resend.dev';
        }
        return send_email_resend($resendKey, $resendFrom, $fromName, $to, $subject, $textBody, $htmlBody);
    }

    // --- PHPMailer is available: SMTP when configured, mail transport otherwise. ---
    if (mailer_load_phpmailer()) {
        try {
            $mail = new PHPMailer\PHPMailer\PHPMailer(true);
            $mail->CharSet = 'UTF-8';
            // Never let a blocked mail server hang the contact form:
            // fail within seconds and record the error instead.
            $mail->Timeout = 10;

            if ($smtpHost !== '') {
                $port = (int) mailer_setting('smtp_port', 587, $smtpOverrides);
                $mail->isSMTP();
                $mail->Host = $smtpHost;
                $mail->Port = $port > 0 ? $port : 587;

                $encryption = strtolower(trim((string) mailer_setting('smtp_encryption', 'tls', $smtpOverrides)));
                if ($encryption === 'ssl') {
                    $mail->SMTPSecure = PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_SMTPS;
                } elseif ($encryption === 'none') {
                    $mail->SMTPSecure = '';
                    $mail->SMTPAutoTLS = false;
                } else {
                    $mail->SMTPSecure = PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_STARTTLS;
                }

                $smtpUser = trim((string) mailer_setting('smtp_user', '', $smtpOverrides));
                if ($smtpUser !== '') {
                    $mail->SMTPAuth = true;
                    $mail->Username = $smtpUser;
                    $mail->Password = (string) mailer_setting('smtp_pass', '', $smtpOverrides);
                } else {
                    $mail->SMTPAuth = false;
                }

                $transport = 'SMTP (' . $smtpHost . ':' . $mail->Port . ')';
            } else {
                $mail->isMail();
                $transport = 'server mail transport';
            }

            if ($fromEmail !== '') {
                $mail->setFrom($fromEmail, $fromName);
            }
            $mail->addAddress($to);
            $mail->Subject = $subject;

            if ($htmlBody !== null) {
                $mail->isHTML(true);
                $mail->Body = $htmlBody;
                $mail->AltBody = $textBody;
            } else {
                $mail->isHTML(false);
                $mail->Body = $textBody;
            }

            $mail->send();

            return ['ok' => true, 'error' => '', 'transport' => $transport];
        } catch (Throwable $e) {
            $detail = $e->getMessage();
            if (isset($mail) && $mail instanceof PHPMailer\PHPMailer\PHPMailer && $mail->ErrorInfo !== '') {
                $detail = $mail->ErrorInfo;
            }

            return ['ok' => false, 'error' => $detail, 'transport' => $smtpHost !== '' ? 'SMTP' : 'server mail transport'];
        }
    }

    // --- No PHPMailer: plain PHP mail(). ---
    $headers = [];
    if ($fromEmail !== '') {
        $headers[] = 'From: ' . $fromName . ' <' . $fromEmail . '>';
        $headers[] = 'Reply-To: ' . $fromEmail;
    }
    $headers[] = 'Content-Type: text/plain; charset=UTF-8';

    $sent = mail($to, $subject, $textBody, implode("\r\n", $headers));

    if ($sent) {
        return ['ok' => true, 'error' => '', 'transport' => 'PHP mail()'];
    }

    return ['ok' => false, 'error' => 'PHP mail() could not send the email. Check that the server can send mail, or set up SMTP in Admin Settings.', 'transport' => 'PHP mail()'];
}

/**
 * Send one email through the Resend HTTPS API.
 *
 * Uses a plain HTTPS POST (port 443), so it works on hosts that
 * block outbound SMTP, such as Railway Free/Trial/Hobby plans.
 * Without a verified sending domain, Resend only accepts the
 * onboarding@resend.dev sender and delivery to the account
 * owner's own email address, which is exactly what contact-form
 * notifications need.
 *
 * @return array{ok: bool, error: string, transport: string}
 */
function send_email_resend(string $apiKey, string $fromEmail, string $fromName, string $to, string $subject, string $textBody, ?string $htmlBody): array
{
    $payload = [
        'from'    => $fromName !== '' ? $fromName . ' <' . $fromEmail . '>' : $fromEmail,
        'to'      => [$to],
        'subject' => $subject,
        'text'    => $textBody,
    ];
    if ($htmlBody !== null) {
        $payload['html'] = $htmlBody;
    }

    $response = false;
    $status = 0;

    if (function_exists('curl_init')) {
        $ch = curl_init('https://api.resend.com/emails');
        curl_setopt_array($ch, [
            CURLOPT_POST           => true,
            CURLOPT_POSTFIELDS     => json_encode($payload),
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT        => 15,
            CURLOPT_HTTPHEADER     => [
                'Authorization: Bearer ' . $apiKey,
                'Content-Type: application/json',
            ],
        ]);
        $response = curl_exec($ch);
        $status = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
        curl_close($ch);
    } else {
        $context = stream_context_create([
            'http' => [
                'method'        => 'POST',
                'header'        => "Authorization: Bearer " . $apiKey . "\r\n"
                    . "Content-Type: application/json\r\n",
                'content'       => json_encode($payload),
                'timeout'       => 15,
                'ignore_errors' => true,
            ],
        ]);

        $response = @file_get_contents('https://api.resend.com/emails', false, $context);
        foreach (($http_response_header ?? []) as $headerLine) {
            if (preg_match('#^HTTP/\S+\s+(\d+)#', $headerLine, $m)) {
                $status = (int) $m[1];
            }
        }
    }

    if ($response !== false && ($status === 200 || $status === 201)) {
        return ['ok' => true, 'error' => '', 'transport' => 'Resend API'];
    }

    $detail = '';
    if ($response !== false) {
        $decoded = json_decode($response, true);
        if (is_array($decoded) && !empty($decoded['message'])) {
            $detail = (string) $decoded['message'];
        }
    }
    if ($detail === '') {
        $detail = $status > 0
            ? 'Resend API returned HTTP ' . $status . '.'
            : 'Could not reach the Resend API.';
    }

    return ['ok' => false, 'error' => $detail, 'transport' => 'Resend API'];
}

/**
 * Send the contact-form notification to Faiq.
 *
 * The message is always saved in the CMS inbox first; this email
 * is a notification only, and a failure here never breaks the form.
 *
 * @param string $name    Sender name.
 * @param string $email   Sender email.
 * @param string $phone   Sender phone (may be empty).
 * @param string $subject Message subject.
 * @param string $message Message text.
 * @return array{ok: bool, error: string, transport: string}
 */
function send_contact_notification(string $name, string $email, string $phone, string $subject, string $message): array
{
    $to = trim((string) settings_get('contact_email', 'faiqimran437@gmail.com'));

    $mailSubject = 'New message from your portfolio: ' . $subject;

    $textBody = "You have a new message from your portfolio website.\n\n"
        . 'Name: ' . $name . "\n"
        . 'Email: ' . $email . "\n"
        . 'Phone: ' . ($phone !== '' ? $phone : '-') . "\n"
        . 'Subject: ' . $subject . "\n\n"
        . $message . "\n\n"
        . "This message is also saved in your CMS Messages inbox.\n";

    $htmlBody = '<p>You have a new message from your portfolio website.</p>'
        . '<p><strong>Name:</strong> ' . e($name) . '<br>'
        . '<strong>Email:</strong> ' . e($email) . '<br>'
        . '<strong>Phone:</strong> ' . e($phone !== '' ? $phone : '-') . '<br>'
        . '<strong>Subject:</strong> ' . e($subject) . '</p>'
        . '<p>' . nl2br(e($message)) . '</p>'
        . '<p>This message is also saved in your CMS Messages inbox.</p>';

    return send_email($to, $mailSubject, $textBody, $htmlBody);
}
