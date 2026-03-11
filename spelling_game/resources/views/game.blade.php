<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="ie=edge">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Spelling Mini Game</title>
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light d-flex flex-column align-items-center py-5">
    <div class="container text-center">
        <h1 class="mb-4">Spelling Mini Game</h1>

        <form id="nicknameForm" method="POST" class="p-4 bg-white rounded shadow-sm">
            @csrf
            <div class="mb-3">
                <label for="nickname" class="form-label">Enter Your Name</label>
                <input type="text" id="nickname" name="nickname" class="form-control" placeholder="Your nickname" required>
            </div>
            <button type="submit" class="btn btn-primary">Start Game</button>
            <a href="{{ route('leaderboard') }}" class="btn btn-secondary">View Leaderboard</a>
        </form>

        <div id="gameArea" class="mt-5 p-4 bg-white rounded shadow-sm" style="display: none;">
            <p id="word" class="fs-3 fw-bold mb-4"></p>
            <div class="input-group mb-3">
                <input type="text" id="answer" class="form-control" placeholder="Type your answer here">
                <button id="submitAnswer" class="btn btn-success">Submit</button>
            </div>
            <p>Time left: <span id="timeLeft" class="fw-bold text-danger">60</span> seconds</p>
            <p>Score: <span id="score" class="fw-bold text-success">0</span></p>
        </div>
    </div>

    <!-- Bootstrap JS and Popper.js -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

    <script>
        const words = ["apple", "banana", "cherry", "grape", "orange", "lemon", "strawberry", "peach", "melon", "kiwi"];
        let userId, score = 0, timer = 60, currentWordIndex = 0, originalWord = '';

        function shuffleWords() {
            for (let i = words.length - 1; i > 0; i--) {
                const j = Math.floor(Math.random() * (i + 1));
                [words[i], words[j]] = [words[j], words[i]];
            }
        }

        function maskWord(word) {
            const letters = word.split('');
            let masked = letters.map(() => '_');

            const indicesToReveal = new Set();
            while (indicesToReveal.size < Math.min(3, letters.length)) {
                indicesToReveal.add(Math.floor(Math.random() * letters.length));
            }

            indicesToReveal.forEach((index) => {
                masked[index] = letters[index];
            });

            return masked.join('');
        }

        document.getElementById('nicknameForm').addEventListener('submit', async (e) => {
            e.preventDefault();
            const nickname = document.getElementById('nickname').value;
            const response = await fetch('/start-game', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
                },
                body: JSON.stringify({ nickname })
            });

            const data = await response.json();
            userId = data.player.id;

            document.getElementById('nicknameForm').style.display = 'none';
            document.getElementById('gameArea').style.display = 'block';

            shuffleWords();
            startGame();
        });

        async function startGame() {
            const interval = setInterval(() => {
                timer--;
                document.getElementById('timeLeft').textContent = timer;

                if (timer <= 0) {
                    clearInterval(interval);
                    endGame();
                }
            }, 1000);

            showNextWord();
            document.getElementById('submitAnswer').addEventListener('click', checkAnswer);
        }

        function showNextWord() {
            if (currentWordIndex < words.length) {
                originalWord = words[currentWordIndex];
                const maskedWord = maskWord(originalWord);
                document.getElementById('word').textContent = maskedWord;
                document.getElementById('answer').value = '';
            } else {
                endGame();
            }
        }

        function checkAnswer() {
            const userAnswer = document.getElementById('answer').value.trim().toLowerCase();

            if (userAnswer === originalWord.toLowerCase()) {
                score++;
                document.getElementById('score').textContent = score;
            }

            currentWordIndex++;
            showNextWord();
        }

        async function endGame() {
            await fetch('/submit_score', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
                },
                body: JSON.stringify({ player_id: userId, score })
            });

            alert('Game over! Your score: ' + score);
            location.reload();
        }

    </script>
</body>
</html>
