<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/layout.php';

$user = require_role(['seller', 'admin']);
$categories = rows('SELECT * FROM categories ORDER BY id');
$products = rows(
    'SELECT p.*, c.name AS category_name
     FROM products p
     JOIN categories c ON c.id = p.category_id
     WHERE p.seller_id = ? AND p.status <> "removed"
     ORDER BY p.created_at DESC',
    [$user['id']]
);
$orders = rows(
    'SELECT o.*, oi.product_id, p.name AS product_name
     FROM order_items oi
     JOIN orders o ON o.id = oi.order_id
     JOIN products p ON p.id = oi.product_id
     WHERE oi.seller_id = ?
     ORDER BY o.created_at DESC',
    [$user['id']]
);
$auctionProducts = rows(
    'SELECT p.*, c.name AS category_name, COUNT(b.id) AS bid_count, COALESCE(MAX(b.amount), p.price) AS highest_bid
     FROM products p
     JOIN categories c ON c.id = p.category_id
     LEFT JOIN bids b ON b.product_id = p.id
     WHERE p.seller_id = ? AND p.is_auction = 1 AND p.status <> "removed"
     GROUP BY p.id, c.name
     ORDER BY p.created_at DESC',
    [$user['id']]
);
$auctionBids = rows(
    'SELECT b.*, p.name AS product_name, u.username AS bidder_name
     FROM bids b
     JOIN products p ON p.id = b.product_id
     JOIN users u ON u.id = b.bidder_id
     WHERE p.seller_id = ?
     ORDER BY b.created_at DESC
     LIMIT 8',
    [$user['id']]
);

render_header('賣家中心');
?>
<section class="page-head">
  <h1>賣家中心</h1>
  <p>上架商品、庫存、出貨佇列、促銷與營運分析。</p>
</section>

<section class="grid two">
  <form class="panel form" method="post" action="actions.php" enctype="multipart/form-data">
    <h2>新增商品</h2>
    <input type="hidden" name="action" value="create_product">
    <label>商品名稱<input name="name" required></label>
    <label>藝人<input name="artist" required value="NCT WISH"></label>
    <label>分類
      <select name="category_id">
        <?php foreach ($categories as $category): ?>
          <option value="<?= (int) $category['id'] ?>"><?= h($category['name']) ?></option>
        <?php endforeach; ?>
      </select>
    </label>
    <label>商品描述<textarea name="description" required></textarea></label>
    <label>商品狀態<input name="condition_label" required value="近全新"></label>
    <label>商品圖片<input name="product_image" type="file" accept="image/png,image/jpeg,image/webp,image/gif"></label>
    <label>價格<input name="price" type="number" required value="788"></label>
    <label>庫存<input name="stock" type="number" required value="1"></label>
    <label class="check"><input name="is_auction" type="checkbox"> 設為競標商品</label>
    <button class="button" type="submit">確認上架</button>
  </form>

  <article class="panel">
    <h2>賣家營運分析</h2>
    <p>本週曝光：2,384 / 收藏轉換率：14.8%</p>
    <p>平均回覆時間：8 分鐘 / 取消率：0.7%</p>
    <p>系統建議：SION 小卡熱度高，可使用限時降價通知收藏者。</p>
  </article>
</section>

<section class="grid two">
  <article class="panel">
    <h2>我的商品</h2>
    <?php foreach ($products as $product): ?>
      <div class="seller-product">
        <img src="<?= h($product['image_path']) ?>" alt="<?= h($product['name']) ?>">
        <p><strong><?= h($product['name']) ?></strong> <?= money($product['price']) ?> / <?= h($product['category_name']) ?> / <?= status_label($product['status']) ?></p>
      </div>
    <?php endforeach; ?>
  </article>
  <article class="panel">
    <h2>出貨佇列</h2>
    <?php foreach ($orders as $order): ?>
      <p><strong>#CL<?= (int) $order['id'] ?></strong> <?= h($order['product_name']) ?> / <?= status_label($order['status']) ?></p>
    <?php endforeach; ?>
  </article>
</section>

<section class="grid two">
  <article class="panel">
    <h2>競標商品管理</h2>
    <?php if (!$auctionProducts): ?>
      <p>目前沒有競標商品。新增商品時勾選「設為競標商品」即可建立。</p>
    <?php endif; ?>
    <?php foreach ($auctionProducts as $product): ?>
      <div class="seller-product">
        <img src="<?= h($product['image_path']) ?>" alt="<?= h($product['name']) ?>">
        <p>
          <strong><?= h($product['name']) ?></strong><br>
          起標 <?= money($product['price']) ?> / 最高出價 <?= money($product['highest_bid']) ?> / 出價 <?= (int) $product['bid_count'] ?> 次
        </p>
      </div>
    <?php endforeach; ?>
  </article>
  <article class="panel">
    <h2>最新出價紀錄</h2>
    <?php if (!$auctionBids): ?>
      <p>目前尚無買家出價。</p>
    <?php endif; ?>
    <?php foreach ($auctionBids as $bid): ?>
      <p>
        <strong><?= h($bid['product_name']) ?></strong><br>
        <?= h($bid['bidder_name']) ?> 出價 <?= money($bid['amount']) ?> / <?= h($bid['created_at']) ?>
      </p>
    <?php endforeach; ?>
  </article>
</section>
<?php render_footer(); ?>
