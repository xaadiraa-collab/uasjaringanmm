<?php
require __DIR__ . '/koneksi.php';

$uploadDir = __DIR__ . '/uploads/';
if (!is_dir($uploadDir) && is_writable(__DIR__)) {
    @mkdir($uploadDir, 0775, true);
}

$imageExts = ['jpg', 'jpeg', 'png', 'gif', 'webp', 'svg'];
$audioExts = ['mp3', 'wav', 'ogg', 'm4a', 'flac'];
$videoExts = ['mp4', 'webm', 'mov'];
$allowedExts = array_merge($imageExts, $audioExts, $videoExts);

$flashError = '';
$flashSuccess = '';

// Handle Upload
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'upload') {
    $title = trim($_POST['title'] ?? '');
    $file = $_FILES['media_file'] ?? null;

    if ($title === '') {
        $flashError = 'Judul aset tidak boleh kosong.';
    } elseif (!$file || $file['error'] !== UPLOAD_ERR_OK) {
        $errCode = $file['error'] ?? UPLOAD_ERR_NO_FILE;
        if ($errCode === UPLOAD_ERR_INI_SIZE || $errCode === UPLOAD_ERR_FORM_SIZE) {
            $flashError = 'Ukuran file melebihi batas maksimal server.';
        } else {
            $flashError = 'Pilih file gambar, audio, atau video untuk diunggah.';
        }
    } else {
        $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        if (!in_array($ext, $allowedExts, true)) {
            $flashError = 'Format file tidak didukung. Gunakan: ' . strtoupper(implode(', ', $allowedExts)) . '.';
        } elseif ((int) $file['size'] > 15 * 1024 * 1024) {
            $flashError = 'Ukuran file maksimal 15 MB untuk penyimpanan database.';
        } else {
            $newFileName = uniqid('media_', true) . '.' . $ext;
            if (t1_add_asset($title, $newFileName, $ext, (int) $file['size'], $file['tmp_name'])) {
                header('Location: index.php?msg=uploaded');
                exit;
            }
            $flashError = 'Gagal menyimpan file upload.';
        }
    }
}

// Handle Delete
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'delete') {
    $deleteId = (int) ($_POST['id'] ?? 0);
    if ($deleteId > 0) {
        t1_delete_asset($deleteId);
    }
    header('Location: index.php?msg=deleted');
    exit;
}

if (isset($_GET['msg'])) {
    if ($_GET['msg'] === 'uploaded') {
        $flashSuccess = 'Aset multimedia berhasil diunggah dan disimpan ke database.';
    } elseif ($_GET['msg'] === 'deleted') {
        $flashSuccess = 'Aset multimedia berhasil dihapus.';
    }
}

