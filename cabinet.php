<?php
require_once 'db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] === 'admin') {
    header('Location: login.php');
    exit;
}

$user_id = $_SESSION['user_id'];
$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_request'])) {
    $transport = $_POST['transport'] ?? '';
    $start_date_raw = trim($_POST['start_date'] ?? '');
    $payment = $_POST['payment'] ?? '';

    if ($transport && $start_date_raw && $payment) {
        if (preg_match('/^(\d{2})\.(\d{2})\.(\d{4})$/', $start_date_raw, $matches)) {
            $day = (int)$matches[1];
            $month = (int)$matches[2];
            $year = (int)$matches[3];

            if (checkdate($month, $day, $year)) {
                $mysql_date = "$year-$month-$day";
                $stmt = $pdo->prepare("INSERT INTO requests (user_id, transport_type, start_date, payment_method) VALUES (?, ?, ?, ?)");
                try {
                    $stmt->execute([$user_id, $transport, $mysql_date, $payment]);
                    $success = 'Заявка успешно отправлена!';
                } catch (PDOException $e) {
                    $error = 'Ошибка создания заявки: ' . $e->getMessage();
                }
            } else {
                $error = 'Ошибка: несуществующая дата!';
            }
        } else {
            $error = 'Формат даты должен быть ДД.ММ.ГГГГ!';
        }
    } else {
        $error = 'Все поля обязательны!';
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_review'])) {
    $req_id = (int)($_POST['request_id'] ?? 0);
    $comment = trim($_POST['comment'] ?? '');

    if ($req_id && $comment) {
        $stmt = $pdo->prepare("SELECT status FROM requests WHERE id = ? AND user_id = ?");
        $stmt->execute([$req_id, $user_id]);
        $req = $stmt->fetch();

        if ($req && $req['status'] !== 'Новая') {
            $stmt = $pdo->prepare("INSERT INTO reviews (request_id, user_id, comment) VALUES (?, ?, ?) ON DUPLICATE KEY UPDATE comment = ?");
            try {
                $stmt->execute([$req_id, $user_id, $comment, $comment]);
                $success = 'Отзыв отправлен!';
            } catch (PDOException $e) {
                $error = 'Ошибка отзыва: ' . $e->getMessage();
            }
        } else {
            $error = 'Нельзя оставить отзыв!';
        }
    }
}

