<?php
require __DIR__ . '/../includes/functions.php';
require_login(); check_csrf();
$pid = (int)($_POST['post_id'] ?? 0); $content = trim($_POST['content'] ?? '');
$s = $pdo->prepare('SELECT user_id FROM posts WHERE id=?'); $s->execute([$pid]); $p = $s->fetch();
if ($p && $content !== '') {
    $pdo->prepare('INSERT INTO comments (post_id,user_id,content) VALUES (?,?,?)')->execute([$pid, me_id(), mb_substr($content, 0, 1000)]);
    $cid = $pdo->lastInsertId();
    notify($p['user_id'], 'post_comment', $pid, me_id());
    redirect(url('posts/view.php?id=' . $pid) . '#c-' . $cid);
}
back();
