<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/layout.php';

require_role(['admin']);

$stats = [
    'users' => row('SELECT COUNT(*) AS total FROM users')['total'],
    'products' => row('SELECT COUNT(*) AS total FROM products')['total'],
    'orders' => row('SELECT COUNT(*) AS total, COALESCE(SUM(total_amount), 0) AS revenue FROM orders')['total'],
    'revenue' => row('SELECT COALESCE(SUM(total_amount), 0) AS total FROM orders')['total'],
    'reports' => row('SELECT COUNT(*) AS total FROM reports WHERE status IN ("open", "reviewing")')['total'],
];
$jobs = rows('SELECT * FROM scheduled_jobs ORDER BY id');
$logs = rows('SELECT a.*, u.username FROM audit_logs a LEFT JOIN users u ON u.id = a.actor_id ORDER BY a.created_at DESC LIMIT 8');

render_header('後台儀表板');
?>
<section class="page-head">
  <h1>後台管理儀表板</h1>
  <p>管理會員、商品、訂單、公告、檢舉、排程與稽核紀錄。</p>
</section>

<section class="admin-nav">
  <a class="button" href="users.php">會員管理</a>
  <a class="button" href="products.php">商品管理</a>
  <a class="button" href="orders.php">訂單管理</a>
  <a class="button" href="reports.php">檢舉管理</a>
  <a class="button" href="notices.php">公告管理</a>
</section>

<section class="dashboard">
  <article><span>會員數</span><strong><?= (int) $stats['users'] ?></strong></article>
  <article><span>商品數</span><strong><?= (int) $stats['products'] ?></strong></article>
  <article><span>訂單數</span><strong><?= (int) $stats['orders'] ?></strong></article>
  <article><span>成交額</span><strong><?= money($stats['revenue']) ?></strong></article>
  <article><span>待審檢舉</span><strong><?= (int) $stats['reports'] ?></strong></article>
</section>

<section class="grid two">
  <article class="panel">
    <h2>排程任務監控</h2>
    <?php foreach ($jobs as $job): ?>
      <p><strong><?= h($job['name']) ?></strong> <?= h($job['schedule_label']) ?> / <?= h($job['last_result']) ?></p>
    <?php endforeach; ?>
  </article>
  <article class="panel">
    <h2>稽核紀錄</h2>
    <?php foreach ($logs as $log): ?>
      <p><strong><?= h($log['username'] ?? 'system') ?></strong> <?= h($log['action']) ?> <small><?= h($log['created_at']) ?></small></p>
    <?php endforeach; ?>
  </article>
</section>
<?php render_footer(); ?>
