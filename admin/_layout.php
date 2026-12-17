<?php
function admin_head(string $title): void { ?>
<!doctype html><html lang="uk"><head><meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex,nofollow">
<title><?= h($title) ?> · DELPHI admin</title>
<style>
 body{font:15px/1.5 system-ui,sans-serif;margin:0;background:#f4f6f8;color:#1b2430}
 header{background:#0f3d57;color:#fff;padding:12px 20px;display:flex;justify-content:space-between;align-items:center}
 header a{color:#cfe8f5;margin-left:16px}
 main{max-width:1100px;margin:24px auto;padding:0 16px}
 table{width:100%;border-collapse:collapse;background:#fff;border-radius:8px;overflow:hidden}
 th,td{padding:9px 12px;text-align:left;border-bottom:1px solid #e5e9ee;vertical-align:top}
 th{background:#e9eff4;font-size:13px}
 .scroll{overflow-x:auto}
 .tag{padding:2px 8px;border-radius:99px;font-size:12px;white-space:nowrap}
 .new{background:#fff1cc}.confirmed{background:#d6f5df}.cancelled{background:#fbd9d9}
 button,.btn{font:inherit;padding:5px 10px;border:1px solid #0f3d57;background:#fff;color:#0f3d57;border-radius:6px;cursor:pointer;text-decoration:none}
 button.p{background:#0f3d57;color:#fff}
 input,select{font:inherit;padding:6px 8px;border:1px solid #b8c4ce;border-radius:6px}
 form.inline{display:inline}
 .box{max-width:360px;margin:80px auto;background:#fff;padding:24px;border-radius:10px}
 .box input{width:100%;box-sizing:border-box;margin:6px 0 14px}
 .err{color:#b00020}.ok{color:#17803d}
 .filters{display:flex;gap:10px;flex-wrap:wrap;margin-bottom:16px;align-items:end}
</style></head><body>
<?php }
function admin_nav(): void { ?>
<header><b>DELPHI · Адмін-панель</b><span><a href="index.php">Заявки</a><a href="logout.php">Вийти</a></span></header>
<?php }
