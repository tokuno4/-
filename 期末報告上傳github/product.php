<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/layout.php';

$id = (int) ($_GET['id'] ?? 0);
$product = row(
    'SELECT p.*, c.name AS category_name, u.username AS seller_name, u.trust_score AS seller_trust
     FROM products p
     JOIN categories c ON c.id = p.category_id
     JOIN users u ON u.id = p.seller_id
     WHERE p.id = ?',
    [$id]
);

if (!$product) {
    http_response_code(404);
    exit('找不到商品');
}

$bids = rows(
    'SELECT b.*, u.username FROM bids b JOIN users u ON u.id = b.bidder_id WHERE b.product_id = ? ORDER BY b.amount DESC',
    [$id]
);
$messages = rows(
    'SELECT m.*, s.username AS sender_name FROM messages m JOIN users s ON s.id = m.sender_id WHERE m.product_id = ? ORDER BY m.created_at DESC LIMIT 5',
    [$id]
);

render_header($product['name']);
?>
<section class="detail">
  <img src="<?= h($product['image_path']) ?>" alt="<?= h($product['name']) ?>">
  <article>
    <span class="tag"><?= h($product['category_name']) ?></span>
    <h1><?= h($product['name']) ?></h1>
    <p><?= h($product['description']) ?></p>
    <p class="price"><?= money($product['price']) ?></p>
    <p>藝人：<?= h($product['artist']) ?> / 狀態：<?= h($product['condition_label']) ?></p>
    <p>賣家：<?= h($product['seller_name']) ?> / 賣家信任分數 <?= (int) $product['seller_trust'] ?></p>
    <div class="trust large"><span style="width: <?= (int) $product['trust_score'] ?>%"></span></div>
    <p>市場參考價：<?= money($product['market_low']) ?> - <?= money($product['market_high']) ?></p>
    <div class="actions">
      <form method="post" action="actions.php">
        <input type="hidden" name="action" value="cart">
        <input type="hidden" name="product_id" value="<?= (int) $product['id'] ?>">
        <button class="button" type="submit">加入購物車</button>
      </form>
      <form method="post" action="actions.php">
        <input type="hidden" name="action" value="report">
        <input type="hidden" name="product_id" value="<?= (int) $product['id'] ?>">
        <input name="reason" placeholder="檢舉原因" required>
        <button type="submit">送出檢舉</button>
      </form>
    </div>
  </article>
</section>

<?php if ((int) $product['is_auction'] === 1): ?>
<section class="panel">
  <h2>競標區</h2>
  <form class="inline-form" method="post" action="actions.php">
    <input type="hidden" name="action" value="bid">
    <input type="hidden" name="product_id" value="<?= (int) $product['id'] ?>">
    <input name="amount" type="number" min="<?= (int) $product['price'] ?>" value="<?= (int) $product['price'] + 100 ?>">
    <button class="button" type="submit">立即出價</button>
  </form>
  <div class="list">
    <?php foreach ($bids as $bid): ?>
      <p><strong><?= h($bid['username']) ?></strong> 出價 <?= money($bid['amount']) ?> <small><?= h($bid['created_at']) ?></small></p>
    <?php endforeach; ?>
  </div>
</section>
<?php endif; ?>

<section class="panel">
  <h2>商品聊天室與風控</h2>
  <form class="inline-form" method="post" action="actions.php">
    <input type="hidden" name="action" value="message">
    <input type="hidden" name="product_id" value="<?= (int) $product['id'] ?>">
    <input name="content" placeholder="詢問賣家問題" required>
    <button class="button" type="submit">送出訊息</button>
  </form>
  <div class="list">
    <?php foreach ($messages as $message): ?>
      <p>
        <strong><?= h($message['sender_name']) ?></strong>
        <?= h($message['content']) ?>
        <?= (int) $message['risk_flag'] === 1 ? '<span class="tag warn">風險訊息</span>' : '' ?>
      </p>
    <?php endforeach; ?>
  </div>
</section>
<?php render_footer(); ?>
