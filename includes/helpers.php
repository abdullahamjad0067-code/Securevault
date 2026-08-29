<?php

require_once __DIR__ . '/../config/app.php';

session_start();

function logAudit($userId, $action, $details, $ipAddress, $status = 'success') {
    global $pdo;
    try {
        if (!$pdo) return;
        $stmt = $pdo->prepare("INSERT INTO audit_logs (user_id, action, details, ip_address, status) VALUES (?, ?, ?, ?, ?)");
        $stmt->execute([$userId, $action, $details, $ipAddress, $status]);
    } catch (Exception $e) {
    }
}

function sanitizeOutput($data) {
    return htmlspecialchars($data, ENT_QUOTES, 'UTF-8');
}

function generateCSRFToken() {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function verifyCSRFToken($token) {
    if (empty($_SESSION['csrf_token']) || empty($token)) {
        return false;
    }
    return hash_equals($_SESSION['csrf_token'], $token);
}

function redirect($path) {
    header('Location: ' . APP_URL . $path);
    exit;
}

function jsonResponse($data, $statusCode = 200) {
    http_response_code($statusCode);
    header('Content-Type: application/json');
    echo json_encode($data);
    exit;
}

function formatFileSize($bytes) {
    $units = ['B', 'KB', 'MB', 'GB'];
    $i = 0;
    while ($bytes >= 1024 && $i < count($units) - 1) {
        $bytes /= 1024;
        $i++;
    }
    return round($bytes, 1) . ' ' . $units[$i];
}

function formatTimestamp($timestamp) {
    $diff = time() - strtotime($timestamp);
    if ($diff < 60) return 'Just now';
    if ($diff < 3600) return floor($diff / 60) . 'm ago';
    if ($diff < 86400) return floor($diff / 3600) . 'h ago';
    if ($diff < 604800) return floor($diff / 86400) . 'd ago';
    return date('M j, Y', strtotime($timestamp));
}

function getTimeGreeting() {
    $hour = date('H');
    if ($hour < 12) return 'Good morning';
    if ($hour < 17) return 'Good afternoon';
    return 'Good evening';
}

function isSecurePage() {
    return true;
}

function setAlert($type, $message) {
    $_SESSION['alert'] = ['type' => $type, 'message' => $message];
}

function getAlert() {
    if (!empty($_SESSION['alert'])) {
        $alert = $_SESSION['alert'];
        unset($_SESSION['alert']);
        return $alert;
    }
    return null;
}

function getFileIconClass($extension) {
    $icons = [
        'pdf' => 'document-text',
        'docx' => 'document-text',
        'doc' => 'document-text',
        'xlsx' => 'document-text',
        'txt' => 'document-text',
        'jpg' => 'photo',
        'jpeg' => 'photo',
        'png' => 'photo',
        'gif' => 'photo',
        'zip' => 'archive-box',
        'rar' => 'archive-box',
        'mp4' => 'video',
        'mp3' => 'audio',
    ];
    return $icons[strtolower($extension)] ?? 'document';
}

function getFileTypeBadgeClass($extension) {
    $classes = [
        'pdf' => 'badge-pdf',
        'docx' => 'badge-doc',
        'doc' => 'badge-doc',
        'xlsx' => 'badge-doc',
        'jpg' => 'badge-img',
        'jpeg' => 'badge-img',
        'png' => 'badge-img',
        'zip' => 'badge-zip',
        'rar' => 'badge-zip',
    ];
    return $classes[strtolower($extension)] ?? 'badge-default';
}
