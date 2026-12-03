<?php
require __DIR__ . '/../includes/functions.php';
require_login();
$id = (int)($_GET['id'] ?? me_id());
$u = get_user($id);
if (!$u) { flash('User not found.', 'err'); redirect('index.php'); }
$friends = friends_of($id);
$posts = fetch_posts('p.user_id=?', [$id]);
$title = $u['first_name'] . ' ' . $u['last_name']; require ROOT . '/includes/header.php'; ?>
<div class="card profile">
  <div class="cover" style="<?= $u['cover_photo'] ? 'background-image:url(' . url('uploads/covers/' . $u['cover_photo']) . ')' : '' ?>"></div>
  <div class="pinfo"><?= avatar($u, 'xl') ?>
    <div><h2><?= full_name($u) ?></h2>
      <small>Joined <?= date('d M Y', strtotime($u['created_at'])) ?> · <?= count($friends) ?> friend<?= count($friends) == 1 ? '' : 's' ?></small></div>
    <div class="spacer"></div>
    <div class="row"><?php if ($id == me_id()): ?><a class="btn primary" href="<?= url('users/edit.php') ?>">Edit profile</a><a class="btn" href="<?= url('friends/index.php') ?>">Friend requests</a>
      <?php else: echo friend_buttons($id); endif; ?></div></div>
  <?php if ($u['bio']): ?><p class="bio"><?= nl2br(e($u['bio'])) ?></p><?php endif; ?>
</div>
<div class="grid2">
  <aside class="card"><h3>Friends (<?= count($friends) ?>)</h3>
    <?php foreach ($friends as $f): ?><a class="friend" href="<?= url('users/profile.php?id=' . $f['id']) ?>"><?= avatar($f, 'sm') ?> <?= full_name($f) ?></a><?php endforeach; ?>
    <?php if (!$friends): ?><p class="muted">No friends yet.</p><?php endif; ?></aside>
  <section><?php if (!$posts): ?><p class="muted">No posts yet.</p><?php endif; foreach ($posts as $p) echo render_post($p); ?></section>
</div>
<?php require ROOT . '/includes/footer.php';
