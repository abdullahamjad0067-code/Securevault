<?php
require_once __DIR__ . '/includes/helpers.php';
require_once __DIR__ . '/includes/encryption.php';
require_once __DIR__ . '/includes/security.php';
require_once __DIR__ . '/config/database.php';

$error = null;
$linkInfo = null;
$passwordRequired = false;
$downloading = false;

$token = $_GET['token'] ?? '';

if (empty($token)) {
    $error = 'No download token provided.';
} else {
    $stmt = $pdo->prepare("SELECT sl.*, f.original_name, f.file_size, f.storage_path, f.sha256_hash, f.encrypted_key, f.mime_type FROM share_links sl JOIN files f ON sl.file_id = f.id WHERE sl.token = ?");
    $stmt->execute([$token]);
    $linkInfo = $stmt->fetch();

    if (!$linkInfo) {
        $error = 'Invalid link. This link does not exist.';
    } elseif (!$linkInfo['is_active']) {
        $error = 'This link has been revoked by the owner.';
        logAudit(null, 'LINK_REVOKED_ACCESS', "Attempted access to revoked link: $token", $_SERVER['REMOTE_ADDR'], 'warning');
    } elseif (strtotime($linkInfo['expiry_at']) < time()) {
        $error = 'This link has expired.';
        logAudit(null, 'LINK_EXPIRED', "Attempted access to expired link: $token", $_SERVER['REMOTE_ADDR'], 'info');
    } elseif ($linkInfo['max_downloads'] && $linkInfo['download_count'] >= $linkInfo['max_downloads']) {
        $error = 'Download limit reached for this link.';
    } else {
        $passwordRequired = !empty($linkInfo['password']);
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['download'])) {
    if (!verifyCSRFToken($_POST['csrf_token'] ?? '')) {
        $error = 'Invalid security token.';
    } else {
        if ($passwordRequired) {
            $submittedPassword = $_POST['password'] ?? '';
            if (!password_verify($submittedPassword, $linkInfo['password'])) {
                $error = 'Incorrect password. Please try again.';
                logAudit(null, 'LINK_WRONG_PASS', "Wrong password for link: $token from IP: {$_SERVER['REMOTE_ADDR']}", $_SERVER['REMOTE_ADDR'], 'warning');
            }
        }

        if (!$error) {
            try {
                $encryptedPath = $linkInfo['storage_path'];
                $key = base64_decode($linkInfo['encrypted_key']);

                $pdo->prepare("UPDATE share_links SET download_count = download_count + 1 WHERE id = ?")->execute([$linkInfo['id']]);

                $stmt = $pdo->prepare("INSERT INTO download_logs (share_link_id, ip_address, user_agent) VALUES (?, ?, ?)");
                $stmt->execute([$linkInfo['id'], $_SERVER['REMOTE_ADDR'], $_SERVER['HTTP_USER_AGENT'] ?? '']);

                logAudit(null, 'FILE_DOWNLOAD', "Downloaded: {$linkInfo['original_name']} via link: $token", $_SERVER['REMOTE_ADDR'], 'success');

                header('Content-Description: File Transfer');
                header('Content-Type: application/octet-stream');
                header('Content-Disposition: attachment; filename="' . $linkInfo['original_name'] . '"');
                header('Content-Length: ' . $linkInfo['file_size']);
                header('Cache-Control: no-cache, must-revalidate');
                header('Pragma: no-cache');

                decryptFileStream($encryptedPath, $key, function($chunk) {
                    echo $chunk;
                });
                exit;
            } catch (Exception $e) {
                $error = 'An error occurred while processing the download. Please try again.';
                logAudit(null, 'FILE_DOWNLOAD_FAIL', "Download failed: " . $e->getMessage(), $_SERVER['REMOTE_ADDR'], 'failure');
            }
        }
    }
}

setSecurityHeaders();
$pageTitle = 'Download';
?><!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Secure Download â€” SecureVault</title>
    <link rel="stylesheet" href="<?= APP_URL ?>/assets/css/style.css">
    <link rel="icon" type="image/svg+xml" href="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24' fill='%236366F1'%3E%3Cpath d='M12 1L3 5v6c0 5.55 3.84 10.74 9 12 5.16-1.26 9-6.45 9-12V5l-9-4z'/%3E%3C/svg%3E">
