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

$conn = null;

// Hubungkan ke MySQL hanya jika ada env DB cloud, atau jika berjalan di localhost
if ($hasRemoteEnv || !$isVercel) {
    if ($mysqlUrl !== '') {
        $parts = parse_url($mysqlUrl);
        $host = $parts['host'] ?? 'localhost';
        $port = (int) ($parts['port'] ?? 3306);
        $user = isset($parts['user']) ? urldecode($parts['user']) : 'root';
        $pass = isset($parts['pass']) ? urldecode($parts['pass']) : '';
        $db   = isset($parts['path']) ? ltrim($parts['path'], '/') : 'railway';
    } else {
        $host = $getEnv(['MYSQLHOST', 'MYSQL_HOST', 'DB_HOST'], 'localhost');
        $port = (int) $getEnv(['MYSQLPORT', 'MYSQL_PORT', 'DB_PORT'], '3306');
        $user = $getEnv(['MYSQLUSER', 'MYSQL_USER', 'DB_USER'], 'root');
        $pass = $getEnv(['MYSQLPASSWORD', 'MYSQL_PASSWORD', 'DB_PASSWORD', 'DB_PASS'], '');
        $db   = $getEnv(['MYSQLDATABASE', 'MYSQL_DATABASE', 'DB_NAME'], $isCloud ? 'railway' : 'db_tugas11');
    }

    $needsSsl = ($getEnv(['MYSQL_SSL', 'DB_SSL']) !== '' || (strpos($host, '.') !== false && strpos($host, '.internal') === false && $host !== 'localhost' && $host !== '127.0.0.1'));

    $tmpConn = mysqli_init();
    if ($tmpConn) {
        $tmpConn->options(MYSQLI_OPT_CONNECT_TIMEOUT, 3);
        if ($needsSsl) {
            $caPath = is_file('/etc/ssl/certs/ca-certificates.crt') ? '/etc/ssl/certs/ca-certificates.crt' : null;
            $tmpConn->ssl_set(null, null, $caPath, null, null);
            $flags = MYSQLI_CLIENT_SSL | MYSQLI_CLIENT_SSL_DONT_VERIFY_SERVER_CERT;
        } else {
            $flags = 0;
        }

        if ($isCloud) {
            $connected = @$tmpConn->real_connect($host, $user, $pass, $db, $port, null, $flags);
        } else {
            $connected = @$tmpConn->real_connect($host, $user, $pass, '', $port, null, $flags);
            if ($connected && !$tmpConn->connect_error) {
                $tmpConn->query("CREATE DATABASE IF NOT EXISTS `$db` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
                $tmpConn->select_db($db);
            }
        }

        if ($connected && !$tmpConn->connect_error) {
            $conn = $tmpConn;
            $conn->set_charset("utf8mb4");

            $conn->query("
                CREATE TABLE IF NOT EXISTS items (
                    id INT AUTO_INCREMENT PRIMARY KEY,
                    judul VARCHAR(255) NOT NULL,
                    deskripsi TEXT NULL,
                    gambar VARCHAR(255) NOT NULL,
                    file_data MEDIUMBLOB NULL,
                    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
            ");

            $colCheck = $conn->query("SHOW COLUMNS FROM items LIKE 'file_data'");
            if ($colCheck && $colCheck->num_rows === 0) {
                $conn->query("ALTER TABLE items ADD COLUMN file_data MEDIUMBLOB NULL AFTER gambar");
            }

            $conn->query("
                CREATE TABLE IF NOT EXISTS app_meta (
                    meta_key VARCHAR(64) PRIMARY KEY,
                    meta_value VARCHAR(255) NOT NULL
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
            ");

            $seedRes = $conn->query("SELECT meta_value FROM app_meta WHERE meta_key = 'seeded_tugas11'");
            if ($seedRes && $seedRes->num_rows === 0) {
                $countRes = $conn->query("SELECT COUNT(*) AS total FROM items");
                $rowCount = $countRes ? (int) $countRes->fetch_assoc()['total'] : 0;
                if ($rowCount === 0) {
                    $uploadDir = __DIR__ . '/uploads/';
                    if (is_dir($uploadDir)) {
                        $knownTitles = [
                            '1797071716_Screenshot (8).png' => 'ss',
                            '1797071728_Screenshot (17).png' => 'ss',
                        ];
                        $stmt = $conn->prepare("INSERT INTO items (judul, deskripsi, gambar) VALUES (?, ?, ?)");
                        if ($stmt) {
                            foreach (scandir($uploadDir) as $file) {
                                if ($file === '.' || $file === '..' || $file === '.gitkeep' || str_starts_with($file, '.')) {
                                    continue;
                                }
                                if (!is_file($uploadDir . $file)) {
                                    continue;
                                }
                                $judul = $knownTitles[$file] ?? pathinfo($file, PATHINFO_FILENAME);
                                $deskripsi = '';
                                $stmt->bind_param('sss', $judul, $deskripsi, $file);
                                $stmt->execute();
                            }
                            $stmt->close();
                        }
                    }
                }
                $conn->query("INSERT IGNORE INTO app_meta (meta_key, meta_value) VALUES ('seeded_tugas11', '1')");
            }
        }
    }
}

// ==========================================================
// File/JSON Store (Dipakai otomatis di Vercel tanpa perlu MySQL)
// ==========================================================
function t11_store_paths(): array
{
    $bundledDir = __DIR__ . '/uploads/';
    $baseDir = is_writable(__DIR__)
        ? (__DIR__ . '/uploads/')
        : (rtrim(sys_get_temp_dir(), '/\\') . '/jaringanmm_t11/');
    if (!is_dir($baseDir)) {
        @mkdir($baseDir, 0775, true);
    }
    $uploadsDir = ($baseDir === $bundledDir) ? $bundledDir : ($baseDir . 'uploads/');
    if (!is_dir($uploadsDir)) {
        @mkdir($uploadsDir, 0775, true);
    }
    return [
        'meta'    => $baseDir . '.items.json',
        'uploads' => $uploadsDir,
        'bundled' => $bundledDir,
    ];
}

function t11_load_json_store(): array
{
    $paths = t11_store_paths();
    if (is_file($paths['meta'])) {
        $data = json_decode((string) file_get_contents($paths['meta']), true);
        if (is_array($data)) {
            return $data;
        }
    }

    $knownTitles = [
        '1797071716_Screenshot (8).png' => 'ss',
        '1797071728_Screenshot (17).png' => 'ss',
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
                'id'         => $nextId++,
                'judul'      => $knownTitles[$file] ?? pathinfo($file, PATHINFO_FILENAME),
                'deskripsi'  => '',
                'gambar'     => $file,
                'created_at' => date('Y-m-d H:i:s', (int) filemtime($full)),
                'has_blob'   => 0,
            ];
        }
    }
    @file_put_contents($paths['meta'], json_encode($items, JSON_PRETTY_PRINT));
    return $items;
}

function t11_save_json_store(array $items): void
{
    $paths = t11_store_paths();
    @file_put_contents($paths['meta'], json_encode(array_values($items), JSON_PRETTY_PRINT));
}

function t11_resolve_file_path(string $fileName): ?string
{
    $paths = t11_store_paths();
    $base = basename($fileName);
    foreach ([$paths['bundled'] . $base, $paths['uploads'] . $base] as $candidate) {
        if (is_file($candidate)) {
            return $candidate;
        }
    }
    return null;
}

function t11_get_items(): array
{
    global $conn;
    if ($conn instanceof mysqli) {
        $rows = [];
        $res = $conn->query("SELECT id, judul, deskripsi, gambar, created_at, (file_data IS NOT NULL) AS has_blob FROM items ORDER BY id DESC");
        if ($res) {
            while ($row = $res->fetch_assoc()) {
                $rows[] = $row;
            }
        }
        return $rows;
    }
    $items = t11_load_json_store();
    usort($items, static fn($a, $b) => ((int) $b['id']) <=> ((int) $a['id']));
    return $items;
}

function t11_find_item(int $id, bool $withBlob = false): ?array
{
    global $conn;
    if ($conn instanceof mysqli) {
        $cols = $withBlob ? 'id, judul, deskripsi, gambar, file_data, created_at' : 'id, judul, deskripsi, gambar, created_at';
        $stmt = $conn->prepare("SELECT $cols FROM items WHERE id = ? LIMIT 1");
        if (!$stmt) {
            return null;
        }
        $stmt->bind_param('i', $id);
        $stmt->execute();
        $res = $stmt->get_result();
        $row = $res ? $res->fetch_assoc() : null;
        $stmt->close();
        return $row ?: null;
    }
    foreach (t11_load_json_store() as $item) {
        if ((int) $item['id'] === $id) {
            return $item;
        }
    }
    return null;
}

function t11_add_item(string $judul, string $deskripsi, string $namaFileBaru, string $tmpName): bool
{
    global $conn;
    $paths = t11_store_paths();

    if ($conn instanceof mysqli) {
        $binaryData = @file_get_contents($tmpName);
        $savedDisk = false;
        if (is_dir($paths['bundled']) && is_writable($paths['bundled'])) {
            $savedDisk = @move_uploaded_file($tmpName, $paths['bundled'] . $namaFileBaru);
        }
        if ($savedDisk || $binaryData !== false) {
            $null = null;
            $stmt = $conn->prepare("INSERT INTO items (judul, deskripsi, gambar, file_data) VALUES (?, ?, ?, ?)");
            if ($stmt) {
                $stmt->bind_param("sssb", $judul, $deskripsi, $namaFileBaru, $null);
                if ($binaryData !== false) {
                    $stmt->send_long_data(3, $binaryData);
                }
                $ok = $stmt->execute();
                $stmt->close();
                return $ok;
            }
        }
        return false;
    }

    $dest = $paths['uploads'] . $namaFileBaru;
    if (!@move_uploaded_file($tmpName, $dest) && !@copy($tmpName, $dest)) {
        return false;
    }
    $items = t11_load_json_store();
    $maxId = 0;
    foreach ($items as $it) {
        $maxId = max($maxId, (int) $it['id']);
    }
    $items[] = [
        'id'         => $maxId + 1,
        'judul'      => $judul,
        'deskripsi'  => $deskripsi,
        'gambar'     => $namaFileBaru,
        'created_at' => date('Y-m-d H:i:s'),
        'has_blob'   => 1,
    ];
    t11_save_json_store($items);
    return true;
}

function t11_update_item(int $id, string $judul, string $deskripsi, ?string $namaFileBaru = null, ?string $tmpName = null): bool
{
    global $conn;
    $paths = t11_store_paths();

    if ($conn instanceof mysqli) {
        if ($namaFileBaru !== null && $tmpName !== null) {
            $old = t11_find_item($id);
            $binaryData = @file_get_contents($tmpName);
            $savedDisk = false;
            if (is_dir($paths['bundled']) && is_writable($paths['bundled'])) {
                $savedDisk = @move_uploaded_file($tmpName, $paths['bundled'] . $namaFileBaru);
            }
            if (!$savedDisk && $binaryData === false) {
                return false;
            }
            if ($old) {
                $oldPath = t11_resolve_file_path($old['gambar']);
                if ($oldPath !== null && is_writable($oldPath)) {
                    @unlink($oldPath);
                }
            }
            $null = null;
            $stmt = $conn->prepare("UPDATE items SET judul = ?, deskripsi = ?, gambar = ?, file_data = ? WHERE id = ?");
            if (!$stmt) {
                return false;
            }
            $stmt->bind_param("sssbi", $judul, $deskripsi, $namaFileBaru, $null, $id);
            if ($binaryData !== false) {
                $stmt->send_long_data(3, $binaryData);
            }
            $ok = $stmt->execute();
            $stmt->close();
            return $ok;
        }

        $stmt = $conn->prepare("UPDATE items SET judul = ?, deskripsi = ? WHERE id = ?");
        if (!$stmt) {
            return false;
        }
        $stmt->bind_param("ssi", $judul, $deskripsi, $id);
        $ok = $stmt->execute();
        $stmt->close();
        return $ok;
    }

    $items = t11_load_json_store();
    foreach ($items as &$item) {
        if ((int) $item['id'] !== $id) {
            continue;
        }
        $item['judul'] = $judul;
        $item['deskripsi'] = $deskripsi;
        if ($namaFileBaru !== null && $tmpName !== null) {
            $dest = $paths['uploads'] . $namaFileBaru;
            if (!@move_uploaded_file($tmpName, $dest) && !@copy($tmpName, $dest)) {
                return false;
            }
            $oldPath = t11_resolve_file_path($item['gambar']);
            if ($oldPath !== null && is_writable($oldPath)) {
                @unlink($oldPath);
            }
            $item['gambar'] = $namaFileBaru;
        }
        t11_save_json_store($items);
        return true;
    }
    return false;
}

function t11_delete_item(int $id): void
{
    global $conn;
    if ($conn instanceof mysqli) {
        $row = t11_find_item($id);
        if ($row) {
            $p = t11_resolve_file_path($row['gambar']);
            if ($p !== null && is_writable($p)) {
                @unlink($p);
            }
            $stmt = $conn->prepare("DELETE FROM items WHERE id = ?");
            if ($stmt) {
                $stmt->bind_param("i", $id);
                $stmt->execute();
                $stmt->close();
            }
        }
        return;
    }

    $items = t11_load_json_store();
    $kept = [];
    foreach ($items as $item) {
        if ((int) $item['id'] === $id) {
            $p = t11_resolve_file_path($item['gambar']);
            if ($p !== null && is_writable($p)) {
                @unlink($p);
            }
            continue;
        }
        $kept[] = $item;
    }
    t11_save_json_store($kept);
}

function t11_count_items(): int
{
    global $conn;
    if ($conn instanceof mysqli) {
        $res = $conn->query("SELECT COUNT(*) FROM items");
        return $res ? (int) $res->fetch_row()[0] : 0;
    }
    return count(t11_load_json_store());
}
?>
