<?php
require __DIR__ . '/../includes/functions.php';
if (logged_in()) redirect('index.php');
$err = null; $email = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $email = trim($_POST['email'] ?? '');
    $s = $pdo->prepare('SELECT * FROM users WHERE email=?'); $s->execute([$email]); $u = $s->fetch();
    if ($u && password_verify($_POST['password'] ?? '', $u['password'])) {
        session_regenerate_id(true);
        $_SESSION['uid'] = (int)$u['id'];
        redirect('index.php');
    }
    $err = 'Incorrect email or password.';
}
$title = 'Login'; require ROOT . '/includes/header.php'; ?>
<div class="card narrow"><h2>Login</h2>
<?php if ($err): ?><div class="flash err"><?= e($err) ?></div><?php endif; ?>
<form method="post" class="stack"><?= csrf_field() ?>
  <input type="email" name="email" placeholder="Email" value="<?= e($email) ?>" required>
  <input type="password" name="password" placeholder="Password" required>
  <button class="btn primary">Login</button></form>
<p>No account? <a href="<?= url('auth/register.php') ?>">Register</a></p></div>
<?php require ROOT . '/includes/footer.php';
