<?php
session_start();

// ==========================================
// 1. DATABASE TARGET DAN ALIAS MOBILE NET
// ==========================================

$targets = [
    'cat' => [
        'label' => 'KUCING',
        'icon' => '🐱',
        'aliases' => ['cat', 'tabby', 'kitten', 'siamese']
    ],
    'dog' => [
        'label' => 'ANJING',
        'icon' => '🐶',
        'aliases' => ['dog', 'retriever', 'labrador', 'beagle', 'shepherd', 'terrier', 'poodle', 'rottweiler']
    ],
    'banana' => [
        'label' => 'PISANG',
        'icon' => '🍌',
        'aliases' => ['banana']
    ],
    'sports car' => [
        'label' => 'MOBIL BALAP',
        'icon' => '🏎️',
        'aliases' => ['sports car', 'racer', 'race car', 'racing car']
    ],
    'coffee mug' => [
        'label' => 'CANGKIR KOPI',
        'icon' => '☕',
        'aliases' => ['coffee mug', 'coffee cup', 'cup']
    ],
    'laptop' => [
        'label' => 'LAPTOP',
        'icon' => '💻',
        'aliases' => ['laptop', 'notebook', 'computer']
    ],
    'acoustic guitar' => [
        'label' => 'GITAR',
        'icon' => '🎸',
        'aliases' => ['acoustic guitar', 'guitar']
    ],
    'cellular telephone' => [
        'label' => 'HANDPHONE',
        'icon' => '📱',
        'aliases' => ['cellular telephone', 'mobile phone', 'cell phone', 'smartphone']
    ],
    'water bottle' => [
        'label' => 'BOTOL MINUM',
        'icon' => '🧴',
        'aliases' => ['water bottle', 'bottle']
    ]
];

// ==========================================
// 2. INISIALISASI SESSION (+ COOKIE FALLBACK FOR SERVERLESS VERCEL)
// ==========================================

if (!isset($_SESSION['target_key']) && !empty($_COOKIE['oh_state'])) {
    $decoded = json_decode((string) $_COOKIE['oh_state'], true);
    if (is_array($decoded)) {
        $_SESSION['score'] = (int) ($decoded['score'] ?? 0);
        $_SESSION['total_scan'] = (int) ($decoded['total_scan'] ?? 0);
        if (!empty($decoded['target_key']) && isset($targets[$decoded['target_key']])) {
            $_SESSION['target_key'] = $decoded['target_key'];
        }
    }
}

$saveCookieState = static function (): void {
    $payload = json_encode([
        'score' => (int) ($_SESSION['score'] ?? 0),
        'total_scan' => (int) ($_SESSION['total_scan'] ?? 0),
        'target_key' => (string) ($_SESSION['target_key'] ?? ''),
    ]);
    if ($payload !== false && !headers_sent()) {
        setcookie('oh_state', $payload, [
            'expires' => time() + 86400 * 7,
            'path' => '/',
            'samesite' => 'Lax',
        ]);
    }
};

if (!isset($_SESSION['score'])) {
    $_SESSION['score'] = 0;
}

if (!isset($_SESSION['total_scan'])) {
    $_SESSION['total_scan'] = 0;
}

if (isset($_GET['reset'])) {
    if ($_GET['reset'] === 'all') {
        $_SESSION['score'] = 0;
        $_SESSION['total_scan'] = 0;
    }

    unset($_SESSION['target_key']);
    $_SESSION['target_key'] = array_rand($targets);
    $saveCookieState();

    header("Location: index.php");
    exit;
}

if (!isset($_SESSION['target_key'])) {
    $_SESSION['target_key'] = array_rand($targets);
}
$saveCookieState();

$target_key = $_SESSION['target_key'];
$target = $targets[$target_key];

$message = '';
$status = '';
$detected_result = '';
$confidence_result = '';

