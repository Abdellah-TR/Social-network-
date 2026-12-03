<?php
require __DIR__ . '/../includes/functions.php';
require_login(); check_csrf();
$cid = (int)($_POST['comment_id'] ?? 0); $content = trim($_POST['content'] ?? '');
if ($content !== '') $pdo->prepare('UPDATE comments SET content=? WHERE id=? AND user_id=?')->execute([mb_substr($content, 0, 1000), $cid, me_id()]);
back();
