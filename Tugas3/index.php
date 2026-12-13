<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Quiz Seru Interaktif</title>
    <!-- Google Fonts & Tailwind CSS untuk styling modern -->
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Inter', sans-serif; }
    </style>
</head>
<body class="bg-gradient-to-br from-indigo-500 to-purple-600 min-h-screen flex items-center justify-center p-4">

    <div class="bg-white w-full max-w-xl rounded-2xl shadow-2xl p-6 md:p-8 text-gray-800 relative overflow-hidden">
        
        <!-- Header / Judul -->
        <div class="flex justify-between items-center mb-6 border-b pb-4">
            <h1 class="text-2xl font-bold text-indigo-600">🧠 Random AI Quiz</h1>
            <div id="score-board" class="text-sm font-semibold bg-indigo-50 text-indigo-700 px-3 py-1 rounded-full hidden">
                Skor: <span id="score">0</span>
            </div>
        </div>

        <!-- Tampilan Loading (Saat Ambil Soal dari Internet) -->
        <div id="loading-screen" class="text-center py-12">
            <div class="inline-block animate-spin rounded-full h-12 w-12 border-4 border-indigo-500 border-t-transparent"></div>
            <p class="mt-4 text-gray-600 font-medium">Sedang meracik soal dari internet...</p>
        </div>

        <!-- Area Kotak Pertanyaan -->
        <div id="quiz-screen" class="hidden">
            <div class="flex justify-between text-xs font-semibold text-gray-400 mb-2 uppercase tracking-wider">
                <span id="question-category">Kategori</span>
                <span>Soal <span id="current-question-num">1</span> dari 10</span>
            </div>

            <h2 id="question-text" class="text-lg md:text-xl font-semibold mb-6 text-gray-800 min-h-[60px]">
                Pertanyaan akan muncul di sini...
            </h2>

            <!-- Pilihan Jawaban -->
            <div id="answer-buttons" class="grid grid-cols-1 gap-3">
                <!-- Tombol jawaban digenerate otomatis oleh JS -->
            </div>
        </div>

        <!-- Tampilan Selesai (Skor Akhir) -->
        <div id="result-screen" class="hidden text-center py-8">
            <h2 class="text-3xl font-bold text-gray-800 mb-2">Quiz Selesai! 🎉</h2>
            <p class="text-gray-600 mb-6">Terima kasih sudah bermain.</p>

            <div class="bg-indigo-50 p-6 rounded-xl mb-6 inline-block w-full">
                <p class="text-sm text-gray-500 uppercase tracking-wide">Skor Akhir Anda</p>
                <p id="final-score" class="text-4xl font-extrabold text-indigo-600 mt-1">0 / 10</p>
            </div>

            <button onclick="fetchQuestions()" class="w-full bg-indigo-600 hover:bg-indigo-700 text-white font-semibold py-3 px-6 rounded-xl transition duration-200 shadow-md">
                Main Lagi 🔄
            </button>
        </div>

    </div>

