# SecureVault

Secure file sharing with end-to-end AES-256 encryption, expiring links, and SHA-256 integrity verification.

## Features

- **AES-256-CBC encryption** — Files encrypted with random 32-byte keys before storage
- **SHA-256 hashing** — Every upload gets a unique integrity hash
- **Expiring links** — Auto-destroy access after 1 hour to 7 days
- **Password protection** — Bcrypt-hashed passwords on share links
- **Download limits** — Configurable max download count per link
- **Audit logging** — All actions logged with IP, timestamp, and status
- **Streaming encryption** — Handles large files without memory issues

## Tech Stack

| Layer | Technology |
|-------|-----------|
| Backend | PHP 8.x |
| Database | MySQL / MariaDB |
| Frontend | HTML, CSS, Vanilla JS |
| Encryption | OpenSSL (AES-256-CBC) |
| Server | Apache (XAMPP) |

## Project Structure

```
securevault/
├── index.php              Landing page
├── download.php           Secure download handler
├── setup.php              Database initializer
├── database.sql           Schema dump
├── .htaccess              PHP upload limits
├── assets/
│   ├── css/style.css      All styles
│   └── js/app.js          Frontend logic
├── config/
│   ├── app.php            App constants (sizes, paths)
│   └── database.php       DB credentials (gitignored)
├── includes/
│   ├── helpers.php        Utilities, CSRF, audit
│   ├── encryption.php     AES encrypt/decrypt, hashing
│   └── security.php       Validation, headers, rate limiting
├── pages/
│   └── upload.php         Upload + link creation
└── storage/
    ├── encrypted/         Encrypted .enc files
    └── temp/              Temporary directory
```

## Setup

### 1. Prerequisites

- XAMPP (PHP 8.x + MySQL + Apache)
- Database name: `securevault`

### 2. Database

```bash
# Option A: Run setup script
# Visit http://localhost/securevault/setup.php

# Option B: Import manually
mysql -u root securevault < database.sql
```

### 3. PHP Settings

Edit `C:\xampp\php\php.ini`:

```ini
upload_max_filesize = 2048M
post_max_size = 2048M
max_execution_time = 600
max_input_time = 600
memory_limit = 256M
```

Or use the included `.htaccess` (if `AllowOverride All` is enabled).

### 4. Open

```
http://localhost/securevault/
```

## Usage

### Upload & Share

1. Go to the upload page
2. Drag & drop or click to select a file (max 2GB)
3. Set options: expiry, password, download limit
4. Click **Encrypt & Generate Link**
5. Copy the share link

### Download

1. Visit the share link
2. Enter password if required
3. Click **Download File**
4. Verify SHA-256 hash matches the one shown

## Configuration

Edit `config/app.php`:

| Constant | Default | Description |
|----------|---------|-------------|
| `UPLOAD_MAX_SIZE` | 2GB | Max file size in bytes |
| `ALLOWED_EXTENSIONS` | pdf, docx, xlsx, txt, jpg, png, zip, mp4 | Allowed file types |
| `BCRYPT_COST` | 12 | Password hashing cost |
| `AES_METHOD` | aes-256-cbc | Encryption algorithm |

## Security

- CSRF tokens on all forms
- MIME type validation (not just extension)
- Blocked extensions: php, exe, sh, bat, js, html, etc.
- Rate limiting per session
- Security headers: nosniff, DENY frame, XSS protection
- All actions audit-logged with IP tracking

## License

For educational purposes.
