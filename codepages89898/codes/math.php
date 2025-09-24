<?php
session_start();

// Konfiguration
$config = [
    'data_dir' => 'data/',
    'users_file' => 'data/users.json',
    'scores_file' => 'data/scores.json'
];

// Datenverzeichnis erstellen falls nicht vorhanden
if (!is_dir($config['data_dir'])) {
    mkdir($config['data_dir'], 0777, true);
}

// Hilfsfunktionen
function loadUsers() {
    global $config;
    if (file_exists($config['users_file'])) {
        return json_decode(file_get_contents($config['users_file']), true) ?: [];
    }
    return [];
}

function saveUsers($users) {
    global $config;
    file_put_contents($config['users_file'], json_encode($users, JSON_PRETTY_PRINT));
}

function loadScores() {
    global $config;
    if (file_exists($config['scores_file'])) {
        return json_decode(file_get_contents($config['scores_file']), true) ?: [];
    }
    return [];
}

function saveScores($scores) {
    global $config;
    file_put_contents($config['scores_file'], json_encode($scores, JSON_PRETTY_PRINT));
}

function authenticateUser($school, $class, $username, $password) {
    $users = loadUsers();
    $userKey = $school . '_' . $class . '_' . $username;
    
    if (!isset($users[$userKey])) {
        // Neuen Benutzer erstellen
        $users[$userKey] = [
            'school' => $school,
            'class' => $class,
            'username' => $username,
            'password' => password_hash($password, PASSWORD_DEFAULT),
            'created' => time()
        ];
        saveUsers($users);
        return true;
    }
    
    return password_verify($password, $users[$userKey]['password']);
}

function getClassRanking($school, $class) {
    $scores = loadScores();
    $classScores = [];
    
    foreach ($scores as $entry) {
        if ($entry['school'] === $school && $entry['class'] === $class) {
            $username = $entry['username'];
            if (!isset($classScores[$username])) {
                $classScores[$username] = 0;
            }
            $classScores[$username] = max($classScores[$username], $entry['score']);
        }
    }
    
    arsort($classScores);
    return $classScores;
}

function saveScore($school, $class, $username, $score, $operation, $correct, $total) {
    $scores = loadScores();
    $scores[] = [
        'school' => $school,
        'class' => $class,
        'username' => $username,
        'score' => $score,
        'operation' => $operation,
        'correct' => $correct,
        'total' => $total,
        'timestamp' => time()
    ];
    saveScores($scores);
}

// Routing
$action = $_GET['action'] ?? 'login';

if ($action === 'login' && $_POST) {
    $school = $_POST['school'] ?? '';
    $class = $_POST['class'] ?? '';
    $username = $_POST['username'] ?? '';
    $password = $_POST['password'] ?? '';
    
    if (authenticateUser($school, $class, $username, $password)) {
        $_SESSION['user'] = [
            'school' => $school,
            'class' => $class,
            'username' => $username
        ];
        header('Location: ?action=trainer');
        exit;
    } else {
        $error = 'Anmeldung fehlgeschlagen!';
    }
}

if ($action === 'logout') {
    session_destroy();
    header('Location: ?action=login');
    exit;
}

if ($action === 'submit_score' && $_POST && isset($_SESSION['user'])) {
    $score = (float)$_POST['score'];
    $operation = $_POST['operation'];
    $correct = (int)$_POST['correct'];
    $total = (int)$_POST['total'];
    
    saveScore(
        $_SESSION['user']['school'],
        $_SESSION['user']['class'],
        $_SESSION['user']['username'],
        $score,
        $operation,
        $correct,
        $total
    );
    
    header('Location: ?action=ranking');
    exit;
}

