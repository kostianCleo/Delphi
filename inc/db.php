<?php
// Підключення до бази (PDO) і загальні помічники.
$CONFIG = require __DIR__ . '/config.php';
date_default_timezone_set($CONFIG['timezone']);

function db(): PDO {
    static $pdo = null;
    global $CONFIG;
    if ($pdo === null) {
        $pdo = new PDO(
            "mysql:host={$CONFIG['db_host']};dbname={$CONFIG['db_name']};charset=utf8mb4",
            $CONFIG['db_user'], $CONFIG['db_pass'],
            [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
            ]
        );
    }
    return $pdo;
}

function h(?string $s): string {            // екранування для HTML
    return htmlspecialchars((string)$s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function clean_header(string $s): string {  // захист від ін'єкцій у заголовки листа
    return trim(preg_replace('/[\r\n]+/', ' ', $s));
}

function send_mail(string $to, string $subject, string $body): bool {
    global $CONFIG;
    $from = clean_header($CONFIG['mail_from']);
    $headers = "From: DELPHI <{$from}>\r\n"
             . "MIME-Version: 1.0\r\n"
             . "Content-Type: text/plain; charset=UTF-8\r\n";
    $subj = '=?UTF-8?B?' . base64_encode(clean_header($subject)) . '?=';
    return @mail(clean_header($to), $subj, $body, $headers);
}

function session_boot(): void {
    if (session_status() === PHP_SESSION_NONE) {
        session_set_cookie_params([
            'httponly' => true,
            'samesite' => 'Lax',
            'secure'   => !empty($_SERVER['HTTPS']),
        ]);
        session_start();
    }
}

function csrf_token(): string {
    session_boot();
    if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(32));
    return $_SESSION['csrf'];
}
function csrf_check(): void {
    session_boot();
    $ok = isset($_POST['csrf'], $_SESSION['csrf']) && hash_equals($_SESSION['csrf'], $_POST['csrf']);
    if (!$ok) { http_response_code(403); exit('Недійсний токен форми. Оновіть сторінку.'); }
}

// Довжина і обрізання UTF-8 без залежності від розширення mbstring
function ulen(string $s): int {
    $n = preg_match_all('/./us', $s);
    return $n === false ? PHP_INT_MAX : $n;     // некоректний UTF-8 вважаємо надто довгим
}
function usub(string $s, int $max): string {
    return preg_match('/^.{0,' . $max . '}/us', $s, $m) ? $m[0] : '';
}
