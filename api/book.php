<?php
// Приймає заявку на квиток з форми на сайті і зберігає її в таблицю bookings.
require __DIR__ . '/../inc/db.php';
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

function fail(int $code, string $msg): void {
    http_response_code($code);
    echo json_encode(['ok' => false, 'error' => $msg], JSON_UNESCAPED_UNICODE);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') fail(405, 'Метод не підтримується.');

$in = json_decode(file_get_contents('php://input'), true);
if (!is_array($in)) fail(400, 'Некоректний запит.');

// Антиспам: приховане поле має бути порожнім
if (!empty($in['website'])) { echo json_encode(['ok' => true]); exit; }

$date  = (string)($in['date']  ?? '');
$time  = (string)($in['time']  ?? '');
$qty   = (int)   ($in['qty']   ?? 0);
$name  = trim((string)($in['name']  ?? ''));
$email = trim((string)($in['email'] ?? ''));

// --- Перевірки ---
$d = DateTime::createFromFormat('Y-m-d', $date);
if (!$d || $d->format('Y-m-d') !== $date) fail(422, 'Оберіть дату візиту.');
$today = new DateTime('today');
if ($d < $today) fail(422, 'Дата візиту вже минула.');
if ($d > (clone $today)->modify("+{$CONFIG['max_days_ahead']} days")) fail(422, 'Занадто далека дата для бронювання.');

if (!preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $time)) fail(422, 'Оберіть час сеансу.');
if ($qty < 1 || $qty > 8) fail(422, 'Кількість квитків має бути від 1 до 8.');
if ($name === '' || ulen($name) > 100) fail(422, 'Вкажіть ім\'я.');
if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 150) fail(422, 'Введіть коректну адресу електронної пошти.');

try {
    $pdo = db();

    // Обмеження: не більше 3 заявок з однієї пошти за 10 хвилин
    $st = $pdo->prepare('SELECT COUNT(*) FROM bookings WHERE email = ? AND created_at > (NOW() - INTERVAL 10 MINUTE)');
    $st->execute([$email]);
    if ((int)$st->fetchColumn() >= 3) fail(429, 'Забагато заявок. Спробуйте за кілька хвилин.');

    $pdo->beginTransaction();

    // Знаходимо сеанс і блокуємо рядок, щоб два клієнти не купили останні місця одночасно
    $st = $pdo->prepare(
        "SELECT t.id, t.capacity, p.price_from
           FROM show_times t JOIN programs p ON p.id = t.program_id
          WHERE t.show_time = ? AND t.is_active = 1 AND p.bookable = 1 AND p.is_active = 1
          LIMIT 1 FOR UPDATE");
    $st->execute([$time . ':00']);
    $slot = $st->fetch();
    if (!$slot) { $pdo->rollBack(); fail(422, 'Такого сеансу немає.'); }

    // Якщо сеанс сьогодні й уже почався
    if ($date === $today->format('Y-m-d') && $time <= date('H:i')) {
        $pdo->rollBack(); fail(422, 'Цей сеанс уже розпочався. Оберіть інший час.');
    }

    // Вільні місця
    $st = $pdo->prepare("SELECT COALESCE(SUM(qty),0) FROM bookings
                          WHERE show_time_id = ? AND visit_date = ? AND status <> 'cancelled'");
    $st->execute([$slot['id'], $date]);
    $taken = (int)$st->fetchColumn();
    $left  = (int)$slot['capacity'] - $taken;
    if ($qty > $left) {
        $pdo->rollBack();
        fail(409, $left > 0 ? "На цей сеанс залишилось місць: {$left}." : 'На цей сеанс місць уже немає.');
    }

    $price = (float)$slot['price_from'];
    $st = $pdo->prepare('INSERT INTO bookings (show_time_id, visit_date, qty, unit_price, name, email)
                         VALUES (?, ?, ?, ?, ?, ?)');
    $st->execute([$slot['id'], $date, $qty, $price, $name, $email]);
    $id = (int)$pdo->lastInsertId();
    $pdo->commit();
} catch (Throwable $e) {
    if (isset($pdo) && $pdo->inTransaction()) $pdo->rollBack();
    error_log('DELPHI book.php: ' . $e->getMessage());
    fail(500, 'Помилка сервера. Спробуйте пізніше.');
}

// Сповіщення адміністратору (помилка листа не ламає бронювання)
$total = (int)($qty * $price);
send_mail($CONFIG['notify_to'], "Нова заявка #{$id}: {$d->format('d.m.Y')} {$time}",
    "Нова заявка на квитки\n\nДата: {$d->format('d.m.Y')}\nЧас: {$time}\nКвитків: {$qty}\n"
  . "Сума: від {$total} грн\nІм'я: {$name}\nEmail: {$email}\n\nПідтвердьте її в адмін-панелі.");

echo json_encode(['ok' => true, 'id' => $id, 'total' => $total], JSON_UNESCAPED_UNICODE);
