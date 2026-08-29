# SecureVault — Information Security Project

## Overview

SecureVault is a secure file-sharing web application built as an information security demonstration project. It allows users to upload files, encrypt them with AES-256, generate expiring share links with optional password protection, and allow recipients to download with SHA-256 integrity verification.

## Architecture

Tech stack: PHP 8.x, MySQL, HTML/CSS/JS (no frameworks)

```
informationsecurity/
├── index.php              Landing page with hero, features, business inquiry form
├── download.php           Secure file download with password prompt & hash display
├── setup.php              Database & schema initializer
├── database.sql           SQL schema dump for manual import
├── projectoverview.md     This file
├── assets/
│   ├── css/style.css      All styles (light mode, responsive)
│   ├── js/app.js          Frontend logic (drag-drop, copy, timers, toasts)
│   └── images/            Hero image assets
├── config/
│   ├── app.php            Constants (URLs, file size limits, encryption settings)
│   └── database.php       PDO connection
├── includes/
│   ├── helpers.php        Utility functions, session start, audit logging
│   ├── encryption.php     AES-256-CBC encrypt/decrypt, SHA-256 hashing
│   └── security.php       Headers, file validation, CSRF tokens, rate limiting
├── pages/
│   └── upload.php         Combined upload + share link creation
└── storage/
    ├── encrypted/         AES-256 encrypted files (.enc)
    └── temp/              Temporary working directory
```

## Security Features

### Encryption
- **AES-256-CBC** — Files encrypted with a random 32-byte key and 16-byte IV before storage. Keys are stored base64-encoded alongside file metadata. Even with full database access, encrypted files cannot be read without the key.
- **SHA-256** — Every file is hashed on upload. The hash is displayed to both uploader and downloader for integrity verification.

### Access Control
- **Expiring links** — Share links automatically expire after a configurable duration (1 hour to 7 days). Expired links show a clear message and block download.
- **Password protection** — Optional bcrypt-hashed passwords on share links. Recipients must enter the password before downloading.
- **Download limits** — Optional max-download counter. Once reached, the link is disabled.

### Anti-Tampering
- **CSRF tokens** — Every form submission requires a session-bound CSRF token.
- **File validation** — Server-side MIME type verification against an allowlist. Blocked extensions (.php, .exe, .sh, etc.) are rejected before processing.
- **Rate limiting** — Per-session rate limiting for form submissions.
- **Security headers** — `X-Content-Type-Options: nosniff`, `X-Frame-Options: DENY`, `X-XSS-Protection`, strict `Referrer-Policy` and `Permissions-Policy`.

### Audit Trail
- All significant actions (upload, download, failed password attempts, expired link access) are logged to the `audit_logs` table with user ID, IP address, timestamp, and status.

## Database Schema

Six tables:

| Table | Purpose |
|---|---|
| `users` | Single system user (ID=1) for all uploads |
| `files` | File metadata, encrypted key, SHA-256 hash |
| `share_links` | Tokens, passwords, expiry, download tracking |
| `download_logs` | Per-download IP and user agent records |
| `audit_logs` | Action audit trail |
| `business_queries` | Contact form submissions |

## Flow

1. **Upload** → User drops/selects a file, sets expiry/password/limits, clicks Encrypt & Generate Link
2. **Encryption** → File is encrypted with AES-256-CBC on the server, stored as `.enc`
3. **Share** → A unique 64-character hex token is generated and linked to the file
4. **Download** → Recipient visits `download.php?token=...`, optionally enters password, downloads the decrypted original
5. **Verify** → SHA-256 hash is shown on both upload confirmation and download page for integrity checking

## Setup

1. Place files in XAMPP `htdocs/informationsecurity`
2. Run `setup.php` from the browser to create the database and tables
3. Open `index.php` to begin uploading files
4. All uploads are associated with the built-in system user (ID: 1)

## No Authentication

This project is deliberately designed without user accounts, login, or admin panels. It is a single-purpose secure file sharing tool — upload, share, download. No registration required.
