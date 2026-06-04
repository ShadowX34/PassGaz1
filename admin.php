<?php
require_once 'db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: login.php');
    exit;
}

if (isset($_GET['update_status'])) {
    $req_id = (int)($_POST['id'] ?? 0);
    $status = $_POST['status'] ?? '';

    if ($req_id && in_array($status, ['Идет обучение', 'Обучение завершено'])) {
        $stmt = $pdo->prepare("UPDATE requests SET status = ? WHERE id = ?");
        $stmt->execute([$status, $req_id]);
        header('Content-Type: application/json');
        echo json_encode(['success' => true]);
        exit;
    }
    header('Content-Type: application/json');
    echo json_encode(['success' => false]);
    exit;
}

$transport_filter = $_GET['transport'] ?? '';
$status_filter = $_GET['status'] ?? '';
$sort_by = $_GET['sort'] ?? 'created_desc';

$where = [];
$params = [];

if ($transport_filter !== '') {
    $where[] = "r.transport_type = ?";
    $params[] = $transport_filter;
}
if ($status_filter !== '') {
    $where[] = "r.status = ?";
    $params[] = $status_filter;
}

$where_sql = $where ? "WHERE " . implode(" AND ", $where) : "";

// Пагинация
$count_stmt = $pdo->prepare("SELECT COUNT(*) FROM requests r $where_sql");
$count_stmt->execute($params);
$total_rows = $count_stmt->fetchColumn();

$limit = 5;
$total_pages = ceil($total_rows / $limit);
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
if ($page < 1) $page = 1;
if ($page > $total_pages && $total_pages > 0) $page = $total_pages;
$offset = ($page - 1) * $limit;

// Сортировка
$sort_sql = "r.created_at DESC";
if ($sort_by === 'start_asc') {
    $sort_sql = "r.start_date ASC";
} elseif ($sort_by === 'start_desc') {
    $sort_sql = "r.start_date DESC";
}

$query_sql = "
    SELECT r.*, u.fio, u.phone, re.comment AS review_comment 
    FROM requests r 
    JOIN users u ON r.user_id = u.id 
    LEFT JOIN reviews re ON r.id = re.request_id 
    $where_sql 
    ORDER BY $sort_sql 
    LIMIT $limit OFFSET $offset
