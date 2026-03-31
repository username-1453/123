<?php
$pageTitle = 'Notifications';
require_once 'includes/auth.php'; requireLogin();
$db = getDB();
if (isset($_GET['mark_all_read'])) { $db->prepare("UPDATE notifications SET is_read=1 WHERE user_id=?")->execute([currentUserId()]); setFlash('success','Toutes les notifications marquées comme lues.'); header('Location: notifications.php'); exit; }
if (isset($_GET['clear_all'])) { $db->prepare("DELETE FROM notifications WHERE user_id=?")->execute([currentUserId()]); setFlash('success','Notifications supprimées.'); header('Location: notifications.php'); exit; }
$notifs = $db->prepare("SELECT * FROM notifications WHERE user_id=? ORDER BY created_at DESC LIMIT 100"); $notifs->execute([currentUserId()]); $notifs = $notifs->fetchAll();
$unread = count(array_filter($notifs, fn($n) => !$n['is_read']));
require_once 'includes/header.php';
?>
<div class="container" style="max-width:720px">
    <div class="section-header"><div><h1 class="section-title">Notifications</h1><p style="color:var(--text-muted);font-size:.88rem"><?= $unread ?> non lue<?= $unread>1?'s':'' ?></p></div>
    <div class="btn-group"><?php if ($unread>0): ?><a href="?mark_all_read=1" class="btn btn-ghost btn-sm">Tout marquer comme lu</a><?php endif; ?><?php if (!empty($notifs)): ?><a href="?clear_all=1" class="btn btn-ghost btn-sm" data-confirm="Supprimer toutes les notifications ?">Tout supprimer</a><?php endif; ?></div></div>
    <?php if (empty($notifs)): ?><div class="empty-state"><div class="empty-state-icon">🔔</div><h3>Aucune notification</h3><p>Vous êtes à jour !</p></div>
    <?php else: ?><div class="card" style="padding:0;overflow:hidden"><?php foreach ($notifs as $n): ?>
        <div class="notif-item <?= !$n['is_read']?'unread':'' ?>" onclick="markNotifRead(<?= $n['id'] ?>,'<?= e($n['link'] ?? '') ?>')" style="cursor:pointer">
            <div class="notif-icon <?= e($n['type']) ?>"><?php $ic=['invitation'=>'✉️','vote'=>'🗳️','comment'=>'💬','status_change'=>'🔄','moderation'=>'⚠️','system'=>'⚙️']; echo $ic[$n['type']] ?? '🔔'; ?></div>
            <div class="notif-body"><div class="notif-title"><?= e($n['title']) ?></div><div class="notif-message"><?= e($n['message']) ?></div><div class="notif-time"><?= timeAgo($n['created_at']) ?></div></div>
        </div>
    <?php endforeach; ?></div><?php endif; ?>
</div>
<?php require_once 'includes/footer.php'; ?>
