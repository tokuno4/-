<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/layout.php';

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (attempt_login($_POST['username'] ?? '', $_POST['password'] ?? '')) {
        redirect_to('index.php');
    }
    $error = '帳號或密碼錯誤，或帳號已停權。';
}

render_header('登入');
?>
<section class="login-card">
  <h1>登入小卡島</h1>
  <?php if ($error): ?><p class="error"><?= h($error) ?></p><?php endif; ?>
  <form method="post">
    <label>帳號<input name="username" required value="user_1234567"></label>
    <label>密碼<input name="password" type="password" required value="demo123"></label>
    <button class="button" type="submit">登入</button>
  </form>
  <p>Demo：user_1234567 / user1234 / admin，密碼皆為 demo123。</p>
</section>
<?php render_footer(); ?>
