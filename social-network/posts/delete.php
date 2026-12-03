<?php
require __DIR__ . '/../includes/functions.php';
require_login(); check_csrf();
$id = (int)($_POST['id'] ?? 0);
$s = $pdo->prepare('SELECT image FROM posts WHERE id=? AND user_id=?'); $s->execute([$id, me_id()]); $p = $s->fetch();
if ($p) {
    delete_upload($p['image'], 'posts');
    $pdo->prepare('DELETE FROM posts WHERE id=?')->execute([$id]);
    $pdo->prepare("DELETE FROM notifications WHERE reference_id=? AND type LIKE 'post\_%' OR reference_id=? AND type LIKE 'comment\_%'")->execute([$id, $id]);
    flash('Post deleted.');
}
redirect('index.php');
