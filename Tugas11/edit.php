<?php
require 'db.php';

$isLocalEdit = (!($conn instanceof mysqli) && isset($_GET['local_id']));
$id = isset($_GET['id']) ? (int) $_GET['id'] : 0;
$data = (!$isLocalEdit && $id > 0) ? t11_find_item($id) : null;

if ($isLocalEdit) {
    $data = ['id' => 0, 'judul' => '', 'deskripsi' => '', 'gambar' => 'Memuat...'];
} elseif (!$data) {
    die("Data tidak ditemukan. <a href='list.php'>Kembali</a>");
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Aset - MediaVault</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <div class="container form-wrapper">
        <div class="form-card">
            <div class="form-header">
                <h2>Edit Aset Multimedia</h2>
                <p>File saat ini: <strong><?= htmlspecialchars($data['gambar']) ?></strong></p>
            </div>

            <form action="edit_process.php" method="POST" enctype="multipart/form-data">
                <input type="hidden" name="id" value="<?= $data['id'] ?>">
                <input type="hidden" name="gambar_lama" value="<?= htmlspecialchars($data['gambar']) ?>">

                <div class="form-group">
                    <label for="judul">Judul Aset</label>
                    <input type="text" id="judul" name="judul" value="<?= htmlspecialchars($data['judul']) ?>" required>
                </div>

                <div class="form-group">
                    <label for="deskripsi">Deskripsi</label>
                    <textarea id="deskripsi" name="deskripsi" rows="3"><?= htmlspecialchars($data['deskripsi']) ?></textarea>
                </div>

                <div class="form-group">
                    <label for="gambar">Ganti File (Biarkan kosong jika tidak ingin mengganti)</label>
                    <input type="file" id="gambar" name="gambar" onchange="previewMedia(event)">
                    <div id="previewContainer" class="preview-container"></div>
                </div>

                <div class="form-actions">
                    <a href="list.php" class="btn btn-secondary">Batal</a>
                    <button type="submit" class="btn btn-primary">Simpan Perubahan</button>
                </div>
            </form>
        </div>
    </div>
    <script>window.T11_LOCAL_MODE = <?= !($conn instanceof mysqli) ? 'true' : 'false'; ?>;</script>
    <script src="ui.js"></script>
</body>
</html>
