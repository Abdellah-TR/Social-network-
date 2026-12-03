<?php
require __DIR__ . '/../includes/functions.php';
require_login(); $me = me_id();
$s = $pdo->prepare('SELECT n.*, u.first_name, u.last_name, u.profile_photo FROM notifications n JOIN users u ON u.id=n.actor_id WHERE n.user_id=? ORDER BY n.id DESC LIMIT 60');
$s->execute([$me]); $list = $s->fetchAll();
$pdo->prepare('UPDATE notifications SET is_read=1 WHERE user_id=?')->execute([$me]);
$texts = [
    'friend_request' => ['sent you a friend request', 'friends/index.php'],
    'friend_accepted' => ['accepted your friend request', 'users/profile.php?id={a}'],
    'message' => ['sent you a new message', 'messages/index.php?with={a}'],
    'post_like' => ['liked your post 👍', 'posts/view.php?id={r}'],
    'post_dislike' => ['disliked your post 👎', 'posts/view.php?id={r}'],
    'post_comment' => ['commented on your post 💬', 'posts/view.php?id={r}'],
    'comment_like' => ['liked your comment 👍', 'posts/view.php?id={r}'],
    'comment_dislike' => ['disliked your comment 👎', 'posts/view.php?id={r}'],
];
$title = 'Notifications'; require ROOT . '/includes/header.php'; ?>
<div class="card"><h2>🔔 Notifications</h2>
<?php if (!$list): ?><p class="muted">No notifications yet.</p><?php endif; ?>
<?php foreach ($list as $n): if (!isset($texts[$n['type']])) continue; [$t, $link] = $texts[$n['type']];
  $link = str_replace(['{a}', '{r}'], [$n['actor_id'], $n['reference_id']], $link); ?>
  <a class="notif <?= $n['is_read'] ? '' : 'unread' ?>" href="<?= url($link) ?>"><?= avatar($n, 'sm') ?>
    <span><b><?= full_name($n) ?></b> <?= $t ?><br><small><?= when($n['created_at']) ?></small></span></a>
<?php endforeach; ?></div>
<?php require ROOT . '/includes/footer.php';
