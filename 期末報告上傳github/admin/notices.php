<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/layout.php';

$admin = require_role(['admin']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (($_POST['mode'] ?? '') === 'create') {
        execute_sql('INSERT INTO notices (title, content, is_published) VALUES (?, ?, ?)', [
            $_POST['title'],
            $_POST['content'],
            isset($_POST['is_published']) ? 1 : 0,
        ]);
    } else {
        execute_sql('UPDATE notices SET title = ?, content = ?, is_published = ? WHERE id = ?', [
            $_POST['title'],
            $_POST['content'],
            isset($_POST['is_published']) ? 1 : 0,
            (int) $_POST['id'],
        ]);
    }
    execute_sql('INSERT INTO audit_logs (actor_id, action, detail) VALUES (?, "公告管理", ?)', [
        $admin['id'],
        $_POST['title'],
    ]);
    redirect_to('notices.php');
}

$notices = rows('SELECT * FROM notices ORDER BY created_at DESC');
render_header('公告管理');
?>
<section class="page-head"><h1>公告管理</h1><p>管理首頁最新消息與活動內容。</p></section>
<section class="grid two">
  <form class="panel form" method="post">
    <h2>新增公告</h2>
    <input type="hidden" name="mode" value="create">
    <label>標題<input name="title" required></label>
    <label>內容<textarea name="content" required></textarea></label>
    <label class="check"><input name="is_published" type="checkbox" checked> 發布</label>
    <button class="button" type="submit">新增</button>
  </form>
  <article class="panel">
    <h2>公告列表</h2>
    <?php foreach ($notices as $notice): ?>
      <form class="notice-edit" method="post">
        <input type="hidden" name="mode" value="update">
        <input type="hidden" name="id" value="<?= (int) $notice['id'] ?>">
        <input name="title" value="<?= h($notice['title']) ?>">
        <textarea name="content"><?= h($notice['content']) ?></textarea>
        <label class="check"><input name="is_published" type="checkbox" <?= (int) $notice['is_published'] === 1 ? 'checked' : '' ?>> 發布</label>
        <button type="submit">儲存</button>
      </form>
    <?php endforeach; ?>
  </article>
</section>
<?php render_footer(); ?>
