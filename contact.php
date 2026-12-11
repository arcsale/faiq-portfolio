<?php
/**
 * Faiq Imran Portfolio — Contact page.
 * The form saves to the CMS Messages inbox AND emails the owner.
 * A failed email never breaks the form: the message is still saved.
 */

declare(strict_types=1);

$page_title       = 'Contact';
$page_description = 'Contact Faiq Imran, full stack developer at Arcignite Solutions. Tell me about your project or ask a question.';
$page_breadcrumbs = [
    ['name' => 'Home', 'url' => '/index.php'],
    ['name' => 'Contact', 'url' => '/contact.php'],
];
// Load config/session/mailer WITHOUT the layout header: the POST block
// below must run before any HTML is sent, so a failed security check
// can still send a real 403 status. The header is included after
// the POST handling, just before the page is rendered.
require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/csrf.php';
require_once __DIR__ . '/includes/mailer.php';

$errors  = [];
$success = false;
$values  = [
    'name'    => '',
    'email'   => '',
    'phone'   => '',
    'subject' => '',
    'message' => '',
];

$presetService = trim((string) ($_GET['service'] ?? ''));
if ($presetService !== '') {
    $values['subject'] = $presetService;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();

    $values['name']    = trim((string) ($_POST['name'] ?? ''));
    $values['email']   = trim((string) ($_POST['email'] ?? ''));
    $values['phone']   = trim((string) ($_POST['phone'] ?? ''));
    $values['subject'] = trim((string) ($_POST['subject'] ?? ''));
    $values['message'] = trim((string) ($_POST['message'] ?? ''));
    $ip                = (string) ($_SERVER['REMOTE_ADDR'] ?? '');

    if (contact_honeypot_hit($_POST)) {
        // Looks like a bot: pretend it worked, save nothing.
        $success = true;
    } elseif (contact_rate_limited($ip)) {
        $errors[] = 'You have sent too many messages in a short time. Please try again later.';
    } else {
        if (mb_strlen($values['name']) < 2 || mb_strlen($values['name']) > 100) {
            $errors[] = 'Please enter your name.';
        }
        if (!filter_var($values['email'], FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'Please enter a valid email address.';
        }
        if ($values['phone'] !== '' && !preg_match('/^[0-9+\-() ]{7,20}$/', $values['phone'])) {
            $errors[] = 'Please enter a valid phone number, or leave it empty.';
        }
        if (mb_strlen($values['subject']) < 2 || mb_strlen($values['subject']) > 150) {
            $errors[] = 'Please enter a subject.';
        }
        if (mb_strlen($values['message']) < 10) {
            $errors[] = 'Please write a message of at least 10 characters.';
        }
        if (!captcha_check((string) ($_POST['captcha'] ?? ''))) {
            $errors[] = 'The maths answer is wrong. Please try again.';
        }

        if (empty($errors)) {
            // Save first, so the message is never lost if email fails.
            $stmt = db()->prepare(
                'INSERT INTO messages (name, email, phone, subject, message, ip, email_sent)
                 VALUES (?, ?, ?, ?, ?, ?, 0)'
            );
            $stmt->execute([
                $values['name'],
                $values['email'],
                $values['phone'] !== '' ? $values['phone'] : null,
                $values['subject'],
                $values['message'],
                $ip,
            ]);
            $messageId = (int) db()->lastInsertId();

            // Send the email notification; a failure is recorded, never fatal.
            $result = send_contact_notification(
                $values['name'],
                $values['email'],
                $values['phone'],
                $values['subject'],
                $values['message']
            );
            if ($result['ok']) {
                db()->prepare('UPDATE messages SET email_sent = 1 WHERE id = ?')->execute([$messageId]);
            } else {
                db()->prepare('UPDATE messages SET email_sent = 0, email_error = ? WHERE id = ?')
                    ->execute([mb_substr($result['error'], 0, 250), $messageId]);
                error_log('Portfolio contact email failed (message ' . $messageId . '): ' . $result['error']);
            }

            $success = true;
            $values  = ['name' => '', 'email' => '', 'phone' => '', 'subject' => '', 'message' => ''];
        }
    }
}

$captcha  = captcha_question();
$socials  = social_links();
$phone    = (string) settings_get('contact_phone', '03188697700');
$email    = (string) settings_get('contact_email', 'faiqimran437@gmail.com');
$office   = (string) settings_get('office_address', 'Arsalan Street, Jhang, Punjab, Pakistan');

// Shared contact section: the same pretty light design as the home
// page (#contact). Variables for includes/contact-section.php.
$contactHeadingTag = 'h1';
$contactWhatsapp   = $phone;
$contactEmail      = $email;
$officeAddress     = $office;
$waNumber          = wa_number($phone);
$linkedinUrl       = $socials['LinkedIn'] ?? '';
$linkedinShort     = $linkedinUrl !== '' ? (string) preg_replace('#^https?://(www\.)?#', '', $linkedinUrl) : '';
$mapsUrl           = (string) settings_get('office_maps_url', 'https://maps.app.goo.gl/NMEtgNp4KcXFtJjE9');
$contactValues     = $values;
$contactAlerts     = '';
if ($success) {
    $contactAlerts = '<div class="alert alert-success" role="alert"><strong>Thank you!</strong> Your message has been sent. I will get back to you soon.</div>';
} elseif (!empty($errors)) {
    $contactAlerts = '<div class="alert alert-danger" role="alert"><ul class="mb-0">';
    foreach ($errors as $error) {
        $contactAlerts .= '<li>' . e($error) . '</li>';
    }
    $contactAlerts .= '</ul></div>';
}
?>

<?php require __DIR__ . '/includes/header.php'; ?>
<?php require __DIR__ . '/includes/contact-section.php'; ?>

<?php require __DIR__ . '/includes/footer.php'; ?>
