<?php
session_start();

// Проверяем авторизацию
if (!isset($_SESSION['authenticated']) || !$_SESSION['authenticated']) {
    // Если это AJAX запрос, возвращаем JSON
    if (isset($_SERVER['HTTP_X_REQUESTED_WITH']) && 
        strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest') {
        http_response_code(401);
        echo json_encode(['authenticated' => false]);
        exit;
    }
    
    // Иначе перенаправляем на форму логина
    header('Location: /login.html');
    exit;
}

// Проверка времени сессии (24 часа)
if (isset($_SESSION['auth_time']) && (time() - $_SESSION['auth_time']) > 86400) {
    session_destroy();
    header('Location: /login.html');
    exit;
}

// Обновляем время сессии
$_SESSION['auth_time'] = time();
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Моё резюме</title>
    <link rel="stylesheet" href="style.css">
    <style>
        .logout-btn {
            position: fixed;
            top: 20px;
            right: 20px;
            background: #e74c3c;
            color: white;
            border: none;
            padding: 10px 20px;
            border-radius: 8px;
            cursor: pointer;
            z-index: 1000;
            transition: background 0.3s;
        }
        .logout-btn:hover {
            background: #c0392b;
        }
    </style>
</head>
<body>
    <!-- Кнопка выхода -->
    <button class="logout-btn" onclick="logout()">Выйти</button>
    
    <!-- Загружаем содержимое резюме -->
    <div id="resume-content"></div>
    
    <script>
        // Загружаем содержимое резюме
        fetch('/resume.html')
            .then(response => response.text())
            .then(html => {
                document.getElementById('resume-content').innerHTML = html;
            })
            .catch(error => {
                console.error('Error loading resume:', error);
                document.getElementById('resume-content').innerHTML = '<h2>Ошибка загрузки резюме</h2>';
            });
        
        // Функция выхода
        function logout() {
            if (confirm('Вы действительно хотите выйти?')) {
                fetch('/logout.php', {
                    method: 'POST'
                }).then(() => {
                    window.location.href = '/login.html';
                });
            }
        }
    </script>
    <script src="script.js"></script>
</body>
</html>
