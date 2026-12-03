<?php
require __DIR__ . '/includes/functions.php';
require_login();
$me = me_id();
$posts = fetch_posts("(p.user_id = ? OR p.user_id IN (SELECT IF(sender_id=?,receiver_id,sender_id) FROM friendships WHERE status='accepted' AND (sender_id=? OR receiver_id=?)))", [$me, $me, $me, $me]);
$title = 'Home'; require ROOT . '/includes/header.php'; ?>
<div class="card"><form method="post" action="<?= url('posts/create.php') ?>" enctype="multipart/form-data" class="stack"><?= csrf_field() ?>
  <textarea name="content" rows="3" placeholder="What's on your mind?" maxlength="5000"></textarea>
  <div class="row"><input type="file" name="image" accept="image/*"><div class="spacer"></div><button class="btn primary">Publish</button></div></form></div>
<?php if (!$posts): ?><p class="muted center">Nothing here yet. Search for users and add some friends!</p><?php endif;
foreach ($posts as $p) echo render_post($p);
require ROOT . '/includes/footer.php';
