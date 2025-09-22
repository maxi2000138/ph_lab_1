<?php
declare(strict_types=1);
require_once __DIR__ . '/config.php';

$pdo = db();

$id = $_POST['id'] ?? $_GET['id'] ?? null;
if ($id === null || !ctype_digit((string)$id)) {
    http_response_code(400);
    die('Некорректный или отсутствующий параметр id');
}
$id = (int)$id;

$stmt = $pdo->prepare('UPDATE products SET status = 1 - status WHERE id = :id');
$stmt->execute([':id' => $id]);

header('Location: /index.php');
exit;
