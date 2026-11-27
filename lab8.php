<?php
/**
 * Імітація API-сервера (замість http://lab.vntu.org/api-server/lab8.php).
 * Повертає JSON лише за правильних GET-параметрів user і pass.
 */
header('Content-Type: application/json; charset=utf-8');

$user = $_GET['user'] ?? '';
$pass = $_GET['pass'] ?? '';

if ($user !== 'student' || $pass !== 'p@ssw0rd') {
    http_response_code(401);
    echo json_encode(
        ['status' => 'error', 'message' => 'Невірний логін або пароль'],
        JSON_UNESCAPED_UNICODE
    );
    exit;
}

readfile(__DIR__ . '/data.json');
