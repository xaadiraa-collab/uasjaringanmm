<?php
function resolveTaskUrl(string $folder, array $preferredFiles = ['index.php', 'index.html', 'grid.html']): string
{
    $baseDir = __DIR__ . '/' . $folder;

    foreach ($preferredFiles as $file) {
        if (is_file($baseDir . '/' . $file)) {
            return rawurlencode($folder) . '/' . rawurlencode($file);
        }
    }

    if (is_dir($baseDir)) {
        $files = scandir($baseDir);
        foreach ($files as $file) {
            if ($file === '.' || $file === '..') {
                continue;
            }
            $ext = strtolower(pathinfo($file, PATHINFO_EXTENSION));
            if (in_array($ext, ['php', 'html', 'htm'], true) && is_file($baseDir . '/' . $file)) {
                return rawurlencode($folder) . '/' . rawurlencode($file);
            }
        }
    }

    return rawurlencode($folder) . '/';
}

// Hitung total aset di database Tugas 1 & Tugas 11 secara aman (mendukung localhost & Railway)
$assetCount = 0;
try {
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

    if ($isVercel && !$hasRemoteEnv) {
        $countFolderOrMeta = static function (string $metaFile, string $uploadsDir): int {
            if (is_file($metaFile)) {
                $data = json_decode((string) @file_get_contents($metaFile), true);
                if (is_array($data)) {
                    return count($data);
                }
            }
            if (is_dir($uploadsDir)) {
                return count(array_filter(scandir($uploadsDir), static fn($f) => $f !== '.' && $f !== '..' && $f !== '.gitkeep' && !str_starts_with($f, '.') && is_file($uploadsDir . '/' . $f)));
            }
            return 0;
        };
        $tmpRoot = rtrim(sys_get_temp_dir(), '/\\');
        $assetCount = $countFolderOrMeta($tmpRoot . '/jaringanmm_t1/.assets.json', __DIR__ . '/Tugas1/uploads')
            + $countFolderOrMeta($tmpRoot . '/jaringanmm_t11/.items.json', __DIR__ . '/Tugas11/uploads');
    } else {
        if ($mysqlUrl !== '') {
            $parts = parse_url($mysqlUrl);
            $dbHost = $parts['host'] ?? 'localhost';
            $dbPort = (int) ($parts['port'] ?? 3306);
            $dbUser = isset($parts['user']) ? urldecode($parts['user']) : 'root';
            $dbPass = isset($parts['pass']) ? urldecode($parts['pass']) : '';
            $dbName = isset($parts['path']) ? ltrim($parts['path'], '/') : 'railway';
        } else {
            $dbHost = $getEnv(['MYSQLHOST', 'MYSQL_HOST', 'DB_HOST'], 'localhost');
            $dbPort = (int) $getEnv(['MYSQLPORT', 'MYSQL_PORT', 'DB_PORT'], '3306');
            $dbUser = $getEnv(['MYSQLUSER', 'MYSQL_USER', 'DB_USER'], 'root');
            $dbPass = $getEnv(['MYSQLPASSWORD', 'MYSQL_PASSWORD', 'DB_PASSWORD', 'DB_PASS'], '');
            $dbName = $getEnv(['MYSQLDATABASE', 'MYSQL_DATABASE', 'DB_NAME'], $isCloud ? 'railway' : 'multimedia_2');
        }

        $pdoOpts = [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_TIMEOUT => 2,
        ];

        $needsSsl = ($getEnv(['MYSQL_SSL', 'DB_SSL']) !== '' || (strpos($dbHost, '.') !== false && strpos($dbHost, '.internal') === false && $dbHost !== 'localhost' && $dbHost !== '127.0.0.1'));
        if ($needsSsl && defined('PDO::MYSQL_ATTR_SSL_VERIFY_SERVER_CERT')) {
            $pdoOpts[PDO::MYSQL_ATTR_SSL_VERIFY_SERVER_CERT] = false;
            if (defined('PDO::MYSQL_ATTR_SSL_CA') && is_file('/etc/ssl/certs/ca-certificates.crt')) {
                $pdoOpts[PDO::MYSQL_ATTR_SSL_CA] = '/etc/ssl/certs/ca-certificates.crt';
            }
        }

        if ($isCloud) {
            $pdoCheck = new PDO("mysql:host=$dbHost;port=$dbPort;dbname=$dbName;charset=utf8mb4", $dbUser, $dbPass, $pdoOpts);
            if ($pdoCheck->query("SHOW TABLES LIKE 'assets'")->fetchColumn()) {
                $assetCount += (int) $pdoCheck->query('SELECT COUNT(*) FROM `assets`')->fetchColumn();
            }
            if ($pdoCheck->query("SHOW TABLES LIKE 'items'")->fetchColumn()) {
                $assetCount += (int) $pdoCheck->query('SELECT COUNT(*) FROM `items`')->fetchColumn();
            }
        } else {
            $pdoCheck = new PDO("mysql:host=$dbHost;port=$dbPort;charset=utf8mb4", $dbUser, $dbPass, $pdoOpts);
            $dbList = $pdoCheck->query('SHOW DATABASES')->fetchAll(PDO::FETCH_COLUMN);
            if (in_array('multimedia_2', $dbList, true) && $pdoCheck->query("SHOW TABLES FROM `multimedia_2` LIKE 'assets'")->fetchColumn()) {
                $assetCount += (int) $pdoCheck->query('SELECT COUNT(*) FROM `multimedia_2`.`assets`')->fetchColumn();
            }
            if (in_array('db_tugas11', $dbList, true) && $pdoCheck->query("SHOW TABLES FROM `db_tugas11` LIKE 'items'")->fetchColumn()) {
                $assetCount += (int) $pdoCheck->query('SELECT COUNT(*) FROM `db_tugas11`.`items`')->fetchColumn();
            }
        }
    }
} catch (Throwable $e) {
    $assetCount = 0;
}

