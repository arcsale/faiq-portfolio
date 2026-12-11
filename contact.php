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
require __DIR__ . '/includes/header.php';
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
?>

<section class="py-5">
    <div class="container">
        <h1 class="section-title text-center">Contact <span class="accent">Me</span></h1>
        <p class="text-center section-lead mb-5">Have a project in mind, or a question? Send me a message and I will reply as soon as I can.</p>

        <div class="row g-5">
            <div class="col-lg-7">
                <?php if ($success): ?>
                    <div class="alert alert-success" role="alert">
                        <strong>Thank you!</strong> Your message has been sent. I will get back to you soon.
                    </div>
                <?php endif; ?>
                <?php if (!empty($errors)): ?>
                    <div class="alert alert-danger" role="alert">
                        <ul class="mb-0">
                            <?php foreach ($errors as $error): ?>
                                <li><?= e($error) ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                <?php endif; ?>

                <form method="post" action="/contact.php" class="tool-panel">
                    <?= csrf_field() ?>
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label" for="cName">Your name *</label>
                            <input type="text" class="form-control" id="cName" name="name" value="<?= e($values['name']) ?>" maxlength="100" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label" for="cEmail">Your email *</label>
                            <input type="email" class="form-control" id="cEmail" name="email" value="<?= e($values['email']) ?>" maxlength="150" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label" for="cPhone">Phone (optional)</label>
                            <input type="tel" class="form-control" id="cPhone" name="phone" value="<?= e($values['phone']) ?>" maxlength="20">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label" for="cSubject">Subject *</label>
                            <input type="text" class="form-control" id="cSubject" name="subject" value="<?= e($values['subject']) ?>" maxlength="150" required>
                        </div>
                        <div class="col-12">
                            <label class="form-label" for="cMessage">Message *</label>
                            <textarea class="form-control" id="cMessage" name="message" rows="6" required><?= e($values['message']) ?></textarea>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label" for="cCaptcha">What is <?= e($captcha) ?>? *</label>
                            <input type="text" class="form-control" id="cCaptcha" name="captcha" inputmode="numeric" autocomplete="off" required>
                        </div>
                        <!-- Honeypot: hidden from people, bots fill it in. -->
                        <div class="col-12" style="position:absolute;left:-9999px;" aria-hidden="true">
                            <label for="cWebsite">Website</label>
                            <input type="text" id="cWebsite" name="website" tabindex="-1" autocomplete="off">
                        </div>
                        <div class="col-12">
                            <button type="submit" class="btn btn-emerald">Send Message</button>
                        </div>
                    </div>
                </form>
            </div>

            <div class="col-lg-5">
                <div class="tool-panel">
                    <h2 class="h4" style="color:var(--ice);">Contact Info</h2>
                    <?php
                    $linkedinUrl = $socials['LinkedIn'] ?? '';
                    $linkedinShort = $linkedinUrl !== '' ? (string) preg_replace('#^https?://(www\.)?#', '', $linkedinUrl) : '';
                    $mapsUrl = 'https://www.google.com/maps/search/?api=1&query=' . urlencode($office);
                    ?>
                    <div class="contact-cards mt-3">
                        <a class="contact-card" href="https://wa.me/<?= e(wa_number($phone)) ?>" target="_blank" rel="noopener">
                            <span class="contact-card-icon contact-card-icon-whatsapp" aria-hidden="true">
                                <svg viewBox="0 0 24 24" fill="currentColor" role="img" aria-label="WhatsApp"><path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 01-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 01-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 012.893 6.994c-.003 5.45-4.437 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0012.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 005.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893a11.821 11.821 0 00-3.48-8.413Z"/></svg>
                            </span>
                            <span class="contact-card-text"><strong>WhatsApp</strong><span><?= e($phone) ?></span></span>
                        </a>
                        <a class="contact-card" href="mailto:<?= e($email) ?>">
                            <span class="contact-card-icon contact-card-icon-email" aria-hidden="true">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" role="img" aria-label="Email"><rect x="2" y="4" width="20" height="16" rx="2" ry="2"/><path d="m22 7-10 6L2 7"/></svg>
                            </span>
                            <span class="contact-card-text"><strong>Email Us</strong><span><?= e($email) ?></span></span>
                        </a>
                        <?php if ($linkedinUrl !== ''): ?>
                        <a class="contact-card" href="<?= e($linkedinUrl) ?>" target="_blank" rel="noopener">
                            <span class="contact-card-icon contact-card-icon-linkedin" aria-hidden="true">
                                <svg viewBox="0 0 24 24" fill="currentColor" role="img" aria-label="LinkedIn"><path d="M20.447 20.452h-3.554v-5.569c0-1.328-.027-3.037-1.852-3.037-1.853 0-2.136 1.445-2.136 2.939v5.667H9.351V9h3.414v1.561h.046c.477-.9 1.637-1.85 3.37-1.85 3.601 0 4.267 2.37 4.267 5.455v6.286zM5.337 7.433c-1.144 0-2.063-.926-2.063-2.065 0-1.138.92-2.063 2.063-2.063 1.14 0 2.064.925 2.064 2.063 0 1.139-.925 2.065-2.064 2.065zm1.782 13.019H3.555V9h3.564v11.452zM22.225 0H1.771C.792 0 0 .774 0 1.729v20.542C0 23.227.792 24 1.771 24h20.451C23.2 24 24 23.227 24 22.271V1.729C24 .774 23.2 0 22.225 0z"/></svg>
                            </span>
                            <span class="contact-card-text"><strong>LinkedIn</strong><span><?= e($linkedinShort) ?></span></span>
                        </a>
                        <?php endif; ?>
                        <a class="contact-card" href="<?= e($mapsUrl) ?>" target="_blank" rel="noopener">
                            <span class="contact-card-icon contact-card-icon-office" aria-hidden="true">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" role="img" aria-label="Office"><path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/><polyline points="9 22 9 12 15 12 15 22"/></svg>
                            </span>
                            <span class="contact-card-text"><strong>Office</strong><span><?= e($office) ?></span></span>
                        </a>
                    </div>
                    <?php if (!empty($socials)): ?>
                        <h3 class="h5 mt-4" style="color:var(--ice);">Follow Me</h3>
                        <div class="d-flex flex-wrap gap-2 mt-2">
                            <?php foreach ($socials as $label => $url): ?>
                                <a href="<?= e($url) ?>" class="btn btn-outline-emerald btn-sm" target="_blank" rel="noopener"><?= e($label) ?></a>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
