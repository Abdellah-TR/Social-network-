<?php
$flash = flash();
$c = logged_in() ? counts() : null;
function badge($id, $n) { return '<span class="badge" id="' . $id . '"' . ($n ? '' : ' hidden') . '>' . (int)$n . '</span>'; }
?><!DOCTYPE html>
<html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title><?= e($title ?? 'Home') ?> ·TRIHA</title>
<meta name="csrf" content="<?= csrf_token() ?>"><meta name="base" content="<?= BASE_URL ?>">
<link rel="stylesheet" href="<?= url('css/style.css') ?>"></head><body>
<header class="nav"><a class="brand" href="<?= url('index.php') ?>">TRIHA</a>
<?php if (logged_in()): $m = get_user(me_id()); ?>
  <form class="search" action="<?= url('users/search.php') ?>" method="get"><input name="q" placeholder="Search users..." value="<?= e($_GET['q'] ?? '') ?>"></form>
  <nav>
    <a href="<?= url('index.php') ?>">Home</a>
    <a href="<?= url('friends/index.php') ?>">Friends <?= badge('b-req', $c['requests']) ?></a>
    <a href="<?= url('messages/index.php') ?>">Messages <?= badge('b-msg', $c['messages']) ?></a>
    <a href="<?= url('notifications/index.php') ?>" title="Notifications">🔔 <?= badge('b-not', $c['notifs']) ?></a>
    <a href="<?= url('users/profile.php') ?>"><?= avatar($m, 'sm') ?> <?= e($m['first_name']) ?></a>
    <a href="<?= url('auth/logout.php') ?>">Logout</a>
  </nav>
<?php else: ?>
  <nav><a href="<?= url('auth/login.php') ?>">Login</a><a href="<?= url('auth/register.php') ?>">Register</a></nav>
<?php endif; ?>
</header>
<main class="container">
<?php if ($flash): ?><div class="flash <?= e($flash[1]) ?>"><?= e($flash[0]) ?></div><?php endif; ?>