</head>
<body>
<div style="min-height:100vh;display:flex;align-items:center;justify-content:center;padding:24px;background:radial-gradient(ellipse at center,rgba(99,102,241,0.05) 0%,transparent 60%);">
    <div class="card" style="max-width:500px;width:100%;">
        <?php if ($error && !$linkInfo): ?>
            <div style="text-align:center;">
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" width="64" height="64" style="color:var(--red);margin-bottom:16px;"><path stroke-linecap="round" stroke-linejoin="round" d="M18.364 18.364A9 9 0 005.636 5.636m12.728 12.728A9 9 0 015.636 5.636m12.728 12.728L5.636 5.636"/></svg>
                <h2 style="font-size:20px;margin-bottom:8px;">Link Not Found</h2>
                <p class="text-muted text-sm"><?= sanitizeOutput($error) ?></p>
                <a href="<?= APP_URL ?>" class="btn btn-primary mt-6">Go to SecureVault</a>
            </div>
        <?php elseif ($error): ?>
            <div style="text-align:center;">
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" width="64" height="64" style="color:var(--red);margin-bottom:16px;"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m9-.75a9 9 0 11-18 0 9 9 0 0118 0zm-9 3.75h.008v.008H12v-.008z"/></svg>
                <h2 style="font-size:20px;margin-bottom:8px;">Access Denied</h2>
                <p class="text-muted text-sm"><?= sanitizeOutput($error) ?></p>
                <?php if (strpos($error, 'expired') !== false): ?>
                <p class="text-xs text-muted mt-4">Please request a new link from the file owner.</p>
                <?php endif; ?>
                <a href="<?= APP_URL ?>" class="btn btn-primary mt-6">Go to SecureVault</a>
            </div>
        <?php else: ?>
            <div style="text-align:center;margin-bottom:24px;">
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" width="56" height="56" style="color:var(--indigo);margin-bottom:12px;"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75m-3-7.036A11.959 11.959 0 013.598 6 11.99 11.99 0 003 9.749c0 5.592 3.824 10.29 9 11.623 5.176-1.332 9-6.03 9-11.622 0-1.31-.21-2.571-.598-3.751h-.152c-3.196 0-6.1-1.248-8.25-3.285z"/></svg>
                <h2 style="font-size:20px;font-weight:700;margin-bottom:4px;">Secure Download</h2>
                <p class="text-muted text-sm">Shared securely via SecureVault</p>
            </div>

            <div style="display:flex;align-items:center;gap:12px;padding:12px 16px;background:var(--bg);border-radius:var(--radius-md);margin-bottom:20px;">
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" width="24" height="24" style="color:var(--indigo);"><path stroke-linecap="round" stroke-linejoin="round" d="M19.5 14.25v-2.625a3.375 3.375 0 00-3.375-3.375h-1.5A1.125 1.125 0 0113.5 7.125v-1.5a3.375 3.375 0 00-3.375-3.375H8.25m2.25 0H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 00-9-9z"/></svg>
                <div>
                    <div style="font-weight:500;font-size:14px;"><?= sanitizeOutput($linkInfo['original_name']) ?></div>
                    <div class="text-xs text-muted"><?= formatFileSize($linkInfo['file_size']) ?></div>
                </div>
            </div>

            <div class="badge badge-encrypted mb-6" style="width:fit-content;">
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" width="14" height="14"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75m-3-7.036A11.959 11.959 0 013.598 6 11.99 11.99 0 003 9.749c0 5.592 3.824 10.29 9 11.623 5.176-1.332 9-6.03 9-11.622 0-1.31-.21-2.571-.598-3.751h-.152c-3.196 0-6.1-1.248-8.25-3.285z"/></svg>
                Encrypted with AES-256
            </div>

            <?php if ($passwordRequired): ?>
            <div style="border-top:1px solid var(--border);padding-top:20px;">
                <div class="text-sm text-muted mb-4">This link is password protected.</div>
                <?php if ($error): ?>
                <div class="alert-card alert-error mb-4 fade-in">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m9-.75a9 9 0 11-18 0 9 9 0 0118 0zm-9 3.75h.008v.008H12v-.008z"/></svg>
                    <span><?= $error ?></span>
                </div>
                <?php endif; ?>
                <form method="POST">
                    <input type="hidden" name="csrf_token" value="<?= generateCSRFToken() ?>">
                    <div class="form-group">
                        <div class="form-input-icon">
                            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M16.5 10.5V6.75a4.5 4.5 0 10-9 0v3.75m-.75 11.25h10.5a2.25 2.25 0 002.25-2.25v-6.75a2.25 2.25 0 00-2.25-2.25H6.75a2.25 2.25 0 00-2.25 2.25v6.75a2.25 2.25 0 002.25 2.25z"/></svg>
                            <input type="password" name="password" class="form-input" placeholder="Enter link password" required>
                        </div>
                    </div>
                    <button type="submit" name="download" class="btn btn-primary btn-full">
                        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" width="20" height="20"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                        Unlock & Download
                    </button>
                </form>
            </div>
            <?php else: ?>
            <form method="POST">
                <input type="hidden" name="csrf_token" value="<?= generateCSRFToken() ?>">
                <div style="margin-bottom:16px;">
                    <div class="text-xs text-muted mb-2">SHA-256 Integrity Hash (verify after download):</div>
                    <div class="hash-display">
                        <span class="hash-value"><?= $linkInfo['sha256_hash'] ?></span>
                        <button type="button" class="copy-btn" data-text="<?= $linkInfo['sha256_hash'] ?>">
                            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M15.666 3.888A2.25 2.25 0 0013.5 2.25h-3c-1.03 0-1.9.693-2.166 1.638m7.332 0c.055.194.084.4.084.612v0a.75.75 0 01-.75.75H9a.75.75 0 01-.75-.75v0c0-.212.03-.418.084-.612m7.332 0c.646.049 1.288.11 1.927.184 1.1.128 1.907 1.077 1.907 2.185V19.5a2.25 2.25 0 01-2.25 2.25H6.75A2.25 2.25 0 014.5 19.5V6.257c0-1.108.806-2.057 1.907-2.185a48.208 48.208 0 011.927-.184"/></svg>
                        </button>
                    </div>
                </div>
                <button type="submit" name="download" class="btn btn-primary btn-full">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" width="20" height="20"><path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75V16.5M16.5 12L12 16.5m0 0L7.5 12m4.5 4.5V3"/></svg>
                    Download File
                </button>
            </form>
            <?php endif; ?>

            <div style="margin-top:16px;display:flex;align-items:center;gap:8px;justify-content:center;">
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" width="16" height="16" style="color:var(--text-muted);"><path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6h4.5m4.5 0a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                <span class="expiry-timer text-xs text-muted" data-expires="<?= date('c', strtotime($linkInfo['expiry_at'])) ?>">Loading...</span>
            </div>
        <?php endif; ?>
    </div>
</div>
<script src="<?= APP_URL ?>/assets/js/app.js"></script>
</body>
</html>
