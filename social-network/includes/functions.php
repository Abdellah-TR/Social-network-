<?php
require_once __DIR__ . '/../config/database.php';
session_start();
define('ROOT', dirname(__DIR__));

function e($s) { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
function url($p = '') { return BASE_URL . '/' . ltrim($p, '/'); }
function redirect($p) { header('Location: ' . (preg_match('#^(https?:)?//|^/#', $p) ? $p : url($p))); exit; }
function back($fallback = 'index.php') { redirect($_SERVER['HTTP_REFERER'] ?? $fallback); }
function csrf_token() { if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(32)); return $_SESSION['csrf']; }
function csrf_field() { return '<input type="hidden" name="csrf" value="' . csrf_token() . '">'; }
function check_csrf() {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !hash_equals($_SESSION['csrf'] ?? '', $_POST['csrf'] ?? '')) {
        http_response_code(403); exit('Invalid request');
    }
}
function logged_in() { return !empty($_SESSION['uid']); }
function require_login() { if (!logged_in()) redirect('auth/login.php'); }
function me_id() { return (int)($_SESSION['uid'] ?? 0); }
function flash($m = null, $t = 'ok') {
    if ($m !== null) { $_SESSION['flash'] = [$m, $t]; return; }
    $f = $_SESSION['flash'] ?? null; unset($_SESSION['flash']); return $f;
}
function json_out($d, $code = 200) { http_response_code($code); header('Content-Type: application/json'); echo json_encode($d); exit; }
function when($ts) { return date('d M Y H:i', strtotime($ts)); }

// ---------- users ----------
function get_user($id) { global $pdo; $s = $pdo->prepare('SELECT * FROM users WHERE id=?'); $s->execute([$id]); return $s->fetch(); }
function full_name($u) { return e($u['first_name'] . ' ' . $u['last_name']); }
function avatar_url($u) { return $u['profile_photo'] ? url('uploads/profiles/' . $u['profile_photo']) : url('css/default.svg'); }
function avatar($u, $cls = '') { return '<img class="avatar ' . $cls . '" src="' . avatar_url($u) . '" alt="">'; }

// ---------- uploads ----------
function upload_image($file, $dir) {
    if (empty($file) || $file['error'] === UPLOAD_ERR_NO_FILE) return [null, null];
    if ($file['error'] !== UPLOAD_ERR_OK) return [null, 'Upload failed.'];
    if ($file['size'] > 3 * 1024 * 1024) return [null, 'Image too large (max 3 MB).'];
    $types = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/gif' => 'gif', 'image/webp' => 'webp'];
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
    if (!isset($types[$mime]) || !@getimagesize($file['tmp_name'])) return [null, 'Invalid image type.'];
    $name = bin2hex(random_bytes(12)) . '.' . $types[$mime];
    if (!move_uploaded_file($file['tmp_name'], ROOT . "/uploads/$dir/$name")) return [null, 'Cannot save image.'];
    return [$name, null];
}
function delete_upload($f, $dir) { if ($f) { $p = ROOT . "/uploads/$dir/" . basename($f); if (is_file($p)) unlink($p); } }

