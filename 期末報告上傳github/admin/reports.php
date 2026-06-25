<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/layout.php';

$admin = require_role(['admin']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    execute_sql('UPDATE reports SET status = ?, admin_note = ? WHERE id = ?', [
        $_POST['status'],
        $_POST['admin_note'],
        (int) $_POST['id'],
    ]);
    execute_sql('INSERT INTO audit_logs (actor_id, action, detail) VALUES (?, "檢舉審核", ?)', [
        $admin['id'],
        '處理檢舉 #' . (int) $_POST['id'],
    ]);
    redirect_to('reports.php');
}

$reports = rows(
    'SELECT r.*, u.username AS reporter_name, p.name AS product_name
     FROM reports r
     JOIN users u ON u.id = r.reporter_id
     LEFT JOIN products p ON p.id = r.product_id
     ORDER BY r.created_at DESC'
);
render_header('檢舉管理');
?>
<section class="page-head"><h1>檢舉管理</h1><p>審核商品真偽、站外交易、聊天風險與評價爭議。</p></section>
<section class="panel table-wrap">
  <table>
    <tr><th>ID</th><th>檢舉人</th><th>商品</th><th>原因</th><th>狀態 / 備註</th><th>操作</th></tr>
    <?php foreach ($reports as $report): ?>
      <tr>
        <td><?= (int) $report['id'] ?></td>
        <td><?= h($report['reporter_name']) ?></td>
        <td><?= h($report['product_name'] ?? '聊天/其他') ?></td>
        <td><?= h($report['reason']) ?></td>
        <td colspan="2">
          <form class="row-form" method="post">
            <input type="hidden" name="id" value="<?= (int) $report['id'] ?>">
            <select name="status">
              <?php foreach (['open', 'reviewing', 'resolved', 'rejected'] as $status): ?>
                <option value="<?= $status ?>" <?= $report['status'] === $status ? 'selected' : '' ?>><?= status_label($status) ?></option>
              <?php endforeach; ?>
            </select>
            <input name="admin_note" value="<?= h($report['admin_note']) ?>" placeholder="管理員備註">
            <button type="submit">儲存</button>
          </form>
        </td>
      </tr>
    <?php endforeach; ?>
  </table>
</section>
<?php render_footer(); ?>
