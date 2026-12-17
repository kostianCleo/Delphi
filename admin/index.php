<?php
require __DIR__ . '/_auth.php';
$flash = '';

// Зміна статусу заявки
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $id = (int)($_POST['id'] ?? 0);
    $status = $_POST['status'] ?? '';
    if ($id > 0 && in_array($status, ['new', 'confirmed', 'cancelled'], true)) {
        $st = db()->prepare('SELECT b.*, TIME_FORMAT(t.show_time, "%H:%i") AS tm
                               FROM bookings b JOIN show_times t ON t.id = b.show_time_id WHERE b.id = ?');
        $st->execute([$id]);
        $b = $st->fetch();
        if ($b && $b['status'] !== $status) {
            db()->prepare('UPDATE bookings SET status = ?, admin_note = ? WHERE id = ?')
                ->execute([$status, usub(trim($_POST['note'] ?? (string)$b['admin_note']), 500), $id]);
            $date = (new DateTime($b['visit_date']))->format('d.m.Y');
            if ($status === 'confirmed') {
                send_mail($b['email'], 'Ваше бронювання в Delphi підтверджено',
                    "Вітаємо, {$b['name']}!\n\nМісця підтверджено.\nДата: {$date}\nЧас: {$b['tm']}\n"
                  . "Квитків: {$b['qty']}\n\nДо зустрічі біля моря!\nDELPHI дельфінарій");
                $flash = "Заявку #{$id} підтверджено, клієнту надіслано лист.";
            } elseif ($status === 'cancelled') {
                send_mail($b['email'], 'Бронювання в Delphi скасовано',
                    "Вітаємо, {$b['name']}!\n\nНа жаль, бронювання на {$date} о {$b['tm']} скасовано.\n"
                  . "Напишіть нам, і ми підберемо інший час.\n\nDELPHI дельфінарій");
                $flash = "Заявку #{$id} скасовано, клієнту надіслано лист.";
            } else {
                $flash = "Заявку #{$id} повернуто в «Очікує підтвердження».";
            }
        }
    }
}

// Фільтри
$fStatus = $_GET['status'] ?? '';
$fDate   = $_GET['date'] ?? '';
$where = []; $args = [];
if (in_array($fStatus, ['new', 'confirmed', 'cancelled'], true)) { $where[] = 'b.status = ?'; $args[] = $fStatus; }
if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $fDate)) { $where[] = 'b.visit_date = ?'; $args[] = $fDate; }
$sql = 'SELECT b.*, TIME_FORMAT(t.show_time, "%H:%i") AS tm
          FROM bookings b JOIN show_times t ON t.id = b.show_time_id'
     . ($where ? ' WHERE ' . implode(' AND ', $where) : '')
     . ' ORDER BY b.visit_date DESC, t.show_time, b.id DESC LIMIT 300';
$st = db()->prepare($sql); $st->execute($args);
$rows = $st->fetchAll();
$newCount = (int)db()->query("SELECT COUNT(*) FROM bookings WHERE status='new'")->fetchColumn();
$labels = ['new' => 'Очікує підтвердження', 'confirmed' => 'Підтверджено', 'cancelled' => 'Скасовано'];

admin_head('Заявки'); admin_nav(); ?>
<main>
  <h2>Заявки на квитки <?php if ($newCount): ?><span class="tag new">нових: <?= $newCount ?></span><?php endif; ?></h2>
  <?php if ($flash): ?><p class="ok"><?= h($flash) ?></p><?php endif; ?>
  <form class="filters" method="get">
    <label>Статус<br><select name="status">
      <option value="">Усі</option>
      <?php foreach ($labels as $k => $v): ?><option value="<?= $k ?>" <?= $fStatus === $k ? 'selected' : '' ?>><?= h($v) ?></option><?php endforeach; ?>
    </select></label>
    <label>Дата візиту<br><input type="date" name="date" value="<?= h($fDate) ?>"></label>
    <button class="p" type="submit">Показати</button>
    <a class="btn" href="index.php">Скинути</a>
  </form>
  <div class="scroll"><table>
    <thead><tr><th>#</th><th>Візит</th><th>Клієнт</th><th>Квитків / сума</th><th>Статус</th><th>Дії</th></tr></thead>
    <tbody>
    <?php if (!$rows): ?><tr><td colspan="6">Заявок немає.</td></tr><?php endif; ?>
    <?php foreach ($rows as $r): ?>
      <tr>
        <td><?= (int)$r['id'] ?><br><small><?= h(date('d.m H:i', strtotime($r['created_at']))) ?></small></td>
        <td><b><?= h(date('d.m.Y', strtotime($r['visit_date']))) ?></b><br><?= h($r['tm']) ?></td>
        <td><?= h($r['name']) ?><br><a href="mailto:<?= h($r['email']) ?>"><?= h($r['email']) ?></a></td>
        <td><?= (int)$r['qty'] ?> / від <?= (int)($r['qty'] * $r['unit_price']) ?> грн</td>
        <td><span class="tag <?= h($r['status']) ?>"><?= h($labels[$r['status']]) ?></span></td>
        <td>
          <?php foreach (['confirmed' => 'Підтвердити', 'cancelled' => 'Скасувати', 'new' => 'Повернути'] as $s => $txt):
                if ($s === $r['status']) continue; ?>
            <form class="inline" method="post">
              <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>">
              <input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
              <input type="hidden" name="status" value="<?= $s ?>">
              <button type="submit" <?= $s === 'confirmed' ? 'class="p"' : '' ?>><?= h($txt) ?></button>
            </form>
          <?php endforeach; ?>
        </td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table></div>
</main></body></html>
