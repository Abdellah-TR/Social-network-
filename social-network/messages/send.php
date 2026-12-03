<?php
require __DIR__ . '/../includes/functions.php';
if (!logged_in()) json_out(['ok' => false], 401);
check_csrf();
$to = (int)($_POST['with'] ?? 0); $content = trim($_POST['content'] ?? '');
if ($content === '' || friend_state($to) !== 'friends') json_out(['ok' => false], 400);
$pdo->prepare('INSERT INTO messages (sender_id,receiver_id,content) VALUES (?,?,?)')->execute([me_id(), $to, mb_substr($content, 0, 2000)]);
notify($to, 'message', null, me_id());
json_out(['ok' => true, 'id' => (int)$pdo->lastInsertId()]);
