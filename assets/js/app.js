initHamburger();
initPasswordToggle();
initToggles();
initFileUpload();
initCopyButtons();
initExpiryTimers();
initAlerts();
initPasswordStrength();
initScrollReveal();
initBackToTop();
initUploadSpinner();
initConfetti();

function initHamburger() {
    var btn = document.querySelector('#hamburger');
    var nav = document.querySelector('.nav-links');
    if (!btn || !nav) return;
    btn.addEventListener('click', function() {
        nav.classList.toggle('mobile-open');
    });
    document.addEventListener('click', function(e) {
        if (!nav.contains(e.target) && !btn.contains(e.target)) {
            nav.classList.remove('mobile-open');
        }
    });
}

function initPasswordToggle() {
    document.querySelectorAll('.password-toggle').forEach(function(btn) {
        btn.addEventListener('click', function() {
            var input = this.closest('.form-input-icon').querySelector('.form-input');
            if (input.type === 'password') {
                input.type = 'text';
                this.innerHTML = '<svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M3.98 8.223A10.477 10.477 0 001.934 12C3.226 16.338 7.244 19.5 12 19.5c.993 0 1.953-.138 2.863-.395M6.228 6.228A10.45 10.45 0 0112 4.5c4.756 0 8.773 3.162 10.065 7.498a10.523 10.523 0 01-4.293 5.774M6.228 6.228L3 3m3.228 3.228l3.65 3.65m7.894 7.894L21 21m-3.228-3.228l-3.65-3.65m0 0a3 3 0 10-4.243-4.243m4.242 4.242L9.88 9.88"/></svg>';
            } else {
                input.type = 'password';
                this.innerHTML = '<svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 010-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178z"/><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/></svg>';
            }
        });
    });
}

function initToggles() {
    var pwToggle = document.querySelector('#togglePassword');
    var pwField = document.querySelector('#passwordField');
    if (pwToggle && pwField) {
        pwToggle.addEventListener('change', function() {
            pwField.style.display = this.checked ? 'block' : 'none';
        });
    }

    var dlToggle = document.querySelector('#toggleDownloads');
    var dlField = document.querySelector('#downloadsField');
    if (dlToggle && dlField) {
        dlToggle.addEventListener('change', function() {
            dlField.style.display = this.checked ? 'block' : 'none';
        });
    }

    var customRadio = document.querySelector('#expCustom');
    var customHours = document.querySelector('#customHours');
    if (customRadio && customHours) {
        document.querySelectorAll('input[name="expiry"]').forEach(function(r) {
            r.addEventListener('change', function() {
                customHours.style.display = customRadio.checked ? 'block' : 'none';
            });
        });
    }
}

function initFileUpload() {
    var dropZone = document.querySelector('.file-drop-zone');
    var fileInput = document.querySelector('#fileInput');
    if (!dropZone || !fileInput) return;

    dropZone.addEventListener('click', function() { fileInput.click(); });

    dropZone.addEventListener('dragover', function(e) {
        e.preventDefault();
        this.classList.add('dragover');
    });

    dropZone.addEventListener('dragleave', function() {
        this.classList.remove('dragover');
    });

    dropZone.addEventListener('drop', function(e) {
        e.preventDefault();
        this.classList.remove('dragover');
        if (e.dataTransfer.files.length) {
            fileInput.files = e.dataTransfer.files;
            handleFileSelect(e.dataTransfer.files[0]);
        }
    });

    fileInput.addEventListener('change', function() {
        if (this.files.length) handleFileSelect(this.files[0]);
    });
}

function handleFileSelect(file) {
    var preview = document.querySelector('.upload-preview');
    var encryptBtn = document.querySelector('.btn-encrypt-upload');
    var dropZone = document.querySelector('.file-drop-zone');
    var progress = document.querySelector('.upload-progress');

    if (file.size > 2 * 1024 * 1024 * 1024) {
        showToast('File exceeds 2GB limit. Please choose a smaller file.', 'error');
        if (dropZone) dropZone.style.display = 'block';
        return;
    }

    if (!preview) return;
    if (dropZone) dropZone.style.display = 'none';
    preview.style.display = 'flex';
    if (progress) progress.classList.add('active');

    var icon = preview.querySelector('.file-icon');
    var name = preview.querySelector('.file-name');
    var size = preview.querySelector('.file-size');
    var removeBtn = preview.querySelector('.file-remove');
    var ext = file.name.split('.').pop().toLowerCase();
    icon.innerHTML = '<svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M19.5 14.25v-2.625a3.375 3.375 0 00-3.375-3.375h-1.5A1.125 1.125 0 0113.5 7.125v-1.5a3.375 3.375 0 00-3.375-3.375H8.25m2.25 0H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 00-9-9z"/></svg>';
    name.textContent = file.name;
    var units = ['B', 'KB', 'MB'];
    var sz = file.size;
    var i = 0;
    while (sz >= 1024 && i < units.length - 1) { sz /= 1024; i++; }
    size.textContent = sz.toFixed(1) + ' ' + units[i];

    if (removeBtn) {
        removeBtn.addEventListener('click', function() {
            var fi = document.querySelector('#fileInput');
            if (fi) fi.value = '';
            preview.style.display = 'none';
            if (dropZone) dropZone.style.display = 'block';
            if (encryptBtn) encryptBtn.disabled = true;
            if (progress) progress.classList.remove('active');
        });
    }
    if (encryptBtn) encryptBtn.disabled = false;
}

