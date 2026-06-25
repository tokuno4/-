<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/layout.php';

$admin = require_role(['admin']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    execute_sql('UPDATE products SET status = ?, trust_score = ? WHERE id = ?', [
        $_POST['status'],
        (int) $_POST['trust_score'],
        (int) $_POST['id'],
    ]);
    execute_sql('INSERT INTO audit_logs (actor_id, action, detail) VALUES (?, "商品管理", ?)', [
        $admin['id'],
        '更新商品 #' . (int) $_POST['id'] . ' 狀態為 ' . $_POST['status'],
    ]);
    redirect_to('products.php');
}

$products = rows(
    'SELECT p.*, c.name AS category_name, u.username AS seller_name
     FROM products p
     JOIN categories c ON c.id = p.category_id
     JOIN users u ON u.id = p.seller_id
     ORDER BY p.created_at DESC'
);
render_header('商品管理');
?>
<section class="page-head"><h1>商品管理</h1><p>可上架、下架、送審並調整商品可信度。</p></section>
<section class="panel table-wrap">
  <table>
    <tr><th>商品</th><th>賣家</th><th>分類</th><th>價格</th><th>狀態 / 可信度</th><th>操作</th></tr>
    <?php foreach ($products as $product): ?>
      <tr>
        <td><?= h($product['name']) ?></td>
        <td><?= h($product['seller_name']) ?></td>
        <td><?= h($product['category_name']) ?></td>
        <td><?= money($product['price']) ?></td>
        <td colspan="2">
          <form class="row-form" method="post">
            <input type="hidden" name="id" value="<?= (int) $product['id'] ?>">
            <select name="status">
              <?php foreach (['active', 'pending_review', 'sold_out', 'removed'] as $status): ?>
                <option value="<?= $status ?>" <?= $product['status'] === $status ? 'selected' : '' ?>><?= status_label($status) ?></option>
              <?php endforeach; ?>
            </select>
            <input name="trust_score" type="number" min="0" max="100" value="<?= (int) $product['trust_score'] ?>">
            <button type="submit">儲存</button>
          </form>
        </td>
      </tr>
    <?php endforeach; ?>
  </table>
</section>
<?php render_footer(); ?>