?>
<!DOCTYPE html>
<html lang="de">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mathe Trainer</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: Arial, sans-serif;
            background: linear-gradient(135deg, #74b9ff, #0984e3);
            min-height: 100vh;
            padding: 20px;
        }
        
        .container {
            max-width: 800px;
            margin: 0 auto;
            background: rgba(255, 255, 255, 0.95);
            border-radius: 10px;
            padding: 30px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.3);
        }
        
        .login-container {
            background: #74b9ff;
            color: white;
            border: 3px solid #0984e3;
            position: relative;
            overflow: hidden;
        }
        
        .login-container::before {
            content: '';
            position: absolute;
            top: 10px;
            left: 10px;
            right: 10px;
            bottom: 10px;
            border: 2px solid white;
            border-style: dashed;
            pointer-events: none;
        }
        
        .trainer-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 30px;
            padding: 15px;
            background: #74b9ff;
            color: white;
            border-radius: 5px;
        }
        
        .user-info {
            font-size: 14px;
        }
        
        .logout-btn {
            background: #e74c3c;
            color: white;
            border: none;
            padding: 8px 15px;
            border-radius: 5px;
            cursor: pointer;
            text-decoration: none;
            display: inline-block;
        }
        
        .math-trainer {
            display: grid;
            grid-template-columns: 1fr 1fr 300px;
            gap: 20px;
            margin-bottom: 30px;
        }
        
        .operations {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 10px;
        }
        
        .operation-btn {
            padding: 20px;
            font-size: 24px;
            background: #ddd;
            border: 2px solid #999;
            cursor: pointer;
            border-radius: 5px;
            transition: all 0.3s;
        }
        
        .operation-btn.active {
            background: #74b9ff;
            color: white;
            border-color: #0984e3;
        }
        
        .problem-area {
            display: flex;
            flex-direction: column;
            gap: 15px;
        }
        
        .problem-display {
            display: flex;
            align-items: center;
            gap: 15px;
            font-size: 24px;
        }
        
        .number-box {
            background: #f8f9fa;
            border: 2px solid #dee2e6;
            padding: 15px 20px;
            border-radius: 5px;
            min-width: 80px;
            text-align: center;
            font-size: 20px;
        }
        
        .answer-input {
            padding: 15px;
            font-size: 20px;
            border: 2px solid #dee2e6;
            border-radius: 5px;
            width: 120px;
            text-align: center;
        }
        
        .feedback {
            padding: 15px;
            border-radius: 5px;
            font-weight: bold;
            text-align: center;
        }
        
        .feedback.correct {
            background: #4CAF50;
            color: white;
        }
        
        .feedback.incorrect {
            background: #f44336;
            color: white;
        }
        
        .score-panel {
            background: #f8f9fa;
            border: 2px solid #dee2e6;
            border-radius: 5px;
            padding: 20px;
        }
        
        .score-item {
            display: flex;
            justify-content: space-between;
            margin-bottom: 10px;
            padding-bottom: 10px;
            border-bottom: 1px solid #dee2e6;
        }
        
        .ranking-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 20px;
        }
        
        .ranking-table th,
        .ranking-table td {
            padding: 12px;
            text-align: left;
            border-bottom: 1px solid #ddd;
        }
        
        .ranking-table th {
            background: #74b9ff;
            color: white;
        }
        
        .ranking-table tr:nth-child(even) {
            background: #f2f2f2;
        }
        
        .form-group {
            margin-bottom: 20px;
        }
        
        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: bold;
        }
        
        .form-group input,
        .form-group select {
            width: 100%;
            padding: 12px;
            border: 2px solid #ddd;
            border-radius: 5px;
            font-size: 16px;
        }
        
        .btn {
            background: #74b9ff;
            color: white;
            border: none;
            padding: 12px 30px;
            border-radius: 5px;
            cursor: pointer;
            font-size: 16px;
            margin: 5px;
        }
        
        .btn:hover {
            background: #0984e3;
        }
        
        .error {
            background: #f44336;
            color: white;
            padding: 15px;
            border-radius: 5px;
            margin-bottom: 20px;
        }
        
        @media (max-width: 768px) {
            .math-trainer {
                grid-template-columns: 1fr;
            }
            
            .operations {
                grid-template-columns: repeat(2, 1fr);
            }
        }
    </style>
</head>
<body>

