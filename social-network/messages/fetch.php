<?php
require __DIR__ . '/../includes/functions.php';
if (!logged_in()) json_out(['ok' => false], 401);
$me = me_id(); $with = (int)($_GET['with'] ?? 0); $after = (int)($_GET['after'] ?? 0);
if (friend_state($with) !== 'friends') json_out(['ok' => false], 403);
$s = $pdo->prepare('SELECT id,sender_id,content,is_read,created_at FROM messages WHERE id>? AND ((sender_id=? AND receiver_id=?) OR (sender_id=? AND receiver_id=?)) ORDER BY id');
$s->execute([$after, $me, $with, $with, $me]); $rows = $s->fetchAll();
$pdo->prepare('UPDATE messages SET is_read=1 WHERE sender_id=? AND receiver_id=? AND is_read=0')->execute([$with, $me]);
$pdo->prepare("UPDATE notifications SET is_read=1 WHERE user_id=? AND actor_id=? AND type='message'")->execute([$me, $with]);
// read status of my own messages (for ticks)
$r = $pdo->prepare('SELECT id FROM messages WHERE sender_id=? AND receiver_id=? AND is_read=1 ORDER BY id DESC LIMIT 50'); $r->execute([$me, $with]);
json_out(['ok' => true, 'read' => array_column($r->fetchAll(), 'id'), 'messages' => array_map(fn($m) => [
    'id' => (int)$m['id'], 'mine' => $m['sender_id'] == $me, 'content' => $m['content'], 'time' => date('d M H:i', strtotime($m['created_at'])),
], $rows)]);
