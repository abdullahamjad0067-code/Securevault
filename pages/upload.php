<?php
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/encryption.php';
require_once __DIR__ . '/../includes/security.php';
require_once __DIR__ . '/../config/database.php';

$error = null;
$result = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!isset($_FILES['file']) || $_FILES['file']['error'] === UPLOAD_ERR_INI_SIZE) {
        $error = 'File exceeds server upload limit (' . ini_get('upload_max_filesize') . '). Check php.ini settings.';
    } elseif (empty($_POST)) {
        $error = 'Request too large. Check post_max_size in php.ini.';
    } elseif (isset($_FILES['file'])) {
        if (!verifyCSRFToken($_POST['csrf_token'] ?? '')) {
            $error = 'Invalid security token.';
        } else {
            $file = $_FILES['file'];
            $validationErrors = validateFileUpload($file);

            if (!empty($validationErrors)) {
                $error = implode('<br>', $validationErrors);
            } else {
                try {
                    $originalName = sanitizeFilename($file['name']);
                    $tempPath = $file['tmp_name'];
                    $fileSize = $file['size'];
                    $mimeType = mime_content_type($tempPath);

                    $sha256Hash = computeSHA256($tempPath);

                    $encryptionKey = generateEncryptionKey();
                    $encryptedName = generateEncryptedFilename();
                    $encryptedPath = STORAGE_ENCRYPTED . $encryptedName;

                    encryptFile($tempPath, $encryptedPath, $encryptionKey);

                    $keyBase64 = base64_encode($encryptionKey);

                    $stmt = $pdo->prepare("INSERT INTO files (user_id, original_name, encrypted_name, encrypted_key, file_size, mime_type, sha256_hash, storage_path) VALUES (1, ?, ?, ?, ?, ?, ?, ?)");
                    $stmt->execute([$originalName, $encryptedName, $keyBase64, $fileSize, $mimeType, $sha256Hash, $encryptedPath]);
                    $fileId = $pdo->lastInsertId();

                    logAudit(1, 'FILE_UPLOAD', "Uploaded file: $originalName ($fileSize bytes)", $_SERVER['REMOTE_ADDR'], 'success');

                    $expiryOption = $_POST['expiry'] ?? '24hours';
                    $password = $_POST['link_password'] ?? '';
                    $maxDownloads = $_POST['max_downloads'] ?? null;

                    switch ($expiryOption) {
                        case '1hour': $expiry = date('Y-m-d H:i:s', time() + 3600); break;
                        case '6hours': $expiry = date('Y-m-d H:i:s', time() + 21600); break;
                        case '24hours': $expiry = date('Y-m-d H:i:s', time() + 86400); break;
                        case '7days': $expiry = date('Y-m-d H:i:s', time() + 604800); break;
                        case 'custom': $expiry = date('Y-m-d H:i:s', time() + (intval($_POST['custom_hours'] ?? 1) * 3600)); break;
                        default: $expiry = date('Y-m-d H:i:s', time() + 86400);
                    }

                    $token = generateSecureToken();
                    $passwordHash = !empty($password) ? password_hash($password, PASSWORD_BCRYPT, ['cost' => BCRYPT_COST]) : null;
                    $maxD = !empty($maxDownloads) ? intval($maxDownloads) : null;

                    $stmt = $pdo->prepare("INSERT INTO share_links (file_id, user_id, token, password, expiry_at, max_downloads) VALUES (?, 1, ?, ?, ?, ?)");
                    $stmt->execute([$fileId, $token, $passwordHash, $expiry, $maxD]);

                    logAudit(1, 'LINK_CREATE', "Created share link for file: $originalName", $_SERVER['REMOTE_ADDR'], 'success');

                    $result = [
                        'token' => $token,
                        'expiry' => $expiry,
                        'has_password' => !empty($password),
                        'max_downloads' => $maxD,
                        'file_name' => $originalName,
                        'file_size' => $fileSize,
                        'hash' => $sha256Hash,
                    ];
                } catch (Exception $e) {
                    $error = 'An error occurred: ' . $e->getMessage();
                    logAudit(1, 'FILE_UPLOAD_FAIL', 'Upload failed: ' . $e->getMessage(), $_SERVER['REMOTE_ADDR'], 'failure');
                }
            }
        }
    }
}

