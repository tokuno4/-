<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/layout.php';

$user = require_login();
$cartIds = $_SESSION['cart'] ?? [];
$cartItems = [];
if ($cartIds) {
    $placeholders = implode(',', array_fill(0, count($cartIds), '?'));
    $cartItems = rows("SELECT * FROM products WHERE id IN ($placeholders)", $cartIds);
}
$orders = rows('SELECT * FROM orders WHERE buyer_id = ? ORDER BY created_at DESC', [$user['id']]);
$favorites = rows(
    'SELECT p.* FROM favorites f JOIN products p ON p.id = f.product_id WHERE f.user_id = ? ORDER BY f.created_at DESC',
    [$user['id']]
);
$reviews = rows('SELECT * FROM reviews WHERE reviewer_id = ? OR target_user_id = ? ORDER BY created_at DESC', [$user['id'], $user['id']]);

render_header('會員中心');
?>
<section class="page-head">
  <h1>會員中心</h1>
  <p><?= h($user['username']) ?>，信任分數 <?= (int) $user['trust_score'] ?> / 100</p>
</section>

<section class="dashboard">
  <article><span>購物車</span><strong><?= count($cartItems) ?></strong></article>
  <article><span>我的訂單</span><strong><?= count($orders) ?></strong></article>
  <article><span>收藏商品</span><strong><?= count($favorites) ?></strong></article>
  <article><span>評價紀錄</span><strong><?= count($reviews) ?></strong></article>
</section>

<section class="grid two">
  <article class="panel">
    <h2>購物車 / 線上付款</h2>
    <?php foreach ($cartItems as $item): ?>
      <p><strong><?= h($item['name']) ?></strong> <?= money($item['price']) ?></p>
    <?php endforeach; ?>
    <form method="post" action="actions.php">
      <input type="hidden" name="action" value="checkout">
      <select name="payment_method">
        <option value="credit_card">信用卡</option>
        <option value="convenience_store">超商付款</option>
      </select>
      <button class="button" type="submit">模擬付款並建立訂單</button>
    </form>
  </article>

  <article class="panel">
    <h2>付款履約流程</h2>
    <ol class="steps">
      <li>建立訂單</li>
      <li>平台代收款項</li>
      <li>賣家出貨</li>
      <li>買家驗收</li>
      <li>撥款並評價</li>
    </ol>
  </article>
</section>

<section class="grid three">
  <article class="panel">
    <h2>我的訂單</h2>
    <?php foreach ($orders as $order): ?>
      <p><strong>#CL<?= (int) $order['id'] ?></strong> <?= status_label($order['status']) ?> / <?= money($order['total_amount']) ?></p>
    <?php endforeach; ?>
  </article>
  <article class="panel">
    <h2>收藏清單</h2>
    <?php foreach ($favorites as $item): ?>
      <p><a href="product.php?id=<?= (int) $item['id'] ?>"><?= h($item['name']) ?></a> <?= money($item['price']) ?></p>
    <?php endforeach; ?>
  </article>
  <article class="panel">
    <h2>通知與優惠券</h2>
    <p>WELCOME50：新會員折抵 $50</p>
    <p>WISHDAY：NCT WISH 專區 92 折</p>
    <p>系統每日 09:00 寄送付款與出貨提醒。</p>
  </article>
</section>
<?php render_footer(); ?>