$projects = [
    [
        'slug' => 'tugas-1',
        'title' => 'Upload Aset Multimedia',
        'category' => 'Audio & Media',
        'description' => 'Unggah, pratinjau, unduh, dan kelola aset gambar, audio, maupun video ke database MySQL.',
        'technologies' => 'PHP · MySQL PDO · Upload',
        'icon' => '▤',
        'url' => resolveTaskUrl('Tugas1'),
        'sort_order' => 1,
        'featured' => 0,
    ],
    [
        'slug' => 'tugas-2',
        'title' => 'AI Web Network Scanner',
        'category' => 'AI & Jaringan',
        'description' => 'Periksa alamat IP, latensi koneksi, HTTP header, dan estimasi infrastruktur server situs.',
        'technologies' => 'PHP · cURL · Network',
        'icon' => '⌘',
        'url' => resolveTaskUrl('Tugas2'),
        'sort_order' => 2,
        'featured' => 0,
    ],
    [
        'slug' => 'tugas-3',
        'title' => 'Random AI Quiz Interaktif',
        'category' => 'Game & Quiz',
        'description' => 'Kuis pilihan ganda interaktif dengan soal dinamis dari internet dan skor otomatis.',
        'technologies' => 'PHP · Tailwind · JavaScript',
        'icon' => '?',
        'url' => resolveTaskUrl('Tugas3'),
        'sort_order' => 3,
        'featured' => 0,
    ],
    [
        'slug' => 'tugas-4',
        'title' => 'TTS Generator & Flashcard',
        'category' => 'Audio & Media',
        'description' => 'Ubah teks berbahasa Indonesia menjadi suara AI dan dengarkan preset flashcard audio.',
        'technologies' => 'PHP · Google TTS · cURL',
        'icon' => '◖',
        'url' => resolveTaskUrl('Tugas4'),
        'sort_order' => 4,
        'featured' => 0,
    ],
    [
        'slug' => 'tugas-5',
        'title' => 'Object Hunter — AI Vision',
        'category' => 'AI & Jaringan',
        'description' => 'Game berburu objek via kamera secara real-time menggunakan AI Computer Vision.',
        'technologies' => 'PHP · TensorFlow.js · Vision',
        'icon' => '◎',
        'url' => resolveTaskUrl('Tugas5'),
        'sort_order' => 5,
        'featured' => 0,
    ],
    [
        'slug' => 'tugas-6',
        'title' => 'Royal Chess — Classic',
        'category' => 'Game & Quiz',
        'description' => 'Permainan catur klasik dengan papan interaktif elegan dan suasana permainan nyaman.',
        'technologies' => 'HTML · CSS · JavaScript',
        'icon' => '♟',
        'url' => resolveTaskUrl('Tugas6'),
        'sort_order' => 6,
        'featured' => 0,
    ],
    [
        'slug' => 'tugas-7',
        'title' => 'WebAmp Audio Player',
        'category' => 'Audio & Media',
        'description' => 'Pemutar musik bergaya Winamp retro dengan kontrol playlist langsung di browser.',
        'technologies' => 'HTML · CSS · Web Audio',
        'icon' => '♫',
        'url' => resolveTaskUrl('Tugas7'),
        'sort_order' => 7,
        'featured' => 0,
    ],
    [
        'slug' => 'tugas-8',
        'title' => 'Snake Neon Arcade',
        'category' => 'Game & Quiz',
        'description' => 'Game ular klasik bergaya arcade dengan sistem skor tertinggi dan kontrol responsif.',
        'technologies' => 'HTML · CSS · Canvas JS',
        'icon' => '⌁',
        'url' => resolveTaskUrl('Tugas8'),
        'sort_order' => 8,
        'featured' => 0,
    ],
    [
        'slug' => 'tugas-9',
        'title' => 'Teka-Teki Silang 25×25',
        'category' => 'Game & Quiz',
        'description' => 'Teka-teki silang interaktif 25×25 dengan petunjuk mendatar, menurun, dan cek huruf.',
        'technologies' => 'HTML · CSS · JavaScript',
        'icon' => '▧',
        'url' => resolveTaskUrl('Tugas9'),
        'sort_order' => 9,
        'featured' => 0,
    ],
    [
        'slug' => 'tugas-10',
        'title' => 'PRISMSTACK — Crystal Arcade',
        'category' => 'Game & Quiz',
        'description' => 'Puzzle arcade blok kristal neon dengan tema Aurora/Sakura dan kontrol mobile-friendly.',
        'technologies' => 'HTML · CSS · JavaScript',
        'icon' => '▦',
        'url' => resolveTaskUrl('Tugas10', ['grid.html', 'index.html', 'index.php']),
        'sort_order' => 10,
        'featured' => 1,
    ],
    [
        'slug' => 'tugas-11',
        'title' => 'MediaVault — Library CRUD',
        'category' => 'Audio & Media',
        'description' => 'Manajemen galeri multimedia lengkap: upload, edit, hapus, filter jenis media, & tema.',
        'technologies' => 'PHP · MySQLi · CRUD',
        'icon' => '▶',
        'url' => resolveTaskUrl('Tugas11'),
        'sort_order' => 11,
        'featured' => 1,
    ],
];