<?php if ($action === 'login'): ?>
    <div class="container login-container">
        <h1 style="text-align: center; margin-bottom: 30px;">Login Page</h1>
        
        <?php if (isset($error)): ?>
            <div class="error"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>
        
        <form method="POST">
            <div class="form-group">
                <label>Schule:</label>
                <select name="school" required>
                    <option value="">Schule wählen</option>
                    <option value="Grundschule Muster">Grundschule Muster</option>
                    <option value="Realschule Test">Realschule Test</option>
                    <option value="Gymnasium Beispiel">Gymnasium Beispiel</option>
                </select>
            </div>
            
            <div class="form-group">
                <label>Klasse:</label>
                <input type="text" name="class" placeholder="BSP. 3b" required>
            </div>
            
            <div class="form-group">
                <label>Nutzername:</label>
                <input type="text" name="username" placeholder="BSP. Affe97" required>
            </div>
            
            <div class="form-group">
                <label>Password:</label>
                <input type="password" name="password" placeholder="Hier eingeben" required>
            </div>
            
            <button type="submit" class="btn">Anmelden</button>
        </form>
        
        <div style="margin-top: 30px; text-align: center; font-size: 14px;">
            <strong>Zugang benötigt</strong><br>
            Registrieren<br>
            (für Lehrer)
        </div>
        
        <div style="margin-top: 20px; text-align: center; font-size: 12px; opacity: 0.8;">
            Alles anonymisiert und versteckt<br>
            (und verschlüsselt in einer datei<br>
            Users.json auf dem Server
        </div>
    </div>

<?php elseif ($action === 'trainer'): ?>
    <?php if (!isset($_SESSION['user'])): header('Location: ?action=login'); exit; endif; ?>
    
    <div class="container">
        <div class="trainer-header">
            <div>
                <strong>Mathe Trainer</strong>
                <div class="user-info">
                    <?= htmlspecialchars($_SESSION['user']['username']) ?> | 
                    <?= htmlspecialchars($_SESSION['user']['class']) ?> | 
                    <?= htmlspecialchars($_SESSION['user']['school']) ?>
                </div>
            </div>
            <div>
                <a href="?action=ranking" class="btn">Rangliste</a>
                <a href="?action=logout" class="logout-btn">Logout</a>
            </div>
        </div>
        
        <div class="math-trainer">
            <div class="operations">
                <button class="operation-btn" data-op="+" onclick="setOperation('+')">+</button>
                <button class="operation-btn" data-op="-" onclick="setOperation('-')">-</button>
                <button class="operation-btn" data-op="*" onclick="setOperation('*')">×</button>
                <button class="operation-btn" data-op="/" onclick="setOperation('/')">/</button>
            </div>
            
            <div class="problem-area">
                <div class="problem-display">
                    <div class="number-box" id="num1">?</div>
                    <div id="operator">+</div>
                    <div class="number-box" id="num2">?</div>
                    <div>=</div>
                    <input type="number" class="answer-input" id="answer" placeholder="?" onkeypress="checkEnter(event)">
                </div>
                
                <div>
                    <button class="btn" onclick="checkAnswer()">Prüfen</button>
                    <button class="btn" onclick="nextProblem()">Neue Aufgabe</button>
                </div>
                
                <div id="feedback" class="feedback" style="display: none;"></div>
            </div>
            
            <div class="score-panel">
                <h3>Score dieser Runde</h3>
                <div class="score-item">
                    <span>Max bis 100</span>
                    <span id="maxScore">100</span>
                </div>
                <div class="score-item">
                    <span>Richtig</span>
                    <span id="correct">0</span>
                </div>
                <div class="score-item">
                    <span>Falsch</span>
                    <span id="incorrect">0</span>
                </div>
                <div class="score-item">
                    <span>Punkte</span>
                    <span id="points">0</span>
                </div>
                <div class="score-item">
                    <span>Prozent</span>
                    <span id="percentage">0%</span>
                </div>
                
                <button class="btn" onclick="finishRound()" style="width: 100%; margin-top: 15px;">Runde beenden</button>
            </div>
        </div>
    </div>

    <script>
        let currentOperation = '+';
        let correctAnswer = 0;
        let correctCount = 0;
        let incorrectCount = 0;
        let maxQuestions = 10;
        let questionCount = 0;
        
        function setOperation(op) {
            currentOperation = op;
            document.querySelectorAll('.operation-btn').forEach(btn => btn.classList.remove('active'));
            document.querySelector(`[data-op="${op}"]`).classList.add('active');
            document.getElementById('operator').textContent = op === '*' ? '×' : op;
            nextProblem();
        }
        
        function generateProblem() {
            let num1, num2;
            
            switch(currentOperation) {
                case '+':
                    num1 = Math.floor(Math.random() * 50) + 1;
                    num2 = Math.floor(Math.random() * 50) + 1;
                    correctAnswer = num1 + num2;
                    break;
                case '-':
                    num1 = Math.floor(Math.random() * 50) + 20;
                    num2 = Math.floor(Math.random() * num1) + 1;
                    correctAnswer = num1 - num2;
                    break;
                case '*':
                    num1 = Math.floor(Math.random() * 10) + 1;
                    num2 = Math.floor(Math.random() * 10) + 1;
                    correctAnswer = num1 * num2;
                    break;
                case '/':
                    correctAnswer = Math.floor(Math.random() * 10) + 1;
                    num2 = Math.floor(Math.random() * 9) + 2;
                    num1 = correctAnswer * num2;
                    break;
            }
            
            document.getElementById('num1').textContent = num1;
            document.getElementById('num2').textContent = num2;
            document.getElementById('answer').value = '';
            document.getElementById('feedback').style.display = 'none';
        }
        
        function nextProblem() {
            if (questionCount < maxQuestions) {
                generateProblem();
                questionCount++;
            } else {
                finishRound();
            }
        }
        
        function checkAnswer() {
            const userAnswer = parseInt(document.getElementById('answer').value);
            const feedback = document.getElementById('feedback');
            
            if (isNaN(userAnswer)) {
                feedback.textContent = 'Bitte gib eine Zahl ein!';
                feedback.className = 'feedback incorrect';
                feedback.style.display = 'block';
                return;
            }
            
            if (userAnswer === correctAnswer) {
                correctCount++;
                feedback.textContent = 'Richtig! 🎉';
                feedback.className = 'feedback correct';
            } else {
                incorrectCount++;
                feedback.textContent = `Falsch! Die richtige Antwort ist ${correctAnswer}`;
                feedback.className = 'feedback incorrect';
            }
            
            feedback.style.display = 'block';
            updateScore();
            
            setTimeout(() => {
                nextProblem();
            }, 1500);
        }
        
        function updateScore() {
            const total = correctCount + incorrectCount;
            const percentage = total > 0 ? Math.round((correctCount / total) * 100) : 0;
            const points = Math.round((correctCount / maxQuestions) * 100);
            
            document.getElementById('correct').textContent = correctCount;
            document.getElementById('incorrect').textContent = incorrectCount;
            document.getElementById('percentage').textContent = percentage + '%';
            document.getElementById('points').textContent = points;
        }
        
        function finishRound() {
            const score = Math.round((correctCount / maxQuestions) * 100);
            
            // Score an Server senden
            const form = document.createElement('form');
            form.method = 'POST';
            form.action = '?action=submit_score';
            
            const fields = {
                score: score,
                operation: currentOperation,
                correct: correctCount,
                total: maxQuestions
            };
            
            for (let key in fields) {
                const input = document.createElement('input');
                input.type = 'hidden';
                input.name = key;
                input.value = fields[key];
                form.appendChild(input);
            }
            
            document.body.appendChild(form);
            form.submit();
        }
        
        function checkEnter(event) {
            if (event.key === 'Enter') {
                checkAnswer();
            }
        }
        
        // Erste Aufgabe generieren
        setOperation('+');
    </script>

<?php elseif ($action === 'ranking'): ?>
    <?php if (!isset($_SESSION['user'])): header('Location: ?action=login'); exit; endif; ?>
    
    <div class="container">
        <div class="trainer-header">
            <div>
                <strong>Rangliste - <?= htmlspecialchars($_SESSION['user']['class']) ?></strong>
            </div>
            <div>
                <a href="?action=trainer" class="btn">Zurück zum Training</a>
                <a href="?action=logout" class="logout-btn">Logout</a>
            </div>
        </div>
        
        <?php 
        $ranking = getClassRanking($_SESSION['user']['school'], $_SESSION['user']['class']);
        ?>
        
        <table class="ranking-table">
            <thead>
                <tr>
                    <th>Rank</th>
                    <th>Name</th>
                    <th>Score</th>
                </tr>
            </thead>
            <tbody>
                <?php 
                $rank = 1;
                foreach ($ranking as $username => $score): 
                    $isCurrentUser = $username === $_SESSION['user']['username'];
                ?>
                <tr style="<?= $isCurrentUser ? 'background: #74b9ff; color: white; font-weight: bold;' : '' ?>">
                    <td><?= $rank ?></td>
                    <td><?= htmlspecialchars($username) ?></td>
                    <td><?= number_format($score, 3) ?></td>
                </tr>
                <?php 
                $rank++;
                endforeach; 
                ?>
            </tbody>
        </table>
        
        <?php if (empty($ranking)): ?>
            <p style="text-align: center; margin-top: 30px; color: #666;">
                Noch keine Ergebnisse in dieser Klasse. Sei der erste!
            </p>
        <?php endif; ?>
    </div>

<?php endif; ?>

</body>
</html>
