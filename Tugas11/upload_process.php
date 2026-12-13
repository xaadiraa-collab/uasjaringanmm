<?php
require 'db.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $judul     = trim($_POST['judul'] ?? '');
    $deskripsi = trim($_POST['deskripsi'] ?? '');

    if (!isset($_FILES['gambar']) || $_FILES['gambar']['error'] !== UPLOAD_ERR_OK) {
        $errCode = $_FILES['gambar']['error'] ?? UPLOAD_ERR_NO_FILE;
        die("Gagal menerima file upload (kode error: " . (int) $errCode . "). Pastikan ukuran file tidak melebihi batas server.");
    }

    $namaFileAsli = $_FILES['gambar']['name'];
    $tmpName      = $_FILES['gambar']['tmp_name'];
    $fileSize     = (int) ($_FILES['gambar']['size'] ?? 0);
    if ($fileSize > 15 * 1024 * 1024) {
        die("Ukuran file maksimal 15 MB.");
    }

    $namaFileBaru = time() . '_' . preg_replace('/[^a-zA-Z0-9._-]/', '_', basename($namaFileAsli));
    if (t11_add_item($judul, $deskripsi, $namaFileBaru, $tmpName)) {
        header("Location: list.php?msg=uploaded");
        exit;
    }

    echo "Gagal menyimpan file upload.";
}
?>
