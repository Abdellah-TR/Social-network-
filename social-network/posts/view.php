<?php
require __DIR__ . '/../includes/functions.php';
require_login();
$posts = fetch_posts('p.id=?', [(int)($_GET['id'] ?? 0)]);
if (!$posts) { flash('Post not found.', 'err'); redirect('index.php'); }
$title = 'Post'; require ROOT . '/includes/header.php';
echo render_post($posts[0]);
require ROOT . '/includes/footer.php';
