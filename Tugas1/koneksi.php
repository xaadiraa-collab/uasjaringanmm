<?php

$getEnv = static function (array $keys, string $default = ''): string {
    foreach ($keys as $key) {
        $val = getenv($key);
        if ($val !== false && $val !== '') {
            return (string) $val;
        }
        if (!empty($_ENV[$key])) {
            return (string) $_ENV[$key];
        }
        if (!empty($_SERVER[$key])) {
            return (string) $_SERVER[$key];
        }
    }
    return $default;
};

$mysqlUrl = $getEnv(['MYSQL_URL', 'DATABASE_URL']);
$isVercel = ($getEnv(['VERCEL', 'VERCEL_ENV']) !== '');
$hasRemoteEnv = ($mysqlUrl !== '' || $getEnv(['MYSQLHOST', 'MYSQL_HOST', 'DB_HOST', 'RAILWAY_ENVIRONMENT']) !== '');
$isCloud = ($hasRemoteEnv || $isVercel);

$pdo = null;
$dbname = 'local_store';

// Hubungkan ke MySQL hanya jika ada env DB cloud, atau jika berjalan di localhost
if ($hasRemoteEnv || !$isVercel) {
    if ($mysqlUrl !== '') {
        $parts = parse_url($mysqlUrl);
        $host = $parts['host'] ?? 'localhost';
        $port = (int) ($parts['port'] ?? 3306);
        $username = isset($parts['user']) ? urldecode($parts['user']) : 'root';
        $password = isset($parts['pass']) ? urldecode($parts['pass']) : '';
        $dbname = isset($parts['path']) ? ltrim($parts['path'], '/') : 'railway';
    } else {
        $host = $getEnv(['MYSQLHOST', 'MYSQL_HOST', 'DB_HOST'], 'localhost');
        $port = (int) $getEnv(['MYSQLPORT', 'MYSQL_PORT', 'DB_PORT'], '3306');
        $username = $getEnv(['MYSQLUSER', 'MYSQL_USER', 'DB_USER'], 'root');
        $password = $getEnv(['MYSQLPASSWORD', 'MYSQL_PASSWORD', 'DB_PASSWORD', 'DB_PASS'], '');
        $dbname = $getEnv(['MYSQLDATABASE', 'MYSQL_DATABASE', 'DB_NAME'], $isCloud ? 'railway' : 'multimedia_2');
    }

    try {
        $options = [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_TIMEOUT => 3,
        ];

        $needsSsl = ($getEnv(['MYSQL_SSL', 'DB_SSL']) !== '' || (strpos($host, '.') !== false && strpos($host, '.internal') === false && $host !== 'localhost' && $host !== '127.0.0.1'));
        if ($needsSsl && defined('PDO::MYSQL_ATTR_SSL_VERIFY_SERVER_CERT')) {
            $options[PDO::MYSQL_ATTR_SSL_VERIFY_SERVER_CERT] = false;
            if (defined('PDO::MYSQL_ATTR_SSL_CA') && is_file('/etc/ssl/certs/ca-certificates.crt')) {
                $options[PDO::MYSQL_ATTR_SSL_CA] = '/etc/ssl/certs/ca-certificates.crt';
            }
        }

        if ($isCloud) {
            $pdo = new PDO("mysql:host=$host;port=$port;dbname=$dbname;charset=utf8mb4", $username, $password, $options);
        } else {
            $pdo = new PDO("mysql:host=$host;port=$port;charset=utf8mb4", $username, $password, $options);
            $pdo->exec("CREATE DATABASE IF NOT EXISTS `$dbname` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
            $pdo->exec("USE `$dbname`");
        }

        $pdo->exec("
            CREATE TABLE IF NOT EXISTS assets (
                id INT AUTO_INCREMENT PRIMARY KEY,
                title VARCHAR(150) NOT NULL,
                file_name VARCHAR(255) NOT NULL,
                file_type VARCHAR(50) NOT NULL,
                file_size INT NOT NULL,
                file_data MEDIUMBLOB NULL,
                upload_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
        ");

        if (!$pdo->query("SHOW COLUMNS FROM assets LIKE 'file_data'")->fetchColumn()) {
            $pdo->exec("ALTER TABLE assets ADD COLUMN file_data MEDIUMBLOB NULL AFTER file_size");
        }

        $pdo->exec("
            CREATE TABLE IF NOT EXISTS app_meta (
                meta_key VARCHAR(64) PRIMARY KEY,
                meta_value VARCHAR(255) NOT NULL
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
        ");

        $seeded = $pdo->query("SELECT meta_value FROM app_meta WHERE meta_key = 'seeded_tugas1'")->fetchColumn();
        if ($seeded === false) {
            if ((int) $pdo->query("SELECT COUNT(*) FROM assets")->fetchColumn() === 0) {
                $uploadDir = __DIR__ . '/uploads/';
                if (is_dir($uploadDir)) {
                    $knownTitles = [
                        'media_6aaa27f660eaa4.27112487.png' => 'tes',
                        'media_6ae55c4c816d57.09672675.png' => 'rosblok',
                    ];
                    $insert = $pdo->prepare('INSERT INTO assets (title, file_name, file_type, file_size) VALUES (?, ?, ?, ?)');
                    foreach (scandir($uploadDir) as $file) {
                        if ($file === '.' || $file === '..' || $file === '.gitkeep' || str_starts_with($file, '.')) {
                            continue;
                        }
                        $fullPath = $uploadDir . $file;
                        if (!is_file($fullPath)) {
                            continue;
                        }
                        $ext = strtolower(pathinfo($file, PATHINFO_EXTENSION));
                        $title = $knownTitles[$file] ?? pathinfo($file, PATHINFO_FILENAME);
                        $insert->execute([$title, $file, $ext ?: 'file', (int) filesize($fullPath)]);
                    }
                }
            }
            $pdo->exec("INSERT IGNORE INTO app_meta (meta_key, meta_value) VALUES ('seeded_tugas1', '1')");
        }
    } catch (PDOException $e) {
        // Jika DB lokal/cloud gagal, otomatis pakai File Store bawaan tanpa error
        $pdo = null;
        $dbname = 'local_store';
    }
}

// ==========================================================
// File/JSON Store (Dipakai otomatis di Vercel tanpa perlu MySQL)
// ==========================================================
function t1_store_paths(): array
{
    $bundledDir = __DIR__ . '/uploads/';
    $baseDir = is_writable(__DIR__)
        ? (__DIR__ . '/uploads/')
        : (rtrim(sys_get_temp_dir(), '/\\') . '/jaringanmm_t1/');
    if (!is_dir($baseDir)) {
        @mkdir($baseDir, 0775, true);
    }
    $uploadsDir = ($baseDir === $bundledDir) ? $bundledDir : ($baseDir . 'uploads/');
    if (!is_dir($uploadsDir)) {
        @mkdir($uploadsDir, 0775, true);
    }
    return [
        'meta'    => $baseDir . '.assets.json',
        'uploads' => $uploadsDir,
        'bundled' => $bundledDir,
    ];
}

function t1_load_json_store(): array
{
    $paths = t1_store_paths();
    if (is_file($paths['meta'])) {
        $data = json_decode((string) file_get_contents($paths['meta']), true);
        if (is_array($data)) {
            return $data;
        }
    }

    $knownTitles = [
        'media_6aaa27f660eaa4.27112487.png' => 'tes',
        'media_6ae55c4c816d57.09672675.png' => 'rosblok',
    ];
    $items = [];
    $nextId = 1;
    if (is_dir($paths['bundled'])) {
        foreach (scandir($paths['bundled']) as $file) {
            if ($file === '.' || $file === '..' || $file === '.gitkeep' || str_starts_with($file, '.')) {
                continue;
            }
            $full = $paths['bundled'] . $file;
            if (!is_file($full)) {
                continue;
            }
            $items[] = [
                'id'          => $nextId++,
                'title'       => $knownTitles[$file] ?? pathinfo($file, PATHINFO_FILENAME),
                'file_name'   => $file,
                'file_type'   => strtolower(pathinfo($file, PATHINFO_EXTENSION)) ?: 'file',
                'file_size'   => (int) filesize($full),
                'upload_date' => date('Y-m-d H:i:s', (int) filemtime($full)),
                'has_blob'    => 0,
            ];
        }
    }
    @file_put_contents($paths['meta'], json_encode($items, JSON_PRETTY_PRINT));
    return $items;
}

function t1_save_json_store(array $items): void
{
    $paths = t1_store_paths();
    @file_put_contents($paths['meta'], json_encode(array_values($items), JSON_PRETTY_PRINT));
}

function t1_get_assets(): array
{
    global $pdo;
    if ($pdo instanceof PDO) {
        return $pdo->query('SELECT id, title, file_name, file_type, file_size, upload_date, (file_data IS NOT NULL) AS has_blob FROM assets ORDER BY upload_date DESC, id DESC')->fetchAll(PDO::FETCH_ASSOC);
    }
    $items = t1_load_json_store();
    usort($items, static fn($a, $b) => ((int) $b['id']) <=> ((int) $a['id']));
    return $items;
}

function t1_find_asset(int $id): ?array
{
    global $pdo;
    if ($pdo instanceof PDO) {
        $stmt = $pdo->prepare('SELECT id, title, file_name, file_type, file_size, file_data, upload_date FROM assets WHERE id = ? LIMIT 1');
        $stmt->execute([$id]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ?: null;
    }
    foreach (t1_load_json_store() as $item) {
        if ((int) $item['id'] === $id) {
            return $item;
        }
    }
    return null;
}

function t1_resolve_file_path(string $fileName): ?string
{
    $paths = t1_store_paths();
    $base = basename($fileName);
    foreach ([$paths['bundled'] . $base, $paths['uploads'] . $base] as $candidate) {
        if (is_file($candidate)) {
            return $candidate;
        }
    }
    return null;
}

function t1_add_asset(string $title, string $newFileName, string $ext, int $size, string $tmpPath): bool
{
    global $pdo;
    $paths = t1_store_paths();

    if ($pdo instanceof PDO) {
        $binaryData = @file_get_contents($tmpPath);
        $savedDisk = false;
        if (is_dir($paths['bundled']) && is_writable($paths['bundled'])) {
            $savedDisk = @move_uploaded_file($tmpPath, $paths['bundled'] . $newFileName);
        }
        if ($savedDisk || $binaryData !== false) {
            $blob = ($binaryData !== false && strlen($binaryData) <= 15 * 1024 * 1024) ? $binaryData : null;
            $stmt = $pdo->prepare('INSERT INTO assets (title, file_name, file_type, file_size, file_data) VALUES (?, ?, ?, ?, ?)');
            $stmt->bindValue(1, $title, PDO::PARAM_STR);
            $stmt->bindValue(2, $newFileName, PDO::PARAM_STR);
            $stmt->bindValue(3, $ext, PDO::PARAM_STR);
            $stmt->bindValue(4, $size, PDO::PARAM_INT);
            $stmt->bindValue(5, $blob, $blob !== null ? PDO::PARAM_LOB : PDO::PARAM_NULL);
            return $stmt->execute();
        }
        return false;
    }

    $dest = $paths['uploads'] . $newFileName;
    if (!@move_uploaded_file($tmpPath, $dest) && !@copy($tmpPath, $dest)) {
        return false;
    }
    $items = t1_load_json_store();
    $maxId = 0;
    foreach ($items as $it) {
        $maxId = max($maxId, (int) $it['id']);
    }
    $items[] = [
        'id'          => $maxId + 1,
        'title'       => $title,
        'file_name'   => $newFileName,
        'file_type'   => $ext,
        'file_size'   => $size,
        'upload_date' => date('Y-m-d H:i:s'),
        'has_blob'    => 1,
    ];
    t1_save_json_store($items);
    return true;
}

function t1_delete_asset(int $id): void
{
    global $pdo;
    if ($pdo instanceof PDO) {
        $stmt = $pdo->prepare('SELECT file_name FROM assets WHERE id = ?');
        $stmt->execute([$id]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($row) {
            $p = t1_resolve_file_path($row['file_name']);
            if ($p !== null && is_writable($p)) {
                @unlink($p);
            }
            $pdo->prepare('DELETE FROM assets WHERE id = ?')->execute([$id]);
        }
        return;
    }

    $items = t1_load_json_store();
    $kept = [];
    foreach ($items as $item) {
        if ((int) $item['id'] === $id) {
            $p = t1_resolve_file_path($item['file_name']);
            if ($p !== null && is_writable($p)) {
                @unlink($p);
            }
            continue;
        }
        $kept[] = $item;
    }
    t1_save_json_store($kept);
}

function t1_count_assets(): int
{
    global $pdo;
    if ($pdo instanceof PDO) {
        return (int) $pdo->query('SELECT COUNT(*) FROM assets')->fetchColumn();
    }
    return count(t1_load_json_store());
}
?>
