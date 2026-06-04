<?php
require_once 'db.php';

if (isset($_GET['logout'])) {
    session_destroy();
    header('Location: login.php');
    exit;
}

if (isset($_SESSION['user_id'])) {
    header('Location: ' . ($_SESSION['role'] === 'admin' ? 'admin.php' : 'cabinet.php'));
    exit;
}

$error = '';
$success = '';
if (isset($_GET['registered'])) {
    $success = 'Регистрация успешна! Войдите в систему.';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $login = trim($_POST['login'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($login && $password) {
        $stmt = $pdo->prepare("SELECT * FROM users WHERE login = ?");
        $stmt->execute([$login]);
        $user = $stmt->fetch();

        if ($user && password_verify($password, $user['password'])) {
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['login'] = $user['login'];
            $_SESSION['fio'] = $user['fio'];
            $_SESSION['role'] = $user['role'];

            header('Location: ' . ($user['role'] === 'admin' ? 'admin.php' : 'cabinet.php'));
            exit;
        } else {
            $error = 'Неверный логин или пароль!';
        }
    } else {
        $error = 'Заполните все поля!';
    }
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title>Вход - Пассажирам.РФ</title>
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
            <h2>Вход</h2>
            <?php if ($success): ?><div class="alert" style="background:rgba(40,167,69,0.1); color:var(--success-color); border-color:var(--success-color);"><?= htmlspecialchars($success) ?></div><?php endif; ?>
            <?php if ($error): ?><div class="alert"><?= htmlspecialchars($error) ?></div><?php endif; ?>
            <form method="POST" action="login.php">
                <div class="form-group"><label>Логин</label><input type="text" name="login" required></div>
                <div class="form-group"><label>Пароль</label><input type="password" name="password" required></div>
                <button type="submit" class="btn">Войти</button>
                <a href="register.php" class="auth-nav-link">Регистрация</a>
            </form>
        </div>
    </main>
    <footer>
        <div class="container">
            <div class="contacts-footer"><span>Горячая линия: +7 (495) 123-45-67</span><span>ул. Большая Ордынка, д. 15</span></div>
            &copy; 2026 Пассажирам.РФ
        </div>
    </footer>
</body>
</html>
