/**
 * Faiq Imran Portfolio — Front-end behaviour.
 *
 * - Welcome screen: shows on every visit for exactly 2 seconds,
 *   then fades away and the hero slider starts. A CSS animation
 *   is the safety net when JavaScript fails (see style.css).
 * - Hero slider: a 3-slide track (banner-1, banner-2, HTML welcome
 *   slide with gallery tree) that crossfades only, no overlay and
 *   no scrim. Dwell times 4500 / 3500 / 6500 ms. Emerald arrows
 *   and dots, swipe support, pauses on hover, touch, tree-picture
 *   focus, open project popup and hidden tab, and never autoplays
 *   with reduced motion. The timer resets on click and always
 *   follows the slide being shown.
 * - Mobile drawer: right-side slide-in menu.
 * - Scroll reveal: sections fade in as they appear.
 * - Photo preview for file inputs with a data-preview attribute.
 * - Confirm dialogs for links/buttons with a data-confirm attribute.
 * - Admin tables: each cell gets a data-label from its column
 *   header so tables stack into labelled rows on phone widths.
 */
(function () {
    'use strict';

    // ---- Welcome screen (2 seconds), then start the hero slider ----
    var welcome = document.getElementById('welcomeScreen');
    var sliderStarted = false;

    function startSlider() {
        if (sliderStarted) return;
        sliderStarted = true;
        var event = new CustomEvent('fp:start-slider');
        document.dispatchEvent(event);
    }

    if (welcome) {
        setTimeout(function () {
            welcome.classList.add('gone');
            startSlider();
        }, 2000);
    } else {
        startSlider();
    }

    // ---- Hero slider: 3-slide track, crossfade only ----
    // Slides: banner-1 (4.5s), banner-2 (3.5s), HTML welcome slide
    // (6.5s). Pauses on hover, touch, tree-picture focus, open
    // project popup and hidden tab; reduced motion disables autoplay.
    var sliderPause = null;
    var sliderResume = null;
    var slider = document.querySelector('.hero-slider');
    if (slider) {
        var slides = slider.querySelectorAll('.hero-slide');
        var dotsWrap = slider.querySelector('.hero-dots');
        var prevBtn = slider.querySelector('.hero-prev');
        var nextBtn = slider.querySelector('.hero-next');
        var current = 0;
        var timer = null;
        var paused = false;
        var pauseReasons = {};
        var sliderReduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

        var dots = [];
        if (dotsWrap && slides.length > 1) {
            slides.forEach(function (_, i) {
                var btn = document.createElement('button');
                btn.type = 'button';
                btn.className = 'hero-dot';
                btn.setAttribute('aria-label', 'Go to banner ' + (i + 1));
                if (i === 0) btn.classList.add('active');
                btn.addEventListener('click', function () { showSlide(i); restartTimer(); });
                dotsWrap.appendChild(btn);
                dots.push(btn);
            });
        }

        function showSlide(index) {
            slides[current].classList.remove('active');
            slides[current].setAttribute('aria-hidden', 'true');
            if (dots[current]) dots[current].classList.remove('active');
            current = index;
            slides[current].classList.add('active');
            slides[current].removeAttribute('aria-hidden');
            if (dots[current]) dots[current].classList.add('active');
        }

        // Per-slide dwell (preview timings): banner-1 4.5s, banner-2
        // 3.5s, welcome slide 6.5s. The timer always follows the
        // slide being shown, including after an arrow or dot click.
        var DWELLS = [4500, 3500, 6500];
        function slideDelay(index) {
            return DWELLS[index] || 4500;
        }

        function restartTimer() {
            if (timer) clearTimeout(timer);
            timer = null;
            if (slides.length > 1 && !paused && !sliderReduceMotion) {
                timer = setTimeout(function () {
                    showSlide((current + 1) % slides.length);
                    restartTimer();
                }, slideDelay(current));
            }
        }

        function applyPauseState() {
            paused = Object.keys(pauseReasons).length > 0;
            if (paused) {
                if (timer) clearTimeout(timer);
                timer = null;
            } else {
                restartTimer();
            }
        }

        function pauseTimer(reason) {
            pauseReasons[reason || 'manual'] = true;
            applyPauseState();
        }

        function resumeTimer(reason) {
            delete pauseReasons[reason || 'manual'];
            applyPauseState();
        }

        // The project popup pauses the slider while it is open.
        sliderPause = function () { pauseTimer('modal'); };
        sliderResume = function () { resumeTimer('modal'); };

        if (prevBtn) {
            prevBtn.addEventListener('click', function () {
                showSlide((current - 1 + slides.length) % slides.length);
                restartTimer();
            });
        }
        if (nextBtn) {
            nextBtn.addEventListener('click', function () {
                showSlide((current + 1) % slides.length);
                restartTimer();
            });
        }

        slider.addEventListener('mouseenter', function () { pauseTimer('hover'); });
        slider.addEventListener('mouseleave', function () { resumeTimer('hover'); });

        // Touch: swipe left/right (45px) changes the slide, any other
        // touch pauses for 4 seconds.
        var touchStartX = null;
        slider.addEventListener('touchstart', function (e) {
            touchStartX = e.touches[0].clientX;
            pauseTimer('touch');
        }, { passive: true });
        slider.addEventListener('touchend', function (e) {
            if (touchStartX !== null) {
                var dx = e.changedTouches[0].clientX - touchStartX;
                touchStartX = null;
                if (Math.abs(dx) > 45) {
                    showSlide((current + (dx < 0 ? 1 : -1) + slides.length) % slides.length);
                    restartTimer();
                    return;
                }
            }
            setTimeout(function () { resumeTimer('touch'); }, 4000);
        }, { passive: true });

        // Pause while a gallery-tree picture has keyboard focus.
        slider.querySelectorAll('.hero-tree-frame').forEach(function (frame) {
            frame.addEventListener('focus', function () { pauseTimer('tree-focus'); });
            frame.addEventListener('blur', function () { resumeTimer('tree-focus'); });
        });

        // Pause when the tab is hidden.
        document.addEventListener('visibilitychange', function () {
            if (document.hidden) pauseTimer('hidden');
            else resumeTimer('hidden');
        });

        // The slider starts only after the 2 second welcome screen.
        document.addEventListener('fp:start-slider', restartTimer);
        if (!welcome) restartTimer();
    } else {
        startSlider();
    }

    // ---- Mobile drawer: right-side slide-in ----
    var drawer = document.getElementById('mobileDrawer');
    var backdrop = document.getElementById('drawerBackdrop');
    var openBtn = document.getElementById('drawerOpenBtn');
    var closeBtn = document.getElementById('drawerCloseBtn');

    function openDrawer() {
        if (!drawer) return;
        drawer.classList.add('open');
        drawer.setAttribute('aria-hidden', 'false');
        if (backdrop) {
            backdrop.hidden = false;
            requestAnimationFrame(function () { backdrop.classList.add('open'); });
        }
        document.body.classList.add('drawer-open');
        if (openBtn) openBtn.setAttribute('aria-expanded', 'true');
    }

    function closeDrawer() {
        if (!drawer) return;
        drawer.classList.remove('open');
        drawer.setAttribute('aria-hidden', 'true');
        if (backdrop) {
            backdrop.classList.remove('open');
            setTimeout(function () { backdrop.hidden = true; }, 300);
        }
        document.body.classList.remove('drawer-open');
        if (openBtn) openBtn.setAttribute('aria-expanded', 'false');
    }

    if (openBtn) openBtn.addEventListener('click', openDrawer);
    if (closeBtn) closeBtn.addEventListener('click', closeDrawer);
    if (backdrop) backdrop.addEventListener('click', closeDrawer);
    if (drawer) {
        drawer.querySelectorAll('a').forEach(function (link) {
            link.addEventListener('click', closeDrawer);
        });
        var touchX = null;
        drawer.addEventListener('touchstart', function (e) {
            touchX = e.touches[0].clientX;
        }, { passive: true });
        drawer.addEventListener('touchend', function (e) {
            if (touchX === null) return;
            var dx = e.changedTouches[0].clientX - touchX;
            if (dx > 60) closeDrawer();
            touchX = null;
        }, { passive: true });
    }
    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape') closeDrawer();
    });

    // ---- Navbar shrink on scroll ----
    var navbar = document.getElementById('mainNavbar');
    if (navbar) {
        var onScroll = function () {
            navbar.classList.toggle('shrink', window.scrollY > 40);
        };
        window.addEventListener('scroll', onScroll, { passive: true });
        onScroll();
    }

    // ---- Floating scroll button: down arrow at the top (scroll to
    // the About section, or to the FAQ list on the FAQ page), up
    // arrow once scrolled past 280px (smooth back to top) ----
    var scrollBtn = document.getElementById('scrollBtn');
    if (scrollBtn) {
        var reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

        function scrollBehaviour() {
            return reduceMotion ? 'auto' : 'smooth';
        }

        function updateScrollBtn() {
            var atTop = window.scrollY < 280;
            scrollBtn.classList.toggle('down', atTop);
            scrollBtn.setAttribute('aria-label', atTop ? 'Scroll down' : 'Back to top');
        }

        scrollBtn.addEventListener('click', function () {
            if (window.scrollY < 280) {
                // Down to the About section (offset for the fixed
                // navbar), or to the FAQ list on the FAQ page.
                var target = document.querySelector('.faq-list') || document.getElementById('about');
                if (target) {
                    var top = target.getBoundingClientRect().top + window.scrollY - 84;
                    window.scrollTo({ top: top, behavior: scrollBehaviour() });
                }
            } else {
                window.scrollTo({ top: 0, behavior: scrollBehaviour() });
            }
        });

        window.addEventListener('scroll', updateScrollBtn, { passive: true });
        updateScrollBtn();
    }

    // Footer "Back to Top" link: smooth-scroll to the top.
    var footerBackToTop = document.getElementById('footerBackToTop');
    if (footerBackToTop) {
        footerBackToTop.addEventListener('click', function (e) {
            e.preventDefault();
            var reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
            window.scrollTo({ top: 0, behavior: reduceMotion ? 'auto' : 'smooth' });
        });
    }

    // ==================== AI ASSISTANT CHATBOT ====================
    // Rule-based only: keyword matching over a small knowledge base
    // about Faiq's services, projects, charges, free tools and
    // contact details. No external API is used. Prices use ONLY the
    // ranges Faiq gave; the exact price always depends on scope,
    // with 50% advance and milestone payments. Anything unknown
    // gets an honest fallback with his Gmail and the contact form.
    var chatFab = document.getElementById('chatFab');
    var chatWindow = document.getElementById('chatWindow');
    var chatClose = document.getElementById('chatClose');
    var chatMessages = document.getElementById('chatMessages');
    var chatForm = document.getElementById('chatForm');
    var chatInput = document.getElementById('chatInput');
    var chatChips = document.getElementById('chatChips');

    if (chatFab && chatWindow && chatMessages && chatForm && chatInput) {
        var chatOpened = false;
        var chatReduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

        var CHAT_GREETING = "Assalamualaikum! I am Faiq Imran's AI assistant. Ask me about his services, projects or charges. Tap a topic below, or type your question.";
        var CHAT_FALLBACK = "I am not sure about that. I can help with Faiq's services, projects, charges, free tools and contact details. For anything else, please email him at <a href=\"mailto:faiqimran437@gmail.com\">faiqimran437@gmail.com</a> or send a message through the <a href=\"/contact.php\">contact form</a>.";
        var CHAT_SCOPE_NOTE = " The exact price depends on your project scope, and Faiq takes 50% advance with milestone payments. For an exact quote, please use the <a href=\"/contact.php\">contact form</a>.";

        var CHAT_KB = [
            {
                keys: ["hello", "hi", "hey", "salam", "assalam", "aoa", "good morning", "good afternoon", "good evening"],
                reply: CHAT_GREETING
            },
            {
                keys: ["simple app", "simple website", "simple"],
                reply: "A simple app (5 to 10 screens, no login or payment) is around PKR 3 to 5 lakh (US $2,000 to $5,000)." + CHAT_SCOPE_NOTE
            },
            {
                keys: ["medium app", "medium website", "medium"],
                reply: "A medium app (login, database, payment and admin panel) is around PKR 8 to 15 lakh (US $5,000 to $15,000)." + CHAT_SCOPE_NOTE
            },
            {
                keys: ["complex app", "complex website", "complex"],
                reply: "A complex app is PKR 20 lakh and above (US $15,000 to $50,000)." + CHAT_SCOPE_NOTE
            },
            {
                keys: ["price", "prices", "charge", "charges", "cost", "costs", "fee", "fees", "rate", "rates", "quote", "budget", "how much", "kitna", "kitne", "paisa"],
                reply: "Faiq's charges depend on the project scope. As a guide: a simple app (5 to 10 screens, no login or payment) is around PKR 3 to 5 lakh (US $2,000 to $5,000); a medium app (login, database, payment and admin) is around PKR 8 to 15 lakh (US $5,000 to $15,000); a complex app is PKR 20 lakh and above (US $15,000 to $50,000)." + CHAT_SCOPE_NOTE
            },
            {
                keys: ["web development", "website", "build a website", "make a website", "web design"],
                reply: "Web Development: Faiq builds modern, responsive websites, POS systems and business software. See his work on the <a href=\"/projects.php\">Projects page</a>, or hire him through the <a href=\"/contact.php\">contact form</a>."
            },
            {
                keys: ["ai automation", "automation", "artificial intelligence", "chatbot", "ai"],
                reply: "AI Automation: Faiq builds smart systems that save time, like automated workflows and AI chatbots (like me). For details, message him on the <a href=\"/contact.php\">contact form</a>."
            },
            {
                keys: ["seo", "google", "rank", "ranking", "search engine"],
                reply: "SEO: Faiq helps businesses get found on Google so they get more calls and customers. Ask for a quote through the <a href=\"/contact.php\">contact form</a>."
            },
            {
                keys: ["service", "services", "what do you do", "what can you do", "offer", "offers"],
                reply: "Faiq offers three services: Web Development (modern, responsive websites), AI Automation (smart systems that save time), and SEO (get found on Google). See the details on the <a href=\"/services.php\">Services page</a>."
            },
            {
                keys: ["arcsale", "pos"],
                reply: "ArcSale is a multi-tenant POS system Faiq built for shops like pharmacies, bakeries and fast food: billing, barcode scanning, stock, sales reports and branches, with a separate shop link for each business. See it on the <a href=\"/projects.php\">Projects page</a>."
            },
            {
                keys: ["jhang elite", "jec", "membership", "club"],
                reply: "The Jhang Elite Club website is a membership discount club in Jhang: members get discounts at local shops, with a membership card, QR verification and an admin panel. See it on the <a href=\"/projects.php\">Projects page</a>."
            },
            {
                keys: ["task 2", "task2", "backend", "api"],
                reply: "DecodeSlab Task 2 is the backend API for the courses website, built with Node.js and Express: it serves the course list and handles registrations with validation. See it on the <a href=\"/projects.php\">Projects page</a>."
            },
            {
                keys: ["task 1", "task1", "courses", "course", "frontend"],
                reply: "DecodeSlab Task 1 is a frontend courses website Faiq built during his internship: course listings, a Join Now form and a chatbot, using HTML, CSS and JavaScript. See it on the <a href=\"/projects.php\">Projects page</a>."
            },
            {
                keys: ["project", "projects", "portfolio", "your work", "work"],
                reply: "Faiq has built 4 main projects: ArcSale POS (a multi-tenant POS system for shops), the Jhang Elite Club website (a membership discount club), DecodeSlab Task 1 (a frontend courses website), and DecodeSlab Task 2 (a backend API with Node.js and Express). See them all on the <a href=\"/projects.php\">Projects page</a>."
            },
            {
                keys: ["qr"],
                reply: "The QR Generator makes a QR code from any text or link, free. Try it on the <a href=\"/tools.php\">Free Tools page</a>."
            },
            {
                keys: ["pdf"],
                reply: "The PDF Converter converts files: Image to PDF, Word to PDF, PDF to Word, and Text to PDF, all free. Try it on the <a href=\"/tools.php\">Free Tools page</a>."
            },
            {
                keys: ["password"],
                reply: "The Password Generator creates a strong random password and shows its strength. Try it on the <a href=\"/tools.php\">Free Tools page</a>."
            },
            {
                keys: ["word counter", "word count", "count words"],
                reply: "The Word Counter counts words, characters, sentences and paragraphs, and shows the reading time. Try it on the <a href=\"/tools.php\">Free Tools page</a>."
            },
            {
                keys: ["download", "downloader", "youtube", "facebook", "instagram", "tiktok", "video"],
                reply: "The video downloaders check a YouTube, Facebook, Instagram or TikTok link and download the video as a file you can save. Try them on the <a href=\"/tools.php\">Free Tools page</a>."
            },
            {
                keys: ["tool", "tools", "free tool", "free tools", "game", "games"],
                reply: "Faiq offers 12 free tools and games on this website: YouTube downloader, Facebook downloader, Instagram downloader, TikTok downloader, Video Clipper, QR generator, PDF Converter, Password generator, Word counter, Select a Person, Flappy Bird, and Tic-Tac-Toe. Try them on the <a href=\"/tools.php\">Free Tools page</a>."
            },
            {
                keys: ["cv", "resume"],
                reply: "You can download Faiq's CV here: <a href=\"/assets/cv/Faiq_Imran_CV_Enhanced.pdf\" download>Download CV (PDF)</a>."
            },
            {
                keys: ["contact", "whatsapp", "email", "mail", "hire", "phone", "linkedin", "reach", "message", "call"],
                reply: "You can reach Faiq on WhatsApp 03188697700, by email at <a href=\"mailto:faiqimran437@gmail.com\">faiqimran437@gmail.com</a>, on <a href=\"https://www.linkedin.com/in/faiq-imran-8987a5430\">LinkedIn</a>, or send him a message through the <a href=\"/contact.php\">contact form</a>."
            },
            {
                keys: ["who are you", "about", "faiq", "yourself", "experience", "developer"],
                reply: "Faiq Imran is a full stack developer from Jhang, Punjab, working at Arcignite Solutions. He builds websites, POS systems and business software for real businesses. Read more in the <a href=\"/index.php#about\">About section</a>."
            },
            {
                keys: ["jhang", "where", "location", "office", "address"],
                reply: "Faiq is based in Jhang, Punjab, Pakistan (office: Arsalan Street, Jhang). He works with clients online too, so you can reach him from anywhere through the <a href=\"/contact.php\">contact form</a>."
            },
            {
                keys: ["thank", "thanks", "shukran", "great"],
                reply: "You are welcome! If you need anything else, just ask, or message Faiq on the <a href=\"/contact.php\">contact form</a>."
            }
        ];

        function chatEscapeRegExp(s) {
            return s.replace(/[.*+?^${}()|[\]\\]/g, '\\$&');
        }

        // Whole-word match, so "hi" does not match inside "this" and
        // "ai" does not match inside "said".
        function chatHasKeyword(text, key) {
            return new RegExp('\\b' + chatEscapeRegExp(key) + '\\b').test(text);
        }

        function chatReply(input) {
            var text = input.toLowerCase();
            for (var i = 0; i < CHAT_KB.length; i++) {
                var keys = CHAT_KB[i].keys;
                for (var j = 0; j < keys.length; j++) {
                    if (chatHasKeyword(text, keys[j])) return CHAT_KB[i].reply;
                }
            }
            return CHAT_FALLBACK;
        }

        function chatAddMessage(html, who) {
            var bubble = document.createElement('div');
            bubble.className = 'chat-msg ' + who;
            bubble.innerHTML = html;
            chatMessages.appendChild(bubble);
            chatMessages.scrollTop = chatMessages.scrollHeight;
            return bubble;
        }

        function chatSend(text) {
            var clean = text.trim();
            if (clean === '') return;
            chatAddMessage(escapeHtml(clean), 'user');
            var typing = document.createElement('div');
            typing.className = 'chat-msg bot typing';
            typing.innerHTML = '<span></span><span></span><span></span>';
            chatMessages.appendChild(typing);
            chatMessages.scrollTop = chatMessages.scrollHeight;
            var delay = chatReduceMotion ? 0 : 700;
            setTimeout(function () {
                typing.remove();
                chatAddMessage(chatReply(clean), 'bot');
            }, delay);
        }

        function chatOpen() {
            chatWindow.classList.add('open');
            chatFab.classList.add('open');
            chatFab.setAttribute('aria-expanded', 'true');
            chatFab.setAttribute('aria-label', 'Close chat');
            if (!chatOpened) {
                chatOpened = true;
                chatAddMessage(CHAT_GREETING, 'bot');
            }
            chatInput.focus();
        }

        function chatCloseWindow() {
            chatWindow.classList.remove('open');
            chatFab.classList.remove('open');
            chatFab.setAttribute('aria-expanded', 'false');
            chatFab.setAttribute('aria-label', "Chat with Faiq's Assistant");
            chatFab.focus();
        }

        chatFab.addEventListener('click', function () {
            if (chatWindow.classList.contains('open')) chatCloseWindow();
            else chatOpen();
        });
        if (chatClose) chatClose.addEventListener('click', chatCloseWindow);

        chatForm.addEventListener('submit', function (e) {
            e.preventDefault();
            var value = chatInput.value;
            chatInput.value = '';
            chatSend(value);
        });

        if (chatChips) {
            chatChips.querySelectorAll('[data-chat]').forEach(function (chip) {
                chip.addEventListener('click', function () {
                    chatSend(chip.getAttribute('data-chat'));
                });
            });
        }

        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape' && chatWindow.classList.contains('open')) chatCloseWindow();
        });
    }

    // ---- Scroll reveal ----
    var revealEls = document.querySelectorAll('.reveal');
    if ('IntersectionObserver' in window && revealEls.length > 0) {
        var observer = new IntersectionObserver(function (entries) {
            entries.forEach(function (entry) {
                if (entry.isIntersecting) {
                    entry.target.classList.add('visible');
                    observer.unobserve(entry.target);
                }
            });
        }, { threshold: 0.1 });
        revealEls.forEach(function (el) { observer.observe(el); });
    } else {
        revealEls.forEach(function (el) { el.classList.add('visible'); });
    }

    // ---- Photo preview: <input type="file" data-preview="#imgId"> ----
    document.querySelectorAll('input[type="file"][data-preview]').forEach(function (input) {
        input.addEventListener('change', function () {
            var target = document.querySelector(input.getAttribute('data-preview'));
            if (!target) return;
            var file = input.files && input.files[0];
            if (!file) {
                target.removeAttribute('src');
                target.style.display = 'none';
                return;
            }
            var reader = new FileReader();
            reader.onload = function (e) {
                target.src = e.target.result;
                target.style.display = 'block';
            };
            reader.readAsDataURL(file);
        });
    });

    // ---- Confirm dialogs: <a data-confirm="Are you sure?"> ----
    document.querySelectorAll('[data-confirm]').forEach(function (el) {
        el.addEventListener('click', function (event) {
            if (!window.confirm(el.getAttribute('data-confirm'))) {
                event.preventDefault();
            }
        });
    });

    // ---- Admin tables: label each cell from its column header ----
    document.querySelectorAll('.admin-content .table-responsive table').forEach(function (table) {
        var headers = [];
        table.querySelectorAll('thead th').forEach(function (th) {
            headers.push(th.textContent.trim());
        });
        if (headers.length === 0) return;
        table.querySelectorAll('tbody tr').forEach(function (row) {
            row.querySelectorAll('td').forEach(function (td, i) {
                if (headers[i]) td.setAttribute('data-label', headers[i]);
            });
        });
    });

    // ---- Copy to clipboard buttons: <button data-copy="#inputId"> ----
    document.querySelectorAll('[data-copy]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var target = document.querySelector(btn.getAttribute('data-copy'));
            if (!target) return;
            var text = target.value !== undefined ? target.value : target.textContent;
            if (!text) return;
            if (navigator.clipboard && navigator.clipboard.writeText) {
                navigator.clipboard.writeText(text).then(function () {
                    btn.textContent = 'Copied!';
                    setTimeout(function () { btn.textContent = 'Copy'; }, 2000);
                });
            } else {
                target.select();
                document.execCommand('copy');
                btn.textContent = 'Copied!';
                setTimeout(function () { btn.textContent = 'Copy'; }, 2000);
            }
        });
    });

    // ==================== FREE TOOLS (client side) ====================

    // ---- QR Code Generator ----
    var qrForm = document.getElementById('qrForm');
    if (qrForm) {
        var qrText = document.getElementById('qrText');
        var qrSize = document.getElementById('qrSize');
        var qrColor = document.getElementById('qrColor');
        var qrPreview = document.getElementById('qrPreview');
        var qrDownload = document.getElementById('qrDownload');

        function drawQr() {
            var text = qrText.value.trim();
            if (text === '') {
                qrPreview.innerHTML = '<p class="text-muted mb-0">Type some text or a link above to see the QR code here.</p>';
                qrDownload.style.display = 'none';
                return;
            }
            var size = parseInt(qrSize.value, 10) || 256;
            var color = qrColor.value || '#0F172A';
            // Prefer the browser QR library; fall back to the server
            // endpoint (phpqrcode) when the library did not load.
            if (window.QRCode) {
                qrPreview.innerHTML = '';
                new QRCode(qrPreview, {
                    text: text,
                    width: size,
                    height: size,
                    colorDark: color,
                    colorLight: '#ffffff',
                    correctLevel: QRCode.CorrectLevel.M
                });
                qrDownload.style.display = 'inline-block';
                qrDownload.onclick = function () {
                    var img = qrPreview.querySelector('img');
                    var canvas = qrPreview.querySelector('canvas');
                    var url = '';
                    if (img && img.src) url = img.src;
                    else if (canvas) url = canvas.toDataURL('image/png');
                    if (url === '') return;
                    var a = document.createElement('a');
                    a.href = url;
                    a.download = 'qr-code.png';
                    a.click();
                };
            } else {
                var api = '/tools_api.php?action=qr&text=' + encodeURIComponent(text)
                    + '&size=' + size + '&color=' + encodeURIComponent(color.replace('#', ''));
                qrPreview.innerHTML = '<img src="' + api + '" alt="QR code" style="max-width:100%;">';
                qrDownload.style.display = 'inline-block';
                qrDownload.href = api + '&download=1';
                qrDownload.onclick = null;
            }
        }

        qrForm.addEventListener('submit', function (e) {
            e.preventDefault();
            drawQr();
        });
        qrText.addEventListener('input', drawQr);
        qrSize.addEventListener('change', drawQr);
        qrColor.addEventListener('change', drawQr);
        drawQr();
    }

    // ---- Password Generator ----
    var pwForm = document.getElementById('pwForm');
    if (pwForm) {
        var pwOut = document.getElementById('pwOutput');
        var pwLen = document.getElementById('pwLength');
        var pwLenVal = document.getElementById('pwLengthVal');
        var pwUpper = document.getElementById('pwUpper');
        var pwLower = document.getElementById('pwLower');
        var pwNums = document.getElementById('pwNumbers');
        var pwSyms = document.getElementById('pwSymbols');
        var pwBar = document.getElementById('pwStrengthBar');
        var pwLabel = document.getElementById('pwStrengthLabel');

        function makePassword() {
            var len = parseInt(pwLen.value, 10) || 16;
            pwLenVal.textContent = String(len);
            var chars = '';
            if (pwUpper.checked) chars += 'ABCDEFGHIJKLMNOPQRSTUVWXYZ';
            if (pwLower.checked) chars += 'abcdefghijklmnopqrstuvwxyz';
            if (pwNums.checked) chars += '0123456789';
            if (pwSyms.checked) chars += '!@#$%^&*()-_=+[]{}<>?';
            if (chars === '') {
                pwOut.value = '';
                pwBar.style.width = '0%';
                pwLabel.textContent = 'Pick at least one character type.';
                return;
            }
            var out = '';
            var cryptoObj = window.crypto || window.msCrypto;
            var rand = new Uint32Array(len);
            if (cryptoObj && cryptoObj.getRandomValues) {
                cryptoObj.getRandomValues(rand);
                for (var i = 0; i < len; i++) out += chars.charAt(rand[i] % chars.length);
            } else {
                for (var j = 0; j < len; j++) out += chars.charAt(Math.floor(Math.random() * chars.length));
            }
            pwOut.value = out;
            var types = (pwUpper.checked ? 1 : 0) + (pwLower.checked ? 1 : 0) + (pwNums.checked ? 1 : 0) + (pwSyms.checked ? 1 : 0);
            var score = Math.min(100, Math.round((len / 32) * 60 + types * 10));
            pwBar.style.width = score + '%';
            pwBar.style.background = score < 40 ? '#DC2626' : (score < 70 ? '#D97706' : '#10B981');
            pwLabel.textContent = score < 40 ? 'Weak password' : (score < 70 ? 'Good password' : 'Strong password');
        }

        pwForm.addEventListener('submit', function (e) {
            e.preventDefault();
            makePassword();
        });
        [pwLen, pwUpper, pwLower, pwNums, pwSyms].forEach(function (el) {
            el.addEventListener('input', makePassword);
            el.addEventListener('change', makePassword);
        });
        makePassword();

        // Copy button (used by tool.php and the home toolbox).
        var pwCopy = document.getElementById('pwCopy');
        if (pwCopy) {
            pwCopy.addEventListener('click', function () {
                if (!pwOut.value) return;
                if (navigator.clipboard && navigator.clipboard.writeText) {
                    navigator.clipboard.writeText(pwOut.value).then(function () {
                        pwCopy.textContent = 'Copied!';
                        setTimeout(function () { pwCopy.textContent = 'Copy'; }, 1500);
                    });
                } else {
                    pwOut.select();
                    document.execCommand('copy');
                    pwCopy.textContent = 'Copied!';
                    setTimeout(function () { pwCopy.textContent = 'Copy'; }, 1500);
                }
            });
        }
    }

    // ---- Word Counter ----
    var wcInput = document.getElementById('wcInput');
    if (wcInput) {
        var wcWords = document.getElementById('wcWords');
        var wcChars = document.getElementById('wcChars');
        var wcNoSpaces = document.getElementById('wcNoSpaces');
        var wcSentences = document.getElementById('wcSentences');
        var wcReading = document.getElementById('wcReading');

        function countWords() {
            var text = wcInput.value;
            var words = text.trim() === '' ? 0 : text.trim().split(/\s+/).length;
            var chars = text.length;
            var noSpaces = text.replace(/\s/g, '').length;
            var sentences = text.trim() === '' ? 0 : (text.match(/[.!?]+/g) || []).length;
            var minutes = words / 200;
            var reading = minutes < 1 ? 'Less than 1 min' : Math.ceil(minutes) + ' min';
            wcWords.textContent = String(words);
            wcChars.textContent = String(chars);
            if (wcNoSpaces) wcNoSpaces.textContent = String(noSpaces);
            wcSentences.textContent = String(sentences);
            wcReading.textContent = reading;
        }

        wcInput.addEventListener('input', countWords);
        countWords();
    }

    // ---- PDF Converter (jsPDF, mammoth.js, pdf.js and docx.js from CDN) ----
    // pdf.js needs its worker file; point it at the same CDN version.
    if (window.pdfjsLib) {
        pdfjsLib.GlobalWorkerOptions.workerSrc = 'https://cdn.jsdelivr.net/npm/pdfjs-dist@3.11.174/build/pdf.worker.min.js';
    }

    // Build a simple text PDF (title + wrapped paragraphs). Shared by
    // the Text to PDF and Word to PDF modes.
    function buildTextPdf(title, text, size) {
        var doc = new window.jspdf.jsPDF({ unit: 'pt', format: size });
        var pageWidth = doc.internal.pageSize.getWidth();
        var margin = 48;
        var y = 60;
        if (title !== '') {
            doc.setFont('helvetica', 'bold');
            doc.setFontSize(18);
            doc.text(title, margin, y);
            y += 30;
        }
        doc.setFont('helvetica', 'normal');
        doc.setFontSize(12);
        var lines = doc.splitTextToSize(text, pageWidth - margin * 2);
        lines.forEach(function (line) {
            if (y > doc.internal.pageSize.getHeight() - 48) {
                doc.addPage();
                y = 60;
            }
            doc.text(line, margin, y);
            y += 17;
        });
        return doc;
    }

    // Download a blob in the browser.
    function downloadBlob(blob, filename) {
        var url = URL.createObjectURL(blob);
        var a = document.createElement('a');
        a.href = url;
        a.download = filename;
        document.body.appendChild(a);
        a.click();
        document.body.removeChild(a);
        setTimeout(function () { URL.revokeObjectURL(url); }, 1000);
    }

    // Load an image and wait until it is ready (width/height known).
    function loadImage(dataUrl) {
        return new Promise(function (resolve, reject) {
            var img = new Image();
            img.onload = function () { resolve(img); };
            img.onerror = function () { reject(new Error('Could not read that image.')); };
            img.src = dataUrl;
        });
    }

    // Draw any image (JPG, PNG, WebP) onto a canvas and return it as a
    // PNG with its size, so jsPDF always gets a format it can use and
    // the true dimensions of the picture.
    function imageToPng(img) {
        var canvas = document.createElement('canvas');
        canvas.width = img.naturalWidth || img.width;
        canvas.height = img.naturalHeight || img.height;
        var ctx = canvas.getContext('2d');
        ctx.drawImage(img, 0, 0);
        return { data: canvas.toDataURL('image/png'), width: canvas.width, height: canvas.height };
    }

    var pdfTextForm = document.getElementById('pdfTextForm');
    if (pdfTextForm) {
        pdfTextForm.addEventListener('submit', function (e) {
            e.preventDefault();
            var title = document.getElementById('pdfTitle').value.trim();
            var text = document.getElementById('pdfText').value;
            var size = document.getElementById('pdfSize').value || 'a4';
            var status = document.getElementById('pdfStatus');
            if (text.trim() === '') {
                status.textContent = 'Please type or paste some text first.';
                return;
            }
            if (!window.jspdf) {
                status.textContent = 'The PDF library did not load. Please check your internet connection and try again.';
                return;
            }
            try {
                var doc = buildTextPdf(title, text, size);
                doc.save((title !== '' ? title.replace(/[^a-z0-9]+/gi, '-') : 'document') + '.pdf');
                status.textContent = 'Your PDF was downloaded.';
            } catch (err) {
                status.textContent = 'Could not make the PDF. Please try again.';
            }
        });
    }

    var pdfImgForm = document.getElementById('pdfImgForm');
    if (pdfImgForm) {
        var imgList = [];
        var imgInput = document.getElementById('pdfImages');
        var imgPreview = document.getElementById('pdfImgPreview');
        var imgStatus = document.getElementById('pdfImgStatus');

        imgInput.addEventListener('change', function () {
            imgList = [];
            imgPreview.innerHTML = '';
            Array.prototype.forEach.call(imgInput.files, function (file) {
                var reader = new FileReader();
                reader.onload = function (e) {
                    imgList.push({ name: file.name, data: e.target.result });
                    var thumb = document.createElement('img');
                    thumb.src = e.target.result;
                    thumb.alt = file.name;
                    thumb.className = 'admin-thumb me-2 mb-2';
                    imgPreview.appendChild(thumb);
                };
                reader.readAsDataURL(file);
            });
        });

        pdfImgForm.addEventListener('submit', function (e) {
            e.preventDefault();
            if (imgList.length === 0) {
                imgStatus.textContent = 'Please choose at least one image first.';
                return;
            }
            if (!window.jspdf) {
                imgStatus.textContent = 'The PDF library did not load. Please check your internet connection and try again.';
                return;
            }
            imgStatus.textContent = 'Making your PDF, please wait...';
            var size = document.getElementById('pdfImgSize').value || 'a4';
            Promise.all(imgList.map(function (item) {
                return loadImage(item.data).then(imageToPng);
            })).then(function (pages) {
                var doc = new window.jspdf.jsPDF({ unit: 'pt', format: size });
                pages.forEach(function (page, i) {
                    if (i > 0) doc.addPage();
                    var pw = doc.internal.pageSize.getWidth();
                    var ph = doc.internal.pageSize.getHeight();
                    var ratio = Math.min((pw - 40) / page.width, (ph - 40) / page.height);
                    var w = page.width * ratio;
                    var h = page.height * ratio;
                    doc.addImage(page.data, 'PNG', (pw - w) / 2, (ph - h) / 2, w, h);
                });
                doc.save('images.pdf');
                imgStatus.textContent = 'Your PDF was downloaded.';
            }).catch(function () {
                imgStatus.textContent = 'One of the images could not be read. Please try other images.';
            });
        });
    }

    // ---- Word to PDF (mammoth.js reads .docx, jsPDF makes the PDF) ----
    var wordForm = document.getElementById('wordForm');
    if (wordForm) {
        var wordFile = document.getElementById('wordFile');
        var wordStatus = document.getElementById('wordStatus');
        wordForm.addEventListener('submit', function (e) {
            e.preventDefault();
            var file = wordFile.files && wordFile.files[0];
            if (!file) {
                wordStatus.textContent = 'Please choose a Word file first.';
                return;
            }
            var lower = file.name.toLowerCase();
            if (lower.endsWith('.doc') && !lower.endsWith('.docx')) {
                wordStatus.textContent = 'Old .doc files cannot be read in the browser. Please open the file in Word, save it as .docx, and try again.';
                return;
            }
            if (!window.mammoth) {
                wordStatus.textContent = 'The Word reader did not load. Please check your internet connection and try again.';
                return;
            }
            if (!window.jspdf) {
                wordStatus.textContent = 'The PDF library did not load. Please check your internet connection and try again.';
                return;
            }
            wordStatus.textContent = 'Reading your Word file, please wait...';
            file.arrayBuffer().then(function (buf) {
                return window.mammoth.extractRawText({ arrayBuffer: buf });
            }).then(function (result) {
                var text = (result.value || '').trim();
                if (text === '') {
                    wordStatus.textContent = 'No text was found in that Word file.';
                    return;
                }
                var base = file.name.replace(/\.[^.]+$/, '');
                var doc = buildTextPdf(base, text, 'a4');
                doc.save((base !== '' ? base.replace(/[^a-z0-9]+/gi, '-') : 'document') + '.pdf');
                wordStatus.textContent = 'Your PDF was downloaded.';
            }).catch(function () {
                wordStatus.textContent = 'That Word file could not be read. Please try a different .docx file.';
            });
        });
    }

    // ---- PDF to Word (pdf.js reads the PDF, docx.js makes the .docx) ----
    var pdfWordForm = document.getElementById('pdfWordForm');
    if (pdfWordForm) {
        var pdfWordFile = document.getElementById('pdfWordFile');
        var pdfWordStatus = document.getElementById('pdfWordStatus');
        pdfWordForm.addEventListener('submit', function (e) {
            e.preventDefault();
            var file = pdfWordFile.files && pdfWordFile.files[0];
            if (!file) {
                pdfWordStatus.textContent = 'Please choose a PDF file first.';
                return;
            }
            if (!window.pdfjsLib) {
                pdfWordStatus.textContent = 'The PDF reader did not load. Please check your internet connection and try again.';
                return;
            }
            if (!window.docx) {
                pdfWordStatus.textContent = 'The Word writer did not load. Please check your internet connection and try again.';
                return;
            }
            pdfWordStatus.textContent = 'Reading your PDF, please wait...';
            file.arrayBuffer().then(function (buf) {
                return window.pdfjsLib.getDocument({ data: buf }).promise;
            }).then(function (pdf) {
                var jobs = [];
                for (var p = 1; p <= pdf.numPages; p++) {
                    jobs.push(pdf.getPage(p).then(function (page) {
                        return page.getTextContent();
                    }));
                }
                return Promise.all(jobs);
            }).then(function (pages) {
                var children = [];
                pages.forEach(function (content, idx) {
                    if (idx > 0) {
                        children.push(new window.docx.Paragraph({ children: [] }));
                    }
                    var lines = [''];
                    content.items.forEach(function (item) {
                        lines[lines.length - 1] += item.str;
                        if (item.hasEOL) lines.push('');
                    });
                    lines.forEach(function (line) {
                        if (line.trim() === '') return;
                        children.push(new window.docx.Paragraph({
                            children: [new window.docx.TextRun(line)]
                        }));
                    });
                });
                if (children.length === 0) {
                    pdfWordStatus.textContent = 'No text was found in that PDF. Scanned PDFs (photos of pages) have no text to convert.';
                    return null;
                }
                var doc = new window.docx.Document({
                    sections: [{ properties: {}, children: children }]
                });
                return window.docx.Packer.toBlob(doc);
            }).then(function (blob) {
                if (!blob) return;
                var base = file.name.replace(/\.pdf$/i, '');
                downloadBlob(blob, (base !== '' ? base : 'document') + '.docx');
                pdfWordStatus.textContent = 'Your Word file was downloaded.';
            }).catch(function () {
                pdfWordStatus.textContent = 'That PDF could not be read. Please try a different PDF file.';
            });
        });
    }

    // ---- Video downloaders (YouTube / Facebook / Instagram / TikTok) ----
    var dlForm = document.getElementById('dlForm');
    if (dlForm) {
        var dlUrl = document.getElementById('dlUrl');
        var dlResult = document.getElementById('dlResult');
        var dlStatus = document.getElementById('dlStatus');
        var dlSubmit = document.getElementById('dlSubmit');

        dlForm.addEventListener('submit', function (e) {
            e.preventDefault();
            var url = dlUrl.value.trim();
            if (url === '') {
                dlStatus.textContent = 'Please paste a video link first.';
                return;
            }
            dlStatus.textContent = 'Checking the link, please wait...';
            dlResult.innerHTML = '';
            dlSubmit.disabled = true;
            var platform = dlForm.getAttribute('data-platform') || 'youtube';
            fetch('/tools_api.php?action=info&platform=' + encodeURIComponent(platform) + '&url=' + encodeURIComponent(url))
                .then(function (res) { return res.json(); })
                .then(function (data) {
                    dlSubmit.disabled = false;
                    if (!data.ok) {
                        dlStatus.textContent = data.error || 'That link could not be read. Please check the link and try again.';
                        return;
                    }
                    dlStatus.textContent = '';
                    var html = '';
                    if (data.thumbnail) {
                        html += '<img src="' + data.thumbnail.replace(/"/g, '') + '" alt="Video thumbnail" class="img-fluid rounded mb-3" style="max-height:240px;">';
                    }
                    if (data.title) {
                        html += '<h3 class="h5">' + escapeHtml(data.title) + '</h3>';
                    }
                    if (data.author) {
                        html += '<p class="text-muted">By ' + escapeHtml(data.author) + '</p>';
                    }
                    if (data.formats && data.formats.length > 0) {
                        html += '<a class="btn btn-emerald" href="/tools_api.php?action=download&platform=' + encodeURIComponent(platform) + '&url=' + encodeURIComponent(url) + '&format=mp4">Download MP4</a>';
                    } else {
                        html += '<p class="text-muted">The video was found, but no direct download is available right now. The platform may be blocking downloads. You can open the video in a new tab instead.</p>';
                        html += '<a class="btn btn-outline-emerald btn-sm" target="_blank" rel="noopener" href="' + url.replace(/"/g, '') + '">Open Original Video</a> ';
                        html += '<button type="button" class="btn btn-emerald btn-sm" data-copy="#dlUrl">Copy Link</button>';
                    }
                    dlResult.innerHTML = html;
                })
                .catch(function () {
                    dlSubmit.disabled = false;
                    dlStatus.textContent = 'Something went wrong. Please check your connection and try again.';
                });
        });
    }
    // ---- Video Clipper: fetch, preview, 10-second clips ----
    var clipForm = document.getElementById('clipForm');
    if (clipForm) {
        var clipUrl = document.getElementById('clipUrl');
        var clipSubmit = document.getElementById('clipSubmit');
        var clipStatus = document.getElementById('clipStatus');
        var clipPreview = document.getElementById('clipPreview');
        var clipResult = document.getElementById('clipResult');
        var clipJob = null;
        var clipTimer = null;
        var clipFailures = 0;
        var clipStartedAt = 0;

        function clipFmtTime(sec) {
            sec = Math.max(0, Math.round(sec || 0));
            var m = Math.floor(sec / 60);
            var s = sec % 60;
            return m + ':' + (s < 10 ? '0' : '') + s;
        }
        function clipFmtSize(bytes) {
            if (!bytes) return '';
            if (bytes < 1024 * 1024) return Math.max(1, Math.round(bytes / 1024)) + ' KB';
            return (bytes / (1024 * 1024)).toFixed(1) + ' MB';
        }
        function clipStopPolling() {
            if (clipTimer) { clearInterval(clipTimer); clipTimer = null; }
        }
        function clipFileUrl(file, download) {
            return '/tools_api.php?action=clip_file&job=' + encodeURIComponent(clipJob)
                + '&file=' + encodeURIComponent(file) + (download ? '&download=1' : '');
        }
        function clipShowPreview(data) {
            var count = Math.max(1, Math.ceil((data.duration || 0) / 10));
            var html = '';
            if (data.title) html += '<h3 class="h5">' + escapeHtml(data.title) + '</h3>';
            html += '<video controls playsinline preload="metadata" src="' + clipFileUrl('source', false)
                + '" style="width:100%;max-height:420px;border-radius:12px;background:#000;"></video>';
            html += '<p class="mt-2 mb-3" style="color:var(--silver);">Length ' + clipFmtTime(data.duration)
                + (data.size ? ' · ' + clipFmtSize(data.size) : '')
                + ' · will make <strong>' + count + '</strong> clip' + (count === 1 ? '' : 's') + ' of 10 seconds</p>';
            var noSubs = data.subtitles === false;
            html += '<div class="d-flex flex-wrap gap-3 mb-3">'
                + '<label style="color:var(--silver);cursor:pointer;"><input type="checkbox" class="form-check-input me-1" id="clipOptSubs" checked'
                + (noSubs ? ' disabled' : '') + '> English subtitles</label>'
                + '<label style="color:var(--silver);cursor:pointer;"><input type="checkbox" class="form-check-input me-1" id="clipOptZoom" checked> Zoom effect</label>'
                + '</div>';
            if (noSubs) {
                html += '<p class="mb-3" style="color:var(--silver);font-size:.9rem;">No English subtitles found for this video, clips will be made without subtitles.</p>';
            }
            html += '<button type="button" class="btn btn-emerald" id="clipMakeBtn">Make 10-Second Clips</button>';
            clipPreview.innerHTML = html;
            var makeBtn = document.getElementById('clipMakeBtn');
            if (makeBtn) makeBtn.addEventListener('click', clipMake);
        }
        function clipShowClips(data) {
            var clips = data.clips || [];
            var html = '<div class="d-flex flex-wrap align-items-center gap-3 mb-3">'
                + '<h3 class="h5 mb-0">' + clips.length + ' clip' + (clips.length === 1 ? '' : 's') + ' ready</h3>'
                + '<a class="btn btn-emerald" href="/tools_api.php?action=clip_zip&job=' + encodeURIComponent(clipJob) + '">Download All (ZIP)</a>'
                + '</div><div class="row g-3">';
            clips.forEach(function (clip) {
                html += '<div class="col-6 col-md-4"><div class="stat-card" style="text-align:left;">'
                    + '<video controls playsinline preload="none"'
                    + (clip.thumb ? ' poster="' + clipFileUrl(clip.thumb, false) + '"' : '')
                    + ' src="' + clipFileUrl(clip.file, false) + '" style="width:100%;max-height:260px;border-radius:8px;background:#000;"></video>'
                    + '<div class="mt-2"><strong>Clip ' + clip.n + '</strong> <span style="color:var(--silver);">'
                    + clipFmtTime(clip.start) + '–' + clipFmtTime(clip.end)
                    + (clip.size ? ' · ' + clipFmtSize(clip.size) : '') + '</span></div>'
                    + '<a class="btn btn-outline-emerald btn-sm w-100 mt-2" href="' + clipFileUrl(clip.file, true) + '">Download Clip ' + clip.n + '</a>'
                    + '</div></div>';
            });
            html += '</div>';
            clipResult.innerHTML = html;
        }
        function clipPoll() {
            fetch('/tools_api.php?action=clip_status&job=' + encodeURIComponent(clipJob))
                .then(function (res) { return res.json(); })
                .then(function (data) {
                    clipFailures = 0;
                    if (!data.ok) {
                        clipStopPolling();
                        clipSubmit.disabled = false;
                        clipStatus.textContent = data.error || 'Something went wrong. Please try again.';
                        return;
                    }
                    if (data.state === 'queued' || data.state === 'fetching') {
                        clipStatus.textContent = 'Fetching the video, please wait...'
                            + (data.percent != null ? ' ' + data.percent + '%' : '');
                    } else if (data.state === 'fetched') {
                        clipStopPolling();
                        clipSubmit.disabled = false;
                        clipStatus.textContent = 'Video fetched. Press play to check it, then make the clips.';
                        clipShowPreview(data);
                    } else if (data.state === 'clipping') {
                        clipStatus.textContent = 'Making your 10-second clips, please wait...'
                            + (data.percent != null ? ' ' + data.percent + '%' : '');
                    } else if (data.state === 'done') {
                        clipStopPolling();
                        clipSubmit.disabled = false;
                        var doneBtn = document.getElementById('clipMakeBtn');
                        if (doneBtn) doneBtn.disabled = false;
                        clipStatus.textContent = 'All clips are ready. Download them below.';
                        clipShowClips(data);
                    } else if (data.state === 'error') {
                        clipStopPolling();
                        clipSubmit.disabled = false;
                        clipStatus.textContent = data.error || 'Something went wrong. Please try again.';
                    }
                    if (clipTimer && Date.now() - clipStartedAt > 20 * 60 * 1000) {
                        clipStopPolling();
                        clipSubmit.disabled = false;
                        clipStatus.textContent = 'This is taking longer than usual. Please try again in a little while.';
                    }
                })
                .catch(function () {
                    clipFailures++;
                    if (clipFailures >= 5) {
                        clipStopPolling();
                        clipSubmit.disabled = false;
                        clipStatus.textContent = 'Connection problem. Please check your internet and try again.';
                    }
                });
        }
        function clipStartPolling() {
            clipStopPolling();
            clipFailures = 0;
            clipStartedAt = Date.now();
            clipTimer = setInterval(clipPoll, 2000);
            clipPoll();
        }
        function clipMake() {
            var makeBtn = document.getElementById('clipMakeBtn');
            if (makeBtn) makeBtn.disabled = true;
            clipResult.innerHTML = '';
            clipStatus.textContent = 'Making your 10-second clips, please wait...';
            var optSubs = document.getElementById('clipOptSubs');
            var optZoom = document.getElementById('clipOptZoom');
            fetch('/tools_api.php?action=clip_make&job=' + encodeURIComponent(clipJob)
                + '&subs=' + (optSubs && !optSubs.checked ? '0' : '1')
                + '&zoom=' + (optZoom && !optZoom.checked ? '0' : '1'))
                .then(function (res) { return res.json(); })
                .then(function (data) {
                    if (!data.ok) {
                        if (makeBtn) makeBtn.disabled = false;
                        clipStatus.textContent = data.error || 'The clips could not be started. Please try again.';
                        return;
                    }
                    clipStartPolling();
                })
                .catch(function () {
                    if (makeBtn) makeBtn.disabled = false;
                    clipStatus.textContent = 'Something went wrong. Please check your connection and try again.';
                });
        }
        clipForm.addEventListener('submit', function (e) {
            e.preventDefault();
            var url = clipUrl.value.trim();
            if (url === '') {
                clipStatus.textContent = 'Please paste a video link first.';
                return;
            }
            clipStopPolling();
            clipPreview.innerHTML = '';
            clipResult.innerHTML = '';
            clipSubmit.disabled = true;
            clipStatus.textContent = 'Fetching the video, please wait...';
            fetch('/tools_api.php?action=clip_start&url=' + encodeURIComponent(url))
                .then(function (res) { return res.json(); })
                .then(function (data) {
                    if (!data.ok) {
                        clipSubmit.disabled = false;
                        clipStatus.textContent = data.error || 'That link could not be read. Please check the link and try again.';
                        return;
                    }
                    clipJob = data.job;
                    clipStartPolling();
                })
                .catch(function () {
                    clipSubmit.disabled = false;
                    clipStatus.textContent = 'Something went wrong. Please check your connection and try again.';
                });
        });
    }

    // ---- Select a Person: spinning wheel ----
    var pickForm = document.getElementById('pickForm');
    if (pickForm) {
        var pickNames = document.getElementById('pickNames');
        var pickStatus = document.getElementById('pickStatus');
        var pickResult = document.getElementById('pickResult');
        var pickName = document.getElementById('pickName');
        var pickClear = document.getElementById('pickClear');
        var pickWheel = document.getElementById('pickWheel');
        var pickSubmit = document.getElementById('pickSubmit');
        var PICK_COLORS = ['#10B981', '#06B6D4', '#F59E0B', '#EC4899', '#8B5CF6', '#F97316', '#14B8A6', '#EAB308', '#3B82F6', '#EF4444', '#22C55E', '#A855F7'];
        var wheelNames = [];
        var wheelRot = 0;
        var wheelSpinning = false;

        function pickNameList() {
            return (pickNames ? pickNames.value : '').split('\n').map(function (n) { return n.trim(); }).filter(function (n) { return n !== ''; });
        }
        function drawWheel() {
            if (!pickWheel) return;
            var ctx = pickWheel.getContext('2d');
            if (!ctx) return;
            var size = pickWheel.width;
            var cx = size / 2, cy = size / 2, r = size / 2 - 6;
            ctx.clearRect(0, 0, size, size);
            if (wheelNames.length === 0) {
                ctx.beginPath();
                ctx.arc(cx, cy, r, 0, Math.PI * 2);
                ctx.fillStyle = '#1E293B';
                ctx.fill();
                ctx.lineWidth = 4;
                ctx.strokeStyle = '#10B981';
                ctx.stroke();
                ctx.fillStyle = '#94A3B8';
                ctx.font = 'bold 17px sans-serif';
                ctx.textAlign = 'center';
                ctx.textBaseline = 'middle';
                ctx.fillText('Add names to build the wheel', cx, cy);
                return;
            }
            var seg = Math.PI * 2 / wheelNames.length;
            ctx.save();
            ctx.translate(cx, cy);
            ctx.rotate(wheelRot);
            for (var i = 0; i < wheelNames.length; i++) {
                var a0 = i * seg, a1 = (i + 1) * seg;
                ctx.beginPath();
                ctx.moveTo(0, 0);
                ctx.arc(0, 0, r, a0, a1);
                ctx.closePath();
                ctx.fillStyle = PICK_COLORS[i % PICK_COLORS.length];
                ctx.fill();
                ctx.save();
                ctx.rotate(a0 + seg / 2);
                ctx.fillStyle = '#FFFFFF';
                ctx.font = 'bold 16px sans-serif';
                ctx.textAlign = 'right';
                ctx.textBaseline = 'middle';
                var label = wheelNames[i].length > 12 ? wheelNames[i].slice(0, 11) + '…' : wheelNames[i];
                ctx.fillText(label, r - 14, 0);
                ctx.restore();
            }
            ctx.restore();
            ctx.beginPath();
            ctx.arc(cx, cy, r, 0, Math.PI * 2);
            ctx.lineWidth = 5;
            ctx.strokeStyle = '#0F172A';
            ctx.stroke();
            ctx.beginPath();
            ctx.arc(cx, cy, 26, 0, Math.PI * 2);
            ctx.fillStyle = '#0F172A';
            ctx.fill();
            ctx.lineWidth = 3;
            ctx.strokeStyle = '#10B981';
            ctx.stroke();
        }
        function refreshWheel() {
            wheelNames = pickNameList().slice(0, 12);
            drawWheel();
        }
        if (pickNames) pickNames.addEventListener('input', refreshWheel);
        refreshWheel();
        pickForm.addEventListener('submit', function (e) {
            e.preventDefault();
            if (wheelSpinning) return;
            var names = pickNameList();
            if (names.length < 2) {
                if (pickStatus) pickStatus.textContent = 'Please add at least two names, one per line.';
                if (pickResult) pickResult.hidden = true;
                return;
            }
            if (names.length > 12) {
                if (pickStatus) pickStatus.textContent = 'The wheel holds 12 names — only the first 12 are in the spin.';
            } else if (pickStatus) {
                pickStatus.textContent = '';
            }
            wheelNames = names.slice(0, 12);
            var winner = Math.floor(Math.random() * wheelNames.length);
            var seg = Math.PI * 2 / wheelNames.length;
            var center = (winner + 0.5) * seg;
            var target = -Math.PI / 2 - center;
            var twoPi = Math.PI * 2;
            var delta = ((target - wheelRot) % twoPi + twoPi) % twoPi;
            var total = wheelRot + twoPi * 5 + delta;
            var start = wheelRot, startTime = null, duration = 4200;
            var lastSeg = -1;
            wheelSpinning = true;
            if (pickSubmit) pickSubmit.disabled = true;
            if (pickResult) pickResult.hidden = true;
            function frame(ts) {
                if (startTime === null) startTime = ts;
                var p = Math.min(1, (ts - startTime) / duration);
                var ease = 1 - Math.pow(1 - p, 5);
                wheelRot = start + (total - start) * ease;
                drawWheel();
                var segNow = Math.floor(((((-Math.PI / 2 - wheelRot) % twoPi) + twoPi) % twoPi) / seg);
                if (segNow !== lastSeg) { lastSeg = segNow; gameSound('tick'); }
                if (p < 1) {
                    requestAnimationFrame(frame);
                } else {
                    wheelSpinning = false;
                    if (pickSubmit) pickSubmit.disabled = false;
                    if (pickName) pickName.textContent = wheelNames[winner];
                    if (pickResult) pickResult.hidden = false;
                    gameSound('win');
                }
            }
            requestAnimationFrame(frame);
        });
        if (pickClear) pickClear.addEventListener('click', function () {
            if (pickNames) pickNames.value = '';
            if (pickStatus) pickStatus.textContent = '';
            if (pickResult) pickResult.hidden = true;
            wheelRot = 0;
            refreshWheel();
        });
    }



    // ---- Game sounds (Web Audio, no files needed) ----
    var gameSoundOn = true;
    try { gameSoundOn = localStorage.getItem('gameSound') !== 'off'; } catch (e) {}
    var gameAudioCtx = null;
    function gameAudio() {
        if (!gameAudioCtx) {
            try { gameAudioCtx = new (window.AudioContext || window.webkitAudioContext)(); } catch (e) { return null; }
        }
        if (gameAudioCtx && gameAudioCtx.state === 'suspended') gameAudioCtx.resume();
        return gameAudioCtx;
    }
    function gameBeep(freq, dur, type, vol, delay, slideTo) {
        if (!gameSoundOn) return;
        var ctx = gameAudio();
        if (!ctx) return;
        var t = ctx.currentTime + (delay || 0);
        var o = ctx.createOscillator();
        var g = ctx.createGain();
        o.type = type || 'sine';
        o.frequency.setValueAtTime(freq, t);
        if (slideTo) o.frequency.exponentialRampToValueAtTime(slideTo, t + dur);
        g.gain.setValueAtTime(vol || 0.15, t);
        g.gain.exponentialRampToValueAtTime(0.001, t + dur);
        o.connect(g);
        g.connect(ctx.destination);
        o.start(t);
        o.stop(t + dur + 0.05);
    }
    function gameSound(name) {
        if (name === 'flap') gameBeep(500, 0.12, 'square', 0.07, 0, 950);
        else if (name === 'score') { gameBeep(880, 0.12, 'sine', 0.15); gameBeep(1318, 0.18, 'sine', 0.15, 0.1); }
        else if (name === 'hit') gameBeep(220, 0.4, 'sawtooth', 0.16, 0, 55);
        else if (name === 'click') gameBeep(650, 0.06, 'sine', 0.12);
        else if (name === 'win') { [523, 659, 784, 1046].forEach(function (f, i) { gameBeep(f, 0.18, 'sine', 0.15, i * 0.11); }); }
        else if (name === 'draw') { gameBeep(440, 0.15, 'sine', 0.12); gameBeep(440, 0.15, 'sine', 0.12, 0.18); }
        else if (name === 'tick') gameBeep(1150, 0.04, 'square', 0.05);
    }
    function syncSoundButtons() {
        document.querySelectorAll('.game-sound-btn').forEach(function (b) {
            b.textContent = gameSoundOn ? 'Sound: On' : 'Sound: Off';
        });
    }
    document.querySelectorAll('.game-sound-btn').forEach(function (b) {
        b.addEventListener('click', function () {
            gameSoundOn = !gameSoundOn;
            try { localStorage.setItem('gameSound', gameSoundOn ? 'on' : 'off'); } catch (e) {}
            syncSoundButtons();
            if (gameSoundOn) gameSound('click');
        });
    });
    syncSoundButtons();

    // ---- Flappy Bird ----
    var flappyCanvas = document.getElementById('flappyCanvas');
    if (flappyCanvas) {
        var fctx = flappyCanvas.getContext('2d');
        var FW = flappyCanvas.width, FH = flappyCanvas.height;
        var flappyScoreEl = document.getElementById('flappyScore');
        var flappyBestEl = document.getElementById('flappyBest');
        var flappyStatus = document.getElementById('flappyStatus');
        var flappyStartBtn = document.getElementById('flappyStart');
        var flappyFlapBtn = document.getElementById('flappyFlap');
        var fBird, fPipes, fScore, fBest, fState, fRaf;
        var fFrame = 0;
        try { fBest = parseInt(localStorage.getItem('flappyBest') || '0', 10) || 0; } catch (e) { fBest = 0; }
        function fReset() {
            fBird = { x: 80, y: FH / 2, v: 0, r: 16 };
            fPipes = [];
            fScore = 0;
            fState = 'ready';
            if (flappyScoreEl) flappyScoreEl.textContent = '0';
            if (flappyBestEl) flappyBestEl.textContent = String(fBest);
            if (flappyStatus) flappyStatus.textContent = 'Tap Start, then tap the game or press Space to flap.';
        }
        function fDraw() {
            var sky = fctx.createLinearGradient(0, 0, 0, FH);
            sky.addColorStop(0, '#7DD3FC');
            sky.addColorStop(0.6, '#BAE6FD');
            sky.addColorStop(1, '#E0F2FE');
            fctx.fillStyle = sky;
            fctx.fillRect(0, 0, FW, FH);
            fctx.fillStyle = '#FDE68A';
            fctx.beginPath();
            fctx.arc(FW - 62, 58, 26, 0, Math.PI * 2);
            fctx.fill();
            fctx.fillStyle = 'rgba(253, 230, 138, 0.35)';
            fctx.beginPath();
            fctx.arc(FW - 62, 58, 38, 0, Math.PI * 2);
            fctx.fill();
            fctx.fillStyle = 'rgba(255, 255, 255, 0.9)';
            var clouds = [[60, 90], [240, 150], [120, 210]];
            clouds.forEach(function (c, ci) {
                var cxp = (((c[0] - fFrame * 0.4 - ci * 130) % (FW + 160)) + FW + 160) % (FW + 160) - 80;
                fctx.beginPath();
                fctx.ellipse(cxp, c[1], 34, 14, 0, 0, Math.PI * 2);
                fctx.ellipse(cxp + 22, c[1] + 4, 24, 11, 0, 0, Math.PI * 2);
                fctx.ellipse(cxp - 22, c[1] + 5, 22, 10, 0, 0, Math.PI * 2);
                fctx.fill();
            });
            fctx.fillStyle = '#86EFAC';
            fctx.beginPath();
            fctx.arc(70, FH - 24, 120, Math.PI, 0);
            fctx.fill();
            fctx.beginPath();
            fctx.arc(FW - 60, FH - 24, 150, Math.PI, 0);
            fctx.fill();
            fPipes.forEach(function (p) {
                fctx.fillStyle = '#22C55E';
                fctx.strokeStyle = '#14532D';
                fctx.lineWidth = 2;
                fctx.fillRect(p.x, 0, 64, p.top);
                fctx.strokeRect(p.x, 0, 64, p.top);
                fctx.fillRect(p.x, p.top + 150, 64, FH - p.top - 150);
                fctx.strokeRect(p.x, p.top + 150, 64, FH - p.top - 150);
                fctx.fillStyle = '#86EFAC';
                fctx.fillRect(p.x + 8, 0, 10, p.top);
                fctx.fillRect(p.x + 8, p.top + 150, 10, FH - p.top - 150);
                fctx.fillStyle = '#16A34A';
                fctx.fillRect(p.x - 3, p.top - 20, 70, 20);
                fctx.strokeRect(p.x - 3, p.top - 20, 70, 20);
                fctx.fillRect(p.x - 3, p.top + 150, 70, 20);
                fctx.strokeRect(p.x - 3, p.top + 150, 70, 20);
            });
            fctx.fillStyle = '#22C55E';
            fctx.fillRect(0, FH - 24, FW, 10);
            fctx.fillStyle = '#92400E';
            fctx.fillRect(0, FH - 14, FW, 14);
            // Bird: proper bird with oval body, tail, big flapping wing, two-part beak
            var tilt = Math.max(-0.45, Math.min(0.7, fBird.v * 0.045));
            var wing = Math.sin(fFrame * 0.9) * 0.5 - Math.max(0, -fBird.v) * 0.035;
            fctx.save();
            fctx.translate(fBird.x, fBird.y);
            fctx.rotate(tilt);
            fctx.fillStyle = '#F59E0B';
            fctx.beginPath();
            fctx.moveTo(-14, -2);
            fctx.lineTo(-30, -10);
            fctx.lineTo(-28, 0);
            fctx.closePath();
            fctx.fill();
            fctx.beginPath();
            fctx.moveTo(-14, 2);
            fctx.lineTo(-30, 8);
            fctx.lineTo(-27, -2);
            fctx.closePath();
            fctx.fill();
            fctx.fillStyle = '#FACC15';
            fctx.beginPath();
            fctx.ellipse(0, 0, 20, 16, 0, 0, Math.PI * 2);
            fctx.fill();
            fctx.fillStyle = '#FDE68A';
            fctx.beginPath();
            fctx.ellipse(-2, 7, 12, 8, 0, 0, Math.PI * 2);
            fctx.fill();
            fctx.save();
            fctx.translate(-4, 2);
            fctx.rotate(wing);
            fctx.fillStyle = '#F59E0B';
            fctx.beginPath();
            fctx.ellipse(-4, 0, 13, 8, -0.3, 0, Math.PI * 2);
            fctx.fill();
            fctx.strokeStyle = '#D97706';
            fctx.lineWidth = 1.5;
            fctx.beginPath();
            fctx.ellipse(-4, 0, 13, 8, -0.3, 0, Math.PI * 2);
            fctx.stroke();
            fctx.restore();
            fctx.fillStyle = '#EA580C';
            fctx.beginPath();
            fctx.moveTo(16, -4);
            fctx.lineTo(30, -1);
            fctx.lineTo(16, 3);
            fctx.closePath();
            fctx.fill();
            fctx.fillStyle = '#F97316';
            fctx.beginPath();
            fctx.moveTo(16, 3);
            fctx.lineTo(28, 5);
            fctx.lineTo(16, 9);
            fctx.closePath();
            fctx.fill();
            fctx.fillStyle = '#FFFFFF';
            fctx.beginPath();
            fctx.arc(7, -7, 6, 0, Math.PI * 2);
            fctx.fill();
            fctx.fillStyle = '#0F172A';
            fctx.beginPath();
            fctx.arc(9, -7, 3, 0, Math.PI * 2);
            fctx.fill();
            fctx.fillStyle = '#FFFFFF';
            fctx.beginPath();
            fctx.arc(10, -8, 1.2, 0, Math.PI * 2);
            fctx.fill();
            fctx.strokeStyle = '#F59E0B';
            fctx.lineWidth = 2;
            fctx.beginPath();
            fctx.moveTo(-2, -15);
            fctx.lineTo(-4, -20);
            fctx.moveTo(3, -15);
            fctx.lineTo(3, -21);
            fctx.stroke();
            fctx.restore();
            if (fState === 'playing') {
                fctx.font = 'bold 40px sans-serif';
                fctx.textAlign = 'center';
                fctx.lineWidth = 5;
                fctx.strokeStyle = '#0F172A';
                fctx.strokeText(String(fScore), FW / 2, 56);
                fctx.fillStyle = '#FFFFFF';
                fctx.fillText(String(fScore), FW / 2, 56);
            }
            if (fState === 'ready') {
                fctx.fillStyle = '#0F172A';
                fctx.font = 'bold 22px sans-serif';
                fctx.textAlign = 'center';
                fctx.fillText('Tap Start to play', FW / 2, FH / 2 - 60);
            }
            if (fState === 'over') {
                fctx.fillStyle = 'rgba(15, 23, 42, 0.55)';
                fctx.fillRect(0, 0, FW, FH);
                fctx.fillStyle = '#FFFFFF';
                fctx.font = 'bold 30px sans-serif';
                fctx.textAlign = 'center';
                fctx.fillText('Game Over', FW / 2, FH / 2 - 30);
                fctx.font = 'bold 19px sans-serif';
                fctx.fillText('Score: ' + fScore + '   Best: ' + fBest, FW / 2, FH / 2 + 6);
                fctx.font = '16px sans-serif';
                fctx.fillStyle = '#DBEAFE';
                fctx.fillText('Tap Start to play again', FW / 2, FH / 2 + 38);
            }
        }
        function fFlap() {
            if (fState === 'playing') { fBird.v = -9; gameSound('flap'); }
        }
        function fLoop() {
            if (fState === 'ready') {
                fFrame += 1;
                fBird.y = 260 + Math.sin(fFrame * 0.08) * 10;
                fDraw();
                fRaf = requestAnimationFrame(fLoop);
                return;
            }
            if (fState !== 'playing') { fDraw(); return; }
            fBird.v += 0.5;
            fBird.y += fBird.v;
            fFrame += 1;
            if (fFrame % 95 === 0) {
                var top = 40 + Math.random() * (FH - 260);
                fPipes.push({ x: FW, top: top, scored: false });
            }
            fPipes.forEach(function (p) { p.x -= 3; });
            if (fPipes.length && fPipes[0].x < -70) fPipes.shift();
            fPipes.forEach(function (p) {
                if (!p.scored && p.x + 64 < fBird.x - fBird.r) {
                    p.scored = true;
                    fScore += 1;
                    gameSound('score');
                    if (flappyScoreEl) flappyScoreEl.textContent = String(fScore);
                }
            });
            var hit = fBird.y + fBird.r >= FH - 24 || fBird.y - fBird.r <= 0;
            if (!hit) {
                fPipes.forEach(function (p) {
                    var inX = fBird.x + fBird.r > p.x && fBird.x - fBird.r < p.x + 64;
                    var inGap = fBird.y - fBird.r > p.top && fBird.y + fBird.r < p.top + 150;
                    if (inX && !inGap) hit = true;
                });
            }
            if (hit) {
                fState = 'over';
                if (fScore > fBest) {
                    fBest = fScore;
                    try { localStorage.setItem('flappyBest', String(fBest)); } catch (e) {}
                    if (flappyBestEl) flappyBestEl.textContent = String(fBest);
                }
                gameSound('hit');
                if (flappyStatus) flappyStatus.textContent = 'Game over! Tap Start to play again.';
                fDraw();
                return;
            }
            fDraw();
            fRaf = requestAnimationFrame(fLoop);
        }
        function fStart() {
            cancelAnimationFrame(fRaf);
            fReset();
            fFrame = 0;
            fState = 'playing';
            gameSound('click');
            if (flappyStatus) flappyStatus.textContent = 'Tap the game or press Space to flap.';
            fLoop();
        }
        fReset();
        fDraw();
        fLoop();
        if (flappyStartBtn) flappyStartBtn.addEventListener('click', fStart);
        if (flappyFlapBtn) flappyFlapBtn.addEventListener('click', fFlap);
        flappyCanvas.addEventListener('pointerdown', function () {
            if (fState === 'playing') fFlap();
        });
        document.addEventListener('keydown', function (e) {
            if (e.code === 'Space' && flappyCanvas.offsetParent !== null) {
                e.preventDefault();
                if (fState === 'playing') fFlap();
            }
        });
    }

    // ---- Tic-Tac-Toe ----
    var tttBoard = document.getElementById('tttBoard');
    if (tttBoard) {
        var tttCells = Array.prototype.slice.call(tttBoard.querySelectorAll('.ttt-cell'));
        var tttStatus = document.getElementById('tttStatus');
        var tttScoreX = document.getElementById('tttScoreX');
        var tttScoreO = document.getElementById('tttScoreO');
        var tttScoreD = document.getElementById('tttScoreD');
        var tttModeCpu = document.getElementById('tttModeCpu');
        var tttModeFriend = document.getElementById('tttModeFriend');
        var tttRestart = document.getElementById('tttRestart');
        var tttGrid = ['', '', '', '', '', '', '', '', ''];
        var tttTurn = 'X';
        var tttMode = 'cpu';
        var tttOver = false;
        var tttWinLine = [];
        var tttScores = { X: 0, O: 0, D: 0 };
        var TTT_LINES = [[0, 1, 2], [3, 4, 5], [6, 7, 8], [0, 3, 6], [1, 4, 7], [2, 5, 8], [0, 4, 8], [2, 4, 6]];
        function tttWinner(board) {
            for (var i = 0; i < TTT_LINES.length; i++) {
                var l = TTT_LINES[i];
                if (board[l[0]] !== '' && board[l[0]] === board[l[1]] && board[l[1]] === board[l[2]]) return board[l[0]];
            }
            return board.indexOf('') === -1 ? 'D' : '';
        }
        function tttRender() {
            tttCells.forEach(function (cell, i) {
                cell.textContent = tttGrid[i];
                cell.style.color = tttGrid[i] === 'X' ? '#10B981' : '#06B6D4';
                cell.classList.toggle('filled', tttGrid[i] !== '');
                cell.classList.toggle('ttt-win', tttWinLine.indexOf(i) !== -1);
            });
            if (tttScoreX) tttScoreX.textContent = String(tttScores.X);
            if (tttScoreO) tttScoreO.textContent = String(tttScores.O);
            if (tttScoreD) tttScoreD.textContent = String(tttScores.D);
        }
        function tttEnd(result) {
            tttOver = true;
            tttWinLine = [];
            if (result !== 'D') {
                for (var li = 0; li < TTT_LINES.length; li++) {
                    var l = TTT_LINES[li];
                    if (tttGrid[l[0]] === result && tttGrid[l[1]] === result && tttGrid[l[2]] === result) { tttWinLine = l; break; }
                }
            }
            if (result === 'D') {
                tttScores.D += 1;
                if (tttStatus) tttStatus.textContent = 'It is a draw. Tap New Game to play again.';
                gameSound('draw');
            } else {
                tttScores[result] += 1;
                if (tttStatus) tttStatus.textContent = result + ' wins! Tap New Game to play again.';
                gameSound('win');
            }
            tttRender();
        }
        function tttCpuMove() {
            if (tttOver) return;
            var empties = [];
            tttGrid.forEach(function (v, i) { if (v === '') empties.push(i); });
            if (!empties.length) return;
            function tryWin(mark) {
                for (var i = 0; i < empties.length; i++) {
                    var test = tttGrid.slice();
                    test[empties[i]] = mark;
                    if (tttWinner(test) === mark) return empties[i];
                }
                return -1;
            }
            var move = tryWin('O');
            if (move === -1) move = tryWin('X');
            if (move === -1 && tttGrid[4] === '') move = 4;
            if (move === -1) {
                var corners = [0, 2, 6, 8].filter(function (i) { return tttGrid[i] === ''; });
                if (corners.length) move = corners[Math.floor(Math.random() * corners.length)];
            }
            if (move === -1) move = empties[Math.floor(Math.random() * empties.length)];
            tttGrid[move] = 'O';
            var result = tttWinner(tttGrid);
            if (result) { tttEnd(result); return; }
            tttTurn = 'X';
            if (tttStatus) tttStatus.textContent = 'Your turn (X).';
            tttRender();
        }
        function tttPlay(i) {
            if (tttOver || tttGrid[i] !== '') return;
            if (tttMode === 'cpu' && tttTurn !== 'X') return;
            tttGrid[i] = tttTurn;
            gameSound('click');
            var result = tttWinner(tttGrid);
            if (result) { tttEnd(result); return; }
            tttTurn = tttTurn === 'X' ? 'O' : 'X';
            if (tttMode === 'cpu') {
                if (tttStatus) tttStatus.textContent = 'Computer is thinking...';
                tttRender();
                setTimeout(tttCpuMove, 450);
            } else {
                if (tttStatus) tttStatus.textContent = tttTurn + "'s turn.";
                tttRender();
            }
        }
        function tttNewGame() {
            tttGrid = ['', '', '', '', '', '', '', '', ''];
            tttTurn = 'X';
            tttOver = false;
            tttWinLine = [];
            if (tttStatus) tttStatus.textContent = 'Your turn (X).';
            tttRender();
        }
        tttCells.forEach(function (cell, i) {
            cell.addEventListener('click', function () { tttPlay(i); });
        });
        function tttSetMode(mode) {
            tttMode = mode;
            if (tttModeCpu) tttModeCpu.className = 'btn btn-sm ' + (mode === 'cpu' ? 'btn-emerald' : 'btn-outline-emerald');
            if (tttModeFriend) tttModeFriend.className = 'btn btn-sm ' + (mode === 'friend' ? 'btn-emerald' : 'btn-outline-emerald');
            tttNewGame();
        }
        if (tttModeCpu) tttModeCpu.addEventListener('click', function () { tttSetMode('cpu'); });
        if (tttModeFriend) tttModeFriend.addEventListener('click', function () { tttSetMode('friend'); });
        if (tttRestart) tttRestart.addEventListener('click', tttNewGame);
        tttRender();
    }

    // ==================== HOME PAGE (preview parity) ====================

    // ---- Skills filter ----
    var skillFilters = document.querySelectorAll('.skill-filter');
    if (skillFilters.length > 0) {
        var skillCards = document.querySelectorAll('.skill-card[data-category]');
        skillFilters.forEach(function (btn) {
            btn.addEventListener('click', function () {
                var filter = btn.getAttribute('data-filter');
                skillFilters.forEach(function (b) {
                    var active = b === btn;
                    b.classList.toggle('active', active);
                    b.setAttribute('aria-pressed', active ? 'true' : 'false');
                });
                skillCards.forEach(function (card) {
                    var show = filter === 'all' || card.getAttribute('data-category') === filter;
                    card.hidden = !show;
                    // Cards filtered in after the reveal observer ran
                    // would otherwise stay invisible.
                    if (show) card.classList.add('visible');
                });
            });
        });
    }

    // ---- Project detail popup ----
    var projectModal = document.getElementById('projectModal');
    if (projectModal && window.PROJECTS) {
        var modalBanner = document.getElementById('projectModalBanner');
        var modalTitle = document.getElementById('projectModalTitle');
        var modalDesc = document.getElementById('projectModalDesc');
        var modalFeatures = document.getElementById('projectModalFeatures');
        var modalTags = document.getElementById('projectModalTags');
        var modalLive = document.getElementById('projectModalLive');
        var modalGithub = document.getElementById('projectModalGithub');
        var lastOpener = null;

        function openProjectModal(slug, opener) {
            var p = window.PROJECTS[slug];
            if (!p) return;
            lastOpener = opener || null;
            modalTitle.textContent = p.title;
            modalDesc.textContent = p.description || '';
            if (p.cover) {
                modalBanner.src = p.cover;
                modalBanner.alt = p.title;
                modalBanner.style.display = '';
            } else {
                modalBanner.style.display = 'none';
            }
            modalFeatures.innerHTML = '';
            (p.features || []).forEach(function (f) {
                var li = document.createElement('li');
                li.textContent = f;
                modalFeatures.appendChild(li);
            });
            modalTags.innerHTML = '';
            (p.tags || []).forEach(function (t) {
                var span = document.createElement('span');
                span.className = 'tag';
                span.textContent = t;
                modalTags.appendChild(span);
            });
            if (p.live) {
                modalLive.href = p.live;
                modalLive.style.display = '';
            } else {
                modalLive.style.display = 'none';
            }
            if (p.github) {
                modalGithub.href = p.github;
                modalGithub.style.display = '';
            } else {
                modalGithub.style.display = 'none';
            }
            projectModal.hidden = false;
            projectModal.classList.add('open');
            document.body.style.overflow = 'hidden';
            if (sliderPause) sliderPause();
            var modalCloseBtn = projectModal.querySelector('.project-modal-close');
            if (modalCloseBtn) modalCloseBtn.focus();
        }

        function closeProjectModal() {
            projectModal.classList.remove('open');
            projectModal.hidden = true;
            document.body.style.overflow = '';
            if (sliderResume) sliderResume();
            if (lastOpener && lastOpener.focus) lastOpener.focus();
            lastOpener = null;
        }

        document.querySelectorAll('[data-project-modal]').forEach(function (el) {
            el.addEventListener('click', function () {
                openProjectModal(el.getAttribute('data-project-modal'), el);
            });
        });
        projectModal.querySelectorAll('[data-modal-close]').forEach(function (el) {
            el.addEventListener('click', closeProjectModal);
        });
        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape' && projectModal.classList.contains('open')) closeProjectModal();
        });
    }

    // ---- Inline toolbox (Free Tools on the home page) ----
    var toolbox = document.getElementById('toolbox');
    if (toolbox) {
        var toolboxPanels = toolbox.querySelectorAll('.toolbox-panel');
        var toolboxDlForm = document.getElementById('dlForm');
        var toolboxDlTitle = document.getElementById('dlTitle');
        var toolboxDlIntro = document.getElementById('dlIntro');
        var toolboxDlUrl = document.getElementById('dlUrl');

        // The four downloaders share one form; the platform, title,
        // intro and placeholder switch with the tool that was opened.
        var DOWNLOADER_INFO = {
            'youtube-downloader': { platform: 'youtube', title: 'YouTube Video Downloader', intro: 'Paste a YouTube video link below. The tool will check the link and show one Download MP4 button.', placeholder: 'https://www.youtube.com/watch?v=...' },
            'facebook-downloader': { platform: 'facebook', title: 'Facebook Video Downloader', intro: 'Paste a Facebook video link below. The tool will check the link and show one Download MP4 button.', placeholder: 'https://www.facebook.com/...' },
            'instagram-downloader': { platform: 'instagram', title: 'Instagram Downloader', intro: 'Paste an Instagram video link below. The tool will check the link and show one Download MP4 button.', placeholder: 'https://www.instagram.com/reel/...' },
            'tiktok-downloader': { platform: 'tiktok', title: 'TikTok Video Downloader', intro: 'Paste a TikTok video link below. The tool will check the link and show one Download MP4 button.', placeholder: 'https://www.tiktok.com/@username/video/...' }
        };

        function openToolbox(slug) {
            var panelId = 'toolbox-' + slug;
            var info = DOWNLOADER_INFO[slug];
            if (info) {
                panelId = 'toolbox-downloader';
                if (toolboxDlForm) toolboxDlForm.setAttribute('data-platform', info.platform);
                if (toolboxDlTitle) toolboxDlTitle.textContent = info.title;
                if (toolboxDlIntro) toolboxDlIntro.textContent = info.intro;
                if (toolboxDlUrl) toolboxDlUrl.placeholder = info.placeholder;
            }
            var target = document.getElementById(panelId);
            if (!target) return;
            toolboxPanels.forEach(function (panel) {
                panel.hidden = panel !== target;
            });
            toolbox.hidden = false;
            toolbox.scrollIntoView({ behavior: 'smooth', block: 'start' });
        }

        document.querySelectorAll('[data-tool]').forEach(function (btn) {
            btn.addEventListener('click', function () {
                openToolbox(btn.getAttribute('data-tool'));
            });
        });

        // PDF Converter tabs: Image to PDF / Word to PDF / PDF to Word.
        var pdfTabPanels = {
            img: document.getElementById('pdfTabImg'),
            word: document.getElementById('pdfTabWord'),
            pdfword: document.getElementById('pdfTabPdfWord')
        };
        toolbox.querySelectorAll('[data-pdf-tab]').forEach(function (tab) {
            tab.addEventListener('click', function () {
                var key = tab.getAttribute('data-pdf-tab');
                toolbox.querySelectorAll('[data-pdf-tab]').forEach(function (t) {
                    var active = t === tab;
                    t.classList.toggle('active', active);
                    t.setAttribute('aria-selected', active ? 'true' : 'false');
                });
                Object.keys(pdfTabPanels).forEach(function (k) {
                    var panel = pdfTabPanels[k];
                    if (panel) panel.hidden = k !== key;
                });
            });
        });
    }

    // ---- Home contact form: 2.5-second minimum + WhatsApp send ----
    var homeForm = document.getElementById('homeContactForm');
    if (homeForm) {
        var formLoadedAt = Date.now();
        homeForm.addEventListener('submit', function (e) {
            var minDelay = parseInt(homeForm.getAttribute('data-min-delay') || '0', 10);
            if (minDelay > 0 && Date.now() - formLoadedAt < minDelay) {
                e.preventDefault();
                var note = document.getElementById('homeFormNote');
                if (note) note.textContent = 'Please wait a moment before sending.';
            }
        });
    }

    var waSend = document.getElementById('waSend');
    if (waSend) {
        waSend.addEventListener('click', function () {
            var waNumber = waSend.getAttribute('data-wa') || '923188697700';
            var nameEl = document.getElementById('hName');
            var subjectEl = document.getElementById('hSubject');
            var messageEl = document.getElementById('hMessage');
            var text = 'Assalamualaikum, I am ' + (nameEl ? nameEl.value.trim() : '') + '.';
            if (subjectEl && subjectEl.value.trim() !== '') text += ' Subject: ' + subjectEl.value.trim() + '.';
            if (messageEl && messageEl.value.trim() !== '') text += ' ' + messageEl.value.trim();
            var note = document.getElementById('homeFormNote');
            if (note) note.textContent = 'Opening WhatsApp...';
            window.open('https://wa.me/' + waNumber + '?text=' + encodeURIComponent(text), '_blank', 'noopener');
        });
    }

    // ---- Navbar scroll-spy: the active link follows the section ----
    var spyLinks = document.querySelectorAll('#mainNav .nav-link');
    if (spyLinks.length > 0 && 'IntersectionObserver' in window) {
        var spyItems = [];
        spyLinks.forEach(function (link) {
            var href = link.getAttribute('href') || '';
            var id = null;
            if (href === '/index.php') id = 'home';
            else if (href.indexOf('/index.php#') === 0) id = href.split('#')[1];
            if (!id) return;
            var section = document.getElementById(id);
            if (section) spyItems.push({ link: link, section: section });
        });
        if (spyItems.length > 0) {
            var spyObserver = new IntersectionObserver(function (entries) {
                entries.forEach(function (entry) {
                    if (entry.isIntersecting) {
                        spyItems.forEach(function (item) {
                            item.link.classList.toggle('active', item.section === entry.target);
                        });
                    }
                });
            }, { rootMargin: '-40% 0px -55% 0px' });
            spyItems.forEach(function (item) { spyObserver.observe(item.section); });
        }
    }

    function escapeHtml(s) {
        return String(s).replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;').replace(/'/g, '&#039;');
    }
})();