$stmt = $pdo->prepare("SELECT r.*, re.comment FROM requests r LEFT JOIN reviews re ON r.id = re.request_id WHERE r.user_id = ? ORDER BY r.created_at DESC");
$stmt->execute([$user_id]);
$requests = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title>Кабинет - Пассажирам.РФ</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <div id="toast-container" class="toast-container"></div>
    <header>
        <div class="container header-content">
            <div class="logo-container"><img src="assets/logo2.svg" alt="Logo" class="logo"><h1>Личный кабинет</h1></div>
            <a href="login.php?logout=1" class="logout-btn">Выход</a>
        </div>
    </header>

    <main class="container">
        <div style="font-size:16px; margin-bottom:20px; font-weight:bold; color:var(--dark)">
            Добро пожаловать, <?= htmlspecialchars($_SESSION['fio']) ?>!
        </div>

        <div class="cabinet-grid">
            <div>
                <!-- Слайдер -->
                <div class="slider-container">
                    <button class="slider-btn prev" onclick="moveSlide(-1)">&lt;</button>
                    <button class="slider-btn next" onclick="moveSlide(1)">&gt;</button>
                    <div class="slide active" style="background-image:url('images/image (1).jpeg')"></div>
                    <div class="slide" style="background-image:url('images/image (2).jpeg')"></div>
                    <div class="slide" style="background-image:url('images/image (3).jpeg')"></div>
                    <div class="slide" style="background-image:url('images/image (4).jpeg')"></div>
                </div>

                <?php if ($error): ?><div class="alert"><?= htmlspecialchars($error) ?></div><?php endif; ?>
                <?php if ($success): ?><div class="alert" style="background:rgba(40,167,69,0.1); color:var(--success-color); border-color:var(--success-color);"><?= htmlspecialchars($success) ?></div><?php endif; ?>

                <!-- Форма создания -->
                <div style="background:var(--white); padding:20px; border-radius:12px; border:1px solid var(--border-color)">
                    <h3 style="margin-top:0">Оформление заявки</h3>
                    <form method="POST" action="cabinet.php">
                        <input type="hidden" name="submit_request" value="1">
                        <div class="form-group">
                            <label>Транспорт</label>
                            <select name="transport" required>
                                <option value="">Выберите...</option>
                                <option value="Автобус">Автобус</option>
                                <option value="Электробус">Электробус</option>
                                <option value="Трамвай">Трамвай</option>
                            </select>
                        </div>
                        <div class="form-group"><label>Дата старта</label><input type="text" name="start_date" placeholder="ДД.ММ.ГГГГ" required pattern="\d{2}\.\d{2}\.\d{4}" oninput="formatDate(this)"></div>
                        <div class="form-group">
                            <label>Оплата</label>
                            <select name="payment" required>
                                <option value="">Выберите...</option>
                                <option value="предоплата по QR-коду">предоплата по QR-коду</option>
                                <option value="оплата картой МИР">оплата картой МИР</option>
                                <option value="постоплата в офисе организации">постоплата в офисе организации</option>
                            </select>
                        </div>
                        <button type="submit" class="btn">Отправить</button>
                    </form>
                </div>
            </div>

            <!-- История -->
            <div>
                <h3 style="margin-top:0">Мои заявки</h3>
                <div class="requests-container">
                    <?php if (empty($requests)): ?>
                        <p style="text-align:center; color:var(--grey); font-size:14px">У вас пока нет заявок.</p>
                    <?php else: ?>
                        <?php foreach ($requests as $r): ?>
                            <?php 
                                $badgeClass = 'badge-new';
                                if ($r['status'] === 'Идет обучение') $badgeClass = 'badge-progress';
                                if ($r['status'] === 'Обучение завершено') $badgeClass = 'badge-completed';
                            ?>
                            <div class="request-card">
                                <div class="row"><span class="label">Курс:</span><span class="val"><?= htmlspecialchars($r['transport_type']) ?></span></div>
                                <div class="row"><span class="label">Старт:</span><span class="val"><?= htmlspecialchars(date('d.m.Y', strtotime($r['start_date']))) ?></span></div>
                                <div class="row"><span class="label">Оплата:</span><span class="val"><?= htmlspecialchars($r['payment_method']) ?></span></div>
                                <div class="row" style="align-items:center"><span class="label">Статус:</span>
                                    <span class="badge <?= $badgeClass ?>"><?= htmlspecialchars($r['status']) ?></span>
                                </div>
                                <?php if ($r['status'] !== 'Новая'): ?>
                                    <?php if ($r['comment']): ?>
                                        <div class="review-text"><strong>Отзыв:</strong> <?= htmlspecialchars($r['comment']) ?></div>
                                    <?php else: ?>
                                        <button class="btn btn-secondary" style="padding:6px; font-size:12px; margin-top:6px; width:auto" onclick="openReviewModal(<?= $r['id'] ?>)">Оставить отзыв</button>
                                    <?php endif; ?>
                                <?php endif; ?>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </main>

    <!-- Модалка -->
    <div id="reviewModal" class="modal">
        <div class="modal-content">
            <h3 style="margin-top:0; margin-bottom:16px">Оставить отзыв</h3>
            <form method="POST" action="cabinet.php">
                <input type="hidden" name="submit_review" value="1">
                <input type="hidden" id="modal-req-id" name="request_id" value="">
                <div class="form-group"><label>Ваш отзыв</label><textarea name="comment" rows="4" required></textarea></div>
                <div style="display:flex; gap:8px">
                    <button type="submit" class="btn" style="flex:1">Отправить</button>
                    <button type="button" class="btn btn-secondary" style="flex:1" onclick="closeReviewModal()">Отмена</button>
                </div>
            </form>
        </div>
    </div>

    <footer>
        <div class="container">
            <div class="contacts-footer"><span>Горячая линия: +7 (495) 123-45-67</span><span>ул. Большая Ордынка, д. 15</span></div>
            &copy; 2026 Пассажирам.РФ
        </div>
    </footer>

    <script>
        const $ = id => document.getElementById(id);
        function openReviewModal(id) {
            $('modal-req-id').value = id;
            $('reviewModal').classList.add('active');
        }
        function closeReviewModal() { $('reviewModal').classList.remove('active'); }

        let currentSlide = 0;
        const slides = document.querySelectorAll('.slide');
        function showSlide(index) {
            slides[currentSlide].classList.remove('active');
            currentSlide = (index + slides.length) % slides.length;
            slides[currentSlide].classList.add('active');
        }
        function moveSlide(direction) { showSlide(currentSlide + direction); }

        function formatDate(input) {
            let value = input.value.replace(/\D/g, '');
            if (value.length > 8) value = value.slice(0, 8);
            let formatted = '';
            if (value.length > 0) formatted += value.substring(0, 2);
            if (value.length > 2) formatted += '.' + value.substring(2, 4);
            if (value.length > 4) formatted += '.' + value.substring(4, 8);
            input.value = formatted;
        }
    </script>
</body>
</html>