function e($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function formatBytes(int $bytes): string
{
    if ($bytes >= 1048576) {
        return number_format($bytes / 1048576, 2) . ' MB';
    }
    if ($bytes >= 1024) {
        return number_format($bytes / 1024, 1) . ' KB';
    }
    return $bytes . ' B';
}

function getMediaKind(string $ext, array $imageExts, array $audioExts, array $videoExts): string
{
    $ext = strtolower($ext);
    if (in_array($ext, $imageExts, true)) return 'image';
    if (in_array($ext, $audioExts, true)) return 'audio';
    if (in_array($ext, $videoExts, true)) return 'video';
    return 'other';
}

$assets = t1_get_assets();

$counts = ['all' => 0, 'image' => 0, 'audio' => 0, 'video' => 0];
$totalBytes = 0;
foreach ($assets as &$asset) {
    $kind = getMediaKind($asset['file_type'], $imageExts, $audioExts, $videoExts);
    $asset['kind'] = $kind;
    $counts['all']++;
    if (isset($counts[$kind])) {
        $counts[$kind]++;
    }
    $totalBytes += (int) $asset['file_size'];
}
unset($asset);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tugas 1 — Upload Aset Multimedia</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Fredoka:wght@500;600;700&family=Plus+Jakarta+Sans:wght@500;600;700;800&display=swap" rel="stylesheet">
    <style>
        :root {
            --sky-bg: #E8F4FA;
            --card: #FFFFFF;
            --cream: #FFFDF7;
            --coral: #F26472;
            --yellow: #FCE166;
            --lime: #B3DF5C;
            --lilac: #B399D4;
            --pink: #F79AC0;
            --ink: #231F20;
            --muted: #5C5566;
            --font-display: 'Fredoka', 'Plus Jakarta Sans', sans-serif;
            --font-sans: 'Plus Jakarta Sans', -apple-system, BlinkMacSystemFont, sans-serif;
        }
        *, *::before, *::after { box-sizing: border-box; }
        body {
            margin: 0;
            min-height: 100vh;
            font-family: var(--font-sans);
            color: var(--ink);
            background-color: var(--sky-bg);
            background-image:
                linear-gradient(to right, rgba(255, 255, 255, 0.85) 1.5px, transparent 1.5px),
                linear-gradient(to bottom, rgba(255, 255, 255, 0.85) 1.5px, transparent 1.5px);
            background-size: 26px 26px;
        }
        .top-ribbon {
            height: 8px;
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
            width: min(1140px, calc(100% - 32px));
            margin: 0 auto;
        }
        .site-header {
            background: #FFFFFF;
            border-bottom: 2.5px solid var(--ink);
            position: sticky;
            top: 0;
            z-index: 40;
        }
        .topbar {
            min-height: 68px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 14px;
            flex-wrap: wrap;
            padding: 10px 0;
        }
        .header-left {
            display: flex;
            align-items: center;
            gap: 12px;
        }
        .back-btn {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 8px 14px;
            border: 2px solid var(--ink);
            border-radius: 999px;
            background: var(--yellow);
            color: var(--ink);
            font-family: var(--font-display);
            font-size: 13px;
            font-weight: 700;
            text-decoration: none;
            box-shadow: 0 3px 0 var(--ink);
            transition: transform 0.15s ease, box-shadow 0.15s ease;
        }
        .back-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 0 var(--ink);
        }
        .title-group h1 {
            margin: 0;
            font-family: var(--font-display);
            font-size: 20px;
            font-weight: 700;
            line-height: 1.15;
        }
        .title-group span {
            font-size: 12px;
            font-weight: 600;
            color: var(--muted);
        }
        .stats-bar {
            display: flex;
            align-items: center;
            gap: 8px;
            flex-wrap: wrap;
        }
        .stat-pill {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 6px 13px;
            border: 2px solid var(--ink);
            border-radius: 999px;
            background: #FFFFFF;
            font-family: var(--font-display);
            font-size: 12px;
            font-weight: 700;
            box-shadow: 0 3px 0 var(--ink);
        }
        .stat-pill strong { color: var(--coral); }

        main { padding: 28px 0 56px; }

        .alert {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            padding: 12px 16px;
            margin-bottom: 18px;
            border: 2.5px solid var(--ink);
            border-radius: 14px;
            font-size: 13px;
            font-weight: 700;
            box-shadow: 0 4px 0 rgba(35, 31, 32, 0.14);
        }
        .alert-success { background: var(--lime); }
        .alert-error { background: var(--coral); color: #FFFFFF; }
        .alert button {
            background: #FFFFFF;
            color: var(--ink);
            border: 2px solid var(--ink);
            border-radius: 50%;
            width: 26px;
            height: 26px;
            cursor: pointer;
            font-weight: 800;
        }

        .workspace-grid {
            display: grid;
            grid-template-columns: 360px minmax(0, 1fr);
            gap: 22px;
            align-items: start;
        }
        .panel {
            background: var(--card);
            border: 2.5px solid var(--ink);
            border-radius: 20px;
            box-shadow: 0 8px 0 rgba(35, 31, 32, 0.12);
            overflow: hidden;
        }
        .panel-head {
            padding: 12px 18px;
            border-bottom: 2.5px solid var(--ink);
            font-family: var(--font-display);
            font-size: 14px;
            font-weight: 700;
            display: flex;
            align-items: center;
            justify-content: space-between;
        }
        .panel-head.is-coral { background: var(--coral); color: #FFFFFF; }
        .panel-head.is-lime { background: var(--lime); color: var(--ink); }
        .panel-body { padding: 18px; }

        .field { margin-bottom: 14px; }
        .field label {
            display: block;
            margin-bottom: 6px;
            font-family: var(--font-display);
            font-size: 13px;
            font-weight: 700;
        }
        .field input[type="text"] {
            width: 100%;
            padding: 10px 14px;
            border: 2px solid var(--ink);
            border-radius: 12px;
            font: inherit;
            font-size: 13px;
            font-weight: 600;
            background: var(--cream);
            outline: none;
        }
        .field input[type="text"]:focus {
            background: #FFFFFF;
            box-shadow: 0 0 0 3px rgba(252, 225, 102, 0.65);
        }

        .dropzone {
            position: relative;
            padding: 22px 14px;
            text-align: center;
            background: var(--cream);
            border: 2.5px dashed var(--ink);
            border-radius: 16px;
            cursor: pointer;
            transition: background-color 0.18s ease, transform 0.18s ease;
        }
        .dropzone:hover, .dropzone.is-dragover {
            background: #FFF7D6;
            transform: translateY(-1px);
        }
        .dropzone input[type="file"] {
            position: absolute;
            inset: 0;
            opacity: 0;
            cursor: pointer;
        }
        .drop-icon { font-size: 32px; display: block; margin-bottom: 6px; }
        .drop-title {
            font-family: var(--font-display);
            font-size: 14px;
            font-weight: 700;
            margin-bottom: 4px;
        }
        .drop-sub { font-size: 11px; font-weight: 600; color: var(--muted); }
        .selected-file {
            margin-top: 10px;
            padding: 6px 10px;
            background: #FFFFFF;
            border: 2px solid var(--ink);
            border-radius: 10px;
            font-size: 12px;
            font-weight: 700;
            display: none;
            word-break: break-all;
        }
        .preview-box {
            margin-top: 12px;
            display: none;
            border: 2px solid var(--ink);
            border-radius: 12px;
            overflow: hidden;
            background: #FFFFFF;
            padding: 8px;
            text-align: center;
        }
        .preview-box img {
            max-width: 100%;
            max-height: 180px;
            border-radius: 8px;
            object-fit: contain;
        }

        .submit-btn {
            width: 100%;
            margin-top: 6px;
            padding: 12px 18px;
            border: 2.5px solid var(--ink);
            border-radius: 999px;
            background: var(--yellow);
            color: var(--ink);
            font-family: var(--font-display);
            font-size: 14px;
            font-weight: 700;
            cursor: pointer;
            box-shadow: 0 4px 0 var(--ink);
            transition: transform 0.15s ease, box-shadow 0.15s ease;
        }
        .submit-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 0 var(--ink);
        }
        .submit-btn:active {
            transform: translateY(1px);
            box-shadow: 0 2px 0 var(--ink);
        }

        .toolbar {
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 16px;
        }
        .filter-group {
            display: flex;
            flex-wrap: wrap;
            gap: 6px;
        }
        .filter-btn {
            padding: 6px 12px;
            border: 2px solid var(--ink);
            border-radius: 999px;
            background: #FFFFFF;
            color: var(--ink);
            font-family: var(--font-display);
            font-size: 12px;
            font-weight: 700;
            cursor: pointer;
        }
        .filter-btn.active {
            background: var(--ink);
            color: #FFFFFF;
        }
        .search-input {
            flex: 1;
            min-width: 180px;
            max-width: 240px;
            padding: 7px 14px;
            border: 2px solid var(--ink);
            border-radius: 999px;
            font: inherit;
            font-size: 12px;
            font-weight: 600;
            background: var(--cream);
            outline: none;
        }

        .asset-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(230px, 1fr));
            gap: 14px;
        }
        .asset-card {
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            background: var(--cream);
            border: 2px solid var(--ink);
            border-radius: 16px;
            overflow: hidden;
            box-shadow: 0 4px 0 rgba(35, 31, 32, 0.12);
            transition: transform 0.18s ease;
        }
        .asset-card:hover { transform: translateY(-3px); }
        .asset-media {
            height: 160px;
            background: #FFFFFF;
            border-bottom: 2px solid var(--ink);
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 8px;
            position: relative;
        }
        .asset-media img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            border-radius: 10px;
            cursor: zoom-in;
        }
        .asset-media audio {
            width: 100%;
        }
        .asset-media video {
            width: 100%;
            height: 100%;
            object-fit: cover;
            border-radius: 10px;
        }
        .ext-badge {
            position: absolute;
            top: 10px;
            left: 10px;
            padding: 2px 8px;
            border: 2px solid var(--ink);
            border-radius: 999px;
            background: var(--yellow);
            font-family: var(--font-display);
            font-size: 10px;
            font-weight: 700;
            text-transform: uppercase;
        }
        .asset-body {
            padding: 12px;
            flex: 1;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            gap: 10px;
        }
        .asset-title {
            margin: 0 0 4px;
            font-family: var(--font-display);
            font-size: 15px;
            font-weight: 700;
            word-break: break-word;
        }
        .asset-meta {
            font-size: 11px;
            font-weight: 600;
            color: var(--muted);
        }
        .asset-actions {
            display: flex;
            gap: 8px;
        }
        .btn-sm {
            flex: 1;
            padding: 6px 10px;
            border: 2px solid var(--ink);
            border-radius: 10px;
            font-family: var(--font-display);
            font-size: 11px;
            font-weight: 700;
            text-align: center;
            text-decoration: none;
            cursor: pointer;
        }
        .btn-dl { background: #FFFFFF; color: var(--ink); }
        .btn-dl:hover { background: var(--lime); }
        .btn-del { background: var(--coral); color: #FFFFFF; width: 100%; }
        .btn-del:hover { filter: brightness(0.95); }

        .empty-box {
            padding: 40px 18px;
            text-align: center;
            border: 2px dashed var(--ink);
            border-radius: 16px;
            background: var(--cream);
            font-family: var(--font-display);
            color: var(--muted);
        }

        .lightbox {
            position: fixed;
            inset: 0;
            background: rgba(35, 31, 32, 0.78);
            display: none;
            align-items: center;
            justify-content: center;
            padding: 20px;
            z-index: 100;
        }
        .lightbox.is-open { display: flex; }
        .lightbox-card {
            max-width: min(860px, 95vw);
            max-height: 90vh;
            background: #FFFFFF;
            border: 3px solid var(--ink);
            border-radius: 18px;
            padding: 14px;
            display: flex;
            flex-direction: column;
            gap: 10px;
        }
        .lightbox-head {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            font-family: var(--font-display);
            font-weight: 700;
        }
        .lightbox-card img {
            max-width: 100%;
            max-height: 75vh;
            object-fit: contain;
            border-radius: 10px;
        }

        @media (max-width: 900px) {
            .workspace-grid { grid-template-columns: 1fr; }
        }
    </style>
</head>
<body>
    <div class="top-ribbon" aria-hidden="true"></div>

    <header class="site-header">
        <div class="shell topbar">
            <div class="header-left">
                <a class="back-btn" href="../index.php">← Kembali ke Katalog</a>
                <div class="title-group">
                    <h1>Tugas 1 · Upload Aset Multimedia</h1>
                    <span><?= ($pdo instanceof PDO) ? ('PHP · MySQL PDO (' . e($dbname) . '.assets)') : 'PHP · Penyimpanan Lokal (Tanpa MySQL)'; ?></span>
                </div>
            </div>
            <div class="stats-bar">
                <span class="stat-pill">📦 <strong><?= $counts['all']; ?></strong> Total Aset</span>
                <span class="stat-pill">💾 <strong><?= e(formatBytes($totalBytes)); ?></strong></span>
            </div>
        </div>
    </header>

    <main class="shell">
        <?php if ($flashSuccess !== ''): ?>
            <div class="alert alert-success" role="status">
                <span>✔ <?= e($flashSuccess); ?></span>
                <button type="button" onclick="this.parentElement.remove()" aria-label="Tutup">×</button>
            </div>
        <?php endif; ?>

        <?php if ($flashError !== ''): ?>
            <div class="alert alert-error" role="alert">
                <span>⚠ <?= e($flashError); ?></span>
                <button type="button" onclick="this.parentElement.remove()" aria-label="Tutup">×</button>
            </div>
        <?php endif; ?>

        <div class="workspace-grid">
            <!-- Form Upload -->
            <section class="panel">
                <div class="panel-head is-coral">
                    <span>⬆ Unggah Aset Baru</span>
                    <span>Max Server</span>
                </div>
                <div class="panel-body">
                    <form method="post" enctype="multipart/form-data" id="upload-form">
                        <input type="hidden" name="action" value="upload">
                        <div class="field">
                            <label for="title">Judul Aset</label>
                            <input type="text" id="title" name="title" placeholder="Contoh: Banner Game Retro" required>
                        </div>
                        <div class="field">
                            <label for="media_file">Pilih File Multimedia</label>
                            <div class="dropzone" id="dropzone">
                                <input type="file" id="media_file" name="media_file" accept="image/*,audio/*,video/*" required>
                                <span class="drop-icon">🖼️</span>
                                <div class="drop-title">Klik atau seret file ke sini</div>
                                <div class="drop-sub">Mendukung PNG, JPG, GIF, WEBP, SVG, MP3, WAV, OGG, MP4</div>
                                <div class="selected-file" id="selected-file"></div>
                            </div>
                            <div class="preview-box" id="preview-box"></div>
                        </div>
                        <button type="submit" class="submit-btn">Simpan ke Server &amp; Database</button>
                    </form>
                </div>
            </section>

            <!-- Daftar Aset -->
            <section class="panel">
                <div class="panel-head is-lime">
                    <span>▤ Daftar Aset Tersimpan</span>
                    <span><?= $counts['all']; ?> Item</span>
                </div>
                <div class="panel-body">
                    <div class="toolbar">
                        <div class="filter-group" id="filter-group">
                            <button type="button" class="filter-btn active" data-filter="all">Semua (<?= $counts['all']; ?>)</button>
                            <button type="button" class="filter-btn" data-filter="image">Gambar (<?= $counts['image']; ?>)</button>
                            <button type="button" class="filter-btn" data-filter="audio">Audio (<?= $counts['audio']; ?>)</button>
                            <button type="button" class="filter-btn" data-filter="video">Video (<?= $counts['video']; ?>)</button>
                        </div>
                        <input type="search" class="search-input" id="asset-search" placeholder="Cari judul aset...">
                    </div>

                    <?php if (empty($assets)): ?>
                        <div class="empty-box">
                            Belum ada aset di database. Yuk unggah gambar atau audio pertamamu di sebelah kiri!
                        </div>
                    <?php else: ?>
                        <div class="asset-grid" id="asset-grid">
                            <?php foreach ($assets as $item):
                                $onDisk = is_file($uploadDir . basename($item['file_name']));
                                $hasFile = ($onDisk || t1_resolve_file_path($item['file_name']) !== null || !empty($item['has_blob']));
                                $fileUrl = $onDisk
                                    ? ('uploads/' . rawurlencode($item['file_name']))
                                    : ('file.php?id=' . (int) $item['id']);
                                $downloadUrl = $onDisk
                                    ? $fileUrl
                                    : ('file.php?id=' . (int) $item['id'] . '&download=1');
                                $kind = $item['kind'];
                            ?>
                                <article class="asset-card" data-kind="<?= e($kind); ?>" data-title="<?= e(strtolower($item['title'] . ' ' . $item['file_name'])); ?>">
                                    <div class="asset-media">
                                        <span class="ext-badge"><?= e($item['file_type']); ?></span>
                                        <?php if (!$hasFile): ?>
                                            <span style="font-size: 12px; font-weight: 700; color: var(--muted);">File tidak ditemukan</span>
                                        <?php elseif ($kind === 'image'): ?>
                                            <img src="<?= e($fileUrl); ?>" alt="<?= e($item['title']); ?>" loading="lazy" data-src="<?= e($fileUrl); ?>" data-title="<?= e($item['title']); ?>" onclick="openLightbox(this.dataset.src, this.dataset.title)">
                                        <?php elseif ($kind === 'audio'): ?>
                                            <audio controls preload="metadata" src="<?= e($fileUrl); ?>"></audio>
                                        <?php elseif ($kind === 'video'): ?>
                                            <video controls preload="metadata" src="<?= e($fileUrl); ?>"></video>
                                        <?php else: ?>
                                            <span style="font-size: 38px;">📄</span>
                                        <?php endif; ?>
                                    </div>
                                    <div class="asset-body">
                                        <div>
                                            <h2 class="asset-title"><?= e($item['title']); ?></h2>
                                            <div class="asset-meta">
                                                <?= e(formatBytes((int) $item['file_size'])); ?> · <?= e(date('d M Y, H:i', strtotime($item['upload_date']))); ?>
                                            </div>
                                        </div>
                                        <div class="asset-actions">
                                            <a class="btn-sm btn-dl" href="<?= e($downloadUrl); ?>" download>⬇ Unduh</a>
                                            <form method="post" style="flex: 1; margin: 0;" onsubmit="return confirm('Hapus aset <?= e($item['title']); ?>?');">
                                                <input type="hidden" name="action" value="delete">
                                                <input type="hidden" name="id" value="<?= (int) $item['id']; ?>">
                                                <button type="submit" class="btn-sm btn-del">🗑 Hapus</button>
                                            </form>
                                        </div>
                                    </div>
                                </article>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </section>
        </div>
    </main>

    <div class="lightbox" id="lightbox" onclick="if (event.target === this) closeLightbox();">
        <div class="lightbox-card">
            <div class="lightbox-head">
                <span id="lightbox-title">Pratinjau Aset</span>
                <button type="button" class="filter-btn" onclick="closeLightbox()">Tutup ✕</button>
            </div>
            <img id="lightbox-img" src="" alt="">
        </div>
    </div>

    <script>
        const fileInput = document.getElementById('media_file');
        const dropzone = document.getElementById('dropzone');
        const selectedFileEl = document.getElementById('selected-file');
        const previewBox = document.getElementById('preview-box');

        function handleFilePreview(file) {
            if (!file) return;
            selectedFileEl.style.display = 'block';
            selectedFileEl.textContent = file.name + ' (' + Math.round(file.size / 1024) + ' KB)';
            previewBox.innerHTML = '';
            previewBox.style.display = 'none';

            if (file.type.startsWith('image/')) {
                const img = document.createElement('img');
                img.src = URL.createObjectURL(file);
                img.onload = () => URL.revokeObjectURL(img.src);
                previewBox.appendChild(img);
                previewBox.style.display = 'block';
            } else if (file.type.startsWith('audio/')) {
                const audio = document.createElement('audio');
                audio.controls = true;
                audio.style.width = '100%';
                audio.src = URL.createObjectURL(file);
                previewBox.appendChild(audio);
                previewBox.style.display = 'block';
            }
        }

        if (fileInput) {
            fileInput.addEventListener('change', (e) => handleFilePreview(e.target.files[0]));
        }
        if (dropzone) {
            ['dragenter', 'dragover'].forEach((ev) => {
                dropzone.addEventListener(ev, (e) => {
                    e.preventDefault();
                    dropzone.classList.add('is-dragover');
                });
            });
            ['dragleave', 'drop'].forEach((ev) => {
                dropzone.addEventListener(ev, (e) => {
                    e.preventDefault();
                    dropzone.classList.remove('is-dragover');
                });
            });
        }

        // Filter & Search (dinamis agar mendukung item dari IndexedDB juga)
        let activeFilter = 'all';
        const filterBtns = document.querySelectorAll('#filter-group .filter-btn');
        const searchInput = document.getElementById('asset-search');

        function applyFilters() {
            const q = (searchInput ? searchInput.value : '').trim().toLowerCase();
            document.querySelectorAll('.asset-card').forEach((card) => {
                const matchKind = activeFilter === 'all' || card.dataset.kind === activeFilter;
                const matchText = q === '' || (card.dataset.title || '').includes(q);
                card.style.display = (matchKind && matchText) ? '' : 'none';
            });
        }

        filterBtns.forEach((btn) => {
            btn.addEventListener('click', () => {
                filterBtns.forEach((b) => b.classList.remove('active'));
                btn.classList.add('active');
                activeFilter = btn.dataset.filter;
                applyFilters();
            });
        });

        if (searchInput) {
            searchInput.addEventListener('input', applyFilters);
        }

        function openLightbox(src, title) {
            document.getElementById('lightbox-img').src = src;
            document.getElementById('lightbox-title').textContent = title;
            document.getElementById('lightbox').classList.add('is-open');
        }
        function closeLightbox() {
            document.getElementById('lightbox').classList.remove('is-open');
        }
        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape') closeLightbox();
        });

        // ==========================================================
        // Mode Tanpa MySQL (Vercel): Simpan upload di IndexedDB Browser
        // ==========================================================
        const T1_USE_LOCAL_DB = <?= !($pdo instanceof PDO) ? 'true' : 'false'; ?>;
        if (T1_USE_LOCAL_DB && window.indexedDB) {
            const DB_NAME = 'jaringanmm_t1_db';
            const STORE_NAME = 'assets';
            const DELETED_KEY = 'jaringanmm_t1_deleted';

            function openLocalDB() {
                return new Promise((resolve, reject) => {
                    const req = indexedDB.open(DB_NAME, 1);
                    req.onupgradeneeded = () => {
                        const db = req.result;
                        if (!db.objectStoreNames.contains(STORE_NAME)) {
                            db.createObjectStore(STORE_NAME, { keyPath: 'id' });
                        }
                    };
                    req.onsuccess = () => resolve(req.result);
                    req.onerror = () => reject(req.error);
                });
            }

            async function getAllLocalAssets() {
                const db = await openLocalDB();
                return new Promise((resolve, reject) => {
                    const tx = db.transaction(STORE_NAME, 'readonly');
                    const req = tx.objectStore(STORE_NAME).getAll();
                    req.onsuccess = () => {
                        const list = Array.isArray(req.result) ? req.result : [];
                        list.sort((a, b) => Number(b.id) - Number(a.id));
                        resolve(list);
                    };
                    req.onerror = () => reject(req.error);
                });
            }

            async function saveLocalAsset(record) {
                const db = await openLocalDB();
                return new Promise((resolve, reject) => {
                    const tx = db.transaction(STORE_NAME, 'readwrite');
                    tx.objectStore(STORE_NAME).put(record);
                    tx.oncomplete = () => resolve();
                    tx.onerror = () => reject(tx.error);
                });
            }

            async function deleteLocalAsset(id) {
                const db = await openLocalDB();
                return new Promise((resolve, reject) => {
                    const tx = db.transaction(STORE_NAME, 'readwrite');
                    tx.objectStore(STORE_NAME).delete(id);
                    tx.oncomplete = () => resolve();
                    tx.onerror = () => reject(tx.error);
                });
            }

            function getDeletedBundled() {
                try {
                    return JSON.parse(localStorage.getItem(DELETED_KEY) || '[]');
                } catch {
                    return [];
                }
            }

            function markBundledDeleted(fileName) {
                const arr = getDeletedBundled();
                if (!arr.includes(fileName)) {
                    arr.push(fileName);
                    localStorage.setItem(DELETED_KEY, JSON.stringify(arr));
                }
            }

            function getKindByExt(ext) {
                ext = (ext || '').toLowerCase();
                if (['jpg', 'jpeg', 'png', 'gif', 'webp', 'svg'].includes(ext)) return 'image';
                if (['mp3', 'wav', 'ogg', 'm4a', 'flac'].includes(ext)) return 'audio';
                if (['mp4', 'webm', 'mov'].includes(ext)) return 'video';
                return 'other';
            }

            function fmtBytes(bytes) {
                if (bytes >= 1048576) return (bytes / 1048576).toFixed(2) + ' MB';
                if (bytes >= 1024) return (bytes / 1024).toFixed(1) + ' KB';
                return bytes + ' B';
            }

            const uploadForm = document.getElementById('upload-form');
            if (uploadForm) {
                uploadForm.addEventListener('submit', async (e) => {
                    e.preventDefault();
                    const titleEl = document.getElementById('title');
                    const title = (titleEl ? titleEl.value : '').trim();
                    const file = fileInput && fileInput.files ? fileInput.files[0] : null;
                    if (!title || !file) {
                        alert('Isi judul dan pilih file terlebih dahulu.');
                        return;
                    }
                    const ext = (file.name.split('.').pop() || '').toLowerCase();
                    const allowed = ['jpg', 'jpeg', 'png', 'gif', 'webp', 'svg', 'mp3', 'wav', 'ogg', 'm4a', 'flac', 'mp4', 'webm', 'mov'];
                    if (!allowed.includes(ext)) {
                        alert('Format file tidak didukung.');
                        return;
                    }
                    try {
                        await saveLocalAsset({
                            id: Date.now(),
                            title: title,
                            file_name: file.name,
                            file_type: ext,
                            file_size: file.size,
                            upload_date: new Date().toLocaleString('id-ID', { day: '2-digit', month: 'short', year: 'numeric', hour: '2-digit', minute: '2-digit' }),
                            kind: getKindByExt(ext),
                            blob: file
                        });
                        window.location.href = 'index.php?msg=uploaded';
                    } catch (err) {
                        alert('Gagal menyimpan aset ke browser: ' + (err && err.message ? err.message : err));
                    }
                });
            }

            (async function hydrateLocalAssets() {
                const deleted = getDeletedBundled();
                document.querySelectorAll('.asset-card').forEach((card) => {
                    const dl = card.querySelector('.btn-dl');
                    const href = dl ? dl.getAttribute('href') : '';
                    const fname = decodeURIComponent((href || '').split('/').pop().split('?')[0]);
                    if (deleted.includes(fname)) {
                        card.remove();
                    } else {
                        const delForm = card.querySelector('form');
                        if (delForm) {
                            delForm.onsubmit = (e) => {
                                e.preventDefault();
                                const t = card.querySelector('.asset-title')?.textContent || 'aset';
                                if (!confirm('Hapus aset ' + t + '?')) return false;
                                markBundledDeleted(fname);
                                window.location.href = 'index.php?msg=deleted';
                                return false;
                            };
                        }
                    }
                });

                const localItems = await getAllLocalAssets();
                const listPanelBody = document.querySelectorAll('.panel-body')[1];
                let grid = document.getElementById('asset-grid');
                if (!grid && localItems.length > 0 && listPanelBody) {
                    const emptyBox = listPanelBody.querySelector('.empty-box');
                    if (emptyBox) emptyBox.remove();
                    grid = document.createElement('div');
                    grid.className = 'asset-grid';
                    grid.id = 'asset-grid';
                    listPanelBody.appendChild(grid);
                }

                if (grid && localItems.length > 0) {
                    const frag = document.createDocumentFragment();
                    localItems.forEach((item) => {
                        const url = URL.createObjectURL(item.blob);
                        const card = document.createElement('article');
                        card.className = 'asset-card';
                        card.dataset.kind = item.kind;
                        card.dataset.title = (item.title + ' ' + item.file_name).toLowerCase();
                        card.dataset.size = String(item.file_size || 0);

                        const mediaDiv = document.createElement('div');
                        mediaDiv.className = 'asset-media';
                        const badge = document.createElement('span');
                        badge.className = 'ext-badge';
                        badge.textContent = item.file_type;
                        mediaDiv.appendChild(badge);

                        if (item.kind === 'image') {
                            const img = document.createElement('img');
                            img.src = url;
                            img.alt = item.title;
                            img.onclick = () => openLightbox(url, item.title);
                            mediaDiv.appendChild(img);
                        } else if (item.kind === 'audio') {
                            const audio = document.createElement('audio');
                            audio.controls = true;
                            audio.src = url;
                            mediaDiv.appendChild(audio);
                        } else if (item.kind === 'video') {
                            const video = document.createElement('video');
                            video.controls = true;
                            video.src = url;
                            mediaDiv.appendChild(video);
                        } else {
                            const span = document.createElement('span');
                            span.style.fontSize = '38px';
                            span.textContent = '📄';
                            mediaDiv.appendChild(span);
                        }

                        const bodyDiv = document.createElement('div');
                        bodyDiv.className = 'asset-body';
                        const infoDiv = document.createElement('div');
                        const h2 = document.createElement('h2');
                        h2.className = 'asset-title';
                        h2.textContent = item.title;
                        const metaDiv = document.createElement('div');
                        metaDiv.className = 'asset-meta';
                        metaDiv.textContent = fmtBytes(item.file_size) + ' · ' + item.upload_date;
                        infoDiv.appendChild(h2);
                        infoDiv.appendChild(metaDiv);

                        const actionsDiv = document.createElement('div');
                        actionsDiv.className = 'asset-actions';
                        const dlLink = document.createElement('a');
                        dlLink.className = 'btn-sm btn-dl';
                        dlLink.href = url;
                        dlLink.download = item.file_name;
                        dlLink.textContent = '⬇ Unduh';

                        const delBtn = document.createElement('button');
                        delBtn.type = 'button';
                        delBtn.className = 'btn-sm btn-del';
                        delBtn.style.flex = '1';
                        delBtn.textContent = '🗑 Hapus';
                        delBtn.onclick = async () => {
                            if (!confirm('Hapus aset ' + item.title + '?')) return;
                            await deleteLocalAsset(item.id);
                            window.location.href = 'index.php?msg=deleted';
                        };

                        actionsDiv.appendChild(dlLink);
                        actionsDiv.appendChild(delBtn);
                        bodyDiv.appendChild(infoDiv);
                        bodyDiv.appendChild(actionsDiv);
                        card.appendChild(mediaDiv);
                        card.appendChild(bodyDiv);
                        frag.appendChild(card);
                    });
                    grid.prepend(frag);
                }

                // Perbarui hitungan statistik & filter
                const allCards = Array.from(document.querySelectorAll('.asset-card'));
                const counts = { all: allCards.length, image: 0, audio: 0, video: 0 };
                let totalSz = 0;
                allCards.forEach((c) => {
                    if (counts[c.dataset.kind] !== undefined) counts[c.dataset.kind]++;
                    if (c.dataset.size) totalSz += Number(c.dataset.size);
                });
                const statPills = document.querySelectorAll('.stat-pill strong');
                if (statPills[0]) statPills[0].textContent = String(counts.all);
                if (statPills[1] && localItems.length > 0) {
                    // Tambahkan ukuran lokal ke ukuran bawaan yang masih tampil
                    const bundledSizeText = statPills[1].textContent || '';
                    if (deleted.length === 0 && bundledSizeText.includes('MB')) {
                        const baseBytes = parseFloat(bundledSizeText) * 1048576;
                        statPills[1].textContent = fmtBytes(baseBytes + totalSz);
                    }
                }
                const panelHeadCount = document.querySelector('.panel-head.is-lime span:last-child');
                if (panelHeadCount) panelHeadCount.textContent = counts.all + ' Item';
                filterBtns.forEach((btn) => {
                    const f = btn.dataset.filter;
                    const labels = { all: 'Semua', image: 'Gambar', audio: 'Audio', video: 'Video' };
                    if (labels[f]) btn.textContent = labels[f] + ' (' + (counts[f] || 0) + ')';
                });
                applyFilters();
            })();
        }
    </script>
</body>
</html>
