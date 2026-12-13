<?php require 'db.php'; ?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Upload Baru - MediaVault</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <div class="container form-wrapper">
        <div class="form-card">
            <div class="form-header">
                <h2>Upload Aset Multimedia</h2>
                <p>Mendukung Gambar (JPG/PNG), Video (MP4/WEBM), Audio (MP3/WAV), dan file lainnya.</p>
            </div>

            <form action="upload_process.php" method="POST" enctype="multipart/form-data">
                <div class="form-group">
                    <label for="judul">Judul Aset</label>
                    <input type="text" id="judul" name="judul" placeholder="Contoh: Podcast Episode 1" required>
                </div>

                <div class="form-group">
                    <label for="deskripsi">Deskripsi (Opsional)</label>
                    <textarea id="deskripsi" name="deskripsi" rows="3" placeholder="Tambahkan catatan singkat..."></textarea>
                </div>

                <div class="form-group">
                    <label for="gambar">Pilih File Multimedia</label>
                    <input type="file" id="gambar" name="gambar" required onchange="previewMedia(event)">
                    <div id="previewContainer" class="preview-container"></div>
                </div>

                <div class="form-actions">
                    <a href="list.php" class="btn btn-secondary">Kembali</a>
                    <button type="submit" class="btn btn-primary">Upload Sekarang</button>
                </div>
            </form>
        </div>
    </div>
    <script>window.T11_LOCAL_MODE = <?= !($conn instanceof mysqli) ? 'true' : 'false'; ?>;</script>
    <script src="ui.js"></script>
</body>
</html>