setSecurityHeaders();
$pageTitle = 'Upload & Share';
?><!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Upload & Share — SecureVault</title>
    <link rel="stylesheet" href="<?= APP_URL ?>/assets/css/style.css">
    <link rel="icon" type="image/svg+xml" href="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24' fill='%236366F1'%3E%3Cpath d='M12 1L3 5v6c0 5.55 3.84 10.74 9 12 5.16-1.26 9-6.45 9-12V5l-9-4z'/%3E%3C/svg%3E">
</head>
<body>
<nav class="navbar">
    <a href="<?= APP_URL ?>" class="logo">
        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75m-3-7.036A11.959 11.959 0 013.598 6 11.99 11.99 0 003 9.749c0 5.592 3.824 10.29 9 11.623 5.176-1.332 9-6.03 9-11.622 0-1.31-.21-2.571-.598-3.751h-.152c-3.196 0-6.1-1.248-8.25-3.285z"/></svg>
        SecureVault
    </a>
    <div class="nav-links">
        <a href="<?= APP_URL ?>/index.php">Home</a>
        <a href="<?= APP_URL ?>/index.php#features">Features</a>
        <a href="<?= APP_URL ?>/index.php#how-it-works">How It Works</a>
    </div>
    <button class="hamburger" id="hamburger" aria-label="Toggle menu">
        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6.75h16.5M3.75 12h16.5m-16.5 5.25h16.5"/></svg>
    </button>
    <div class="nav-right"></div>
</nav>

<main class="upload-page">
    <div class="upload-header">
        <h1>Upload &amp; Share</h1>
        <p class="text-muted">Encrypt a file and generate a secure share link in one step.</p>
    </div>

<?php if ($error): ?>
<div class="alert-card alert-error mb-6 fade-in">
    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m9-.75a9 9 0 11-18 0 9 9 0 0118 0zm-9 3.75h.008v.008H12v-.008z"/></svg>
    <span><?= $error ?></span>
</div>
<?php endif; ?>

<?php if ($result): ?>

