<?php
require __DIR__ . '/../includes/functions.php';
if (!logged_in()) json_out(['ok' => false], 401);
check_csrf();
$target = $_POST['target'] ?? ''; $id = (int)($_POST['id'] ?? 0); $reaction = $_POST['reaction'] ?? '';
if (!in_array($target, ['post', 'comment'], true) || !in_array($reaction, ['like', 'dislike'], true)) json_out(['ok' => false], 400);
[$tbl, $col, $src] = $target === 'post' ? ['post_reactions', 'post_id', 'posts'] : ['comment_reactions', 'comment_id', 'comments'];
$s = $pdo->prepare("SELECT * FROM $src WHERE id=?"); $s->execute([$id]); $row = $s->fetch();
if (!$row) json_out(['ok' => false], 404);
$owner = (int)$row['user_id']; $postId = $target === 'post' ? $id : (int)$row['post_id']; $me = me_id();

$s = $pdo->prepare("SELECT id,reaction FROM $tbl WHERE $col=? AND user_id=?"); $s->execute([$id, $me]); $ex = $s->fetch();
if ($ex && $ex['reaction'] === $reaction) {            // same button again: remove the reaction
    $pdo->prepare("DELETE FROM $tbl WHERE id=?")->execute([$ex['id']]); $my = null;
} elseif ($ex) {                                        // other button: CHANGE the reaction (no second row)
    $pdo->prepare("UPDATE $tbl SET reaction=? WHERE id=?")->execute([$reaction, $ex['id']]); $my = $reaction;
} else {
    $pdo->prepare("INSERT INTO $tbl ($col,user_id,reaction) VALUES (?,?,?)")->execute([$id, $me, $reaction]); $my = $reaction;
}
$prefix = $target === 'post' ? 'post_' : 'comment_';
$pdo->prepare('DELETE FROM notifications WHERE user_id=? AND actor_id=? AND reference_id=? AND type IN (?,?)')
    ->execute([$owner, $me, $postId, $prefix . 'like', $prefix . 'dislike']);
if ($my) notify($owner, $prefix . $my, $postId, $me);

$s = $pdo->prepare("SELECT COALESCE(SUM(reaction='like'),0) l, COALESCE(SUM(reaction='dislike'),0) d FROM $tbl WHERE $col=?");
$s->execute([$id]); $c = $s->fetch();
json_out(['ok' => true, 'likes' => (int)$c['l'], 'dislikes' => (int)$c['d'], 'my' => $my]);
