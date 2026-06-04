<?php
require_once 'db.php';

if (isset($_SESSION['user_id'])) {
    header('Location: ' . ($_SESSION['role'] === 'admin' ? 'admin.php' : 'cabinet.php'));
    exit;
}

if (isset($_GET['check_login'])) {
    $stmt = $pdo->prepare("SELECT id FROM users WHERE login = ?");
    $stmt->execute([$_GET['check_login']]);
    header('Content-Type: application/json');
    echo json_encode(['exists' => (bool)$stmt->fetch()]);
    exit;
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $fio = trim($_POST['fio'] ?? '');
    $login = trim($_POST['login'] ?? '');
    $password = $_POST['password'] ?? '';
    $birth_date = $_POST['birth_date'] ?? '';
    $phone = trim($_POST['phone'] ?? '');
    $email = trim($_POST['email'] ?? '');

    if (empty($fio) || empty($login) || empty($password) || empty($birth_date) || empty($phone) || empty($email)) {
        $error = 'Все поля обязательны!';
    } elseif (strlen($login) < 6 || !preg_match('/^[a-zA-Z0-9]+$/', $login)) {
        $error = 'Неверный логин!';
    } elseif (strlen($password) < 8) {
        $error = 'Пароль слишком короткий!';
    } else {
        $stmt = $pdo->prepare("SELECT id FROM users WHERE login = ?");
        $stmt->execute([$login]);
        if ($stmt->fetch()) {
            $error = 'Логин уже занят!';
        } else {
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $pdo->prepare("INSERT INTO users (login, password, fio, birth_date, phone, email) VALUES (?, ?, ?, ?, ?, ?)");
            try {
                $stmt->execute([$login, $hash, $fio, $birth_date, $phone, $email]);
                header('Location: login.php?registered=1');
                exit;
            } catch (PDOException $e) {
                $error = 'Ошибка регистрации: ' . $e->getMessage();
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title>Регистрация - Пассажирам.РФ</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <header>
        <div class="container header-content">
            <div class="logo-container"><img src="assets/logo2.svg" alt="Logo" class="logo"><h1>Пассажирам.РФ</h1></div>
        </div>
    </header>
    <main class="container">
        <div class="auth-container">
            <h2>Регистрация</h2>
            <?php if ($error): ?><div class="alert"><?= htmlspecialchars($error) ?></div><?php endif; ?>
            <form id="reg-form" method="POST" action="register.php">
                <div class="form-group"><label>ФИО *</label><input type="text" name="fio" required placeholder="Иванов Иван Иванович"></div>
                <div class="form-group"><label>Логин *</label><input type="text" id="reg-login" name="login" required><div id="reg-login-error" class="error-hint"></div></div>
                <div class="form-group"><label>Пароль *</label><input type="password" id="reg-password" name="password" required><div id="reg-password-error" class="error-hint">Пароль слишком короткий (мин. 8)</div></div>
                <div class="form-group"><label>Дата рождения *</label><input type="date" name="birth_date" required></div>
                <div class="form-group"><label>Телефон *</label><input type="tel" name="phone" required placeholder="+7 (999) 999-99-99"></div>
                <div class="form-group"><label>E-mail *</label><input type="email" name="email" required></div>
                <button type="submit" class="btn">Зарегистрироваться</button>
                <a href="login.php" class="auth-nav-link">Назад ко входу</a>
            </form>
        </div>
    </main>
    <footer>
        <div class="container">
            <div class="contacts-footer"><span>Горячая линия: +7 (495) 123-45-67</span><span>ул. Большая Ордынка, д. 15</span></div>
            &copy; 2026 Пассажирам.РФ
        </div>
    </footer>
    <script>
        const $ = id => document.getElementById(id);
        let isRegLoginValid = false;
        
        $('reg-login').oninput = async () => {
            const v = $('reg-login').value.trim();
            const valid = v.length >= 6 && /^[a-zA-Z0-9]+$/.test(v);
            if (!valid) {
                $('reg-login-error').textContent = 'От 6 лат. букв/цифр';
                $('reg-login-error').style.display = 'block';
                isRegLoginValid = false;
                return;
            }
            try {
                const response = await fetch(`register.php?check_login=${encodeURIComponent(v)}`);
                const data = await response.json();
                if (data.exists) {
                    $('reg-login-error').textContent = 'Логин уже занят!';
                    $('reg-login-error').style.display = 'block';
                    isRegLoginValid = false;
                } else {
                    $('reg-login-error').style.display = 'none';
                    isRegLoginValid = true;
                }
            } catch (err) {
                console.error(err);
            }
        };

        $('reg-password').oninput = () => {
            $('reg-password-error').style.display = $('reg-password').value.length < 8 ? 'block' : 'none';
        };

        $('reg-form').onsubmit = (e) => {
            if (!isRegLoginValid || $('reg-password').value.length < 8) {
                e.preventDefault();
                alert('Пожалуйста, исправьте ошибки.');
            }
        };
    </script>
</body>
</html>
