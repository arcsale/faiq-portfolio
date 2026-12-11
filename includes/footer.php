<?php
/**
 * Faiq Imran Portfolio — Public layout footer.
 * Closes <main> opened in includes/header.php.
 *
 * Same design style as the Jhang Elite Club footer, colours
 * changed to this theme (Midnight background, Ice Blue text,
 * Emerald headings and hover).
 *
 * Contact Info has exactly three rows: Email Us, WhatsApp and
 * Visit Us. Follow Us shows only the social links entered in
 * CMS Settings; LinkedIn ships empty and stays hidden until
 * the real profile URL is provided.
 */
$siteTitle     = settings_get('site_title', 'Faiq Imran');
$footerText    = settings_get('footer_text', 'Full stack developer from Jhang, Punjab. I build websites, POS systems and business software for real businesses.');
$contactEmail  = (string) settings_get('contact_email', '');
$contactWhatsapp = (string) settings_get('contact_whatsapp', '');
$officeAddress = (string) settings_get('office_address', 'Arsalan Street, Jhang, Punjab, Pakistan');
$footerBottom  = trim((string) settings_get('footer_bottom_text', ''));
$socials       = social_links();
$logoPath      = trim((string) settings_get('logo_path', ''));
$logoUrl       = $logoPath !== '' ? '/' . ltrim($logoPath, '/') : '/assets/img/logo.webp';

$waNumber = wa_number($contactWhatsapp);
$mapsUrl  = (string) settings_get('office_maps_url', 'https://maps.app.goo.gl/NMEtgNp4KcXFtJjE9');
?>
</main>
<footer class="fp-footer">
    <div class="container py-4">
        <div class="row g-3">
            <div class="col-md-4">
                <div class="d-flex align-items-center mb-3">
                    <a class="d-flex align-items-center text-decoration-none" href="/index.php">
                        <span class="logo-circle"><img src="<?= e($logoUrl) ?>" alt="Faiq Imran logo" width="40" height="40"></span>
                        <span class="brand-stack"><span class="brand-text"><?= e($siteTitle) ?></span><span class="brand-sub">Full Stack Developer</span></span>
                    </a>
                </div>
                <p class="footer-text"><?= e($footerText) ?></p>
            </div>
            <div class="col-md-4">
                <h5 class="footer-heading">Quick Links</h5>
                <ul class="list-unstyled footer-links">
                    <li><a href="/index.php">Home</a></li>
                    <li><a href="/index.php#about">About</a></li>
                    <li><a href="/index.php#skills">Skills</a></li>
                    <li><a href="/projects.php">Projects</a></li>
                    <li><a href="/index.php#services">Services</a></li>
                    <li><a href="/tools.php">Free Tools</a></li>
                    <li><a href="/faq.php">FAQs</a></li>
                    <li><a href="/contact.php">Contact</a></li>
                </ul>
            </div>
            <div class="col-md-4">
                <h5 class="footer-heading">Contact Info</h5>
                <ul class="list-unstyled footer-contact">
                    <?php if ($contactEmail !== ''): ?>
                        <li><strong>Email Us:</strong> <a href="mailto:<?= e($contactEmail) ?>"><?= e($contactEmail) ?></a></li>
                    <?php endif; ?>
                    <?php if ($contactWhatsapp !== ''): ?>
                        <li><strong>WhatsApp:</strong> <a href="https://wa.me/<?= e($waNumber) ?>" target="_blank" rel="noopener"><?= e($contactWhatsapp) ?></a></li>
                    <?php endif; ?>
                    <li><strong>Visit Us:</strong> <a href="<?= e($mapsUrl) ?>" target="_blank" rel="noopener"><?= e($officeAddress) ?></a></li>
                </ul>
                <?php if (!empty($socials)): ?>
                    <h5 class="footer-heading mt-3">Follow Us</h5>
                    <div class="footer-social">
                        <?php foreach ($socials as $label => $url): ?>
                            <a href="<?= e($url) ?>" target="_blank" rel="noopener" aria-label="<?= e($label) ?>"><?= e($label) ?></a>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
    <div class="footer-bottom">
        <div class="container d-flex flex-column flex-md-row justify-content-between align-items-center py-2">
            <span>&copy; <?= e((string) date('Y')) ?> <?= e($siteTitle) ?>. All rights reserved.<?= $footerBottom !== '' ? ' ' . e($footerBottom) : '' ?></span>
            <span><a href="/tools.php">Free Tools</a><?php $footerCv = (string) settings_get('cv_path', 'assets/cv/Faiq_Imran_CV_Enhanced.pdf'); if ($footerCv !== '' && is_file(__DIR__ . '/../' . $footerCv)): ?><a href="/<?= e(ltrim($footerCv, '/')) ?>" download>Download CV</a><?php endif; ?><a href="#" id="footerBackToTop">Back to Top</a></span>
        </div>
    </div>