<script>
    const loadingScreen = document.getElementById('loading-screen');
    const quizScreen = document.getElementById('quiz-screen');
    const resultScreen = document.getElementById('result-screen');
    const scoreBoard = document.getElementById('score-board');

    const questionText = document.getElementById('question-text');
    const answerButtons = document.getElementById('answer-buttons');
    const currentQuestionNum = document.getElementById('current-question-num');
    const scoreDisplay = document.getElementById('score');
    const finalScore = document.getElementById('final-score');
    const questionCategory = document.getElementById('question-category');

    let questions = [];
    let currentQuestionIndex = 0;
    let score = 0;
    let isAnswered = false;

    // Fungsi mengambil soal acak dari API Open Trivia DB
    async function fetchQuestions() {
        loadingScreen.classList.remove('hidden');
        quizScreen.classList.add('hidden');
        resultScreen.classList.add('hidden');
        scoreBoard.classList.add('hidden');

        currentQuestionIndex = 0;
        score = 0;
        scoreDisplay.textContent = score;

        try {
            // Mengambil 10 soal pilihan ganda acak dari berbagai kategori
            const response = await fetch('https://opentdb.com/api.php?amount=10&type=multiple');
            const data = await response.json();

            if (data.results && data.results.length > 0) {
                questions = data.results;
                loadingScreen.classList.add('hidden');
                quizScreen.classList.remove('hidden');
                scoreBoard.classList.remove('hidden');
                showQuestion();
            } else {
                alert('Gagal memuat soal. Coba beberapa saat lagi.');
            }
        } catch (error) {
            console.error('Error:', error);
            alert('Terjadi kesalahan koneksi internet.');
        }
    }

    // Menampilkan soal ke layar
    function showQuestion() {
        isAnswered = false;
        resetState();

        let currentQuestion = questions[currentQuestionIndex];
        currentQuestionNum.textContent = currentQuestionIndex + 1;
        questionCategory.textContent = decodeHTML(currentQuestion.category);
        questionText.innerHTML = decodeHTML(currentQuestion.question);

        // Gabungkan jawaban benar dan salah, lalu acak posisinya
        let answers = [...currentQuestion.incorrect_answers, currentQuestion.correct_answer];
        answers.sort(() => Math.random() - 0.5);

        answers.forEach(answer => {
            const button = document.createElement('button');
            button.innerHTML = decodeHTML(answer);
            button.classList.add(
                'w-full', 'text-left', 'p-4', 'rounded-xl', 'border-2', 'border-gray-200',
                'hover:border-indigo-500', 'hover:bg-indigo-50', 'font-medium',
                'transition', 'duration-150', 'cursor-pointer', 'bg-white'
            );

            if (answer === currentQuestion.correct_answer) {
                button.dataset.correct = "true";
            }

            button.addEventListener('click', selectAnswer);
            answerButtons.appendChild(button);
        });
    }

    // Reset tombol pilihan sebelumnya
    function resetState() {
        while (answerButtons.firstChild) {
            answerButtons.removeChild(answerButtons.firstChild);
        }
    }

    // Logika saat pengguna memilih jawaban
    function selectAnswer(e) {
        if (isAnswered) return; // Mencegah klik ganda
        isAnswered = true;

        const selectedButton = e.target;
        const correct = selectedButton.dataset.correct === "true";

        if (correct) {
            score += 10;
            scoreDisplay.textContent = score;
            selectedButton.classList.remove('bg-white', 'border-gray-200', 'hover:border-indigo-500', 'hover:bg-indigo-50');
            selectedButton.classList.add('bg-green-100', 'border-green-500', 'text-green-800');
        } else {
            selectedButton.classList.remove('bg-white', 'border-gray-200', 'hover:border-indigo-500', 'hover:bg-indigo-50');
            selectedButton.classList.add('bg-red-100', 'border-red-500', 'text-red-800');
        }

        // Tunjukkan mana jawaban yang benar jika salah memilih
        Array.from(answerButtons.children).forEach(button => {
            if (button.dataset.correct === "true") {
                button.classList.remove('bg-white', 'border-gray-200', 'hover:border-indigo-500', 'hover:bg-indigo-50');
                button.classList.add('bg-green-100', 'border-green-500', 'text-green-800');
            }
            button.disabled = true;
        });

        // Lanjut ke soal berikutnya atau tampilkan hasil setelah 1.5 detik
        setTimeout(() => {
            currentQuestionIndex++;
            if (currentQuestionIndex < questions.length) {
                showQuestion();
            } else {
                showResult();
            }
        }, 1500);
    }

    // Tampilkan layar hasil akhir
    function showResult() {
        quizScreen.classList.add('hidden');
        scoreBoard.classList.add('hidden');
        resultScreen.classList.remove('hidden');
        finalScore.textContent = `${score / 10} / ${questions.length}`;
    }

    // Helper untuk membersihkan format teks HTML khusus dari API (seperti &quot; atau &#039;)
    function decodeHTML(html) {
        const txt = document.createElement('textarea');
        txt.innerHTML = html;
        txt.value = txt.value.replace(/&amp;/g, '&').replace(/&lt;/g, '<').replace(/&gt;/g, '>');
        return txt.value;
    }

    // Jalankan game pertama kali saat halaman dimuat
    fetchQuestions();
</script>
</body>
</html>