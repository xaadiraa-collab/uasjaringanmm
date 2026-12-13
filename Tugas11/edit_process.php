<?php
require 'db.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id        = (int) ($_POST['id'] ?? 0);
    $judul     = trim($_POST['judul'] ?? '');
    $deskripsi = trim($_POST['deskripsi'] ?? '');

    if (!empty($_FILES['gambar']['name']) && ($_FILES['gambar']['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_OK) {
        $fileSize = (int) ($_FILES['gambar']['size'] ?? 0);
        if ($fileSize > 15 * 1024 * 1024) {
            die("Ukuran file maksimal 15 MB.");
        }
        $namaFileBaru = time() . '_' . preg_replace('/[^a-zA-Z0-9._-]/', '_', basename($_FILES['gambar']['name']));
        if (t11_update_item($id, $judul, $deskripsi, $namaFileBaru, $_FILES['gambar']['tmp_name'])) {
            header("Location: list.php?msg=updated");
            exit;
        }
        die("Gagal mengupload file baru.");
    }

    if (t11_update_item($id, $judul, $deskripsi)) {
        header("Location: list.php?msg=updated");
        exit;
    }

    die("Gagal memperbarui data.");
}
?>