<div class="result-section fade-in" id="uploadSuccess">
    <div class="result-head">
        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" width="48" height="48" style="color:var(--emerald);flex-shrink:0;"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
        <div>
            <h3>Your file has been encrypted and secured</h3>
            <p class="text-muted"><?= sanitizeOutput($result['file_name']) ?> &middot; <?= formatFileSize($result['file_size']) ?></p>
        </div>
        <div class="badge badge-encrypted" style="margin-left:auto;">
            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" width="14" height="14"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75m-3-7.036A11.959 11.959 0 013.598 6 11.99 11.99 0 003 9.749c0 5.592 3.824 10.29 9 11.623 5.176-1.332 9-6.03 9-11.622 0-1.31-.21-2.571-.598-3.751h-.152c-3.196 0-6.1-1.248-8.25-3.285z"/></svg>
            AES-256-CBC
        </div>
    </div>

    <div class="result-link-box">
        <div class="text-xs text-muted mb-2">Share this link with anyone:</div>
        <div class="link-row">
            <code><?= APP_URL ?>/download.php?token=<?= $result['token'] ?></code>
            <button class="btn btn-primary btn-sm copy-btn" data-text="<?= APP_URL ?>/download.php?token=<?= $result['token'] ?>">
                Copy Link
                <span class="copy-tooltip">Copied!</span>
            </button>
        </div>
    </div>

    <div class="result-meta">
        <div>
            <div class="text-xs text-muted">Expiry</div>
            <div class="expiry-timer" data-expires="<?= date('c', strtotime($result['expiry'])) ?>">
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" width="16" height="16"><path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6h4.5m4.5 0a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                Calculating...
            </div>
        </div>
        <div>
            <div class="text-xs text-muted">Password</div>
            <div><?= $result['has_password'] ? 'Protected' : 'None' ?></div>
        </div>
        <?php if ($result['max_downloads']): ?>
        <div>
            <div class="text-xs text-muted">Download Limit</div>
            <div>0 / <?= $result['max_downloads'] ?></div>
        </div>
        <?php endif; ?>
        <div>
            <div class="text-xs text-muted">Encryption</div>
            <div>AES-256-CBC</div>
        </div>
    </div>

    <div class="result-hash">
        <div class="text-xs text-muted mb-2">SHA-256 Integrity Hash</div>
        <div class="hash-display">
            <span class="hash-value"><?= $result['hash'] ?></span>
            <button class="copy-btn" data-text="<?= $result['hash'] ?>">
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" width="16" height="16"><path stroke-linecap="round" stroke-linejoin="round" d="M15.666 3.888A2.25 2.25 0 0013.5 2.25h-3c-1.03 0-1.9.693-2.166 1.638m7.332 0c.055.194.084.4.084.612v0a.75.75 0 01-.75.75H9a.75.75 0 01-.75-.75v0c0-.212.03-.418.084-.612m7.332 0c.646.049 1.288.11 1.927.184 1.1.128 1.907 1.077 1.907 2.185V19.5a2.25 2.25 0 01-2.25 2.25H6.75A2.25 2.25 0 014.5 19.5V6.257c0-1.108.806-2.057 1.907-2.185a48.208 48.208 0 011.927-.184"/></svg>
                <span class="copy-tooltip">Copied!</span>
            </button>
        </div>
        <p class="text-xs text-muted mt-2">Verify file integrity after download using this hash.</p>
    </div>

    <div class="result-actions">
        <button class="btn btn-primary btn-full copy-btn" data-text="<?= APP_URL ?>/download.php?token=<?= $result['token'] ?>">
            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" width="18" height="18"><path stroke-linecap="round" stroke-linejoin="round" d="M15.666 3.888A2.25 2.25 0 0013.5 2.25h-3c-1.03 0-1.9.693-2.166 1.638m7.332 0c.055.194.084.4.084.612v0a.75.75 0 01-.75.75H9a.75.75 0 01-.75-.75v0c0-.212.03-.418.084-.612m7.332 0c.646.049 1.288.11 1.927.184 1.1.128 1.907 1.077 1.907 2.185V19.5a2.25 2.25 0 01-2.25 2.25H6.75A2.25 2.25 0 014.5 19.5V6.257c0-1.108.806-2.057 1.907-2.185a48.208 48.208 0 011.927-.184"/></svg>
            Copy Link
            <span class="copy-tooltip">Copied!</span>
        </button>
        <a href="<?= APP_URL ?>/pages/upload.php" class="btn btn-secondary btn-full">Upload Another File</a>
    </div>
</div>

<?php else: ?>

