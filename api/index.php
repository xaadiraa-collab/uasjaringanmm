<?php
// Single front-controller router for Vercel (vercel-php)
$rootDir = realpath(dirname(__DIR__));
$requestUri = $_SERVER['REQUEST_URI'] ?? '/';
$rawPath = parse_url($requestUri, PHP_URL_PATH) ?: '/';
$path = rawurldecode($rawPath);

// Normalisasi slash ganda
$path = preg_replace('#/+#', '/', $path);
if ($path === '') {
    $path = '/';
}

// Pastikan akses folder Tugas1..Tugas11 tanpa trailing slash diarahkan ke /TugasX/
// agar relative URL (uploads/, list.php, style.css, ../index.php) selalu akurat.
if (preg_match('#^/(Tugas(?:[1-9]|1[0-1]))$#', $path, $m)) {
    $query = parse_url($requestUri, PHP_URL_QUERY);
    $dest = '/' . $m[1] . '/' . ($query ? '?' . $query : '');
    header('Location: ' . $dest, true, 302);
    exit;
}

// Routing direktori ke file entrypoint masing-masing
if ($path === '/') {
    $relPath = '/index.php';
} elseif (preg_match('#^/(Tugas(?:[1-9]|1[0-1]))/$#', $path, $m)) {
    $folder = $m[1];
    $candidates = $folder === 'Tugas10'
        ? ['grid.html', 'index.html', 'index.php']
        : ['index.php', 'index.html', 'grid.html'];
    $relPath = null;
    foreach ($candidates as $cand) {
        if (is_file($rootDir . '/' . $folder . '/' . $cand)) {
            $relPath = '/' . $folder . '/' . $cand;
            break;
        }
    }
    if ($relPath === null) {
        http_response_code(404);
        echo 'Halaman tidak ditemukan.';
        exit;
    }
} else {
    $relPath = $path;
}

// Blokir file internal & sensitive
$blockedBasenames = ['koneksi.php', 'db.php', 'vercel.json', 'Dockerfile'];
if (in_array(basename($relPath), $blockedBasenames, true) || str_starts_with($relPath, '/api/')) {
    http_response_code(403);
    echo 'Forbidden';
    exit;
}

// Helper MIME type
$getMimeType = static function (string $fileName): string {
    $ext = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));
    $map = [
        'png'  => 'image/png',
        'jpg'  => 'image/jpeg',
        'jpeg' => 'image/jpeg',
        'gif'  => 'image/gif',
        'webp' => 'image/webp',
        'svg'  => 'image/svg+xml',
        'mp3'  => 'audio/mpeg',
        'wav'  => 'audio/wav',
        'ogg'  => 'audio/ogg',
        'm4a'  => 'audio/mp4',
        'flac' => 'audio/flac',
        'mp4'  => 'video/mp4',
        'webm' => 'video/webm',
        'mov'  => 'video/quicktime',
        'html' => 'text/html; charset=UTF-8',
        'htm'  => 'text/html; charset=UTF-8',
        'css'  => 'text/css; charset=UTF-8',
        'js'   => 'application/javascript; charset=UTF-8',
        'json' => 'application/json; charset=UTF-8',
        'pdf'  => 'application/pdf',
    ];
    return $map[$ext] ?? 'application/octet-stream';
};

// Tangani permintaan file di Tugas1/uploads/... atau Tugas11/uploads/...
// (cek disk dulu; jika tidak ada di disk, cek BLOB di MySQL!)
if (preg_match('#^/(Tugas1|Tugas11)/uploads/(.+)$#', $relPath, $m)) {
    $taskFolder = $m[1];
    $fileName = basename($m[2]);
    $diskFile = $rootDir . '/' . $taskFolder . '/uploads/' . $fileName;

    if (is_file($diskFile)) {
        header('Content-Type: ' . $getMimeType($fileName));
        header('Content-Length: ' . filesize($diskFile));
        header('Cache-Control: public, max-age=86400');
        readfile($diskFile);
        exit;
    }

    if ($taskFolder === 'Tugas1') {
        require $rootDir . '/Tugas1/koneksi.php';
        $resolved = t1_resolve_file_path($fileName);
        if ($resolved !== null) {
            header('Content-Type: ' . $getMimeType($fileName));
            header('Content-Length: ' . filesize($resolved));
            header('Cache-Control: public, max-age=86400');
            readfile($resolved);
            exit;
        }
        if ($pdo instanceof PDO) {
            $stmt = $pdo->prepare('SELECT file_name, file_data FROM assets WHERE file_name = ? LIMIT 1');
            $stmt->execute([$fileName]);
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            if ($row && !empty($row['file_data'])) {
                header('Content-Type: ' . $getMimeType($row['file_name']));
                header('Content-Length: ' . strlen($row['file_data']));
                header('Cache-Control: public, max-age=86400');
                echo $row['file_data'];
                exit;
            }
        }
    } else {
        require $rootDir . '/Tugas11/db.php';
        $resolved = t11_resolve_file_path($fileName);
        if ($resolved !== null) {
            header('Content-Type: ' . $getMimeType($fileName));
            header('Content-Length: ' . filesize($resolved));
            header('Cache-Control: public, max-age=86400');
            readfile($resolved);
            exit;
        }
        if ($conn instanceof mysqli) {
            $stmt = $conn->prepare('SELECT gambar, file_data FROM items WHERE gambar = ? LIMIT 1');
            if ($stmt) {
                $stmt->bind_param('s', $fileName);
                $stmt->execute();
                $res = $stmt->get_result();
                $row = $res ? $res->fetch_assoc() : null;
                $stmt->close();
                if ($row && !empty($row['file_data'])) {
                    header('Content-Type: ' . $getMimeType($row['gambar']));
                    header('Content-Length: ' . strlen($row['file_data']));
                    header('Cache-Control: public, max-age=86400');
                    echo $row['file_data'];
                    exit;
                }
            }
        }
    }

    http_response_code(404);
    echo 'File tidak ditemukan.';
    exit;
}

// Resolve file target di dalam rootDir (cegah path traversal)
$candidate = $rootDir . $relPath;
$targetFile = realpath($candidate);

if ($targetFile === false || !is_file($targetFile) || strpos($targetFile, $rootDir) !== 0) {
    http_response_code(404);
    echo '<!DOCTYPE html><html lang="id"><head><meta charset="UTF-8"><title>404 Not Found</title></head><body style="font-family:sans-serif;padding:40px;text-align:center;"><h1>404 - Halaman Tidak Ditemukan</h1><p><a href="/">Kembali ke Katalog Utama</a></p></body></html>';
    exit;
}

$ext = strtolower(pathinfo($targetFile, PATHINFO_EXTENSION));
if ($ext === 'php') {
    $_SERVER['SCRIPT_FILENAME'] = $targetFile;
    $_SERVER['SCRIPT_NAME'] = $relPath;
    $_SERVER['PHP_SELF'] = $relPath;
    chdir(dirname($targetFile));
    require $targetFile;
    exit;
}

// File statis lainnya (gambar/audio/html fallback)
header('Content-Type: ' . $getMimeType($targetFile));
header('Content-Length: ' . filesize($targetFile));
readfile($targetFile);
exit;
