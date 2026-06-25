<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/layout.php';

$keyword = trim($_GET['q'] ?? '');
$category = trim($_GET['category'] ?? '');

$params = [];
$where = 'p.status IN ("active", "pending_review")';
if ($keyword !== '') {
    $where .= ' AND (p.name LIKE ? OR p.artist LIKE ? OR p.description LIKE ?)';
    $like = '%' . $keyword . '%';
    array_push($params, $like, $like, $like);
}
if ($category !== '') {
    $where .= ' AND c.name = ?';
    $params[] = $category;
}

$products = rows(
    "SELECT p.*, c.name AS category_name, u.username AS seller_name
     FROM products p
     JOIN categories c ON c.id = p.category_id
     JOIN users u ON u.id = p.seller_id
     WHERE $where
     ORDER BY p.created_at DESC",
    $params
);
$categories = rows('SELECT * FROM categories ORDER BY id');
$notices = rows('SELECT * FROM notices WHERE is_published = 1 ORDER BY created_at DESC LIMIT 3');

render_header('首頁');
?>
<section class="hero">
  <div>
    <p class="eyebrow">PHP + MySQL 期末專題</p>
    <h1>小卡二手交易、競標與後台管理平台</h1>
    <p>具備買家、賣家、管理員三種角色，支援商品搜尋、收藏、購物車、競標、檢舉、報表與資料庫管理。</p>
  </div>
  <div class="hero-card">
    <strong>Demo 帳號</strong>
    <span>買家 user_1234567 / demo123</span>
    <span>賣家 user1234 / demo123</span>
    <span>管理員 admin / demo123</span>
  </div>
</section>

<section class="notice">
  <?php foreach ($notices as $notice): ?>
    <article><strong><?= h($notice['title']) ?></strong><span><?= h($notice['content']) ?></span></article>
  <?php endforeach; ?>
</section>

<section class="toolbar">
  <form class="search-form" method="get">
    <input name="q" value="<?= h($keyword) ?>" placeholder="搜尋藝人、商品、描述">
    <select name="category">
      <option value="">全部分類</option>
      <?php foreach ($categories as $item): ?>
        <option value="<?= h($item['name']) ?>" <?= $category === $item['name'] ? 'selected' : '' ?>><?= h($item['name']) ?></option>
      <?php endforeach; ?>
    </select>
    <button class="button" type="submit">搜尋</button>
  </form>
</section>

<section class="product-grid">
  <?php if (!$products): ?>
    <article class="panel">
      <h2>查無符合條件的商品</h2>
      <p>目前搜尋：<?= h($keyword !== '' ? $keyword : '未輸入關鍵字') ?><?= $category !== '' ? ' / 分類：' . h($category) : '' ?></p>
      <p>請先確認 MySQL 的 products 資料表是否已匯入種子資料，或回到全部商品重新查詢。</p>
      <a class="button" href="index.php">回到全部商品</a>
    </article>
  <?php endif; ?>
  <?php foreach ($products as $product): ?>
    <article class="product-card">
      <img src="<?= h($product['image_path']) ?>" alt="<?= h($product['name']) ?>">
      <div>
        <span class="tag"><?= h($product['category_name']) ?></span>
        <?php if ((int) $product['is_auction'] === 1): ?><span class="tag warn">競標</span><?php endif; ?>
        <h2><?= h($product['name']) ?></h2>
        <p><?= h($product['artist']) ?> · <?= h($product['condition_label']) ?></p>
        <p class="price"><?= money($product['price']) ?></p>
        <div class="trust"><span style="width: <?= (int) $product['trust_score'] ?>%"></span></div>
        <small>可信度 <?= (int) $product['trust_score'] ?> / 市場價 <?= money($product['market_low']) ?> - <?= money($product['market_high']) ?></small>
        <p>賣家 <?= h($product['seller_name']) ?> · 庫存 <?= (int) $product['stock'] ?></p>
        <div class="actions">
          <a class="button ghost" href="product.php?id=<?= (int) $product['id'] ?>">詳情</a>
          <form method="post" action="actions.php">
            <input type="hidden" name="action" value="favorite">
            <input type="hidden" name="product_id" value="<?= (int) $product['id'] ?>">
            <button type="submit">收藏</button>
          </form>
          <form method="post" action="actions.php">
            <input type="hidden" name="action" value="cart">
            <input type="hidden" name="product_id" value="<?= (int) $product['id'] ?>">
            <button type="submit">加入購物車</button>
          </form>
        </div>
      </div>
    </article>
  <?php endforeach; ?>
</section>
<?php render_footer(); ?>
