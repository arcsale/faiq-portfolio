<?php
/**
 * Faiq Imran Portfolio — Shared Contact section.
 *
 * The ONE contact design used on every contact entry point: the
 * preview's light Contact section. Both the home page (#contact) and
 * the standalone /contact.php page render this file, so the navbar
 * Contact link and the Hire Me / hero "Contact Me" buttons all show
 * the same pretty design.
 *
 * Variables the calling page sets before requiring this file:
 *   $contactHeadingTag — 'h1' on contact.php, 'h2' on the home page
 *                         (same classes, so it looks identical).
 *   $contactWhatsapp   — display phone, e.g. '03188697700'.
 *   $contactEmail      — display email.
 *   $waNumber           — digits for the wa.me link.
 *   $officeAddress     — office address text.
 *   $linkedinUrl       — LinkedIn profile URL ('' hides the card).
 *   $linkedinShort     — short LinkedIn display text.
 *   $mapsUrl           — Google Maps link for the office.
 *   $captcha           — the maths captcha question text.
 *   $contactValues     — ['name','email','phone','subject','message']
 *                         for repopulating fields after a failed
 *                         submit (default: all empty).
 *   $contactAlerts     — HTML for server success/error alerts,
 *                         rendered above the form (default: '').
 *
 * The form keeps the home form's ids and behaviour on BOTH pages so
 * assets/js/main.js works identically: form id homeContactForm,
 * data-min-delay="2500", field ids hName/hEmail/hPhone/hSubject/
 * hMessage/hCaptcha/hWebsite, note homeFormNote, WhatsApp button
 * id waSend. It posts to /contact.php, which saves to the CMS
 * Messages inbox (never a mailto link).
 */

$contactHeadingTag = ($contactHeadingTag ?? 'h2') === 'h1' ? 'h1' : 'h2';
$contactValues = $contactValues ?? [];
$contactAlerts = $contactAlerts ?? '';
?>

<!-- Contact section: preview design, light background, info cards
     on the left, form on the right. -->
<section class="py-5 section-light" id="contact">
    <div class="container">
        <p class="section-kicker text-center">Let us talk</p>
        <<?= $contactHeadingTag ?> class="section-title text-center mb-2">Contact <span class="accent">Me</span></<?= $contactHeadingTag ?>>
        <div class="section-rule" aria-hidden="true"></div>
        <p class="text-center section-lead mb-5">Have a project in mind? Send a message, or reach me directly on WhatsApp and email.</p>
        <div class="contact-grid">
            <div class="contact-cards reveal">
                <?php if ($contactWhatsapp !== ''): ?>
                    <a class="contact-card" href="https://wa.me/<?= e($waNumber) ?>" target="_blank" rel="noopener">
                        <span class="contact-card-icon contact-card-icon-whatsapp" aria-hidden="true">
                            <svg viewBox="0 0 24 24" fill="currentColor" role="img" aria-label="WhatsApp"><path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 01-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 01-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 012.893 6.994c-.003 5.45-4.437 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0012.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 005.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893a11.821 11.821 0 00-3.48-8.413Z"/></svg>
                        </span>
                        <span class="contact-card-text"><strong>WhatsApp</strong><span><?= e($contactWhatsapp) ?></span></span>
                    </a>
                <?php endif; ?>
                <?php if ($contactEmail !== ''): ?>
                    <a class="contact-card" href="mailto:<?= e($contactEmail) ?>">
                        <span class="contact-card-icon contact-card-icon-email" aria-hidden="true">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" role="img" aria-label="Email"><rect x="2" y="4" width="20" height="16" rx="2" ry="2"/><path d="m22 7-10 6L2 7"/></svg>
                        </span>
                        <span class="contact-card-text"><strong>Email Us</strong><span><?= e($contactEmail) ?></span></span>
                    </a>
                <?php endif; ?>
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
                    <span class="contact-card-text"><strong>Office</strong><span><?= e($officeAddress) ?></span></span>
                </a>
            </div>
            <div class="reveal">
                <?= $contactAlerts ?>
                <form method="post" action="/contact.php" class="form-card" id="homeContactForm" data-min-delay="2500">
                    <?= csrf_field() ?>
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label" for="hName">Your name *</label>
                            <input type="text" class="form-control" id="hName" name="name" value="<?= e($contactValues['name'] ?? '') ?>" placeholder="Your full name" maxlength="100" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label" for="hEmail">Your email *</label>
                            <input type="email" class="form-control" id="hEmail" name="email" value="<?= e($contactValues['email'] ?? '') ?>" placeholder="you@example.com" maxlength="150" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label" for="hPhone">Phone (optional)</label>
                            <input type="tel" class="form-control" id="hPhone" name="phone" value="<?= e($contactValues['phone'] ?? '') ?>" placeholder="03xx xxxxxxx" maxlength="20">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label" for="hSubject">Subject *</label>
                            <input type="text" class="form-control" id="hSubject" name="subject" value="<?= e($contactValues['subject'] ?? '') ?>" placeholder="What is this about?" maxlength="150" required>
                        </div>
                        <div class="col-12">
                            <label class="form-label" for="hMessage">Message *</label>
                            <textarea class="form-control" id="hMessage" name="message" rows="5" placeholder="Write your message here" required><?= e($contactValues['message'] ?? '') ?></textarea>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label" for="hCaptcha">What is <?= e($captcha) ?>? *</label>
                            <input type="text" class="form-control" id="hCaptcha" name="captcha" inputmode="numeric" autocomplete="off" required>
                        </div>
                        <!-- Honeypot: hidden from people, bots fill it in. -->
                        <div class="col-12" style="position:absolute;left:-9999px;" aria-hidden="true">
                            <label for="hWebsite">Website</label>
                            <input type="text" id="hWebsite" name="website" tabindex="-1" autocomplete="off">
                        </div>
                        <div class="col-12">
                            <div class="d-flex flex-wrap gap-2">
                                <button type="submit" class="btn btn-emerald">Send Message</button>
                                <button type="button" class="btn btn-outline-emerald" id="waSend" data-wa="<?= e($waNumber) ?>">Send on WhatsApp</button>
                            </div>
                            <p class="contact-form-note" id="homeFormNote" role="status"></p>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>
</section>
