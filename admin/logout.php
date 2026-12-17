<?php
require __DIR__ . '/../inc/db.php';
session_boot();
$_SESSION = [];
session_destroy();
header('Location: login.php');
