<?php
require __DIR__ . '/../includes/functions.php';
require_login();
$q = trim($_GET['q'] ?? ''); $res = [];
if ($q !== '') {
    $like = '%' . str_replace(['%', '_'], ['\%', '\_'], $q) . '%';
    $s = $pdo->prepare("SELECT * FROM users WHERE id<>? AND (first_name LIKE ? OR last_name LIKE ? OR CONCAT(first_name,' ',last_name) LIKE ?) ORDER BY first_name LIMIT 30");
    $s->execute([me_id(), $like, $like, $like]); $res = $s->fetchAll();
}
$title = 'Search'; require ROOT . '/includes/header.php'; ?>
<div class="card"><h2>Search results for “<?= e($q) ?>”</h2>
<?php if (!$res): ?><p class="muted"><?= $q === '' ? 'Type a name in the search box.' : 'No users found.' ?></p><?php endif; ?>
<?php foreach ($res as $u): ?><div class="row item"><a class="friend" href="<?= url('users/profile.php?id=' . $u['id']) ?>"><?= avatar($u) ?> <b><?= full_name($u) ?></b></a>
  <div class="spacer"></div><?= friend_buttons($u['id']) ?></div><?php endforeach; ?></div>
<?php require ROOT . '/includes/footer.php';
