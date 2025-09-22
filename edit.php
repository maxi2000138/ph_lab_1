<?php
declare(strict_types=1);
require_once __DIR__ . '/config.php';

$pdo = db();
$errors = [];

$id = $_GET['id'] ?? $_POST['id'] ?? null;
if ($id === null || !ctype_digit((string)$id)) {
    http_response_code(400);
    die('Некорректный или отсутствующий параметр id');
}
$id = (int)$id;

$stmt = $pdo->prepare('SELECT * FROM products WHERE id = :id');
$stmt->execute([':id' => $id]);
$product = $stmt->fetch();
if (!$product) {
    http_response_code(404);
    die('Товар не найден');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = trim($_POST['title'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $price = $_POST['price'] ?? '';
    $category_id = $_POST['category_id'] ?? '';
    $status = isset($_POST['status']) ? 1 : 0;

    if ($title === '' || strlen($title) > 255) {
        $errors[] = 'Название обязательно и должно быть не длиннее 255 символов.';
    }

    if (!is_numeric($price) || (float)$price < 0) {
        $errors[] = 'Цена должна быть числом больше или равным 0.';
    }

    $categoryIdVal = null;
    if ($category_id !== '') {
        if (!ctype_digit((string)$category_id)) {
            $errors[] = 'ID категории должен быть целым числом или пустым.';
        } else {
            $categoryIdVal = (int)$category_id;
        }
    }

    if (!$errors) {
        $stmt = $pdo->prepare('UPDATE products SET title = :title, description = :description, price = :price, category_id = :category_id, status = :status WHERE id = :id');
        $stmt->execute([
            ':title' => $title,
            ':description' => $description !== '' ? $description : null,
            ':price' => number_format((float)$price, 2, '.', ''),
            ':category_id' => $categoryIdVal,
            ':status' => $status,
            ':id' => $id,
        ]);
        header('Location: /index.php');
        exit;
    }
} else {
    $_POST = $product;
}

include __DIR__ . '/partials/header.php';
?>

<h1 class="h3 mb-3">Редактировать товар #<?= (int)$product['id'] ?></h1>

<?php if ($errors): ?>
  <div class="alert alert-danger"><ul class="mb-0">
    <?php foreach ($errors as $e): ?><li><?= h($e) ?></li><?php endforeach; ?>
  </ul></div>
<?php endif; ?>

<form method="post" class="row g-3">
  <input type="hidden" name="id" value="<?= (int)$product['id'] ?>">
  <div class="col-md-6">
    <label class="form-label">Название *</label>
    <input type="text" name="title" class="form-control" required maxlength="255" value="<?= h($_POST['title'] ?? '') ?>">
  </div>
  <div class="col-md-6">
    <label class="form-label">Цена (BYN) *</label>
    <input type="number" step="0.01" min="0" name="price" class="form-control" required value="<?= h((string)($_POST['price'] ?? '')) ?>">
  </div>
  <div class="col-12">
    <label class="form-label">Описание</label>
    <textarea name="description" class="form-control" rows="4"><?= h($_POST['description'] ?? '') ?></textarea>
  </div>
  <div class="col-md-6">
    <label class="form-label">ID категории</label>
    <input type="number" name="category_id" class="form-control" value="<?= h((string)($_POST['category_id'] ?? '')) ?>">
  </div>
  <div class="col-md-6 d-flex align-items-center">
    <div class="form-check mt-3">
      <input class="form-check-input" type="checkbox" name="status" id="status" <?= (isset($_POST['status']) ? (($_POST['status'] ? 'checked' : '')) : ((int)$product['status'] === 1 ? 'checked' : '')) ?> >
      <label class="form-check-label" for="status">Активен</label>
    </div>
  </div>
  <div class="col-12">
    <button type="submit" class="btn btn-primary">Сохранить изменения</button>
    <a href="/index.php" class="btn btn-secondary">Отмена</a>
  </div>
</form>

<?php include __DIR__ . '/partials/footer.php'; ?>