// ==========================================
// 3. VALIDASI HASIL DETEKSI AI
// ==========================================

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['ai_label'])) {

    $detected_label = strtolower(trim($_POST['ai_label']));
    $confidence = isset($_POST['ai_confidence'])
        ? (int) $_POST['ai_confidence']
        : 0;

    $confidence = max(0, min(100, $confidence));

    $_SESSION['total_scan']++;

    $detected_result = $detected_label;
    $confidence_result = $confidence;

    $matched = false;

    if (!empty($detected_label)) {

        foreach ($target['aliases'] as $alias) {

            $pattern = '/(?<![a-z])' .
                preg_quote($alias, '/') .
                '(?![a-z])/i';

            if (preg_match($pattern, $detected_label)) {
                $matched = true;
                break;
            }
        }
    }

    if ($matched) {

        $_SESSION['score'] += 10;

        $message = "MISI BERHASIL! Objek berhasil ditemukan oleh AI.";
        $status = 'success';

        // Pilih target baru
        $new_targets = array_keys($targets);
        $new_targets = array_values(
            array_diff($new_targets, [$target_key])
        );

        $_SESSION['target_key'] = $new_targets[
            array_rand($new_targets)
        ];

    } else {

        $message = empty($detected_label)
            ? "AI belum dapat mengenali objek. Coba gambar lain."
            : "OBJEK TIDAK COCOK! Coba cari target yang benar.";

        $status = empty($detected_label)
            ? 'warning'
            : 'danger';
    }
}

// Target terbaru
$target_key = $_SESSION['target_key'];
$target = $targets[$target_key];
$saveCookieState();

function e($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}
?>

<!DOCTYPE html>
<html lang="id">

<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Object Hunter - AI Vision Quest</title>

<script src="https://cdn.jsdelivr.net/npm/@tensorflow/tfjs"></script>
<script src="https://cdn.jsdelivr.net/npm/@tensorflow-models/mobilenet"></script>

<style>

@import url('https://fonts.googleapis.com/css2?family=Space+Grotesk:wght@400;500;600;700&family=Inter:wght@400;500;600;700;800&display=swap');

:root {
    --bg: #0c0b14;
    --panel: #171523;
    --panel2: #211e30;
    --purple: #9b7bff;
    --lime: #c5ff65;
    --text: #f5f3ff;
    --muted: #918da4;
    --border: #302c42;
}

* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
}

body {
    background: var(--bg);
    color: var(--text);
    font-family: 'Inter', sans-serif;
    min-height: 100vh;
}

body::before {
    content: "";
    position: fixed;
    width: 450px;
    height: 450px;
    background: rgba(130, 87, 255, .08);
    filter: blur(120px);
    top: -150px;
    right: -100px;
    pointer-events: none;
}

.navbar {
    height: 76px;
    padding: 0 7%;
    border-bottom: 1px solid var(--border);
    display: flex;
    align-items: center;
    justify-content: space-between;
    background: rgba(12,11,20,.9);
    position: relative;
    z-index: 2;
}

.logo {
    display: flex;
    align-items: center;
    gap: 12px;
}

.logo-symbol {
    width: 42px;
    height: 42px;
    border-radius: 12px;
    display: grid;
    place-items: center;
    background: var(--purple);
    color: #100d1b;
    font-size: 23px;
    font-weight: 900;
}

.logo h2 {
    font-family: 'Space Grotesk';
    font-size: 18px;
    letter-spacing: 1px;
}

.logo h2 span {
    color: var(--purple);
}

.nav-right {
    color: var(--lime);
    font-size: 11px;
    font-weight: 700;
    letter-spacing: 1px;
}

.container {
    max-width: 1100px;
    margin: 45px auto;
    padding: 0 24px 60px;
    position: relative;
    z-index: 1;
}

.hero {
    margin-bottom: 30px;
}

.tag {
    color: var(--lime);
    font-size: 11px;
    font-weight: 800;
    letter-spacing: 2px;
    margin-bottom: 15px;
}

.hero h1 {
    font-family: 'Space Grotesk';
    font-size: clamp(30px, 5vw, 43px);
    margin-bottom: 12px;
}

.hero h1 span {
    color: var(--purple);
}

.hero p {
    color: var(--muted);
    font-size: 13px;
    line-height: 1.8;
    max-width: 600px;
}

.game-layout {
    display: grid;
    grid-template-columns: 1fr 1.1fr;
    gap: 20px;
}

.panel {
    background: var(--panel);
    border: 1px solid var(--border);
    border-radius: 19px;
    padding: 25px;
}

.panel-heading {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 22px;
}

.panel-heading h3 {
    font-family: 'Space Grotesk';
    font-size: 16px;
}

.small-label {
    color: var(--muted);
    font-size: 10px;
    letter-spacing: 1px;
}

