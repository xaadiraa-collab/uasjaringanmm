<?php
require 'db.php';
$rawItems = t11_get_items();

$items = [];
$counts = ['all' => 0, 'image' => 0, 'video' => 0, 'audio' => 0, 'other' => 0];

function getMediaType($filename) {
    $ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
    if (in_array($ext, ['jpg', 'jpeg', 'png', 'gif', 'webp', 'svg'])) return 'image';
    if (in_array($ext, ['mp4', 'webm', 'mov', 'mkv'])) return 'video';
    if (in_array($ext, ['mp3', 'wav', 'ogg', 'm4a', 'flac'])) return 'audio';
    return 'other';
}

foreach ($rawItems as $row) {
    $type = getMediaType($row['gambar']);
    $row['type'] = $type;
    $row['ext']  = strtoupper(pathinfo($row['gambar'], PATHINFO_EXTENSION));
    $items[] = $row;
    $counts['all']++;
    $counts[$type]++;
}

$msg = $_GET['msg'] ?? '';
$notifText = '';
if ($msg === 'uploaded') $notifText = 'File multimedia berhasil diunggah.';
elseif ($msg === 'updated') $notifText = 'Data multimedia berhasil diperbarui.';
elseif ($msg === 'deleted') $notifText = 'File multimedia berhasil dihapus.';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>MediaVault - Library Multimedia</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <div class="container">
        <header class="hero-header">
            <div class="brand">
                <div class="brand-icon">▶</div>
                <div>
                    <span class="badge-top">MANAJEMEN ASET DIGITAL</span>
                    <h1>MediaVault Studio</h1>
                    <p>Kelola, cari, dan pratinjau koleksi gambar, video, audio, dan dokumen dalam satu tempat.</p>
                </div>
            </div>
            <div class="header-actions">
                <a href="../index.php" class="btn btn-secondary">← Katalog</a>
                <button id="themeToggle" class="btn-icon" title="Ganti Tema">🌙</button>
                <a href="upload.php" class="btn btn-primary">+ Upload Baru</a>
            </div>
        </header>

        <?php if ($notifText): ?>
            <div class="alert-success" id="alertBox">
                <span>✔ <?= $notifText ?></span>
                <button onclick="this.parentElement.remove()">×</button>
            </div>
        <?php endif; ?>

        <section class="toolbar">
            <div class="search-box">
                <input type="text" id="searchInput" placeholder="Cari judul atau deskripsi...">
            </div>
            <div class="filter-pills">
                <button class="pill active" data-filter="all">Semua (<?= $counts['all'] ?>)</button>
                <button class="pill" data-filter="image">Gambar (<?= $counts['image'] ?>)</button>
                <button class="pill" data-filter="video">Video (<?= $counts['video'] ?>)</button>
                <button class="pill" data-filter="audio">Audio (<?= $counts['audio'] ?>)</button>
                <button class="pill" data-filter="other">Lainnya (<?= $counts['other'] ?>)</button>
            </div>
        </section>

        <main class="grid" id="mediaGrid">
            <?php if (count($items) > 0): ?>
                <?php foreach ($items as $row):
                    $onDisk = is_file(__DIR__ . '/uploads/' . basename($row['gambar']));
                    $mediaUrl = $onDisk
                        ? ('uploads/' . rawurlencode($row['gambar']))
                        : ('file.php?id=' . (int) $row['id']);
                ?>
                    <article class="card" 
                             data-type="<?= $row['type'] ?>" 
                             data-title="<?= strtolower(htmlspecialchars($row['judul'])) ?>" 
                             data-desc="<?= strtolower(htmlspecialchars($row['deskripsi'])) ?>">
                        
                        <div class="media-wrapper">
                            <span class="ext-badge badge-<?= $row['type'] ?>"><?= $row['ext'] ?: 'FILE' ?></span>
                            
                            <?php if ($row['type'] === 'image'): ?>
                                <img src="<?= htmlspecialchars($mediaUrl) ?>" alt="<?= htmlspecialchars($row['judul']) ?>" loading="lazy">
                            <?php elseif ($row['type'] === 'video'): ?>
                                <video controls preload="metadata">
                                    <source src="<?= htmlspecialchars($mediaUrl) ?>">
                                </video>
                            <?php elseif ($row['type'] === 'audio'): ?>
                                <div class="audio-box">
                                    <div class="audio-icon">🎵</div>
                                    <audio controls>
                                        <source src="<?= htmlspecialchars($mediaUrl) ?>">
                                    </audio>
                                </div>
                            <?php else: ?>
                                <div class="file-box">
                                    <div class="file-icon">📄</div>
                                    <span>Dokumen / File</span>
                                </div>
                            <?php endif; ?>
                        </div>

                        <div class="card-body">
                            <h3><?= htmlspecialchars($row['judul']) ?></h3>
                            <p class="desc"><?= $row['deskripsi'] ? nl2br(htmlspecialchars($row['deskripsi'])) : '<em>Tanpa deskripsi.</em>' ?></p>
                            <span class="date">Upload: <?= $row['created_at'] ?></span>
                            
                            <div class="card-actions">
                                <a href="edit.php?id=<?= $row['id'] ?>" class="btn btn-sm btn-edit">Edit</a>
                                <a href="delete.php?id=<?= $row['id'] ?>" class="btn btn-sm btn-delete" onclick="return confirmDelete()">Hapus</a>
                                <a href="<?= htmlspecialchars($mediaUrl) ?>" target="_blank" class="btn btn-sm btn-open">Buka ↗</a>
                            </div>
                        </div>
                    </article>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="empty-state">
                    <p>Belum ada aset multimedia. Klik <strong>+ Upload Baru</strong> untuk memulai.</p>
                </div>
            <?php endif; ?>
        </main>
    </div>

    <script>window.T11_LOCAL_MODE = <?= !($conn instanceof mysqli) ? 'true' : 'false'; ?>;</script>
    <script src="ui.js"></script>
</body>
</html>