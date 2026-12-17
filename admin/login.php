<?php
require __DIR__ . '/../inc/db.php';
require __DIR__ . '/_layout.php';
session_boot();
header('X-Frame-Options: DENY');
$err = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    // Захист від підбору пароля: 5 спроб, далі блокування на 10 хвилин
    $_SESSION['fails'] = $_SESSION['fails'] ?? 0;
    $_SESSION['lock_until'] = $_SESSION['lock_until'] ?? 0;
    if (time() < $_SESSION['lock_until']) {
        $err = 'Забагато спроб. Зачекайте кілька хвилин.';
    } else {
        $st = db()->prepare('SELECT id, password_hash FROM admins WHERE login = ?');
        $st->execute([trim($_POST['login'] ?? '')]);
        $a = $st->fetch();
        // password_verify виконуємо завжди, щоб час відповіді не видавав наявність логіна
        $hash = $a['password_hash'] ?? '$2y$10$usesomesillystringforsalt.usesomesillystringfore9Zx8Pq1K';
        if (password_verify((string)($_POST['password'] ?? ''), $hash) && $a) {
            session_regenerate_id(true);
            $_SESSION['admin_id'] = (int)$a['id'];
            $_SESSION['fails'] = 0;
            header('Location: index.php'); exit;
        }
        usleep(400000);
        if (++$_SESSION['fails'] >= 5) { $_SESSION['lock_until'] = time() + 600; $_SESSION['fails'] = 0; }
        $err = 'Невірний логін або пароль.';
    }
}
admin_head('Вхід'); ?>
<div class="box">
  <h2>Вхід</h2>
  <?php if ($err): ?><p class="err"><?= h($err) ?></p><?php endif; ?>
  <form method="post">
    <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>">
    <label>Логін<input name="login" autocomplete="username" required></label>
    <label>Пароль<input name="password" type="password" autocomplete="current-password" required></label>
    <button class="p" type="submit">Увійти</button>
  </form>
</div></body></html>
