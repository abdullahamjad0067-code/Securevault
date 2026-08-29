<?php
require_once __DIR__ . '/includes/helpers.php';
require_once __DIR__ . '/includes/security.php';
require_once __DIR__ . '/config/database.php';

$bizSubmitted = false;
$bizError = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['biz_name'])) {
    if (!verifyCSRFToken($_POST['csrf_token'] ?? '')) {
        $bizError = 'Invalid security token.';
    } else {
        $name = trim($_POST['biz_name'] ?? '');
        $email = trim($_POST['biz_email'] ?? '');
        $company = trim($_POST['biz_company'] ?? '');
        $message = trim($_POST['biz_message'] ?? '');
        if ($name && $email && $message) {
            try {
                $stmt = $pdo->prepare("INSERT INTO business_queries (name, email, company, message, ip_address) VALUES (?, ?, ?, ?, ?)");
                $stmt->execute([$name, $email, $company, $message, $_SERVER['REMOTE_ADDR']]);
                $bizSubmitted = true;
            } catch (Exception $e) {
                $bizError = 'Could not save your query.';
            }
        } else {
            $bizError = 'Please fill in all required fields.';
        }
    }
}

setSecurityHeaders();
?><!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SecureVault — Secure File Sharing</title>
    <link rel="stylesheet" href="<?= APP_URL ?>/assets/css/style.css">
    <link rel="icon" type="image/svg+xml" href="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24' fill='%236366F1'%3E%3Cpath d='M12 1L3 5v6c0 5.55 3.84 10.74 9 12 5.16-1.26 9-6.45 9-12V5l-9-4z'/%3E%3C/svg%3E">
