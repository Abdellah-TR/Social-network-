<?php
require __DIR__ . '/../includes/functions.php';
require_login(); $me = me_id();
$with = (int)($_GET['with'] ?? 0);
$other = null; $msgs = [];
if ($with && friend_state($with) === 'friends') {
    $other = get_user($with);
    $pdo->prepare('UPDATE messages SET is_read=1 WHERE sender_id=? AND receiver_id=? AND is_read=0')->execute([$with, $me]);
    $pdo->prepare("UPDATE notifications SET is_read=1 WHERE user_id=? AND actor_id=? AND type='message'")->execute([$me, $with]);
    $s = $pdo->prepare('SELECT * FROM (SELECT * FROM messages WHERE (sender_id=? AND receiver_id=?) OR (sender_id=? AND receiver_id=?) ORDER BY id DESC LIMIT 100) t ORDER BY id');
    $s->execute([$me, $with, $with, $me]); $msgs = $s->fetchAll();
}
$s = $pdo->prepare("SELECT u.id,u.first_name,u.last_name,u.profile_photo, m.content last_msg, m.created_at last_at,
  (SELECT COUNT(*) FROM messages x WHERE x.sender_id=u.id AND x.receiver_id=? AND x.is_read=0) unread
  FROM users u
  LEFT JOIN messages m ON m.id=(SELECT MAX(id) FROM messages WHERE (sender_id=u.id AND receiver_id=?) OR (sender_id=? AND receiver_id=u.id))
  WHERE u.id IN (SELECT IF(sender_id=?,receiver_id,sender_id) FROM friendships WHERE status='accepted' AND (sender_id=? OR receiver_id=?)) OR m.id IS NOT NULL
  ORDER BY m.id IS NULL, m.id DESC");
$s->execute([$me, $me, $me, $me, $me, $me]); $convs = $s->fetchAll();
$title = 'Messages'; require ROOT . '/includes/header.php'; ?>
<div class="chat-layout">
  <aside class="card convs"><h3>Conversations</h3>
    <?php foreach ($convs as $c): ?>
    <a class="conv <?= $c['id'] == $with ? 'active' : '' ?>" href="<?= url('messages/index.php?with=' . $c['id']) ?>"><?= avatar($c, 'sm') ?>
      <div class="cinfo"><b><?= full_name($c) ?></b><small><?= $c['last_msg'] !== null ? e(mb_strimwidth($c['last_msg'], 0, 28, '…')) : 'Say hello 👋' ?></small></div>
      <?php if ($c['unread']): ?><span class="badge"><?= (int)$c['unread'] ?></span><?php endif; ?></a>
    <?php endforeach; ?>
    <?php if (!$convs): ?><p class="muted">Add friends to start chatting.</p><?php endif; ?></aside>
  <section class="card chat">
  <?php if ($other): ?>
    <div class="chat-head"><?= avatar($other, 'sm') ?> <a href="<?= url('users/profile.php?id=' . $with) ?>"><b><?= full_name($other) ?></b></a></div>
    <div id="chat-box" data-with="<?= $with ?>" data-last="<?= $msgs ? end($msgs)['id'] : 0 ?>">
      <?php foreach ($msgs as $m): ?>
      <div class="msg <?= $m['sender_id'] == $me ? 'mine' : 'theirs' ?>" data-id="<?= $m['id'] ?>"><p><?= nl2br(e($m['content'])) ?></p>
        <small><?= date('d M H:i', strtotime($m['created_at'])) ?><?= $m['sender_id'] == $me ? ($m['is_read'] ? ' · ✓✓ Read' : ' · ✓ Sent') : '' ?></small></div>
      <?php endforeach; ?>
    </div>
    <form id="chat-form" class="row"><input id="chat-input" placeholder="Type a message..." autocomplete="off" maxlength="2000" required><button class="btn primary">Send</button></form>
  <?php else: ?><p class="muted center">Select a conversation.</p><?php endif; ?>
  </section>
</div>
<?php $extra_js = $other ? '<script src="' . url('js/chat.js') . '"></script>' : ''; require ROOT . '/includes/footer.php';