// ---------- friendship ----------
function friend_state($other) {
    global $pdo; $me = me_id();
    if ($me == $other) return 'self';
    $s = $pdo->prepare('SELECT sender_id,status FROM friendships WHERE (sender_id=? AND receiver_id=?) OR (sender_id=? AND receiver_id=?)');
    $s->execute([$me, $other, $other, $me]); $r = $s->fetch();
    if (!$r || $r['status'] === 'rejected') return 'none';
    if ($r['status'] === 'accepted') return 'friends';
    return $r['sender_id'] == $me ? 'sent' : 'received';
}
function friends_of($uid) {
    global $pdo;
    $s = $pdo->prepare("SELECT u.* FROM users u JOIN friendships f
        ON (f.sender_id=? AND f.receiver_id=u.id) OR (f.receiver_id=? AND f.sender_id=u.id)
        WHERE f.status='accepted' ORDER BY u.first_name");
    $s->execute([$uid, $uid]); return $s->fetchAll();
}
function friend_form($action, $uid, $label, $cls = 'btn', $confirm = '') {
    return '<form method="post" action="' . url('friends/action.php') . '" class="inline"' . ($confirm ? ' onsubmit="return confirm(\'' . $confirm . '\')"' : '') . '>'
        . csrf_field() . '<input type="hidden" name="action" value="' . $action . '"><input type="hidden" name="user_id" value="' . (int)$uid . '">'
        . '<button class="' . $cls . '">' . $label . '</button></form>';
}
function friend_buttons($other) {
    switch (friend_state($other)) {
        case 'none': return friend_form('send', $other, '➕ Add Friend', 'btn primary');
        case 'sent': return friend_form('cancel', $other, '⏳ Request Sent (cancel)');
        case 'received': return friend_form('accept', $other, 'Accept', 'btn primary') . friend_form('reject', $other, 'Reject', 'btn danger');
        case 'friends': return '<a class="btn" href="' . url('messages/index.php?with=' . $other) . '">💬 Message</a>' . friend_form('remove', $other, 'Remove friend', 'btn danger', 'Remove this friend?');
    }
    return '';
}

// ---------- notifications ----------
function notify($uid, $type, $ref, $actor) {
    global $pdo;
    if ($uid == $actor) return;
    if ($type === 'message') { // one unread message notification per sender
        $c = $pdo->prepare("SELECT 1 FROM notifications WHERE user_id=? AND actor_id=? AND type='message' AND is_read=0");
        $c->execute([$uid, $actor]); if ($c->fetch()) return;
    }
    $pdo->prepare('INSERT INTO notifications (user_id,actor_id,type,reference_id) VALUES (?,?,?,?)')->execute([$uid, $actor, $type, $ref]);
}
function counts() {
    global $pdo; $me = me_id();
    $q = function ($sql) use ($pdo, $me) { $s = $pdo->prepare($sql); $s->execute([$me]); return (int)$s->fetchColumn(); };
    return [
        'notifs' => $q('SELECT COUNT(*) FROM notifications WHERE user_id=? AND is_read=0'),
        'messages' => $q('SELECT COUNT(*) FROM messages WHERE receiver_id=? AND is_read=0'),
        'requests' => $q("SELECT COUNT(*) FROM friendships WHERE receiver_id=? AND status='pending'"),
    ];
}

// ---------- posts & comments ----------
function fetch_posts($where, $params, $limit = 50) {
    global $pdo;
    $sql = "SELECT p.*, u.first_name, u.last_name, u.profile_photo,
      (SELECT COUNT(*) FROM post_reactions r WHERE r.post_id=p.id AND r.reaction='like') likes,
      (SELECT COUNT(*) FROM post_reactions r WHERE r.post_id=p.id AND r.reaction='dislike') dislikes,
      (SELECT reaction FROM post_reactions r WHERE r.post_id=p.id AND r.user_id=?) my
      FROM posts p JOIN users u ON u.id=p.user_id WHERE $where ORDER BY p.created_at DESC, p.id DESC LIMIT " . (int)$limit;
    $s = $pdo->prepare($sql); $s->execute(array_merge([me_id()], $params)); return $s->fetchAll();
}
function fetch_comments($post_id) {
    global $pdo;
    $s = $pdo->prepare("SELECT c.*, u.first_name, u.last_name, u.profile_photo,
      (SELECT COUNT(*) FROM comment_reactions r WHERE r.comment_id=c.id AND r.reaction='like') likes,
      (SELECT COUNT(*) FROM comment_reactions r WHERE r.comment_id=c.id AND r.reaction='dislike') dislikes,
      (SELECT reaction FROM comment_reactions r WHERE r.comment_id=c.id AND r.user_id=?) my
      FROM comments c JOIN users u ON u.id=c.user_id WHERE c.post_id=? ORDER BY c.created_at, c.id");
    $s->execute([me_id(), $post_id]); return $s->fetchAll();
}
function reaction_bar($target, $id, $likes, $dislikes, $my) {
    return '<div class="reactions" data-target="' . $target . '" data-id="' . (int)$id . '">'
        . '<button type="button" class="react-btn ' . ($my === 'like' ? 'active' : '') . '" data-r="like">👍 <span class="n">' . (int)$likes . '</span></button>'
        . '<button type="button" class="react-btn ' . ($my === 'dislike' ? 'active' : '') . '" data-r="dislike">👎 <span class="n">' . (int)$dislikes . '</span></button></div>';
}
function delete_form($action, $name, $id, $post_id = 0) {
    return '<form method="post" action="' . url($action) . '" class="inline" onsubmit="return confirm(\'Delete?\')">' . csrf_field()
        . '<input type="hidden" name="' . $name . '" value="' . (int)$id . '"><input type="hidden" name="post_id" value="' . (int)$post_id . '">'
        . '<button class="link danger">Delete</button></form>';
}
function render_post($p) {
    $me = me_id(); $own = $p['user_id'] == $me;
    $comments = fetch_comments($p['id']);
    ob_start(); ?>
<article class="card post" id="post-<?= $p['id'] ?>">
  <div class="post-head">
    <a href="<?= url('users/profile.php?id=' . $p['user_id']) ?>"><?= avatar($p) ?></a>
    <div><a class="name" href="<?= url('users/profile.php?id=' . $p['user_id']) ?>"><?= full_name($p) ?></a>
      <small><?= when($p['created_at']) ?><?= $p['updated_at'] !== $p['created_at'] ? ' · edited' : '' ?></small></div>
    <?php if ($own): ?><div class="spacer"></div>
      <a class="link" href="<?= url('posts/edit.php?id=' . $p['id']) ?>">Edit</a><?= delete_form('posts/delete.php', 'id', $p['id']) ?><?php endif; ?>
  </div>
  <?php if ($p['content'] !== null && $p['content'] !== ''): ?><p class="text"><?= nl2br(e($p['content'])) ?></p><?php endif; ?>
  <?php if ($p['image']): ?><img class="post-img" src="<?= url('uploads/posts/' . $p['image']) ?>" alt=""><?php endif; ?>
  <?= reaction_bar('post', $p['id'], $p['likes'], $p['dislikes'], $p['my']) ?>
  <div class="comments">
    <?php foreach ($comments as $c): $cown = $c['user_id'] == $me; ?>
      <div class="comment" id="c-<?= $c['id'] ?>">
        <a href="<?= url('users/profile.php?id=' . $c['user_id']) ?>"><?= avatar($c, 'sm') ?></a>
        <div class="cbody">
          <a class="name" href="<?= url('users/profile.php?id=' . $c['user_id']) ?>"><?= full_name($c) ?></a>
          <small><?= when($c['created_at']) ?><?= $c['updated_at'] !== $c['created_at'] ? ' · edited' : '' ?></small>
          <p class="ctext"><?= nl2br(e($c['content'])) ?></p>
          <div class="crow"><?= reaction_bar('comment', $c['id'], $c['likes'], $c['dislikes'], $c['my']) ?>
            <?php if ($cown): ?><button type="button" class="link" data-toggle="#ce-<?= $c['id'] ?>">Edit</button><?= delete_form('comments/delete.php', 'comment_id', $c['id'], $p['id']) ?><?php endif; ?></div>
          <?php if ($cown): ?>
          <form method="post" action="<?= url('comments/edit.php') ?>" id="ce-<?= $c['id'] ?>" class="cform" hidden><?= csrf_field() ?>
            <input type="hidden" name="comment_id" value="<?= $c['id'] ?>"><input type="hidden" name="post_id" value="<?= $p['id'] ?>">
            <input name="content" value="<?= e($c['content']) ?>" required maxlength="1000"><button class="btn primary">Save</button></form>
          <?php endif; ?>
        </div>
      </div>
    <?php endforeach; ?>
    <form method="post" action="<?= url('comments/add.php') ?>" class="cform"><?= csrf_field() ?>
      <input type="hidden" name="post_id" value="<?= $p['id'] ?>">
      <input name="content" placeholder="Write a comment..." required maxlength="1000"><button class="btn primary">Send</button></form>
  </div>
</article>
<?php return ob_get_clean();
}
