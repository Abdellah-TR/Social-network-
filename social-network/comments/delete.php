<?php
require __DIR__ . '/../includes/functions.php';
require_login(); check_csrf();
$pdo->prepare('DELETE FROM comments WHERE id=? AND user_id=?')->execute([(int)($_POST['comment_id'] ?? 0), me_id()]);
back();