</footer>
<!-- Floating scroll button: up arrow when scrolled down (back to top),
     down arrow at the top (scroll to content). Arrow only, no text. -->
<button type="button" id="scrollBtn" class="scroll-btn down" aria-label="Scroll down">
    <svg viewBox="0 0 24 24" width="24" height="24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 19V5M5 12l7-7 7 7"/></svg>
</button>
<!-- AI Assistant chatbot: rule-based answers about Faiq's services,
     projects and charges. Bottom-left, so it never covers the
     bottom-right scroll button. The knowledge base lives in
     assets/js/main.js; no external API is used. -->
<button type="button" id="chatFab" class="chat-fab" aria-label="Chat with Faiq's Assistant" aria-expanded="false" aria-controls="chatWindow">
    <span class="chat-fab-logo"><img src="<?= e($logoUrl) ?>" alt="" width="44" height="44"></span>
    <span class="chat-fab-text"><span class="chat-fab-title">Chat with AI</span><span class="chat-fab-sub">Services, projects, charges</span></span>
    <svg class="chat-fab-icon-close" viewBox="0 0 24 24" width="26" height="26" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M18 6L6 18M6 6l12 12"/></svg>
</button>
<section id="chatWindow" class="chat-window" aria-label="Chat with Faiq's Assistant">
    <div class="chat-head">
        <span class="chat-logo"><img src="<?= e($logoUrl) ?>" alt="Faiq Imran logo" width="44" height="44"></span>
        <span class="chat-head-text">
            <span class="chat-title">Faiq Imran</span>
            <span class="chat-subtitle"><span class="chat-online-dot" aria-hidden="true"></span>AI Assistant, online</span>
        </span>
        <button type="button" id="chatClose" class="chat-close" aria-label="Close chat">&times;</button>
    </div>
    <div id="chatMessages" class="chat-messages" aria-live="polite"></div>
    <div class="chat-chips" id="chatChips">
        <button type="button" class="chat-chip" data-chat="services">Services</button>
        <button type="button" class="chat-chip" data-chat="projects">Projects</button>
        <button type="button" class="chat-chip" data-chat="charges">Charges</button>
        <button type="button" class="chat-chip" data-chat="contact">Contact</button>
    </div>
    <form id="chatForm" class="chat-form" autocomplete="off">
        <input type="text" id="chatInput" placeholder="Type your question..." aria-label="Type your message" maxlength="500">
        <button type="submit" class="chat-send" aria-label="Send message">
            <svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M22 2L11 13M22 2l-7 20-4-9-9-4 20-7z"/></svg>
        </button>
    </form>
</section>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js" integrity="sha384-YvpcrYf0tY3lHB60NNkmXc5s9fDVZLESaAA55NDzOxhy9GkcIdslK1eN7N6jIeHz" crossorigin="anonymous"></script>
<?php
// Tool pages need their browser libraries before main.js:
// jsPDF, mammoth.js (Word to PDF), pdf.js (PDF to Word) and docx.js
// (PDF to Word) for the PDF Converter; qrcodejs for the QR Generator
// (size + colour work in the browser when the library loads; the
// server endpoint is the fallback when it does not). The home page
// toolbox needs the same libraries ($loadToolLibs, set in index.php).
$loadPdfLibs = !empty($loadToolLibs) || (isset($tool) && is_array($tool) && $tool['slug'] === 'pdf-maker');
$loadQrLibs = !empty($loadToolLibs) || (isset($tool) && is_array($tool) && $tool['slug'] === 'qr-generator');
if ($loadPdfLibs): ?>
<script src="https://cdn.jsdelivr.net/npm/jspdf@2.5.1/dist/jspdf.umd.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/mammoth@1.8.0/mammoth.browser.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/pdfjs-dist@3.11.174/build/pdf.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/docx@8.5.0/build/index.umd.js"></script>
<?php endif;
if ($loadQrLibs): ?>
<script src="https://cdn.jsdelivr.net/npm/qrcodejs@1.0.0/qrcode.min.js"></script>
<?php endif; ?>
<script src="/assets/js/main.js"></script>
</body>
</html>
