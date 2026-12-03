<?php
require __DIR__ . '/../includes/functions.php';
require_login(); $me = me_id();
$recv = $pdo->prepare("SELECT u.* FROM friendships f JOIN users u ON u.id=f.sender_id WHERE f.receiver_id=? AND f.status='pending' ORDER BY f.created_at DESC");
$recv->execute([$me]); $recv = $recv->fetchAll();
$sent = $pdo->prepare("SELECT u.* FROM friendships f JOIN users u ON u.id=f.receiver_id WHERE f.sender_id=? AND f.status='pending' ORDER BY f.created_at DESC");
$sent->execute([$me]); $sent = $sent->fetchAll();
$friends = friends_of($me);
$title = 'Friends'; require ROOT . '/includes/header.php';
function list_users($users, $empty) {
    if (!$users) echo '<p class="muted">' . $empty . '</p>';
    foreach ($users as $u) echo '<div class="row item"><a class="friend" href="' . url('users/profile.php?id=' . $u['id']) . '">' . avatar($u) . ' <b>' . full_name($u) . '</b></a><div class="spacer"></div>' . friend_buttons($u['id']) . '</div>';
} ?>
<div class="card"><h3>Received requests (<?= count($recv) ?>)</h3><?php list_users($recv, 'No pending requests.'); ?></div>
<div class="card"><h3>Sent requests (<?= count($sent) ?>)</h3><?php list_users($sent, 'No sent requests.'); ?></div>
<div class="card"><h3>My friends (<?= count($friends) ?>)</h3><?php list_users($friends, 'You have no friends yet. Use the search box to find people.'); ?></div>
<?php require ROOT . '/includes/footer.php';
