<?php

echo "SecureVault Setup\n";
echo "=================\n\n";

$schema = file_get_contents(__DIR__ . '/database.sql');
if ($schema === false) {
    die("Error: Could not read database.sql\n");
}

try {
    $pdo = new PDO("mysql:host=localhost", 'root', '');
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    $pdo->exec("CREATE DATABASE IF NOT EXISTS securevault CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
    $pdo->exec("USE securevault");

    $tablesExist = $pdo->query("SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = 'securevault' AND table_name IN ('users','files','share_links','audit_logs')")->fetchColumn();
    if ($tablesExist >= 4) {
        echo "SecureVault is already installed.\n";
        echo "Run setup again to reinstall (drop the database first if needed).\n\n";
        exit(0);
    }

    $pdo->exec("DROP TABLE IF EXISTS business_queries");
    $pdo->exec("DROP TABLE IF EXISTS download_logs");
    $pdo->exec("DROP TABLE IF EXISTS audit_logs");
    $pdo->exec("DROP TABLE IF EXISTS share_links");
    $pdo->exec("DROP TABLE IF EXISTS files");
    $pdo->exec("DROP TABLE IF EXISTS users");

    $pdo->exec("CREATE TABLE users (
        id INT AUTO_INCREMENT PRIMARY KEY,
        full_name VARCHAR(100) NOT NULL,
        email VARCHAR(255) NOT NULL UNIQUE,
        password VARCHAR(255) NOT NULL,
        role ENUM('system', 'admin') DEFAULT 'system',
        is_active TINYINT(1) DEFAULT 1,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    ) ENGINE=InnoDB");

    $pdo->exec("INSERT INTO users (full_name, email, password, role) VALUES ('System', 'system@securevault.local', '', 'system')");

    $pdo->exec("CREATE TABLE files (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT NOT NULL,
        original_name VARCHAR(255) NOT NULL,
        encrypted_name VARCHAR(255) NOT NULL,
        encrypted_key TEXT NOT NULL,
        file_size BIGINT NOT NULL,
        mime_type VARCHAR(100) NOT NULL,
        sha256_hash VARCHAR(64) NOT NULL,
        storage_path VARCHAR(500) NOT NULL,
        is_deleted TINYINT(1) DEFAULT 0,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (user_id) REFERENCES users(id)
    ) ENGINE=InnoDB");

    $pdo->exec("CREATE TABLE share_links (
        id INT AUTO_INCREMENT PRIMARY KEY,
        file_id INT NOT NULL,
        user_id INT NOT NULL,
        token VARCHAR(64) NOT NULL UNIQUE,
        password VARCHAR(255) NULL,
        expiry_at DATETIME NOT NULL,
        max_downloads INT NULL,
        download_count INT DEFAULT 0,
        is_active TINYINT(1) DEFAULT 1,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (file_id) REFERENCES files(id) ON DELETE CASCADE,
        FOREIGN KEY (user_id) REFERENCES users(id)
    ) ENGINE=InnoDB");

    $pdo->exec("CREATE TABLE download_logs (
        id INT AUTO_INCREMENT PRIMARY KEY,
        share_link_id INT NOT NULL,
        ip_address VARCHAR(45) NOT NULL,
        user_agent TEXT NULL,
        downloaded_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (share_link_id) REFERENCES share_links(id) ON DELETE CASCADE
    ) ENGINE=InnoDB");

    $pdo->exec("CREATE TABLE audit_logs (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT NULL,
        action VARCHAR(50) NOT NULL,
        details TEXT NULL,
        ip_address VARCHAR(45) NOT NULL,
        status VARCHAR(20) DEFAULT 'success',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
    ) ENGINE=InnoDB");

    $pdo->exec("CREATE TABLE business_queries (
        id INT AUTO_INCREMENT PRIMARY KEY,
        name VARCHAR(100) NOT NULL,
        email VARCHAR(255) NOT NULL,
        company VARCHAR(255) NULL,
        message TEXT NOT NULL,
        ip_address VARCHAR(45) NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB");

    echo "✓ Database tables created successfully\n";
    echo "✓ System user created (ID: 1)\n\n";

    $dirs = [
        __DIR__ . '/storage/encrypted/',
        __DIR__ . '/storage/temp/',
    ];
    foreach ($dirs as $dir) {
        if (!is_dir($dir)) {
            mkdir($dir, 0755, true);
            echo "✓ Created directory: $dir\n";
        }
    }

    echo "\n✓ Setup complete!\n";
    echo "  Upload files at: http://localhost/informationsecurity/pages/upload.php\n";

} catch (PDOException $e) {
    die("Database error: " . $e->getMessage() . "\n");
}
