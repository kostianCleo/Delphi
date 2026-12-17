<?php
// ОДНОРАЗОВО: створює першого адміністратора. Працює, лише поки таблиця admins порожня.
// Після створення ВИДАЛІТЬ цей файл із сервера.
require __DIR__ . '/../inc/db.php';
require __DIR__ . '/_layout.php';
session_boot();
$count = (int)db()->query('SELECT COUNT(*) FROM admins')->fetchColumn();
$msg = '';
if ($count > 0) {
    $msg = 'Адміністратор уже існує. Видаліть файл admin/setup.php із сервера.';
} elseif ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $login = trim($_POST['login'] ?? '');
    $pass  = (string)($_POST['password'] ?? '');
    if (!preg_match('/^[A-Za-z0-9_.-]{3,50}$/', $login)) $msg = 'Логін: 3–50 символів (латиниця, цифри, _ . -).';
    elseif (strlen($pass) < 10) $msg = 'Пароль має містити щонайменше 10 символів.';
    else {
        db()->prepare('INSERT INTO admins (login, password_hash) VALUES (?, ?)')
            ->execute([$login, password_hash($pass, PASSWORD_DEFAULT)]);
        $msg = 'Готово! Тепер ВИДАЛІТЬ файл admin/setup.php і увійдіть через login.php.';
        $count = 1;
    }
}
admin_head('Створення адміністратора'); ?>
<div class="box"><h2>Перший адміністратор</h2>
<?php if ($msg): ?><p class="<?= $count ? 'ok' : 'err' ?>"><?= h($msg) ?></p><?php endif; ?>
<?php if ($count === 0): ?>
<form method="post">
  <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>">
  <label>Логін<input name="login" required></label>
  <label>Пароль (від 10 символів)<input name="password" type="password" required></label>
  <button class="p" type="submit">Створити</button>
</form>
<?php endif; ?></div></body></html>
