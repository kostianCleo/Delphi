<?php
require __DIR__ . '/../inc/db.php';
require __DIR__ . '/_layout.php';
session_boot();
header('X-Frame-Options: DENY');
header('Cache-Control: no-store');
if (empty($_SESSION['admin_id'])) { header('Location: login.php'); exit; }
