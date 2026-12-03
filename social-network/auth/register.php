<?php
require __DIR__ . '/../includes/functions.php';
if (logged_in()) redirect('index.php');
$err = []; $v = ['first_name' => '', 'last_name' => '', 'email' => ''];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    foreach ($v as $k => $_) $v[$k] = trim($_POST[$k] ?? '');
    $pw = $_POST['password'] ?? '';
    if ($v['first_name'] === '' || $v['last_name'] === '') $err[] = 'First and last name are required.';
    if (!filter_var($v['email'], FILTER_VALIDATE_EMAIL)) $err[] = 'Invalid email address.';
    if (strlen($pw) < 6) $err[] = 'Password must be at least 6 characters.';
    if ($pw !== ($_POST['confirm'] ?? '')) $err[] = 'Passwords do not match.';
    if (!$err) {
        $s = $pdo->prepare('SELECT 1 FROM users WHERE email=?'); $s->execute([$v['email']]);
        if ($s->fetch()) $err[] = 'This email is already registered.';
    }
    if (!$err) {
        $pdo->prepare('INSERT INTO users (first_name,last_name,email,password) VALUES (?,?,?,?)')
            ->execute([$v['first_name'], $v['last_name'], $v['email'], password_hash($pw, PASSWORD_DEFAULT)]);
        session_regenerate_id(true);
        $_SESSION['uid'] = (int)$pdo->lastInsertId();
        flash('Welcome to SocialNet!');
        redirect('index.php');
    }
}
$title = 'Register'; require ROOT . '/includes/header.php'; ?>
<div class="card narrow"><h2>Create an account</h2>
<?php foreach ($err as $x): ?><div class="flash err"><?= e($x) ?></div><?php endforeach; ?>
<form method="post" class="stack"><?= csrf_field() ?>
  <input name="first_name" placeholder="First name" value="<?= e($v['first_name']) ?>" required>
  <input name="last_name" placeholder="Last name" value="<?= e($v['last_name']) ?>" required>
  <input type="email" name="email" placeholder="Email" value="<?= e($v['email']) ?>" required>
  <input type="password" name="password" placeholder="Password (min 6)" required>
  <input type="password" name="confirm" placeholder="Confirm password" required>
  <button class="btn primary">Register</button></form>
<p>Already registered? <a href="<?= url('auth/login.php') ?>">Login</a></p></div>
<?php require ROOT . '/includes/footer.php';