<form method="POST" enctype="multipart/form-data" id="uploadForm" class="upload-form">
    <input type="hidden" name="csrf_token" value="<?= generateCSRFToken() ?>">

    <div class="form-group">
        <label>Select File</label>
        <div class="file-drop-zone" id="dropZone">
            <svg class="upload-icon" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M12 16.5V9.75m0 0l3 3m-3-3l-3 3M6.75 19.5a4.5 4.5 0 01-1.41-8.775 5.25 5.25 0 0110.233-2.33 3 3 0 013.758 3.848A3.752 3.752 0 0118 19.5H6.75z"/></svg>
            <h3>Drag &amp; drop your file here</h3>
            <p>or click to browse</p>
            <p class="upload-formats">Max size: 2GB &bull; PDF, DOCX, XLSX, TXT, JPG, PNG, ZIP, MP4</p>
            <input type="file" id="fileInput" name="file" style="display:none" required>
        </div>
        <div class="upload-preview" style="display:none;">
            <svg class="file-icon" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M19.5 14.25v-2.625a3.375 3.375 0 00-3.375-3.375h-1.5A1.125 1.125 0 0113.5 7.125v-1.5a3.375 3.375 0 00-3.375-3.375H8.25m2.25 0H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 00-9-9z"/></svg>
            <div class="file-info">
                <div class="file-name"></div>
                <div class="file-size"></div>
            </div>
            <button type="button" class="file-remove">
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
            </button>
        </div>
    </div>

    <div class="settings-panel">
        <div class="setting-item">
            <div class="setting-header">
                <div class="setting-label">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6h4.5m4.5 0a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    Link Expiry
                </div>
            </div>
            <div class="setting-body">
                <div class="radio-group">
                    <input type="radio" name="expiry" value="1hour" id="exp1hour"><label for="exp1hour">1 Hour</label>
                    <input type="radio" name="expiry" value="6hours" id="exp6hours"><label for="exp6hours">6 Hours</label>
                    <input type="radio" name="expiry" value="24hours" id="exp24hours" checked><label for="exp24hours">24 Hours</label>
                    <input type="radio" name="expiry" value="7days" id="exp7days"><label for="exp7days">7 Days</label>
                    <input type="radio" name="expiry" value="custom" id="expCustom"><label for="expCustom">Custom</label>
                </div>
                <div id="customHours" style="display:none;margin-top:10px;">
                    <input type="number" name="custom_hours" class="form-input" placeholder="Enter hours" min="1" max="720" style="width:140px;">
                </div>
            </div>
        </div>

        <div class="setting-item">
            <div class="setting-header">
                <div class="setting-label">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M15.75 5.25a3 3 0 013 3m3 0a6 6 0 01-7.029 5.912c-.563-.097-1.159.026-1.563.43L10.5 17.25H8.25v2.25H6v2.25H2.25v-2.818c0-.597.237-1.17.659-1.591l6.499-6.499c.404-.404.527-1 .43-1.563A6 6 0 1121.75 8.25z"/></svg>
                    Password Protection
                </div>
                <label class="toggle">
                    <input type="checkbox" id="togglePassword">
                    <span class="slider"></span>
                </label>
            </div>
            <div class="setting-body" id="passwordField" style="display:none;">
                <input type="password" name="link_password" class="form-input" placeholder="Set a password for this link" id="linkPassword">
                <div class="password-strength" id="passwordStrength">
                    <div class="strength-bar"></div>
                    <div class="strength-bar"></div>
                    <div class="strength-bar"></div>
                    <div class="strength-bar"></div>
                </div>
            </div>
        </div>

        <div class="setting-item">
            <div class="setting-header">
                <div class="setting-label">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75V16.5M16.5 12L12 16.5m0 0L7.5 12m4.5 4.5V3"/></svg>
                    Max Downloads
                </div>
                <label class="toggle">
                    <input type="checkbox" id="toggleDownloads">
                    <span class="slider"></span>
                </label>
            </div>
            <div class="setting-body" id="downloadsField" style="display:none;">
                <input type="number" name="max_downloads" class="form-input" placeholder="e.g. 5" min="1" max="1000" style="width:140px;">
            </div>
        </div>
    </div>

    <button type="submit" id="encryptBtn" class="btn btn-primary btn-full btn-encrypt-upload" disabled>
        <span class="btn-icon-default"><svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" width="20" height="20"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75m-3-7.036A11.959 11.959 0 013.598 6 11.99 11.99 0 003 9.749c0 5.592 3.824 10.29 9 11.623 5.176-1.332 9-6.03 9-11.622 0-1.31-.21-2.571-.598-3.751h-.152c-3.196 0-6.1-1.248-8.25-3.285z"/></svg></span>
        <span class="btn-icon-loading" style="display:none"><span class="spinner"></span></span>
        <span class="btn-text">Encrypt &amp; Generate Link</span>
        <span class="btn-text-loading" style="display:none">Encrypting File...</span>
    </button>
</form>

<?php endif; ?>
</main>

<button class="back-to-top" id="backToTop" aria-label="Back to top">
    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M4.5 15.75l7.5-7.5 7.5 7.5"/></svg>
</button>
<div class="toast-container"></div>
<script src="https://cdn.jsdelivr.net/npm/canvas-confetti@1"></script>
<script src="<?= APP_URL ?>/assets/js/app.js"></script>
</body>
</html>
