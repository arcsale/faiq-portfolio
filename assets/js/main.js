/**
 * Faiq Imran Portfolio — Front-end behaviour.
 *
 * - Welcome screen: shows on every visit for exactly 2 seconds,
 *   then fades away and the hero slider starts. A CSS animation
 *   is the safety net when JavaScript fails (see style.css).
 * - Hero slider: rotating banner backgrounds (logo slide first,
 *   then the CMS banners) behind one fixed overlay, crossfading
 *   smoothly. The logo slide shows 1.5 seconds, other banners
 *   2.5 seconds each. Emerald arrows and dots, pauses on hover
 *   or touch, timer resets on click and always follows the slide
 *   being shown.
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

    // ---- Hero slider: background layers, per-slide timing ----
    var slider = document.querySelector('.hero-slider');
    if (slider) {
        var slides = slider.querySelectorAll('.hero-slide');
        var dotsWrap = slider.querySelector('.hero-dots');
        var prevBtn = slider.querySelector('.hero-prev');
        var nextBtn = slider.querySelector('.hero-next');
        var current = 0;
        var timer = null;
        var paused = false;

        var dots = [];
        if (dotsWrap && slides.length > 1) {
            slides.forEach(function (_, i) {
                var btn = document.createElement('button');
                btn.type = 'button';
                btn.setAttribute('aria-label', 'Go to banner ' + (i + 1));
                if (i === 0) btn.classList.add('active');
                btn.addEventListener('click', function () { showSlide(i); restartTimer(); });
                dotsWrap.appendChild(btn);
                dots.push(btn);
            });
        }

        function showSlide(index) {
            slides[current].classList.remove('active');
            if (dots[current]) dots[current].classList.remove('active');
            current = index;
            slides[current].classList.add('active');
            if (dots[current]) dots[current].classList.add('active');
        }

        // Per-slide timing (Faiq's timings): the logo/welcome slide
        // shows 1.5 seconds, every other banner 2.5 seconds. The
        // timer always follows the slide being shown, including
        // after an arrow or dot click.
        function slideDelay(index) {
            return index === 0 ? 1500 : 2500;
        }

        function restartTimer() {
            if (timer) clearTimeout(timer);
            timer = null;
            if (slides.length > 1 && !paused) {
                timer = setTimeout(function () {
                    showSlide((current + 1) % slides.length);
                    restartTimer();
                }, slideDelay(current));
            }
        }

        function pauseTimer() {
            paused = true;
            if (timer) clearTimeout(timer);
            timer = null;
        }

        function resumeTimer() {
            paused = false;
            restartTimer();
        }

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

        slider.addEventListener('mouseenter', pauseTimer);
        slider.addEventListener('mouseleave', resumeTimer);
        slider.addEventListener('touchstart', pauseTimer, { passive: true });
        slider.addEventListener('touchend', function () {
            setTimeout(resumeTimer, 4000);
        }, { passive: true });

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
    // content), up arrow once scrolled down (smooth back to top) ----
    var scrollBtn = document.getElementById('scrollBtn');
    if (scrollBtn) {
        var reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

        function scrollBehaviour() {
            return reduceMotion ? 'auto' : 'smooth';
        }

        function updateScrollBtn() {
            var atTop = window.scrollY < 80;
            scrollBtn.classList.toggle('down', atTop);
            scrollBtn.setAttribute('aria-label', atTop ? 'Scroll down' : 'Back to top');
        }

        scrollBtn.addEventListener('click', function () {
            if (window.scrollY < 80) {
                // One viewport down, landing on the content below the hero.
                window.scrollTo({ top: window.innerHeight, behavior: scrollBehaviour() });
            } else {
                window.scrollTo({ top: 0, behavior: scrollBehaviour() });
            }
        });

        window.addEventListener('scroll', updateScrollBtn, { passive: true });
        updateScrollBtn();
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

        var CHAT_GREETING = "Hi! I am Faiq's Assistant. I can tell you about Faiq's services, projects, charges and free tools, or how to hire him. What would you like to know?";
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
                reply: "The PDF Maker converts files: Image to PDF, Word to PDF, PDF to Word, and Text to PDF, all free. Try it on the <a href=\"/tools.php\">Free Tools page</a>."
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
                keys: ["download", "downloader", "youtube", "facebook", "instagram", "video"],
                reply: "The video downloaders check a YouTube, Facebook or Instagram link and download the video as a file you can save. Try them on the <a href=\"/tools.php\">Free Tools page</a>."
            },
            {
                keys: ["tool", "tools", "free tool", "free tools"],
                reply: "Faiq offers 7 free tools on this website: YouTube downloader, Facebook downloader, Instagram downloader, QR generator, PDF maker, Password generator, and Word counter. Try them on the <a href=\"/tools.php\">Free Tools page</a>."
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
            var delay = chatReduceMotion ? 0 : 600;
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
    }

    // ---- Word Counter ----
    var wcInput = document.getElementById('wcInput');
    if (wcInput) {
        var wcWords = document.getElementById('wcWords');
        var wcChars = document.getElementById('wcChars');
        var wcSentences = document.getElementById('wcSentences');
        var wcParagraphs = document.getElementById('wcParagraphs');
        var wcReading = document.getElementById('wcReading');

        function countWords() {
            var text = wcInput.value;
            var words = text.trim() === '' ? 0 : text.trim().split(/\s+/).length;
            var chars = text.length;
            var sentences = text.trim() === '' ? 0 : (text.match(/[.!?]+/g) || []).length;
            var paras = text.trim() === '' ? 0 : text.split(/\n\s*\n/).filter(function (p) { return p.trim() !== ''; }).length;
            var minutes = words / 200;
            var reading = minutes < 1 ? 'Less than 1 min' : Math.ceil(minutes) + ' min';
            wcWords.textContent = String(words);
            wcChars.textContent = String(chars);
            wcSentences.textContent = String(sentences);
            wcParagraphs.textContent = String(paras);
            wcReading.textContent = reading;
        }

        wcInput.addEventListener('input', countWords);
        countWords();
    }

    // ---- PDF Maker (jsPDF, mammoth.js, pdf.js and docx.js from CDN) ----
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

    // ---- Video downloaders (YouTube / Facebook / Instagram) ----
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
                        html += '<p>Choose a quality to download:</p><div class="d-flex flex-wrap gap-2">';
                        data.formats.forEach(function (f) {
                            html += '<a class="btn btn-emerald btn-sm" href="/tools_api.php?action=download&platform=' + encodeURIComponent(platform) + '&url=' + encodeURIComponent(url) + '&format=' + encodeURIComponent(f.id) + '">' + escapeHtml(f.label) + '</a>';
                        });
                        html += '</div>';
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

    function escapeHtml(s) {
        return String(s).replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;').replace(/'/g, '&#039;');
    }
})();
