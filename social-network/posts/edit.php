<?php
require __DIR__ . '/../includes/functions.php';
require_login();
$id = (int)($_GET['id'] ?? $_POST['id'] ?? 0);
$s = $pdo->prepare('SELECT * FROM posts WHERE id=? AND user_id=?'); $s->execute([$id, me_id()]); $p = $s->fetch();
if (!$p) { flash('Post not found.', 'err'); redirect('index.php'); }
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $content = trim($_POST['content'] ?? '');
    $img = $p['image'];
    [$new, $err] = upload_image($_FILES['image'] ?? null, 'posts');
    if ($err) { flash($err, 'err'); redirect('posts/edit.php?id=' . $id); }
    if ($new) { delete_upload($img, 'posts'); $img = $new; }
    elseif (!empty($_POST['remove_image'])) { delete_upload($img, 'posts'); $img = null; }
    if ($content === '' && !$img) { flash('A post cannot be empty.', 'err'); redirect('posts/edit.php?id=' . $id); }
    $pdo->prepare('UPDATE posts SET content=?, image=? WHERE id=?')->execute([$content ?: null, $img, $id]);
    flash('Post updated.');
    redirect('index.php#post-' . $id);
}
$title = 'Edit post'; require ROOT . '/includes/header.php'; ?>
<div class="card"><h2>Edit post</h2>
<form method="post" enctype="multipart/form-data" class="stack"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $id ?>">
  <textarea name="content" rows="4" maxlength="5000"><?= e($p['content']) ?></textarea>
  <?php if ($p['image']): ?><img class="post-img" src="<?= url('uploads/posts/' . $p['image']) ?>" alt="">
    <label><input type="checkbox" name="remove_image" value="1"> Remove current image</label><?php endif; ?>
  <input type="file" name="image" accept="image/*">
  <div class="row"><button class="btn primary">Save</button><a class="btn" href="<?= url('index.php') ?>">Cancel</a></div></form></div>
<?php require ROOT . '/includes/footer.php';
