<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/layout.php';

$admin = require_role(['admin']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    execute_sql('UPDATE orders SET status = ?, shipping_code = ? WHERE id = ?', [
        $_POST['status'],
        $_POST['shipping_code'],
        (int) $_POST['id'],
    ]);
    execute_sql('INSERT INTO audit_logs (actor_id, action, detail) VALUES (?, "訂單管理", ?)', [
        $admin['id'],
        '更新訂單 #' . (int) $_POST['id'],
    ]);
    redirect_to('orders.php');
}

$orders = rows('SELECT o.*, u.username AS buyer_name FROM orders o JOIN users u ON u.id = o.buyer_id ORDER BY o.created_at DESC');
render_header('訂單管理');
?>
<section class="page-head"><h1>訂單管理</h1><p>管理付款、出貨、驗收、爭議與退款流程。</p></section>
<section class="panel table-wrap">
  <table>
    <tr><th>訂單</th><th>買家</th><th>金額</th><th>付款</th><th>狀態 / 物流</th><th>操作</th></tr>
    <?php foreach ($orders as $order): ?>
      <tr>
        <td>#CL<?= (int) $order['id'] ?></td>
        <td><?= h($order['buyer_name']) ?></td>
        <td><?= money($order['total_amount']) ?></td>
        <td><?= h($order['payment_method']) ?></td>
        <td colspan="2">
          <form class="row-form" method="post">
            <input type="hidden" name="id" value="<?= (int) $order['id'] ?>">
            <select name="status">
              <?php foreach (['created', 'paid_escrow', 'shipped', 'inspection', 'completed', 'disputed', 'refunded'] as $status): ?>
                <option value="<?= $status ?>" <?= $order['status'] === $status ? 'selected' : '' ?>><?= status_label($status) ?></option>
              <?php endforeach; ?>
            </select>
            <input name="shipping_code" value="<?= h($order['shipping_code']) ?>" placeholder="物流編號">
            <button type="submit">儲存</button>
          </form>
        </td>
      </tr>
    <?php endforeach; ?>
  </table>
</section>
<?php render_footer(); ?>