";
$stmt = $pdo->prepare($query_sql);
$stmt->execute($params);
$requests = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title>Админка - Пассажирам.РФ</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <div id="toast-container" class="toast-container"></div>
    <header>
        <div class="container header-content">
            <div class="logo-container"><img src="assets/logo2.svg" alt="Logo" class="logo"><h1>Панель администратора</h1></div>
            <a href="login.php?logout=1" class="logout-btn">Выход</a>
        </div>
    </header>

    <main class="container">
        <h2>Заявки на обучение</h2>

        <!-- Фильтры -->
        <form method="GET" action="admin.php" class="admin-controls">
            <div class="form-group">
                <label>Фильтр транспорта</label>
                <select name="transport" onchange="this.form.submit()">
                    <option value="">Все виды</option>
                    <option value="Автобус" <?= $transport_filter === 'Автобус' ? 'selected' : '' ?>>Автобус</option>
                    <option value="Электробус" <?= $transport_filter === 'Электробус' ? 'selected' : '' ?>>Электробус</option>
                    <option value="Трамвай" <?= $transport_filter === 'Трамвай' ? 'selected' : '' ?>>Трамвай</option>
                </select>
            </div>
            <div class="form-group">
                <label>Фильтр статуса</label>
                <select name="status" onchange="this.form.submit()">
                    <option value="">Все статусы</option>
                    <option value="Новая" <?= $status_filter === 'Новая' ? 'selected' : '' ?>>Новая</option>
                    <option value="Идет обучение" <?= $status_filter === 'Идет обучение' ? 'selected' : '' ?>>Идет обучение</option>
                    <option value="Обучение завершено" <?= $status_filter === 'Обучение завершено' ? 'selected' : '' ?>>Обучение завершено</option>
                </select>
            </div>
            <div class="form-group">
                <label>Сортировка</label>
                <select name="sort" onchange="this.form.submit()">
                    <option value="created_desc" <?= $sort_by === 'created_desc' ? 'selected' : '' ?>>Сначала новые заявки</option>
                    <option value="start_asc" <?= $sort_by === 'start_asc' ? 'selected' : '' ?>>Старт обучения (возрастание)</option>
                    <option value="start_desc" <?= $sort_by === 'start_desc' ? 'selected' : '' ?>>Старт обучения (убывание)</option>
                </select>
            </div>
        </form>

        <!-- Таблица -->
        <div class="admin-table-container">
            <table>
                <thead>
                    <tr>
                        <th>Студент</th>
                        <th>Телефон</th>
                        <th>Транспорт</th>
                        <th>Старт</th>
                        <th>Статус</th>
                        <th>Действия</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($requests)): ?>
                        <tr><td colspan="6" style="text-align:center; color:var(--grey)">Заявки не найдены.</td></tr>
                    <?php else: ?>
                        <?php foreach ($requests as $r): ?>
                            <?php 
                                $badgeClass = 'badge-new';
                                if ($r['status'] === 'Идет обучение') $badgeClass = 'badge-progress';
                                if ($r['status'] === 'Обучение завершено') $badgeClass = 'badge-completed';
                            ?>
                            <tr>
                                <td>
                                    <strong><?= htmlspecialchars($r['fio']) ?></strong>
                                    <?php if ($r['review_comment']): ?>
                                        <div class="review-text">Отзыв: "<?= htmlspecialchars($r['review_comment']) ?>"</div>
                                    <?php endif; ?>
                                </td>
                                <td><?= htmlspecialchars($r['phone']) ?></td>
                                <td><?= htmlspecialchars($r['transport_type']) ?></td>
                                <td><?= htmlspecialchars(date('d.m.Y', strtotime($r['start_date']))) ?></td>
                                <td><span class="badge <?= $badgeClass ?>"><?= htmlspecialchars($r['status']) ?></span></td>
                                <td>
                                    <?php if ($r['status'] === 'Новая'): ?>
                                        <div class="admin-actions">
                                            <button class="btn-status-progress" onclick="changeStatus(<?= $r['id'] ?>, 'Идет обучение')">Начать</button>
                                            <button class="btn-status-completed" onclick="changeStatus(<?= $r['id'] ?>, 'Обучение завершено')">Завершить</button>
                                        </div>
                                    <?php elseif ($r['status'] === 'Идет обучение'): ?>
                                        <div class="admin-actions">
                                            <button class="btn-status-completed" onclick="changeStatus(<?= $r['id'] ?>, 'Обучение завершено')">Завершить</button>
                                        </div>
                                    <?php else: ?>
                                        <span style="color:var(--success-color); font-weight:bold">Завершен</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <!-- Пагинация -->
        <?php if ($total_pages > 1): ?>
            <div class="pagination">
                <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                    <?php if ($i === $page): ?>
                        <span class="active"><?= $i ?></span>
                    <?php else: ?>
                        <a href="admin.php?page=<?= $i ?>&transport=<?= urlencode($transport_filter) ?>&status=<?= urlencode($status_filter) ?>&sort=<?= urlencode($sort_by) ?>"><?= $i ?></a>
                    <?php endif; ?>
                <?php endfor; ?>
            </div>
        <?php endif; ?>
    </main>

    <footer>
        <div class="container">
            <div class="contacts-footer"><span>Горячая линия: +7 (495) 123-45-67</span></div>
            &copy; 2026 Пассажирам.РФ
        </div>
    </footer>

    <script>
        function showToast(msg) {
            const container = document.getElementById('toast-container');
            const toast = document.createElement('div');
            toast.className = 'toast toast-success';
            toast.innerHTML = `<span>${msg}</span>`;
            container.appendChild(toast);
            setTimeout(() => toast.classList.add('show'), 10);
            setTimeout(() => {
                toast.classList.remove('show');
                setTimeout(() => toast.remove(), 300);
            }, 2500);
        }

        async function changeStatus(id, newStatus) {
            const formData = new FormData();
            formData.append('id', id);
            formData.append('status', newStatus);

            try {
                const response = await fetch('admin.php?update_status=1', {
                    method: 'POST',
                    body: formData
                });
                const res = await response.json();
                if (res.success) {
                    showToast(`Статус изменен на "${newStatus}"`);
                    setTimeout(() => location.reload(), 1200);
                }
            } catch (err) {
                console.error(err);
            }
        }
    </script>
</body>
</html>
