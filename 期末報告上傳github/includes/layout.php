<?php
declare(strict_types=1);

require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/functions.php';

function render_header(string $title): void
{
    $user = current_user();
    $prefix = str_contains($_SERVER['SCRIPT_NAME'] ?? '', '/admin/') ? '../' : '';
    ?>
<!doctype html>
<html lang="zh-Hant">
  <head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= h($title) ?> | <?= h(SITE_NAME) ?></title>
    <link rel="stylesheet" href="<?= h($prefix) ?>style.css">
  </head>
  <body>
    <header class="topbar">
      <a class="brand" href="<?= h($prefix) ?>index.php"><span>CL</span><strong>小卡島</strong></a>
      <nav>
        <a href="<?= h($prefix) ?>index.php">商品</a>
        <a href="<?= h($prefix) ?>member.php">會員中心</a>
        <a href="<?= h($prefix) ?>seller.php">賣家中心</a>
        <a href="<?= h($prefix) ?>admin/index.php">後台</a>
      </nav>
      <div class="account">
        <?php if ($user): ?>
          <span><?= h($user['username']) ?> / <?= h($user['role']) ?></span>
          <a class="button ghost" href="<?= h($prefix) ?>logout.php">登出</a>
        <?php else: ?>
          <a class="button" href="<?= h($prefix) ?>login.php">登入</a>
        <?php endif; ?>
      </div>
    </header>
    <main>
    <?php
}

function render_footer(): void
{
    ?>
    </main>
    <footer class="footer">
      <p>期末專題：PHP + MySQL 小卡二手交易平台，含前台、會員、賣家、後台與資料庫。</p>
    </footer>
  </body>
</html>
    <?php
}
