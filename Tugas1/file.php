<?php
require __DIR__ . '/koneksi.php';

$id = isset($_GET['id']) ? (int) $_GET['id'] : 0;
if ($id <= 0) {
    http_response_code(400);
    exit('ID tidak valid.');
}

$row = t1_find_asset($id);
if (!$row) {
    http_response_code(404);
    exit('Aset tidak ditemukan.');
}

$mimeMap = [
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
];

$ext = strtolower($row['file_type'] ?: pathinfo($row['file_name'], PATHINFO_EXTENSION));
$mime = $mimeMap[$ext] ?? 'application/octet-stream';
$diskFile = t1_resolve_file_path($row['file_name']);

if (!empty($_GET['download'])) {
    header('Content-Disposition: attachment; filename="' . basename($row['file_name']) . '"');
}

if ($diskFile !== null) {
    header('Content-Type: ' . $mime);
    header('Content-Length: ' . filesize($diskFile));
    header('Cache-Control: public, max-age=86400');
    readfile($diskFile);
    exit;
}

if (!empty($row['file_data'])) {
    header('Content-Type: ' . $mime);
    header('Content-Length: ' . strlen($row['file_data']));
    header('Cache-Control: public, max-age=86400');
    echo $row['file_data'];
    exit;
}

http_response_code(404);
exit('File tidak tersedia.');