.mission-card {
    background: linear-gradient(145deg, #29213e, #191627);
    border: 1px solid #51406d;
    border-radius: 16px;
    padding: 25px;
    text-align: center;
}

.mission-icon {
    font-size: 67px;
    margin: 10px 0 17px;
}

.mission-label {
    font-size: 10px;
    color: var(--muted);
    letter-spacing: 2px;
    font-weight: 700;
}

.mission-name {
    color: var(--lime);
    font-family: 'Space Grotesk';
    font-size: 26px;
    font-weight: 700;
    margin-top: 10px;
}

.mission-desc {
    color: var(--muted);
    font-size: 11px;
    margin-top: 10px;
    line-height: 1.7;
}

.reset-btn {
    display: inline-block;
    margin-top: 20px;
    color: var(--purple);
    font-size: 11px;
    font-weight: 700;
    text-decoration: none;
}

.reset-btn:hover {
    color: var(--lime);
}

.stats {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 12px;
    margin-top: 17px;
}

.stat {
    background: var(--panel2);
    border: 1px solid var(--border);
    padding: 16px;
    border-radius: 12px;
}

.stat span {
    display: block;
    color: var(--muted);
    font-size: 10px;
    margin-bottom: 9px;
}

.stat strong {
    font-family: 'Space Grotesk';
    color: var(--lime);
    font-size: 23px;
}

.upload-zone {
    border: 1px dashed #62527f;
    border-radius: 15px;
    background: #1d192b;
    min-height: 230px;
    padding: 22px;
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    text-align: center;
    cursor: pointer;
    transition: .2s;
}

.upload-zone:hover {
    border-color: var(--lime);
    background: #242035;
}

.upload-icon {
    font-size: 39px;
    margin-bottom: 13px;
}

.upload-zone h4 {
    font-size: 14px;
    margin-bottom: 9px;
}

.upload-zone p {
    font-size: 11px;
    color: var(--muted);
}

#image_input {
    display: none;
}

#preview {
    display: none;
    width: 100%;
    max-height: 260px;
    object-fit: contain;
    margin-top: 17px;
    border-radius: 12px;
    background: #0c0b14;
}

.ai-status {
    background: #211e30;
    border: 1px solid var(--border);
    border-radius: 10px;
    padding: 13px;
    margin-top: 16px;
    font-size: 11px;
    color: var(--muted);
    text-align: center;
}

.ai-status.ready {
    color: var(--lime);
}

.ai-status.error {
    color: #ff8585;
}

.confidence {
    margin-top: 17px;
    display: none;
}

.confidence-top {
    display: flex;
    justify-content: space-between;
    font-size: 11px;
    margin-bottom: 9px;
}

.confidence-top strong {
    color: var(--lime);
}

.progress {
    background: #302c42;
    height: 7px;
    border-radius: 20px;
    overflow: hidden;
}

.progress-bar {
    background: linear-gradient(90deg, var(--purple), var(--lime));
    height: 100%;
    width: 0%;
    transition: .4s;
}

.submit-btn {
    width: 100%;
    padding: 15px;
    margin-top: 17px;
    border: none;
    border-radius: 11px;
    background: var(--purple);
    color: #130f20;
    font-family: inherit;
    font-weight: 800;
    cursor: pointer;
    transition: .2s;
}

.submit-btn:hover:not(:disabled) {
    background: var(--lime);
    transform: translateY(-2px);
}

.submit-btn:disabled {
    opacity: .35;
    cursor: not-allowed;
}

.result {
    margin-top: 20px;
    padding: 19px;
    border-radius: 13px;
    font-size: 13px;
    line-height: 1.8;
}

.result.success {
    background: #183526;
    border: 1px solid #4eae76;
    color: #b8ffd0;
}

.result.danger {
    background: #391e2a;
    border: 1px solid #a74e66;
    color: #ffb8c8;
}

.result.warning {
    background: #3a3020;
    border: 1px solid #b68a40;
    color: #ffe2a0;
}

.result h4 {
    margin-bottom: 5px;
}

.footer {
    text-align: center;
    color: var(--muted);
    font-size: 10px;
    line-height: 2;
    margin-top: 40px;
}

@media(max-width: 750px) {
    .game-layout {
        grid-template-columns: 1fr;
    }

    .navbar {
        padding: 0 20px;
    }

    .container {
        margin-top: 30px;
        padding: 0 15px 40px;
    }
}

