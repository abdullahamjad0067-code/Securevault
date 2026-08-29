<?php

function generateEncryptionKey() {
    return openssl_random_pseudo_bytes(32);
}

function generateIV() {
    return openssl_random_pseudo_bytes(16);
}

function encryptFile($sourcePath, $destinationPath, $key) {
    $iv = generateIV();
    $out = fopen($destinationPath, 'wb');
    if (!$out) throw new Exception('Failed to open destination file');
    fwrite($out, $iv);

    $in = fopen($sourcePath, 'rb');
    if (!$in) { fclose($out); throw new Exception('Failed to open source file'); }

    $chunkSize = 1024 * 1024;
    $prevCipher = $iv;

    while (!feof($in)) {
        $chunk = '';
        $remaining = $chunkSize;
        while ($remaining > 0 && !feof($in)) {
            $buf = fread($in, $remaining);
            if ($buf === false) { fclose($in); fclose($out); throw new Exception('Failed to read source file'); }
            if (strlen($buf) === 0) break;
            $chunk .= $buf;
            $remaining -= strlen($buf);
        }
        if (strlen($chunk) === 0) break;

        $isLast = feof($in);
        $flags = $isLast ? OPENSSL_RAW_DATA : (OPENSSL_RAW_DATA | OPENSSL_ZERO_PADDING);
        $ciphertext = openssl_encrypt($chunk, AES_METHOD, $key, $flags, $prevCipher);
        if ($ciphertext === false) { fclose($in); fclose($out); throw new Exception('Encryption failed'); }

        fwrite($out, $ciphertext);
        $prevCipher = substr($ciphertext, -16);
    }
    fclose($in);
    fclose($out);
    return true;
}

function decryptFile($sourcePath, $key) {
    $result = '';
    decryptFileStream($sourcePath, $key, function($chunk) use (&$result) {
        $result .= $chunk;
    });
    return $result;
}

function decryptFileStream($sourcePath, $key, $callback) {
    $in = fopen($sourcePath, 'rb');
    if (!$in) throw new Exception('Failed to open encrypted file');

    $iv = fread($in, 16);
    if ($iv === false || strlen($iv) !== 16) { fclose($in); throw new Exception('Failed to read IV'); }

    $chunkSize = 1024 * 1024;
    $prevCipher = $iv;

    while (!feof($in)) {
        $chunk = '';
        $remaining = $chunkSize;
        while ($remaining > 0 && !feof($in)) {
            $buf = fread($in, $remaining);
            if ($buf === false) { fclose($in); throw new Exception('Failed to read encrypted file'); }
            if (strlen($buf) === 0) break;
            $chunk .= $buf;
            $remaining -= strlen($buf);
        }
        if (strlen($chunk) === 0) break;

        $isLast = feof($in);
        $flags = $isLast ? OPENSSL_RAW_DATA : OPENSSL_RAW_DATA | OPENSSL_ZERO_PADDING;
        $decrypted = openssl_decrypt($chunk, AES_METHOD, $key, $flags, $prevCipher);
        if ($decrypted === false) { fclose($in); throw new Exception('Decryption failed'); }

        $callback($decrypted);
        $prevCipher = substr($chunk, -16);
    }
    fclose($in);
}

function computeSHA256($filePath) {
    return hash_file('sha256', $filePath);
}

function generateSecureToken() {
    return bin2hex(random_bytes(32));
}

function sanitizeFilename($filename) {
    $info = pathinfo($filename);
    $ext = strtolower($info['extension'] ?? '');
    $name = preg_replace('/[^a-zA-Z0-9_-]/', '_', $info['filename']);
    $name = substr($name, 0, 100);
    return $name . '.' . $ext;
}

function generateEncryptedFilename() {
    return bin2hex(random_bytes(16)) . '.enc';
}
