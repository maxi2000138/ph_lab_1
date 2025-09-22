<?php
declare(strict_types=1);
require_once __DIR__ . '/config.php';

$pdo = db();

$stmt = $pdo->query('SELECT id, title, description, price, category_id, status, created_at FROM products ORDER BY created_at DESC');
$products = $stmt->fetchAll();

include __DIR__ . '/partials/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-3">
  <h1 class="h3">Список товаров</h1>
  <a href="/add.php" class="btn btn-primary">Добавить товар</a>
</div>

<div class="table-responsive">
  <table class="table table-striped table-hover align-middle">
    <thead>
      <tr>
        <th>ID</th>
        <th>Название</th>
        <th>Цена</th>
        <th>Категория</th>
        <th>Статус</th>
        <th>Создано</th>
        <th class="text-end">Действия</th>
      </tr>
    </thead>
    <tbody>
      <?php if (!$products): ?>
        <tr><td colspan="7" class="text-center text-muted">Записей пока нет</td></tr>
      <?php else: ?>
        <?php foreach ($products as $p): ?>
          <tr>
            <td><?= (int)$p['id'] ?></td>
            <td>
              <strong><?= h($p['title']) ?></strong>
              <?php if (!empty($p['description'])): ?>
                <div class="text-muted small"><?= nl2br(h($p['description'])) ?></div>
              <?php endif; ?>
            </td>
            <td><?= number_format((float)$p['price'], 2, '.', ' ') ?> BYN</td>
            <td><?= $p['category_id'] !== null ? (int)$p['category_id'] : '—' ?></td>
            <td>
              <?php if ((int)$p['status'] === 1): ?>
                <span class="badge bg-success badge-status">Активен</span>
              <?php else: ?>
                <span class="badge bg-secondary badge-status">Скрыт</span>
              <?php endif; ?>
            </td>
            <td><?= h($p['created_at']) ?></td>
            <td>
              <div class="d-flex gap-2 justify-content-end">
                <a href="/edit.php?id=<?= (int)$p['id'] ?>" class="btn btn-sm btn-outline-primary">Редактировать</a>
                <form action="/update_status.php" method="post" class="d-inline">
                  <input type="hidden" name="id" value="<?= (int)$p['id'] ?>">
                  <button type="submit" class="btn btn-sm btn-outline-warning">
                    <?= (int)$p['status'] === 1 ? 'Скрыть' : 'Показать' ?>
                  </button>
                </form>
                <form action="/delete.php" method="post" class="d-inline" onsubmit="return confirm('Удалить товар #<?= (int)$p['id'] ?>?');">
                  <input type="hidden" name="id" value="<?= (int)$p['id'] ?>">
                  <button type="submit" class="btn btn-sm btn-outline-danger">Удалить</button>
                </form>
              </div>
            </td>
          </tr>
        <?php endforeach; ?>
      <?php endif; ?>
    </tbody>
  </table>
</div>

<?php include __DIR__ . '/partials/footer.php'; ?>