</style>
</head>

<body>

<header class="navbar">

    <div class="logo">
        <div class="logo-symbol">H</div>
        <h2>OBJECT <span>HUNTER</span></h2>
    </div>

    <div class="nav-right">
        ● AI SYSTEM
    </div>

</header>

<main class="container">

    <section class="hero">

        <div class="tag">AI VISION QUEST / MISSION 01</div>

        <h1>Find It. <span>Scan It.</span> Win It.</h1>

        <p>
            Selamat datang di Object Hunter. Gunakan teknologi
            Artificial Intelligence untuk mencari dan mengenali
            objek sesuai misi yang diberikan. Temukan objek,
            lakukan pemindaian, dan kumpulkan skor tertinggi!
        </p>

    </section>

    <section class="game-layout">

        <!-- PANEL MISI -->
        <div class="panel">

            <div class="panel-heading">
                <h3>🎯 Target Mission</h3>
                <span class="small-label">ACTIVE QUEST</span>
            </div>

            <div class="mission-card">

                <div class="mission-label">YOUR CURRENT TARGET</div>

                <div class="mission-icon">
                    <?= $target['icon'] ?>
                </div>

                <div class="mission-name">
                    <?= e($target['label']) ?>
                </div>

                <p class="mission-desc">
                    Temukan objek ini di sekitarmu.
                    Ambil foto atau pilih gambar dari komputer,
                    kemudian biarkan AI memeriksanya.
                </p>

                <a href="index.php?reset=1" class="reset-btn">
                    ↻ GENERATE NEW MISSION
                </a>

            </div>

            <div class="stats">

                <div class="stat">
                    <span>TOTAL SCORE</span>
                    <strong><?= (int)$_SESSION['score'] ?></strong>
                </div>

                <div class="stat">
                    <span>TOTAL SCANS</span>
                    <strong><?= (int)$_SESSION['total_scan'] ?></strong>
                </div>

            </div>

            <a href="index.php?reset=all"
               class="reset-btn"
               onclick="return confirm('Yakin ingin mengulang seluruh skor?')">
                RESET GAME & SCORE
            </a>

        </div>

        <!-- PANEL AI SCANNER -->
        <div class="panel">

            <div class="panel-heading">
                <h3>📡 Object Scanner</h3>
                <span class="small-label">VISION AI</span>
            </div>

            <form id="game_form" method="POST">

                <label for="image_input" class="upload-zone">

                    <div class="upload-icon">📷</div>

                    <h4>Upload Object Image</h4>

                    <p>
                        Klik untuk memilih foto dari perangkatmu
                    </p>

                    <p style="margin-top:8px">
                        JPG, PNG, WEBP
                    </p>

                </label>

                <input
                    type="file"
                    id="image_input"
                    accept="image/*"
                    required
                >

                <img id="preview" alt="Preview objek">

                <div id="loading_status" class="ai-status">
                    ⏳ Menginisialisasi AI MobileNet...
                </div>

                <div class="confidence" id="confidence_box">

                    <div class="confidence-top">
                        <span>AI CONFIDENCE LEVEL</span>
                        <strong id="confidence_text">0%</strong>
                    </div>

                    <div class="progress">
                        <div class="progress-bar" id="confidence_bar"></div>
                    </div>

                </div>

                <input type="hidden" name="ai_label" id="ai_label">

                <input type="hidden" name="ai_confidence" id="ai_confidence">

                <button
                    type="submit"
                    class="submit-btn"
                    id="submit_btn"
                    disabled
                >
                    WAITING FOR AI...
                </button>

            </form>

        </div>

    </section>

    <?php if ($message): ?>

        <div class="result <?= e($status) ?>">

            <h4>
                <?= $status === 'success'
                    ? '🏆 MISSION COMPLETED'
                    : ($status === 'danger'
                        ? '⚠️ MISSION FAILED'
                        : '🔍 SCAN NOTICE') ?>
            </h4>

            <p><?= e($message) ?></p>

            <?php if ($detected_result !== ''): ?>
                <p style="margin-top:8px">
                    AI Detection: <strong><?= e($detected_result) ?></strong>
                    | Confidence: <strong><?= $confidence_result ?>%</strong>
                </p>
            <?php endif; ?>

            <?php if ($status === 'success'): ?>
                <p style="margin-top:8px">
                    +10 POINTS ADDED! Target baru sudah tersedia.
                </p>
            <?php endif; ?>

        </div>

    <?php endif; ?>

    <footer class="footer">

        OBJECT HUNTER — AI VISION QUEST<br>
        Powered by PHP, TensorFlow.js & MobileNet<br>
        Praktikum Kecerdasan Buatan / Computer Vision

    </footer>

