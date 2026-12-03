<?php
require __DIR__ . '/../includes/functions.php';
require_login(); check_csrf();
$content = trim($_POST['content'] ?? '');
[$img, $err] = upload_image($_FILES['image'] ?? null, 'posts');
if ($err) { flash($err, 'err'); redirect('index.php'); }
if ($content === '' && !$img) { flash('Write something or add an image.', 'err'); redirect('index.php'); }
$pdo->prepare('INSERT INTO posts (user_id,content,image) VALUES (?,?,?)')->execute([me_id(), $content ?: null, $img]);
flash('Post published.');
redirect('index.php');