$categories = ['Semua', 'Game & Quiz', 'AI & Jaringan', 'Audio & Media'];
$selectedCategory = $_GET['kategori'] ?? 'Semua';
if (!in_array($selectedCategory, $categories, true)) {
    $selectedCategory = 'Semua';
}
$search = trim($_GET['cari'] ?? '');

$visibleProjects = array_values(array_filter($projects, function ($p) use ($selectedCategory, $search) {
    if ($selectedCategory !== 'Semua' && $p['category'] !== $selectedCategory) {
        return false;
    }
    if ($search !== '') {
        $haystack = strtolower('tugas ' . $p['sort_order'] . ' ' . $p['title'] . ' ' . $p['description'] . ' ' . $p['technologies'] . ' ' . $p['category']);
        return strpos($haystack, strtolower($search)) !== false;
    }
    return true;
}));

$totalProjects = count($projects);
$categoryCounts = [];
foreach ($projects as $p) {
    $cat = $p['category'];
    $categoryCounts[$cat] = ($categoryCounts[$cat] ?? 0) + 1;
}

function e($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

// Mode papan 4x4 penuh saat tampil semua proyek tanpa filter/pencarian
$isBoardMode = ($selectedCategory === 'Semua' && $search === '' && count($visibleProjects) >= 7);

// Posisi grid (row / col) mengelilingi papan 4x4 searah jarum jam
$boardPositions = [
    ['r' => 1, 'c' => 2, 'color' => 'yellow'], // Tugas 1
    ['r' => 1, 'c' => 3, 'color' => 'lime'],   // Tugas 2
    ['r' => 1, 'c' => 4, 'color' => 'lilac'],  // Tugas 3
    ['r' => 2, 'c' => 4, 'color' => 'coral'],  // Tugas 4
    ['r' => 3, 'c' => 4, 'color' => 'pink'],   // Tugas 5
    ['r' => 4, 'c' => 4, 'color' => 'yellow'], // Tugas 6
    ['r' => 4, 'c' => 3, 'color' => 'lime'],   // Tugas 7
    ['r' => 4, 'c' => 2, 'color' => 'lilac'],  // Tugas 8
    ['r' => 4, 'c' => 1, 'color' => 'coral'],  // Tugas 9
    ['r' => 3, 'c' => 1, 'color' => 'pink'],   // Tugas 10
    ['r' => 2, 'c' => 1, 'color' => 'yellow'], // Tugas 11
];
$colorCycle = ['yellow', 'lime', 'lilac', 'coral', 'pink'];
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#E8F4FA">
    <title>2390343125_Zaskia Az-Zahrah — Jaringan Cerdas Multimedia</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Fredoka:wght@500;600;700&family=Plus+Jakarta+Sans:wght@500;600;700;800&display=swap" rel="stylesheet">
    <style>
        :root {
            --sky-bg: #E8F4FA;
            --board-white: #FFFFFF;
            --center-cream: #FFFDF7;
            --coral: #F26472;
            --coral-dark: #D94858;
            --pink: #F79AC0;
            --yellow: #FCE166;
            --lime: #B3DF5C;
            --lilac: #B399D4;
            --sky-accent: #56B4E9;
            --ink: #231F20;
            --muted: #5C5566;
            --font-display: 'Fredoka', 'Plus Jakarta Sans', sans-serif;
            --font-sans: 'Plus Jakarta Sans', -apple-system, BlinkMacSystemFont, sans-serif;
        }

        *, *::before, *::after { box-sizing: border-box; }
        html { scroll-behavior: smooth; }

        body {
            margin: 0;
            min-height: 100vh;
            display: flex;
            flex-direction: column;
            color: var(--ink);
            font-family: var(--font-sans);
            background-color: var(--sky-bg);
            background-image:
                radial-gradient(circle at 12% 18%, rgba(247, 154, 192, 0.24), transparent 32%),
                radial-gradient(circle at 88% 22%, rgba(252, 225, 102, 0.26), transparent 34%),
                radial-gradient(circle at 82% 85%, rgba(179, 223, 92, 0.22), transparent 32%),
                linear-gradient(to right, rgba(255, 255, 255, 0.85) 1.5px, transparent 1.5px),
                linear-gradient(to bottom, rgba(255, 255, 255, 0.85) 1.5px, transparent 1.5px);
            background-size: auto, auto, auto, 26px 26px, 26px 26px;
            overflow-x: hidden;
        }

        a { color: inherit; }
        button, input { font: inherit; }

        /* Rainbow Ribbon di bagian paling atas */
        .top-ribbon {
            height: 8px;
            width: 100%;
            background: repeating-linear-gradient(
                90deg,
                var(--coral) 0 40px,
                var(--yellow) 40px 80px,
                var(--lime) 80px 120px,
                var(--lilac) 120px 160px,
                var(--pink) 160px 200px
            );
        }

        .shell {
            width: min(1180px, calc(100% - 32px));
            margin: 0 auto;
        }

        /* Header */
        .site-header {
            position: sticky;
            top: 0;
            z-index: 100;
            background: rgba(255, 255, 255, 0.96);
            backdrop-filter: blur(8px);
            border-bottom: 2.5px solid var(--ink);
        }

        .topbar {
            min-height: 68px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 16px;
            padding: 8px 0;
        }

        .brand {
            display: inline-flex;
            align-items: center;
            gap: 12px;
            text-decoration: none;
        }

        .brand-mark {
            width: 42px;
            height: 42px;
            display: grid;
            place-items: center;
            font-family: var(--font-display);
            font-size: 16px;
            font-weight: 700;
            color: #FFFFFF;
            background: var(--coral);
            border: 2.5px solid var(--ink);
            border-radius: 13px;
            box-shadow: 0 3px 0 var(--ink);
            flex-shrink: 0;
            transition: transform 0.2s ease;
        }

        .brand:hover .brand-mark {
            transform: rotate(-6deg) scale(1.05);
        }

        .brand-copy strong {
            display: block;
            font-size: 14px;
            font-weight: 800;
            color: var(--ink);
        }

        .brand-copy span {
            display: block;
            font-size: 11px;
            font-weight: 600;
            color: var(--muted);
        }

        .header-stats {
            display: flex;
            align-items: center;
            gap: 10px;
            flex-wrap: wrap;
        }

        .mini-badge {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 6px 14px;
            background: #FFFFFF;
            border: 2px solid var(--ink);
            border-radius: 999px;
            font-family: var(--font-display);
            font-size: 12px;
            font-weight: 600;
            color: var(--ink);
            box-shadow: 0 3px 0 var(--ink);
        }

        .mini-badge strong { color: var(--coral-dark); }

        /* Main Stage */
        main {
            flex: 1;
            padding: 32px 0 60px;
        }

        .board-stage {
            position: relative;
            max-width: 1080px;
            margin: 0 auto;
        }

        /* Stiker dekorasi di sudut papan */
        .sticker {
            position: absolute;
            z-index: 15;
            font-size: 30px;
            line-height: 1;
            pointer-events: none;
            filter: drop-shadow(0 3px 0 rgba(35, 31, 32, 0.25));
            animation: float-bob 4.2s ease-in-out infinite;
        }
        .sticker-tl { top: -18px; left: -14px; animation-delay: 0s; }
        .sticker-tr { top: -18px; right: -12px; animation-delay: 0.9s; }
        .sticker-bl { bottom: -18px; left: -14px; animation-delay: 1.5s; }
        .sticker-br { bottom: -18px; right: -12px; animation-delay: 2.2s; }

        @keyframes float-bob {
            0%, 100% { transform: translateY(0) rotate(-8deg); }
            50% { transform: translateY(-6px) rotate(8deg); }
        }

        .game-window {
            position: relative;
            background: #FFFFFF;
            border: 3px solid var(--ink);
            border-radius: 26px;
            box-shadow:
                0 10px 0 rgba(35, 31, 32, 0.14),
                0 22px 44px rgba(35, 31, 32, 0.1);
            overflow: hidden;
        }

        .window-bar {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            padding: 11px 18px;
            background: var(--lime);
            border-bottom: 3px solid var(--ink);
        }

        .window-left {
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .window-dots {
            display: inline-flex;
            gap: 6px;
        }

        .window-dots span {
            width: 12px;
            height: 12px;
            border-radius: 50%;
            border: 2px solid var(--ink);
        }
        .dot-red { background: var(--coral); }
        .dot-yellow { background: var(--yellow); }
        .dot-green { background: #FFFFFF; }

        .window-title {
            font-family: var(--font-display);
            font-size: 12px;
            font-weight: 700;
            letter-spacing: 0.04em;
            text-transform: uppercase;
        }

        .window-pills {
            display: flex;
            align-items: center;
            gap: 6px;
        }

        .window-pills span {
            padding: 3px 10px;
            font-family: var(--font-display);
            font-size: 11px;
            font-weight: 700;
            background: rgba(255, 255, 255, 0.78);
            border: 2px solid var(--ink);
            border-radius: 999px;
        }

        .game-board-body {
            padding: 16px;
        }

        .game-board-grid {
            display: grid;
            grid-template-columns: repeat(4, minmax(0, 1fr));
            grid-template-rows: repeat(4, minmax(195px, auto));
            gap: 12px;
        }

        .game-board-grid.is-filtered {
            grid-template-rows: auto;
        }

        /* ===================================================
           CENTER HUB (2x2 di tengah papan)
           =================================================== */
        .board-center {
            grid-column: 2 / 4;
            grid-row: 2 / 4;
            position: relative;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            text-align: center;
            padding: 24px 22px;
            background-color: var(--center-cream);
            background-image: radial-gradient(rgba(242, 100, 114, 0.14) 1.5px, transparent 1.5px);
            background-size: 18px 18px;
            border: 2.5px dashed rgba(35, 31, 32, 0.25);
            border-radius: 20px;
            overflow: hidden;
        }

        .game-board-grid.is-filtered .board-center {
            grid-column: 1 / -1;
            grid-row: 1;
            margin-bottom: 6px;
        }

        .center-sparkle {
            position: absolute;
            font-size: 18px;
            opacity: 0.75;
            pointer-events: none;
        }
        .sp-1 { top: 14px; left: 18px; color: var(--coral); }
        .sp-2 { top: 14px; right: 18px; color: var(--lilac); }
        .sp-3 { bottom: 14px; left: 18px; color: var(--lime); }
        .sp-4 { bottom: 14px; right: 18px; color: var(--sky-accent); }

        .center-eyebrow {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 5px 14px;
            background: #FFFFFF;
            border: 2px solid var(--ink);
            border-radius: 999px;
            font-family: var(--font-display);
            font-size: 11px;
            font-weight: 700;
            letter-spacing: 0.05em;
            text-transform: uppercase;
            color: var(--coral-dark);
            box-shadow: 0 3px 0 rgba(35, 31, 32, 0.12);
            margin-bottom: 10px;
        }

        .board-title {
            margin: 0;
            font-family: var(--font-display);
            font-size: clamp(32px, 4.1vw, 50px);
            font-weight: 700;
            line-height: 1.04;
            color: var(--coral);
            -webkit-text-stroke: 2.5px #FFFFFF;
            paint-order: stroke fill;
            filter: drop-shadow(0 4px 0 rgba(35, 31, 32, 0.18));
        }

        .board-subtitle {
            display: inline-block;
            margin: 8px 0 12px;
            padding: 5px 18px;
            font-family: var(--font-display);
            font-size: 14px;
            font-weight: 700;
            color: var(--ink);
            background: var(--yellow);
            border: 2px solid var(--ink);
            border-radius: 999px;
            transform: rotate(-1.5deg);
            box-shadow: 0 3px 0 var(--ink);
        }

        .center-preview-box {
            width: 100%;
            max-width: 440px;
            margin: 0 0 13px;
            padding: 10px 14px;
            background: rgba(255, 255, 255, 0.95);
            border: 2px solid var(--ink);
            border-radius: 14px;
            font-size: 12px;
            font-weight: 600;
            color: var(--muted);
            line-height: 1.45;
            min-height: 52px;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            flex-wrap: wrap;
            transition: background-color 0.2s ease, color 0.2s ease;
        }

        .center-preview-box.is-active {
            color: var(--ink);
            background: #FFFFFF;
        }

        .preview-open-link {
            display: inline-flex;
            align-items: center;
            gap: 4px;
            padding: 4px 11px;
            border: 2px solid var(--ink);
            border-radius: 999px;
            background: var(--lime);
            color: var(--ink);
            font-family: var(--font-display);
            font-size: 11px;
            font-weight: 700;
            text-decoration: none;
            box-shadow: 0 2px 0 var(--ink);
        }

        .center-filters {
            display: flex;
            flex-wrap: wrap;
            justify-content: center;
            gap: 6px;
            margin-bottom: 12px;
        }

        .filter-pill {
            display: inline-flex;
            align-items: center;
            padding: 5px 12px;
            font-family: var(--font-display);
            font-size: 11px;
            font-weight: 600;
            text-decoration: none;
            color: var(--ink);
            background: #FFFFFF;
            border: 2px solid var(--ink);
            border-radius: 999px;
            transition: transform 0.15s ease, background-color 0.15s ease;
        }

        .filter-pill:hover {
            transform: translateY(-2px);
            background: var(--yellow);
        }

        .filter-pill.active {
            color: #FFFFFF;
            background: var(--ink);
        }

        .center-controls {
            display: flex;
            flex-wrap: wrap;
            justify-content: center;
            align-items: center;
            gap: 8px;
            width: 100%;
            max-width: 440px;
        }

        .search-form {
            display: flex;
            flex: 1;
            min-width: 210px;
        }

        .search-form input {
            flex: 1;
            min-width: 0;
            padding: 8px 14px;
            font-size: 12px;
            font-weight: 600;
            color: var(--ink);
            background: #FFFFFF;
            border: 2px solid var(--ink);
            border-right: 0;
            border-radius: 999px 0 0 999px;
            outline: none;
        }

        .search-form input:focus {
            background: #FFFDF7;
        }

        .search-form button {
            padding: 0 16px;
            font-family: var(--font-display);
            font-size: 12px;
            font-weight: 700;
            color: #FFFFFF;
            background: var(--ink);
            border: 2px solid var(--ink);
            border-radius: 0 999px 999px 0;
            cursor: pointer;
            transition: background-color 0.15s ease;
        }

        .search-form button:hover {
            background: var(--coral);
            border-color: var(--coral);
        }

        .dice-btn {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            padding: 8px 16px;
            font-family: var(--font-display);
            font-size: 12px;
            font-weight: 700;
            color: #FFFFFF;
            background: var(--coral);
            border: 2px solid var(--ink);
            border-radius: 999px;
            box-shadow: 0 3px 0 var(--ink);
            cursor: pointer;
            transition: transform 0.15s ease, box-shadow 0.15s ease;
        }

        .dice-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 0 var(--ink);
        }

        .dice-btn:active {
            transform: translateY(1px);
            box-shadow: 0 1px 0 var(--ink);
        }

        /* ===================================================
           BOARD TILES (START + TUGAS 1..11)
           =================================================== */
        .board-tile {
            position: relative;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            min-height: 195px;
            padding: 14px;
            border-radius: 18px;
            border: 2.5px solid var(--ink);
            text-decoration: none;
            overflow: hidden;
            box-shadow: 0 5px 0 rgba(35, 31, 32, 0.16);
            transition: transform 0.22s cubic-bezier(0.34, 1.56, 0.64, 1),
                        box-shadow 0.22s ease;
        }

        .board-tile:hover,
        .board-tile.is-rolled {
            transform: translateY(-5px) scale(1.025);
            box-shadow: 0 10px 0 var(--ink);
            z-index: 10;
        }

        .board-tile.is-rolled {
            outline: 4px solid #FFFFFF;
            outline-offset: -6px;
        }

        .tile-coral  { background: var(--coral);  color: #FFFFFF; }
        .tile-pink   { background: var(--pink);   color: var(--ink); }
        .tile-yellow { background: var(--yellow); color: var(--ink); }
        .tile-lime   { background: var(--lime);   color: var(--ink); }
        .tile-lilac  { background: var(--lilac);  color: #FFFFFF; }

        .tile-start {
            background: linear-gradient(155deg, #F26472 0%, #E74C5E 100%);
            color: #FFFFFF;
            justify-content: center;
            align-items: center;
            text-align: center;
            cursor: default;
        }

        .tile-start:hover {
            transform: none;
            box-shadow: 0 5px 0 rgba(35, 31, 32, 0.16);
        }

        .start-dice {
            font-size: 38px;
            line-height: 1;
            margin-bottom: 6px;
            filter: drop-shadow(0 3px 0 rgba(35, 31, 32, 0.22));
        }

        .start-text {
            font-family: var(--font-display);
            font-size: 22px;
            font-weight: 700;
            line-height: 1.05;
            text-transform: uppercase;
            letter-spacing: 0.03em;
        }

        .start-arrow {
            margin-top: 10px;
            display: inline-block;
            padding: 4px 12px;
            font-family: var(--font-display);
            font-size: 11px;
            font-weight: 700;
            color: var(--ink);
            background: var(--yellow);
            border: 2px solid var(--ink);
            border-radius: 999px;
            box-shadow: 0 2px 0 var(--ink);
        }

        .tile-watermark {
            position: absolute;
            right: -4px;
            bottom: -14px;
            font-size: 76px;
            line-height: 1;
            opacity: 0.18;
            pointer-events: none;
            transform: rotate(-10deg);
            transition: transform 0.25s ease, opacity 0.25s ease;
        }

        .board-tile:hover .tile-watermark {
            transform: rotate(0deg) scale(1.12);
            opacity: 0.26;
        }

        .tile-head {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 6px;
            position: relative;
            z-index: 1;
        }

        .tile-num {
            display: inline-flex;
            align-items: center;
            padding: 3px 10px;
            font-family: var(--font-display);
            font-size: 11.5px;
            font-weight: 700;
            color: var(--ink);
            background: #FFFFFF;
            border: 2px solid var(--ink);
            border-radius: 999px;
            box-shadow: 0 2px 0 rgba(35, 31, 32, 0.15);
        }

        .tile-cat {
            font-family: var(--font-display);
            font-size: 9px;
            font-weight: 700;
            letter-spacing: 0.04em;
            text-transform: uppercase;
            padding: 3px 8px;
            border-radius: 999px;
            background: rgba(255, 255, 255, 0.34);
            border: 1.5px solid rgba(35, 31, 32, 0.14);
        }

        .tile-coral .tile-cat,
        .tile-lilac .tile-cat {
            background: rgba(255, 255, 255, 0.22);
            border-color: rgba(255, 255, 255, 0.28);
        }

        .tile-body {
            position: relative;
            z-index: 1;
            margin-top: 10px;
        }

        .tile-body h3 {
            margin: 0 0 5px;
            font-family: var(--font-display);
            font-size: 16px;
            font-weight: 700;
            line-height: 1.2;
        }

        .tile-body p {
            margin: 0;
            font-size: 11.5px;
            font-weight: 600;
            line-height: 1.42;
            opacity: 0.92;
            display: -webkit-box;
            -webkit-line-clamp: 2;
            -webkit-box-orient: vertical;
            overflow: hidden;
        }

        .tile-foot {
            position: relative;
            z-index: 1;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 8px;
            margin-top: 10px;
            padding-top: 8px;
            border-top: 1.5px dashed rgba(35, 31, 32, 0.22);
            font-size: 10px;
            font-weight: 700;
        }

        .tile-coral .tile-foot,
        .tile-lilac .tile-foot {
            border-top-color: rgba(255, 255, 255, 0.38);
        }

        .tile-open {
            display: inline-flex;
            align-items: center;
            gap: 3px;
            padding: 2px 7px;
            border-radius: 999px;
            background: rgba(255, 255, 255, 0.72);
            color: var(--ink);
            flex-shrink: 0;
        }

        .featured-star {
            position: absolute;
            top: 8px;
            right: 8px;
            z-index: 3;
            font-size: 12px;
            background: #FFFFFF;
            color: var(--coral);
            width: 22px;
            height: 22px;
            display: grid;
            place-items: center;
            border-radius: 50%;
            border: 2px solid var(--ink);
            box-shadow: 0 2px 0 rgba(35, 31, 32, 0.15);
        }

        .project-tile:has(.featured-star) .tile-head {
            padding-right: 26px;
        }

        .empty-state {
            grid-column: 1 / -1;
            padding: 38px 20px;
            text-align: center;
            background: var(--center-cream);
            border: 2px dashed var(--ink);
            border-radius: 18px;
            font-family: var(--font-display);
            font-size: 14px;
            color: var(--muted);
        }

        /* Footer */
        footer {
            padding: 20px 0;
            color: #FFFFFF;
            background: var(--ink);
            border-top: 5px solid var(--yellow);
            font-size: 12px;
        }

        footer .shell {
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 10px;
        }

        footer strong { color: var(--yellow); }

        @media (max-width: 960px) {
            .sticker { display: none; }
            .game-board-grid {
                grid-template-columns: repeat(2, minmax(0, 1fr));
                grid-template-rows: auto;
            }
            .board-center {
                grid-column: 1 / -1 !important;
                grid-row: 1 !important;
                margin-bottom: 4px;
            }
            .board-tile {
                grid-column: auto !important;
                grid-row: auto !important;
                min-height: 175px;
            }
            .tile-start { display: none; }
        }

        @media (max-width: 580px) {
            .window-pills, .header-stats { display: none; }
            .game-board-body { padding: 10px; }
            .game-board-grid { gap: 9px; }
            .board-tile { padding: 12px; min-height: 160px; }
            .tile-body h3 { font-size: 14.5px; }
        }

        @media (prefers-reduced-motion: reduce) {
            .sticker { animation: none; }
        }
    </style>
</head>
<body>
    <div class="top-ribbon" aria-hidden="true"></div>

    <header class="site-header">
        <div class="shell topbar">
            <a class="brand" href="index.php">
                <span class="brand-mark">ZA</span>
                <span class="brand-copy">
                    <strong>2390343125_Zaskia Az-Zahrah</strong>
                    <span>Jaringan Cerdas Multimedia</span>
                </span>
            </a>
            <div class="header-stats">
                <span class="mini-badge">🎲 <strong><?= $totalProjects; ?></strong> Proyek</span>
                <span class="mini-badge">📦 <strong><?= $assetCount; ?></strong> Aset DB</span>
            </div>
        </div>
    </header>

    <main>
        <div class="shell">
            <div class="board-stage">
                <span class="sticker sticker-tl" aria-hidden="true">🎲</span>
                <span class="sticker sticker-tr" aria-hidden="true">✨</span>
                <span class="sticker sticker-bl" aria-hidden="true">🧩</span>
                <span class="sticker sticker-br" aria-hidden="true">⭐</span>

                <div class="game-window">
                    <div class="window-bar">
                        <div class="window-left">
                            <div class="window-dots" aria-hidden="true">
                                <span class="dot-red"></span>
                                <span class="dot-yellow"></span>
                                <span class="dot-green"></span>
                            </div>
                            <span class="window-title">ZASKIA_GAMEBOARD.PHP</span>
                        </div>
                        <div class="window-pills" aria-hidden="true">
                            <span>File</span>
                            <span>Koleksi</span>
                            <span>2026</span>
                        </div>
                    </div>

                    <div class="game-board-body">
                        <div class="game-board-grid<?= !$isBoardMode ? ' is-filtered' : ''; ?>" id="project-board">

                            <?php if ($isBoardMode): ?>
                                <div class="board-tile tile-start" style="grid-row: 1; grid-column: 1;">
                                    <span class="start-dice" aria-hidden="true">🎲</span>
                                    <span class="start-text">START<br>HERE!</span>
                                    <span class="start-arrow">Tugas 1 → 11 ➔</span>
                                </div>
                            <?php endif; ?>

                            <section class="board-center">
                                <span class="center-sparkle sp-1" aria-hidden="true">✦</span>
                                <span class="center-sparkle sp-2" aria-hidden="true">★</span>
                                <span class="center-sparkle sp-3" aria-hidden="true">✿</span>
                                <span class="center-sparkle sp-4" aria-hidden="true">✦</span>

                                <span class="center-eyebrow">✦ Jaringan Cerdas Multimedia</span>
                                <h1 class="board-title">Are You Ready?</h1>
                                <span class="board-subtitle">Katalog Karya Digital · 2026</span>

                                <div class="center-preview-box" id="center-preview">
                                    Klik salah satu petak Tugas 1–11 di sekeliling papan untuk langsung membuka proyek.
                                </div>

                                <nav class="center-filters" aria-label="Filter kategori">
                                    <?php foreach ($categories as $category): ?>
                                        <?php
                                        $filterUrl = '?kategori=' . rawurlencode($category);
                                        if ($search !== '') {
                                            $filterUrl .= '&cari=' . rawurlencode($search);
                                        }
                                        $count = $category === 'Semua' ? $totalProjects : (int) ($categoryCounts[$category] ?? 0);
                                        ?>
                                        <a class="filter-pill<?= $selectedCategory === $category ? ' active' : ''; ?>"
                                           href="<?= e($filterUrl); ?>">
                                            <?= e($category); ?> (<?= $count; ?>)
                                        </a>
                                    <?php endforeach; ?>
                                </nav>

                                <div class="center-controls">
                                    <form class="search-form" method="get" action="index.php">
                                        <?php if ($selectedCategory !== 'Semua'): ?>
                                            <input type="hidden" name="kategori" value="<?= e($selectedCategory); ?>">
                                        <?php endif; ?>
                                        <input type="search" name="cari" value="<?= e($search); ?>" placeholder="Cari proyek..." aria-label="Cari proyek">
                                        <button type="submit">Cari</button>
                                    </form>
                                    <button type="button" class="dice-btn" id="roll-dice-btn" title="Pilih proyek acak">
                                        🎲 Acak
                                    </button>
                                </div>
                            </section>

                            <?php if (!$visibleProjects): ?>
                                <div class="empty-state">
                                    Belum ada proyek yang cocok dengan pencarianmu. <a href="index.php" style="color: var(--coral-dark); font-weight: 800;">Reset filter</a> ya!
                                </div>
                            <?php else: ?>
                                <?php foreach ($visibleProjects as $index => $project):
                                    $posStyle = '';
                                    if ($isBoardMode && isset($boardPositions[$index])) {
                                        $pos = $boardPositions[$index];
                                        $posStyle = "grid-row: {$pos['r']}; grid-column: {$pos['c']};";
                                        $tileColor = 'tile-' . $pos['color'];
                                    } else {
                                        $tileColor = 'tile-' . $colorCycle[$index % count($colorCycle)];
                                    }
                                ?>
                                    <a class="board-tile <?= $tileColor; ?> project-tile"
                                       href="<?= e($project['url']); ?>"
                                       style="<?= $posStyle; ?>"
                                       data-num="Tugas <?= (int) $project['sort_order']; ?>"
                                       data-title="<?= e($project['title']); ?>"
                                       data-desc="<?= e($project['description']); ?>"
                                       data-url="<?= e($project['url']); ?>">
                                        <?php if ((int) $project['featured'] === 1): ?>
                                            <span class="featured-star" title="Proyek Pilihan">★</span>
                                        <?php endif; ?>

                                        <span class="tile-watermark" aria-hidden="true"><?= e($project['icon']); ?></span>

                                        <div class="tile-head">
                                            <span class="tile-num">Tugas <?= (int) $project['sort_order']; ?></span>
                                            <span class="tile-cat"><?= e($project['category']); ?></span>
                                        </div>

                                        <div class="tile-body">
                                            <h3><?= e($project['title']); ?></h3>
                                            <p><?= e($project['description']); ?></p>
                                        </div>

                                        <div class="tile-foot">
                                            <span><?= e($project['technologies']); ?></span>
                                            <span class="tile-open" aria-hidden="true">Buka ↗</span>
                                        </div>
                                    </a>
                                <?php endforeach; ?>
                            <?php endif; ?>

                        </div>
                    </div>
                </div>
            </div>
        </div>
    </main>

    <footer>
        <div class="shell">
            <span><strong>2390343125_Zaskia Az-Zahrah</strong> · Jaringan Cerdas Multimedia</span>
            <span>© 2026 · Cheerful Board Game Edition</span>
        </div>
    </footer>

    <script>
        (function () {
            const previewEl = document.getElementById('center-preview');
            const defaultText = previewEl ? previewEl.textContent.trim() : '';
            const tiles = Array.from(document.querySelectorAll('a.project-tile'));

            tiles.forEach((tile) => {
                tile.addEventListener('mouseenter', () => {
                    if (previewEl) {
                        previewEl.classList.add('is-active');
                        previewEl.textContent = tile.dataset.num + ' · ' + tile.dataset.title + ' — ' + tile.dataset.desc;
                    }
                });
                tile.addEventListener('mouseleave', () => {
                    if (previewEl && !document.querySelector('a.project-tile.is-rolled')) {
                        previewEl.classList.remove('is-active');
                        previewEl.textContent = defaultText;
                    }
                });
            });

            const diceBtn = document.getElementById('roll-dice-btn');
            if (diceBtn && tiles.length > 0) {
                let isRolling = false;
                diceBtn.addEventListener('click', () => {
                    if (isRolling) return;
                    isRolling = true;
                    diceBtn.textContent = '🎲 Mengacak...';
                    tiles.forEach((t) => t.classList.remove('is-rolled'));

                    let steps = 12;
                    let current = -1;
                    const timer = setInterval(() => {
                        if (current >= 0) tiles[current].classList.remove('is-rolled');
                        current = Math.floor(Math.random() * tiles.length);
                        tiles[current].classList.add('is-rolled');
                        if (previewEl) {
                            previewEl.classList.add('is-active');
                            previewEl.textContent = 'Mengundi: ' + tiles[current].dataset.num + ' (' + tiles[current].dataset.title + ')...';
                        }
                        steps--;
                        if (steps <= 0) {
                            clearInterval(timer);
                            isRolling = false;
                            diceBtn.textContent = '🎲 Acak';
                            const chosen = tiles[current];
                            if (previewEl) {
                                previewEl.innerHTML = '';
                                const label = document.createElement('span');
                                label.textContent = 'Terpilih: ' + chosen.dataset.num + ' · ' + chosen.dataset.title;
                                const link = document.createElement('a');
                                link.className = 'preview-open-link';
                                link.href = chosen.dataset.url;
                                link.textContent = 'Buka Proyek ↗';
                                previewEl.appendChild(label);
                                previewEl.appendChild(link);
                            }
                            chosen.scrollIntoView({ behavior: 'smooth', block: 'center' });
                        }
                    }, 90);
                });
            }
        })();
    </script>
</body>
</html>
