<?php
/**
 * Лабораторна робота №8
 * 1. Отримання JSON через curl_exec() (або file_get_contents()) з GET-параметрами.
 * 2. Перетворення JSON в об'єкти PHP за допомогою json_decode().
 * 3. Об'єднання всіх записів про людей в один масив і виведення в HTML-таблицю.
 */

// ---------- 1. Формування URL з GET-параметрами ----------
$params = [
    'user' => 'student',
    'pass' => 'p@ssw0rd',
];

// Оригінальна адреса не працює, тому звертаємось до власного lab8.php,
// що лежить у тій самій папці на локальному сервері.
$scheme  = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
$host    = $_SERVER['HTTP_HOST'] ?? 'localhost';
$dir     = rtrim(dirname($_SERVER['SCRIPT_NAME'] ?? '/'), '/\\');
$baseUrl = "$scheme://$host$dir/lab8.php";
// $baseUrl = 'http://lab.vntu.org/api-server/lab8.php'; // оригінальна адреса

$url = $baseUrl . '?' . http_build_query($params); // pass буде закодовано як p%40ssw0rd

// ---------- Отримання даних ----------
function getJson(string $url): string|false
{
    // Варіант 1: curl_exec()
    if (function_exists('curl_init')) {
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_TIMEOUT, 10);
        $response = curl_exec($ch);
        $code     = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        if ($response !== false && $code === 200) {
            return $response;
        }
    }

    // Варіант 2: file_get_contents()
    $response = @file_get_contents($url);
    return $response;
}

$json   = getJson($url);
$source = $url;

// Якщо HTTP-запит не вдався (наприклад, вбудований сервер PHP працює в один потік),
// читаємо локальний файл напряму.
if ($json === false || $json === '') {
    $json   = file_get_contents(__DIR__ . '/data.json');
    $source = 'локальний файл data.json';
}

// ---------- 2. json_decode() — перетворення JSON в об'єкти PHP ----------
$data = json_decode($json); // без true -> отримуємо об'єкти stdClass

if ($data === null) {
    die('Помилка розбору JSON: ' . json_last_error_msg());
}

// ---------- 3. Об'єднання всіх записів в один масив ----------
$people = [];
if (isset($data->groups)) {
    foreach ($data->groups as $groupName => $group) {
        foreach ($group as $person) {
            $person->group = $groupName; // додаємо назву групи для наочності
            $people[] = $person;
        }
    }
}

function e($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}
?>
<!DOCTYPE html>
<html lang="uk">
<head>
    <meta charset="UTF-8">
    <title>Лабораторна робота №8 — JSON у PHP</title>
    <style>
        body  { font-family: Arial, sans-serif; margin: 30px; background: #f5f7fa; }
        h1    { color: #2c3e50; }
        .info { color: #555; margin-bottom: 15px; font-size: 14px; }
        table { border-collapse: collapse; background: #fff; }
        th, td { border: 1px solid #ccc; padding: 8px 12px; text-align: left; }
        th    { background: #2c3e50; color: #fff; }
        tr:nth-child(even) { background: #f0f3f7; }
    </style>
</head>
<body>
    <h1>Список людей (об'єднаний масив)</h1>
    <div class="info">
        Джерело даних: <code><?= e($source) ?></code><br>
        Статус відповіді: <b><?= e($data->status ?? '—') ?></b>,
        усього записів: <b><?= count($people) ?></b>
    </div>

    <?php if (empty($people)): ?>
        <p>Дані відсутні<?= isset($data->message) ? ': ' . e($data->message) : '' ?>.</p>
    <?php else: ?>
        <table>
            <tr>
                <th>№</th>
                <th>ID</th>
                <th>Прізвище</th>
                <th>Ім'я</th>
                <th>Вік</th>
                <th>E-mail</th>
                <th>Місто</th>
                <th>Група</th>
            </tr>
            <?php foreach ($people as $i => $p): ?>
                <tr>
                    <td><?= $i + 1 ?></td>
                    <td><?= e($p->id) ?></td>
                    <td><?= e($p->surname) ?></td>
                    <td><?= e($p->name) ?></td>
                    <td><?= e($p->age) ?></td>
                    <td><?= e($p->email) ?></td>
                    <td><?= e($p->city) ?></td>
                    <td><?= e($p->group) ?></td>
                </tr>
            <?php endforeach; ?>
        </table>
    <?php endif; ?>
</body>
</html>
