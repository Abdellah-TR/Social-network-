<?php
require __DIR__ . '/../includes/functions.php';
require_login();
$u = get_user(me_id()); $err = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $f = trim($_POST['first_name'] ?? ''); $l = trim($_POST['last_name'] ?? ''); $em = trim($_POST['email'] ?? '');
    $bio = trim($_POST['bio'] ?? ''); $pw = $_POST['password'] ?? '';
    if ($f === '' || $l === '') $err[] = 'First and last name are required.';
    if (!filter_var($em, FILTER_VALIDATE_EMAIL)) $err[] = 'Invalid email address.';
    if ($pw !== '' && strlen($pw) < 6) $err[] = 'New password must be at least 6 characters.';
    $s = $pdo->prepare('SELECT 1 FROM users WHERE email=? AND id<>?'); $s->execute([$em, $u['id']]);
    if ($s->fetch()) $err[] = 'This email is used by another account.';
    [$pp, $e1] = upload_image($_FILES['profile_photo'] ?? null, 'profiles');
    [$cp, $e2] = upload_image($_FILES['cover_photo'] ?? null, 'covers');
    foreach ([$e1, $e2] as $x) if ($x) $err[] = $x;
    if (!$err) {
        if ($pp) delete_upload($u['profile_photo'], 'profiles');
        if ($cp) delete_upload($u['cover_photo'], 'covers');
        $pdo->prepare('UPDATE users SET first_name=?,last_name=?,email=?,bio=?,profile_photo=?,cover_photo=? WHERE id=?')
            ->execute([$f, $l, $em, $bio ?: null, $pp ?: $u['profile_photo'], $cp ?: $u['cover_photo'], $u['id']]);
        if ($pw !== '') $pdo->prepare('UPDATE users SET password=? WHERE id=?')->execute([password_hash($pw, PASSWORD_DEFAULT), $u['id']]);
        flash('Profile updated.'); redirect('users/profile.php');
    } else { foreach ($err as $x); $u = array_merge($u, ['first_name' => $f, 'last_name' => $l, 'email' => $em, 'bio' => $bio]); }
}
$title = 'Edit profile'; require ROOT . '/includes/header.php'; ?>
<div class="card narrow"><h2>Edit profile</h2>
<?php foreach ($err as $x): ?><div class="flash err"><?= e($x) ?></div><?php endforeach; ?>
<form method="post" enctype="multipart/form-data" class="stack"><?= csrf_field() ?>
  <input name="first_name" value="<?= e($u['first_name']) ?>" placeholder="First name" required>
  <input name="last_name" value="<?= e($u['last_name']) ?>" placeholder="Last name" required>
  <input type="email" name="email" value="<?= e($u['email']) ?>" required>
  <textarea name="bio" rows="3" placeholder="Biography"><?= e($u['bio']) ?></textarea>
  <label>Profile photo <input type="file" name="profile_photo" accept="image/*"></label>
  <label>Cover photo <input type="file" name="cover_photo" accept="image/*"></label>
  <input type="password" name="password" placeholder="New password (leave empty to keep)">
  <div class="row"><button class="btn primary">Save</button><a class="btn" href="<?= url('users/profile.php') ?>">Cancel</a></div></form></div>
<?php require ROOT . '/includes/footer.php';
