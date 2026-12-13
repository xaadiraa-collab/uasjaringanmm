<?php
$text_to_speak = "";
$audio_base64 = "";
$message = "";
$status = "";

$flashcards = [
    "Selamat datang di praktikum Jaringan Cerdas Multimedia berbasis PHP.",
    "Kecerdasan buatan mampu mengubah teks menjadi suara secara otomatis.",
    "PHP mengolah data biner audio dan mengirimkannya ke antarmuka web.",
    "Multimedia interaktif meningkatkan efektivitas proses pembelajaran."
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!empty($_POST['custom_text'])) {
        $text_to_speak = trim($_POST['custom_text']);
    } elseif (!empty($_POST['flashcard_text'])) {
        $text_to_speak = trim($_POST['flashcard_text']);
    }

    if (!empty($text_to_speak)) {
        $language = "id";
        $encoded_text = urlencode($text_to_speak);
        $tts_url = "https://translate.google.com/translate_tts?ie=UTF-8&q={$encoded_text}&tl={$language}&client=tw-ob";

        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $tts_url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
        curl_setopt($ch, CURLOPT_USERAGENT, 'Mozilla/5.0 (Windows NT 10.0; Win64; x64)');
        curl_setopt($ch, CURLOPT_TIMEOUT, 10);

        $audio_binary = curl_exec($ch);
        $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curl_error = curl_error($ch);
        curl_close($ch);

        if ($http_code === 200 && !empty($audio_binary)) {
            $audio_base64 = 'data:audio/mp3;base64,' . base64_encode($audio_binary);
            $status = "success";
            $message = "Audio berhasil disintesis oleh AI TTS Google!";
        } else {
            $status = "danger";
            $message = "Gagal mengambil data suara dari server TTS (HTTP Status: {$http_code}" . (!empty($curl_error) ? ", Error: {$curl_error}" : "") . "). Pastikan ada koneksi internet.";
        }
    } else {
        $status = "warning";
        $message = "Silakan masukkan teks atau pilih salah satu Flashcard terlebih dahulu.";
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>TTS Generator & Flashcard Suara - PHP</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@picocss/pico@1/css/pico.min.css">
    <style>
        body { padding: 20px; max-width: 800px; margin: auto; }
        .audio-card { background: #18222f; padding: 20px; border-radius: 10px; margin-top: 20px; text-align: center; border: 1px solid #334155; }
        .flashcard-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 12px; margin-bottom: 20px; }
        .flashcard-btn { background-color: #1e293b; border: 1px solid #3b82f6; text-align: left; font-size: 0.9em; padding: 12px; border-radius: 8px; transition: transform 0.15s, background-color 0.15s; }
        .flashcard-btn:hover { background-color: #2563eb; color: #ffffff; transform: translateY(-2px); }
        .alert-success { color: #4ade80; font-weight: bold; }
        .alert-danger { color: #f87171; font-weight: bold; }
        .alert-warning { color: #fbbf24; font-weight: bold; }
        @media (max-width: 600px) {
            .flashcard-grid { grid-template-columns: 1fr; }
        }
    </style>
</head>
<body>
    <main class="container">
        <h2>🔊 Flashcard & Generator Suara AI (TTS)</h2>
        <p><small>Praktikum Jaringan Cerdas Multimedia berbasis PHP & Google TTS API</small></p>

        <h3>1. Pilih Preset Flashcard</h3>
        <div class="flashcard-grid">
            <?php foreach ($flashcards as $index => $card_text): ?>
                <form action="" method="POST" style="margin: 0;">
                    <input type="hidden" name="flashcard_text" value="<?php echo htmlspecialchars($card_text); ?>">
                    <button type="submit" class="flashcard-btn">
                        <strong style="color: #60a5fa;">🃏 Kartu #<?php echo $index + 1; ?>:</strong><br>
                        "<?php echo htmlspecialchars($card_text); ?>"
                    </button>
                </form>
            <?php endforeach; ?>
        </div>

        <hr>

        <h3>2. Atau Masukkan Teks Bebas</h3>
        <form action="" method="POST">
            <label for="custom_text">Teks yang ingin diubah menjadi suara (Bahasa Indonesia):</label>
            <textarea name="custom_text" id="custom_text" rows="3" placeholder="Ketik kalimat di sini..."><?php echo htmlspecialchars($text_to_speak); ?></textarea>
            <button type="submit">🎙️ Sintesis Suara AI</button>
        </form>

        <?php if (!empty($message)): ?>
            <div class="audio-card">
                <p class="alert-<?php echo $status; ?>"><?php echo $message; ?></p>
                <?php if (!empty($audio_base64)): ?>
                    <p style="margin: 10px 0; font-style: italic; color: #94a3b8;">
                        "<?php echo htmlspecialchars($text_to_speak); ?>"
                    </p>
                    <audio controls autoplay style="width: 100%; margin-top: 10px;">
                        <source src="<?php echo $audio_base64; ?>" type="audio/mp3">
                        Browser Anda tidak mendukung elemen audio HTML5.
                    </audio>
                <?php endif; ?>
            </div>
        <?php endif; ?>
    </main>
</body>
</html>