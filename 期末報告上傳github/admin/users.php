<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/layout.php';

$admin = require_role(['admin']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    execute_sql('UPDATE users SET status = ?, role = ? WHERE id = ?', [
        $_POST['status'],
        $_POST['role'],
        (int) $_POST['id'],
    ]);
    execute_sql('INSERT INTO audit_logs (actor_id, action, detail) VALUES (?, "會員管理", ?)', [
        $admin['id'],
        '更新會員 #' . (int) $_POST['id'],
    ]);
    redirect_to('users.php');
}

$users = rows('SELECT * FROM users ORDER BY id');
render_header('會員管理');
?>
<section class="page-head"><h1>會員管理</h1><p>可變更角色、停權或恢復帳號。</p></section>
<section class="panel table-wrap">
  <table>
    <tr><th>ID</th><th>帳號</th><th>Email</th><th>角色</th><th>狀態</th><th>信任分數</th><th>操作</th></tr>
    <?php foreach ($users as $user): ?>
      <tr>
        <td><?= (int) $user['id'] ?></td>
        <td><?= h($user['username']) ?></td>
        <td><?= h($user['email']) ?></td>
        <td colspan="4">
          <form class="row-form" method="post">
            <input type="hidden" name="id" value="<?= (int) $user['id'] ?>">
            <select name="role">
              <?php foreach (['buyer', 'seller', 'admin'] as $role): ?>
                <option value="<?= $role ?>" <?= $user['role'] === $role ? 'selected' : '' ?>><?= $role ?></option>
              <?php endforeach; ?>
            </select>
            <select name="status">
              <option value="active" <?= $user['status'] === 'active' ? 'selected' : '' ?>>正常</option>
              <option value="suspended" <?= $user['status'] === 'suspended' ? 'selected' : '' ?>>停權</option>
            </select>
            <span><?= (int) $user['trust_score'] ?></span>
            <button type="submit">儲存</button>
          </form>
        </td>
      </tr>
    <?php endforeach; ?>
  </table>
</section>
<?php render_footer(); ?>
