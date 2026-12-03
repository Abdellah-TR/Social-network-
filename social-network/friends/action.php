<?php
require __DIR__ . '/../includes/functions.php';
require_login(); check_csrf();
$me = me_id(); $other = (int)($_POST['user_id'] ?? 0); $a = $_POST['action'] ?? '';
if (!$other || $other === $me || !get_user($other)) back();
$state = friend_state($other);
switch ($a) {
    case 'send':
        if ($state === 'none') {
            $pdo->prepare("DELETE FROM friendships WHERE status='rejected' AND ((sender_id=? AND receiver_id=?) OR (sender_id=? AND receiver_id=?))")->execute([$me, $other, $other, $me]);
            $pdo->prepare('INSERT INTO friendships (sender_id,receiver_id) VALUES (?,?)')->execute([$me, $other]);
            notify($other, 'friend_request', null, $me); flash('Friend request sent.');
        } break;
    case 'cancel':
        if ($state === 'sent') $pdo->prepare("DELETE FROM friendships WHERE sender_id=? AND receiver_id=? AND status='pending'")->execute([$me, $other]);
        break;
    case 'accept':
        if ($state === 'received') {
            $pdo->prepare("UPDATE friendships SET status='accepted' WHERE sender_id=? AND receiver_id=? AND status='pending'")->execute([$other, $me]);
            $pdo->prepare("UPDATE notifications SET is_read=1 WHERE user_id=? AND actor_id=? AND type='friend_request'")->execute([$me, $other]);
            notify($other, 'friend_accepted', null, $me); flash('You are now friends.');
        } break;
    case 'reject':
        if ($state === 'received') {
            $pdo->prepare("UPDATE friendships SET status='rejected' WHERE sender_id=? AND receiver_id=? AND status='pending'")->execute([$other, $me]);
            $pdo->prepare("UPDATE notifications SET is_read=1 WHERE user_id=? AND actor_id=? AND type='friend_request'")->execute([$me, $other]);
        } break;
    case 'remove':
        if ($state === 'friends') $pdo->prepare("DELETE FROM friendships WHERE status='accepted' AND ((sender_id=? AND receiver_id=?) OR (sender_id=? AND receiver_id=?))")->execute([$me, $other, $other, $me]);
        break;
}
back();
