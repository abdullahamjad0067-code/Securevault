<?php

function setSecurityHeaders() {
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: DENY');
    header('X-XSS-Protection: 1; mode=block');
    header('Referrer-Policy: strict-origin-when-cross-origin');
    header("Permissions-Policy: geolocation=(), microphone=(), camera=()");
    header("Cache-Control: no-store, no-cache, must-revalidate");
}

function validateFileUpload($file) {
    $errors = [];

    if ($file['error'] !== UPLOAD_ERR_OK) {
        $errors[] = 'Upload failed with error code: ' . $file['error'];
        return $errors;
    }

    if ($file['size'] > UPLOAD_MAX_SIZE) {
        $errors[] = 'File exceeds maximum size of ' . formatFileSize(UPLOAD_MAX_SIZE);
    }

    if ($file['size'] === 0) {
        $errors[] = 'File is empty';
    }

    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));

    if (in_array($ext, BLOCKED_EXTENSIONS)) {
        $errors[] = 'File type .' . $ext . ' is not allowed for security reasons';
    }

    if (!in_array($ext, ALLOWED_EXTENSIONS)) {
        $errors[] = 'File type .' . $ext . ' is not supported. Supported: ' . implode(', ', ALLOWED_EXTENSIONS);
    }

    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $mimeType = finfo_file($finfo, $file['tmp_name']);
    finfo_close($finfo);

    $allowedMimes = [
        'application/pdf',
        'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
        'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        'text/plain',
        'image/jpeg',
        'image/png',
        'image/gif',
        'application/zip',
        'video/mp4',
    ];

    if (!in_array($mimeType, $allowedMimes)) {
        $errors[] = 'Invalid file content. Actual MIME type: ' . $mimeType;
    }

    return $errors;
}

function validatePassword($password) {
    $errors = [];
    if (strlen($password) < 8) $errors[] = 'Minimum 8 characters required';
    if (!preg_match('/[A-Z]/', $password)) $errors[] = 'Must contain an uppercase letter';
    if (!preg_match('/[a-z]/', $password)) $errors[] = 'Must contain a lowercase letter';
    if (!preg_match('/[0-9]/', $password)) $errors[] = 'Must contain a number';
    if (!preg_match('/[^a-zA-Z0-9]/', $password)) $errors[] = 'Must contain a special character';
    return $errors;
}

function checkRateLimit($key, $maxRequests = 10, $window = 60) {
    $windowKey = 'rate_' . $key;
    $now = time();

    if (!isset($_SESSION[$windowKey])) {
        $_SESSION[$windowKey] = ['count' => 1, 'start' => $now];
        return true;
    }

    if ($now - $_SESSION[$windowKey]['start'] > $window) {
        $_SESSION[$windowKey] = ['count' => 1, 'start' => $now];
        return true;
    }

    $_SESSION[$windowKey]['count']++;

    if ($_SESSION[$windowKey]['count'] > $maxRequests) {
        return false;
    }

    return true;
}