</head>
<body>
<div class="landing">
    <nav class="navbar">
        <a href="<?= APP_URL ?>" class="logo">
            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75m-3-7.036A11.959 11.959 0 013.598 6 11.99 11.99 0 003 9.749c0 5.592 3.824 10.29 9 11.623 5.176-1.332 9-6.03 9-11.622 0-1.31-.21-2.571-.598-3.751h-.152c-3.196 0-6.1-1.248-8.25-3.285z"/></svg>
            SecureVault
        </a>
        <div class="nav-links">
            <a href="#features">Features</a>
            <a href="#features">Security</a>
            <a href="#how-it-works">How It Works</a>
            <a href="#business">Contact</a>
        </div>
        <button class="hamburger" id="hamburger" aria-label="Toggle menu">
            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6.75h16.5M3.75 12h16.5m-16.5 5.25h16.5"/></svg>
        </button>
        <div class="nav-right">
            <a href="<?= APP_URL ?>/pages/upload.php" class="btn btn-primary">Upload</a>
        </div>
    </nav>

    <section class="hero">
        <div class="hero-inner">
            <div class="hero-text">
                <h1>Share Files.<br><span class="highlight">Not Vulnerabilities.</span></h1>
                <p>End-to-end encrypted file sharing with expiring links, password protection, and SHA-256 integrity verification.</p>
                <div class="hero-actions">
                    <a href="<?= APP_URL ?>/pages/upload.php" class="btn btn-primary btn-lg">Start Sharing Securely</a>
                    <a href="#how-it-works" class="btn btn-ghost btn-lg">How It Works</a>
                </div>
            </div>
            <div class="hero-image">
                <img src="<?= APP_URL ?>/assets/images/Data_security_28.png" alt="Data Security">
            </div>
        </div>
    </section>

    <section class="security-features reveal" id="features">
        <div class="sec-bg-grid"></div>
        <div class="sec-orb sec-orb-1"></div>
        <div class="sec-orb sec-orb-2"></div>

        <div class="sec-container">
            <h2 class="sec-heading">Security Built Into Every File</h2>
            <p class="sec-subtitle">Military-grade encryption, integrity verification, and controlled access ensure your files remain protected at every stage.</p>

            <div class="sec-cards">
                <div class="sec-card sec-card-blue reveal reveal-delay-1">
                    <div class="sec-card-icon">
                        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75m-3-7.036A11.959 11.959 0 013.598 6 11.99 11.99 0 003 9.749c0 5.592 3.824 10.29 9 11.623 5.176-1.332 9-6.03 9-11.622 0-1.31-.21-2.571-.598-3.751h-.152c-3.196 0-6.1-1.248-8.25-3.285z"/></svg>
                    </div>
                    <h3>AES-256 Encryption</h3>
                    <p>Files are encrypted using military-grade AES-256 encryption before being stored, preventing unauthorized access.</p>
                    <span class="sec-card-tag">Industry Standard</span>
                </div>

                <div class="sec-card sec-card-purple reveal reveal-delay-2">
                    <div class="sec-card-icon">
                        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M9.879 7.519c1.171-1.025 3.071-1.025 4.242 0 1.172 1.025 1.172 2.687 0 3.712-.203.179-.43.326-.67.442-.745.361-1.45.999-1.45 1.827v.75M21 12a9 9 0 11-18 0 9 9 0 0118 0zm-9 5.25h.008v.008H12v-.008z"/></svg>
                    </div>
                    <h3>SHA-256 Verification</h3>
                    <p>Every upload receives a unique cryptographic hash for integrity verification and tamper detection.</p>
                    <span class="sec-card-tag">Integrity Protected</span>
                </div>

                <div class="sec-card sec-card-orange reveal reveal-delay-3">
                    <div class="sec-card-icon">
                        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6h4.5m4.5 0a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    </div>
                    <h3>Expiring Links</h3>
                    <p>Automatically destroy access after a chosen time period, reducing long-term exposure risks.</p>
                    <span class="sec-card-tag">Self-Destruct Access</span>
                </div>

                <div class="sec-card sec-card-green reveal reveal-delay-4">
                    <div class="sec-card-icon">
                        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M15.75 5.25a3 3 0 013 3m3 0a6 6 0 01-7.029 5.912c-.563-.097-1.159.026-1.563.43L10.5 17.25H8.25v2.25H6v2.25H2.25v-2.818c0-.597.237-1.17.659-1.591l6.499-6.499c.404-.404.527-1 .43-1.563A6 6 0 1121.75 8.25z"/></svg>
                    </div>
                    <h3>Password Protection</h3>
                    <p>Add an additional security layer using bcrypt-protected passwords before downloads are allowed.</p>
                    <span class="sec-card-tag">Dual-Layer Security</span>
                </div>
            </div>
        </div>
    </section>

    <section class="timeline-section" id="how-it-works">
        <div class="timeline-container">
            <h2 class="sec-heading reveal">How It Works</h2>
            <p class="sec-subtitle reveal reveal-delay-1" style="margin-bottom:60px;">Upload a file, set your options, share the link — in three simple steps.</p>
            <div class="timeline-track">
                <div class="timeline-line"></div>

            <div class="timeline-item reveal reveal-delay-1">
                <div class="timeline-dot">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75V16.5M16.5 12L12 16.5m0 0L7.5 12m4.5 4.5V3"/></svg>
                </div>
                <div class="timeline-card">
                    <div class="timeline-step"><svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" width="14" height="14"><path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75V16.5M16.5 12L12 16.5m0 0L7.5 12m4.5 4.5V3"/></svg> Step 1</div>
                    <h3>Upload &amp; Encrypt</h3>
                    <p>Your file is encrypted with AES-256 before it touches the server. Military-grade protection from the moment you select your file.</p>
                </div>
            </div>

            <div class="timeline-item reveal reveal-delay-2">
                <div class="timeline-dot">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M9.594 3.94c.09-.542.56-.94 1.11-.94h2.593c.55 0 1.02.398 1.11.94l.213 1.281c.063.374.313.686.645.87.074.04.147.083.22.127.324.196.72.257 1.075.124l1.217-.456a1.125 1.125 0 011.37.49l1.296 2.247a1.125 1.125 0 01-.26 1.431l-1.003.827c-.293.24-.438.613-.431.992a6.759 6.759 0 010 .255c-.007.378.138.75.43.99l1.005.828c.424.35.534.954.26 1.43l-1.298 2.247a1.125 1.125 0 01-1.369.491l-1.217-.456c-.355-.133-.75-.072-1.076.124a6.57 6.57 0 01-.22.128c-.331.183-.581.495-.644.869l-.213 1.28c-.09.543-.56.941-1.11.941h-2.594c-.55 0-1.02-.398-1.11-.94l-.213-1.281c-.062-.374-.312-.686-.644-.87a6.52 6.52 0 01-.22-.127c-.325-.196-.72-.257-1.076-.124l-1.217.456a1.125 1.125 0 01-1.369-.49l-1.297-2.247a1.125 1.125 0 01.26-1.431l1.004-.827c.292-.24.437-.613.43-.992a6.932 6.932 0 010-.255c.007-.378-.138-.75-.43-.99l-1.004-.828a1.125 1.125 0 01-.26-1.43l1.297-2.247a1.125 1.125 0 011.37-.491l1.216.456c.356.133.751.072 1.076-.124.072-.044.146-.087.22-.128.332-.183.582-.495.644-.869l.214-1.281z"/><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                </div>
                <div class="timeline-card">
                    <div class="timeline-step"><svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" width="14" height="14"><path stroke-linecap="round" stroke-linejoin="round" d="M9.594 3.94c.09-.542.56-.94 1.11-.94h2.593c.55 0 1.02.398 1.11.94l.213 1.281c.063.374.313.686.645.87.074.04.147.083.22.127.324.196.72.257 1.075.124l1.217-.456a1.125 1.125 0 011.37.49l1.296 2.247a1.125 1.125 0 01-.26 1.431l-1.003.827c-.293.24-.438.613-.431.992a6.759 6.759 0 010 .255c-.007.378.138.75.43.99l1.005.828c.424.35.534.954.26 1.43l-1.298 2.247a1.125 1.125 0 01-1.369.491l-1.217-.456c-.355-.133-.75-.072-1.076.124a6.57 6.57 0 01-.22.128c-.331.183-.581.495-.644.869l-.213 1.28c-.09.543-.56.941-1.11.941h-2.594c-.55 0-1.02-.398-1.11-.94l-.213-1.281c-.062-.374-.312-.686-.644-.87a6.52 6.52 0 01-.22-.127c-.325-.196-.72-.257-1.076-.124l-1.217.456a1.125 1.125 0 01-1.369-.49l-1.297-2.247a1.125 1.125 0 01.26-1.431l1.004-.827c.292-.24.437-.613.43-.992a6.932 6.932 0 010-.255c.007-.378-.138-.75-.43-.99l-1.004-.828a1.125 1.125 0 01-.26-1.43l1.297-2.247a1.125 1.125 0 011.37-.491l1.216.456c.356.133.751.072 1.076-.124.072-.044.146-.087.22-.128.332-.183.582-.495.644-.869l.214-1.281z"/><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/></svg> Step 2</div>
                    <h3>Set Security Options</h3>
                    <p>Choose link expiry time, add password protection with bcrypt hashing, and set maximum download limits — full control over access.</p>
                </div>
            </div>

            <div class="timeline-item reveal reveal-delay-3">
                <div class="timeline-dot">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M7.217 10.907a2.25 2.25 0 100 2.186m0-2.186c.18.324.283.696.283 1.093s-.103.77-.283 1.093m0-2.186l9.566-5.314m-9.566 7.5l9.566 5.314m0 0a2.25 2.25 0 103.935 2.186 2.25 2.25 0 00-3.935-2.186zm0-12.814a2.25 2.25 0 103.933-2.185 2.25 2.25 0 00-3.933 2.185z"/></svg>
                </div>
                <div class="timeline-card">
                    <div class="timeline-step"><svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" width="14" height="14"><path stroke-linecap="round" stroke-linejoin="round" d="M6 12L3.269 3.126A59.768 59.768 0 0121.485 12 59.77 59.77 0 013.27 20.876L5.999 12zm0 0h7.5"/></svg> Step 3</div>
                    <h3>Share Securely</h3>
                    <p>Share the secure link. Recipients can download with SHA-256 integrity verification. Links auto-expire or self-destruct after max downloads.</p>
                </div>
            </div>
            </div>
        </div>
    </section>

    <section class="biz-section" id="business">
        <h2 class="sec-heading reveal">Business Inquiries</h2>
        <p class="sec-subtitle reveal reveal-delay-1">Need enterprise-grade secure file sharing for your organization? Get in touch.</p>
        <div class="biz-card reveal reveal-delay-2">
            <?php if ($bizSubmitted): ?>
            <div class="alert-card alert-success mb-6 fade-in">
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                <span>Thank you! We'll get back to you within 24 hours.</span>
            </div>
            <?php else: ?>
            <?php if ($bizError): ?>
            <div class="alert-card alert-error mb-6 fade-in">
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m9-.75a9 9 0 11-18 0 9 9 0 0118 0zm-9 3.75h.008v.008H12v-.008z"/></svg>
                <span><?= $bizError ?></span>
            </div>
            <?php endif; ?>
            <form method="POST" class="biz-form">
                <input type="hidden" name="csrf_token" value="<?= generateCSRFToken() ?>">
                <div class="biz-row">
                    <div class="form-group">
                        <input type="text" name="biz_name" class="form-input" placeholder="Full Name *" required>
                    </div>
                    <div class="form-group">
                        <input type="email" name="biz_email" class="form-input" placeholder="Email Address *" required>
                    </div>
                </div>
                <div class="form-group">
                    <input type="text" name="biz_company" class="form-input" placeholder="Company Name (optional)">
                </div>
                <div class="form-group">
                    <textarea name="biz_message" class="form-input" rows="4" placeholder="Tell us about your requirements *" required></textarea>
                </div>
                <button type="submit" class="btn btn-primary btn-full" style="padding:14px 20px;font-size:15px;">Send Inquiry</button>
            </form>
            <?php endif; ?>
        </div>
    </section>

    <footer class="site-footer">
        <div class="footer-container">
            <div class="footer-grid">
                <div class="footer-brand">
                    <div class="footer-logo">
                        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75m-3-7.036A11.959 11.959 0 013.598 6 11.99 11.99 0 003 9.749c0 5.592 3.824 10.29 9 11.623 5.176-1.332 9-6.03 9-11.622 0-1.31-.21-2.571-.598-3.751h-.152c-3.196 0-6.1-1.248-8.25-3.285z"/></svg>
                        SecureVault
                    </div>
                    <p>Military-grade encrypted file sharing with end-to-end security, integrity verification, and controlled access.</p>
                </div>
                <div class="footer-col">
                    <h4>Product</h4>
                    <a href="#features">Features</a>
                    <a href="#how-it-works">How It Works</a>
                    <a href="<?= APP_URL ?>/pages/upload.php">Upload</a>
                    <a href="#business">Contact</a>
                </div>
                <div class="footer-col">
                    <h4>Security</h4>
                    <a href="#features">AES-256</a>
                    <a href="#features">SHA-256</a>
                    <a href="#features">bcrypt</a>
                    <a href="#features">Expiring Links</a>
                </div>
                <div class="footer-col">
                    <h4>Company</h4>
                    <a href="#">About</a>
                    <a href="#">Privacy</a>
                    <a href="#">Terms</a>
                    <a href="#business">Contact</a>
                </div>
            </div>
            <div class="footer-bottom">
                <span>&copy; <?= date('Y') ?> SecureVault. All rights reserved.</span>
            </div>
        </div>
    </footer>
</div>
<button class="back-to-top" id="backToTop" aria-label="Back to top">
    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M4.5 15.75l7.5-7.5 7.5 7.5"/></svg>
</button>
<div class="toast-container"></div>
<script src="https://cdn.jsdelivr.net/npm/canvas-confetti@1"></script>
<script src="<?= APP_URL ?>/assets/js/app.js"></script>
</body>
</html>