</main>

<script>

let model = null;

const loading = document.getElementById('loading_status');
const submitBtn = document.getElementById('submit_btn');
const imageInput = document.getElementById('image_input');
const preview = document.getElementById('preview');

const confidenceBox = document.getElementById('confidence_box');
const confidenceText = document.getElementById('confidence_text');
const confidenceBar = document.getElementById('confidence_bar');

let currentImageURL = null;

// ==========================================
// 4. LOAD MODEL MOBILENET
// ==========================================

async function loadModel() {

    try {

        loading.textContent = '⏳ Mengunduh model AI MobileNet...';

        model = await mobilenet.load();

        loading.textContent = '✓ AI READY - Pilih foto objek untuk memulai!';
        loading.className = 'ai-status ready';

        submitBtn.textContent = 'SCAN OBJECT WITH AI';
        submitBtn.disabled = true;

    } catch (error) {

        loading.textContent =
            'Gagal memuat AI. Periksa koneksi internet dan coba refresh.';

        loading.className = 'ai-status error';

        console.error(error);
    }
}

loadModel();

// ==========================================
// 5. PROSES GAMBAR
// ==========================================

imageInput.addEventListener('change', async function(event) {

    const file = event.target.files[0];

    if (!file) return;

    if (!file.type.startsWith('image/')) {

        alert('Silakan pilih file gambar yang valid.');

        imageInput.value = '';
        return;
    }

    if (file.size > 8 * 1024 * 1024) {

        alert('Ukuran gambar maksimal 8 MB.');

        imageInput.value = '';
        return;
    }

    if (!model) {

        alert('AI masih dimuat. Tunggu sampai status AI READY.');

        imageInput.value = '';
        return;
    }

    submitBtn.disabled = true;

    submitBtn.textContent = 'ANALYZING...';

    confidenceBox.style.display = 'none';

    loading.style.display = 'block';
    loading.className = 'ai-status';

    loading.textContent = '🔍 AI sedang mengenali objek...';

    if (currentImageURL) {
        URL.revokeObjectURL(currentImageURL);
    }

    currentImageURL = URL.createObjectURL(file);

    preview.style.display = 'block';

    preview.onload = async function() {

        try {

            const predictions = await model.classify(preview);

            if (predictions.length > 0) {

                const result = predictions[0];

                const label = result.className;

                const confidence = Math.round(
                    result.probability * 100
                );

                document.getElementById('ai_label').value = label;

                document.getElementById('ai_confidence').value =
                    confidence;

                confidenceText.textContent = confidence + '%';

                confidenceBar.style.width = confidence + '%';

                confidenceBox.style.display = 'block';

                loading.textContent =
                    '✓ Objek berhasil dianalisis oleh AI!';

                loading.className = 'ai-status ready';

                submitBtn.disabled = false;

                submitBtn.textContent = 'CHECK MISSION RESULT →';

            } else {

                loading.textContent =
                    'AI tidak dapat mengenali objek pada gambar.';

                submitBtn.disabled = true;
            }

        } catch (error) {

            loading.textContent = 'Gagal memproses gambar.';

            loading.className = 'ai-status error';

            console.error(error);
        }
    };

    preview.onerror = function() {

        loading.textContent = 'Gambar gagal dimuat. Coba foto lain.';

        loading.className = 'ai-status error';
    };

    preview.src = currentImageURL;

});

// ==========================================
// 6. KONFIRMASI SCAN
// ==========================================

document.getElementById('game_form').addEventListener(
    'submit',
    function(event) {

        if (!document.getElementById('ai_label').value) {

            event.preventDefault();

            alert('Pilih gambar dan tunggu AI menyelesaikan analisis.');

        } else {

            submitBtn.disabled = true;
            submitBtn.textContent = 'CHECKING MISSION...';

        }
    }
);

</script>

</body>
</html>
