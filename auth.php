<?php
session_start();

// Защита от CSRF
header('Content-Type: application/json');
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');
header('X-XSS-Protection: 1; mode=block');

// Защита от брутфорса
$attempts_limit = 5;
$lockout_time = 300; // 5 минут в секундах

// Инициализация счетчика попыток
if (!isset($_SESSION['auth_attempts'])) {
    $_SESSION['auth_attempts'] = 0;
    $_SESSION['last_attempt_time'] = time();
}

// Сброс счетчика через 5 минут
if (time() - $_SESSION['last_attempt_time'] > $lockout_time) {
    $_SESSION['auth_attempts'] = 0;
}

// Проверка лимита попыток
if ($_SESSION['auth_attempts'] >= $attempts_limit) {
    http_response_code(429); // Too Many Requests
    echo json_encode([
        'success' => false,
        'error' => 'Слишком много попыток. Подождите 5 минут.',
        'locked' => true
    ]);
    exit;
}

// Список многоразовых кодов
$valid_codes = [
    '789012',
];

// Обработка POST запроса
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Получаем данные
    $input = json_decode(file_get_contents('php://input'), true);
    $code = $input['code'] ?? '';
    
    // Увеличиваем счетчик попыток
    $_SESSION['auth_attempts']++;
    $_SESSION['last_attempt_time'] = time();
    
    // Проверяем код
    if (in_array($code, $valid_codes)) {
        // Успешная авторизация
        $_SESSION['authenticated'] = true;
        $_SESSION['auth_time'] = time();
        $_SESSION['auth_attempts'] = 0; // Сбрасываем счетчик
        
        // Логирование (опционально)
        $log_message = date('Y-m-d H:i:s') . " - Успешная авторизация с кодом: " . $code . "\n";
        file_put_contents('/var/log/resume_auth.log', $log_message, FILE_APPEND);
        
        echo json_encode(['success' => true]);
    } else {
        // Неудачная попытка
        $log_message = date('Y-m-d H:i:s') . " - Неудачная попытка с кодом: " . $code . "\n";
        file_put_contents('/var/log/resume_auth.log', $log_message, FILE_APPEND);
        
        echo json_encode([
            'success' => false,
            'attempts' => $_SESSION['auth_attempts'],
            'max_attempts' => $attempts_limit
        ]);
    }
} else {
    http_response_code(405); // Method Not Allowed
    echo json_encode(['success' => false, 'error' => 'Метод не поддерживается']);
}
?>