function initCopyButtons() {
    document.querySelectorAll('.copy-btn').forEach(function(btn) {
        btn.addEventListener('click', function() {
            var text = this.dataset.text;
            navigator.clipboard.writeText(text.trim()).then(function() {
                btn.classList.add('copied');
                showToast('Copied to clipboard!', 'success');
                setTimeout(function() { btn.classList.remove('copied'); }, 2000);
            }).catch(function() {
                var ta = document.createElement('textarea');
                ta.value = text.trim();
                document.body.appendChild(ta);
                ta.select();
                document.execCommand('copy');
                document.body.removeChild(ta);
                btn.classList.add('copied');
                showToast('Copied to clipboard!', 'success');
                setTimeout(function() { btn.classList.remove('copied'); }, 2000);
            });
        });
    });
}

function initExpiryTimers() {
    document.querySelectorAll('.expiry-timer[data-expires]').forEach(function(el) {
        var expires = new Date(el.dataset.expires).getTime();
        var timerId = setInterval(function() {
            var now = new Date().getTime();
            var diff = expires - now;
            if (diff <= 0) {
                el.innerHTML = '<svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6h4.5m4.5 0a9 9 0 11-18 0 9 9 0 0118 0z"/></svg> Expired';
                el.style.color = '#EF4444';
                clearInterval(timerId);
                return;
            }
            var hours = Math.floor(diff / (1000 * 60 * 60));
            var mins = Math.floor((diff % (1000 * 60 * 60)) / (1000 * 60));
            var secs = Math.floor((diff % (1000 * 60)) / 1000);
            el.innerHTML = '<svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6h4.5m4.5 0a9 9 0 11-18 0 9 9 0 0118 0z"/></svg> Expires in ' +
                String(hours).padStart(2, '0') + ':' + String(mins).padStart(2, '0') + ':' + String(secs).padStart(2, '0');
        }, 1000);
    });
}

function initAlerts() {
    document.querySelectorAll('.alert-card').forEach(function(al) {
        setTimeout(function() {
            al.style.transition = 'opacity 0.5s';
            al.style.opacity = '0';
            setTimeout(function() { al.remove(); }, 500);
        }, 5000);
    });
}

function initPasswordStrength() {
    var input = document.querySelector('#linkPassword');
    var bars = document.querySelectorAll('#passwordStrength .strength-bar');
    if (!input || !bars.length) return;
    input.addEventListener('input', function() {
        var val = this.value;
        var score = 0;
        if (val.length >= 6) score++;
        if (val.length >= 10) score++;
        if (/[A-Z]/.test(val) && /[a-z]/.test(val)) score++;
        if (/\d/.test(val) && /[^A-Za-z0-9]/.test(val)) score++;
        bars.forEach(function(bar, i) {
            bar.className = 'strength-bar';
            if (i < score) {
                bar.classList.add('active');
                if (score <= 1) bar.classList.add('weak');
                else if (score <= 2) bar.classList.add('medium');
                else bar.classList.add('strong');
            }
        });
    });
}

/* ─── Scroll Reveal ─── */
function initScrollReveal() {
    var els = document.querySelectorAll('.reveal');
    if (!els.length) return;
    var observer = new IntersectionObserver(function(entries) {
        entries.forEach(function(entry) {
            if (entry.isIntersecting) {
                entry.target.classList.add('visible');
                observer.unobserve(entry.target);
            }
        });
    }, { threshold: 0.1, rootMargin: '0px 0px -40px 0px' });
    els.forEach(function(el) { observer.observe(el); });
}

/* ─── Back to Top ─── */
function initBackToTop() {
    var btn = document.querySelector('#backToTop');
    if (!btn) return;
    window.addEventListener('scroll', function() {
        btn.classList.toggle('visible', window.scrollY > 400);
    });
    btn.addEventListener('click', function() {
        window.scrollTo({ top: 0, behavior: 'smooth' });
    });
}

/* ─── Upload Loading Spinner ─── */
function initUploadSpinner() {
    var form = document.querySelector('#uploadForm');
    var btn = document.querySelector('#encryptBtn');
    if (!form || !btn) return;
    form.addEventListener('submit', function() {
        btn.classList.add('btn-loading');
        btn.querySelector('.btn-icon-default').style.display = 'none';
        btn.querySelector('.btn-icon-loading').style.display = 'inline';
        btn.querySelector('.btn-text').style.display = 'none';
        btn.querySelector('.btn-text-loading').style.display = 'inline';
    });
}

/* ─── Confetti ─── */
function initConfetti() {
    var el = document.querySelector('#uploadSuccess');
    if (!el || typeof confetti === 'undefined') return;
    var count = 3;
    var interval = setInterval(function() {
        confetti({
            particleCount: 80,
            spread: 70,
            origin: { x: 0.5, y: 0.6 },
            colors: ['#4F46E5', '#10B981', '#F59E0B', '#EF4444', '#8B5CF6'],
            shapes: ['circle', 'square'],
        });
        count--;
        if (count <= 0) clearInterval(interval);
    }, 300);
}

function showToast(message, type) {
    var container = document.querySelector('.toast-container');
    if (!container) {
        container = document.createElement('div');
        container.className = 'toast-container';
        document.body.appendChild(container);
    }
    var toast = document.createElement('div');
    toast.className = 'toast toast-' + type;
    var icons = {
        success: '<svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>',
        error: '<svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M9.75 9.75l4.5 4.5m0-4.5l-4.5 4.5M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>',
        info: '<svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M11.25 11.25l.041-.02a.75.75 0 011.063.852l-.708 2.836a.75.75 0 001.063.853l.041-.021M21 12a9 9 0 11-18 0 9 9 0 0118 0zm-9-3.75h.008v.008H12V8.25z"/></svg>'
    };
    toast.innerHTML = (icons[type] || icons.success) + message;
    container.appendChild(toast);
    setTimeout(function() {
        toast.style.transition = 'opacity 0.3s';
        toast.style.opacity = '0';
        setTimeout(function() { toast.remove(); }, 300);
    }, 3000);
}
