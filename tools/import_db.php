<?php
declare(strict_types=1);

// Простая утилита импорта SQL без mysql.exe
// Использует креды из переменных окружения (DB_HOST, DB_USER, DB_PASS)
// или значения по умолчанию из задания.

$host = getenv('DB_HOST') ?: 'localhost';
$user = getenv('DB_USER') ?: 'Admin13';
$pass = getenv('DB_PASS') ?: 'Admin13';
$charset = 'utf8mb4';

$file = $argv[1] ?? (dirname(__DIR__) . DIRECTORY_SEPARATOR . 'db.sql');
if (!is_file($file)) {
    fwrite(STDERR, "Не найден SQL-файл: {$file}\n");
    exit(1);
}

$dsn = "mysql:host={$host};charset={$charset}"; // без dbname, чтобы можно было выполнить CREATE DATABASE
$options = [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES => false,
];

$pdo = null;
$errors = [];
$attempts = [
    ['user' => $user, 'pass' => $pass],
    ['user' => 'root', 'pass' => $pass],
];
foreach ($attempts as $cred) {
    try {
        $pdo = new PDO($dsn, $cred['user'], $cred['pass'], $options);
        $user = $cred['user'];
        break;
    } catch (PDOException $e) {
        $errors[] = $e->getMessage();
        $pdo = null;
    }
}
if (!$pdo) {
    fwrite(STDERR, "Ошибка подключения к MySQL. Попробованы варианты входа: '" . implode("' | '", array_map(fn($c) => $c['user'], $attempts)) . "'.\nПоследняя ошибка: " . end($errors) . "\n");
    exit(2);
}

$sql = file_get_contents($file);
if ($sql === false) {
    fwrite(STDERR, "Не удалось прочитать файл: {$file}\n");
    exit(3);
}

// Удалим BOM и приведем к UNIX-переводам строк
$sql = preg_replace('/^\xEF\xBB\xBF/', '', $sql);
$sql = str_replace(["\r\n", "\r"], "\n", $sql);

// Уберем построчные комментарии -- ...
$lines = explode("\n", $sql);
$filtered = [];
foreach ($lines as $line) {
    $trim = ltrim($line);
    if (strpos($trim, '--') === 0) continue;
    $filtered[] = $line;
}
$sql = implode("\n", $filtered);

// Грубое разбиение по ; вне строк — для простых скриптов достаточно
$statements = [];
$buf = '';
$in = false; $q = '';
$len = strlen($sql);
for ($i = 0; $i < $len; $i++) {
    $ch = $sql[$i];
    if ($in) {
        if ($ch === $q) {
            $escaped = ($i > 0 && $sql[$i-1] === '\\');
            if (!$escaped) { $in = false; $q = ''; }
        }
        $buf .= $ch;
        continue;
    }
    if ($ch === '\'' || $ch === '"') { $in = true; $q = $ch; $buf .= $ch; continue; }
    if ($ch === ';') { $statements[] = $buf; $buf = ''; continue; }
    $buf .= $ch;
}
$bufTrim = trim($buf);
if ($bufTrim !== '') $statements[] = $buf;

try {
    foreach ($statements as $stmt) {
        $stmt = trim($stmt);
        if ($stmt === '') continue;
        $pdo->exec($stmt);
    }
} catch (PDOException $e) {
    fwrite(STDERR, "Ошибка выполнения SQL: " . $e->getMessage() . "\n");
    exit(4);
}

fwrite(STDOUT, "OK\n");
