<?php
$pageTitle = 'Tableau de bord';
require_once 'includes/auth.php'; requireLogin();
$db = getDB(); $uid = currentUserId(); $tab = $_GET['tab'] ?? 'polls';
$myPolls = $db->prepare("SELECT p.*, c.name as cat_name, (SELECT COUNT(*) FROM votes v WHERE v.poll_id=p.id) as vote_count FROM polls p LEFT JOIN categories c ON p.category_id=c.id WHERE p.created_by=? ORDER BY p.created_at DESC"); $myPolls->execute([$uid]); $myPolls = $myPolls->fetchAll();
$myVotes = $db->prepare("SELECT p.*, u.username, (SELECT COUNT(*) FROM votes v2 WHERE v2.poll_id=p.id) as vote_count, (SELECT MAX(v3.created_at) FROM votes v3 WHERE v3.poll_id=p.id AND v3.user_id=?) as voted_at FROM polls p JOIN users u ON p.created_by=u.id WHERE p.id IN (SELECT DISTINCT v.poll_id FROM votes v WHERE v.user_id=?) ORDER BY voted_at DESC"); $myVotes->execute([$uid, $uid]); $myVotes = $myVotes->fetchAll();
$myEvents = $db->prepare("SELECT e.*, (SELECT COUNT(*) FROM rsvps r WHERE r.event_id=e.id) as rsvp_count FROM events e WHERE e.created_by=? ORDER BY e.created_at DESC"); $myEvents->execute([$uid]); $myEvents = $myEvents->fetchAll();
$invitations = $db->prepare("SELECT i.*, u.username as sender_name, p.title as poll_title, ev.title as event_title FROM invitations i JOIN users u ON i.sender_id=u.id LEFT JOIN polls p ON i.poll_id=p.id LEFT JOIN events ev ON i.event_id=ev.id WHERE i.recipient_id=? ORDER BY i.created_at DESC"); $invitations->execute([$uid]); $invitations = $invitations->fetchAll();
$pc=count($myPolls); $vc=count($myVotes); $ec=count($myEvents); $ic=count(array_filter($invitations,fn($i)=>$i['status']==='pending'));
require_once 'includes/header.php';
?>
<div class="container">
    <div class="page-header"><h1 class="page-title">Tableau de bord</h1><p class="page-subtitle">Bienvenue, <?= e($_SESSION['first_name'] ?: $_SESSION['username']) ?> !</p></div>
    <div class="stats">
        <div class="card stat-card"><div class="stat-value"><?= $pc ?></div><div class="stat-label">Mes sondages</div></div>
        <div class="card stat-card"><div class="stat-value"><?= $vc ?></div><div class="stat-label">Votes donnés</div></div>
        <div class="card stat-card"><div class="stat-value"><?= $ec ?></div><div class="stat-label">Mes événements</div></div>
        <div class="card stat-card"><div class="stat-value"><?= $ic ?></div><div class="stat-label">Invitations</div></div>
    </div>
    <div class="tabs-container">
        <div class="tabs">
            <button class="tab <?= $tab==='polls'?'active':'' ?>" data-tab="tab-polls">Mes sondages (<?= $pc ?>)</button>
            <button class="tab <?= $tab==='votes'?'active':'' ?>" data-tab="tab-votes">Mes votes (<?= $vc ?>)</button>
            <button class="tab <?= $tab==='events'?'active':'' ?>" data-tab="tab-events">Mes événements (<?= $ec ?>)</button>
            <button class="tab <?= $tab==='invitations'?'active':'' ?>" data-tab="tab-invitations">Invitations (<?= $ic ?>)</button>
        </div>
        <div id="tab-polls" class="tab-content <?= $tab==='polls'?'active':'' ?>">
            <div style="display:flex;justify-content:flex-end;margin-bottom:1rem"><a href="create.php" class="btn btn-glow btn-sm">+ Nouveau sondage</a></div>
            <?php if (empty($myPolls)): ?><div class="empty-state"><h3>Aucun sondage créé.</h3></div>
            <?php else: ?><div class="table-wrap"><table><thead><tr><th>Titre</th><th>Statut</th><th>Votes</th><th>Date</th><th>Actions</th></tr></thead><tbody>
                <?php foreach ($myPolls as $p): ?><tr><td><a href="detail.php?id=<?= $p['id'] ?>"><?= e($p['title']) ?></a></td><td><span class="badge badge-<?= e($p['status']) ?>"><?= statusLabel($p['status']) ?></span></td><td><?= $p['vote_count'] ?></td><td><?= timeAgo($p['created_at']) ?></td><td><div class="btn-group"><a href="edit.php?id=<?= $p['id'] ?>" class="btn btn-ghost btn-sm">Modifier</a><a href="delete.php?type=poll&id=<?= $p['id'] ?>" class="btn btn-danger btn-sm" data-confirm="Supprimer ce sondage ?">Supprimer</a></div></td></tr><?php endforeach; ?>
            </tbody></table></div><?php endif; ?>
        </div>
        <div id="tab-votes" class="tab-content <?= $tab==='votes'?'active':'' ?>">
            <?php if (empty($myVotes)): ?><div class="empty-state"><h3>Vous n'avez voté sur aucun sondage.</h3><a href="catalog.php" class="btn btn-glow btn-sm" style="margin-top:.5rem">Parcourir</a></div>
            <?php else: ?><div class="grid grid-2"><?php foreach ($myVotes as $p): ?><div class="card"><span class="badge badge-<?= e($p['status']) ?>"><?= statusLabel($p['status']) ?></span><h3 class="card-title" style="margin-top:.35rem"><a href="detail.php?id=<?= $p['id'] ?>"><?= e($p['title']) ?></a></h3><div class="card-meta">par <?= e($p['username']) ?> · <?= $p['vote_count'] ?> votes</div></div><?php endforeach; ?></div><?php endif; ?>
        </div>
        <div id="tab-events" class="tab-content <?= $tab==='events'?'active':'' ?>">
            <div style="display:flex;justify-content:flex-end;margin-bottom:1rem"><a href="create_event.php" class="btn btn-glow btn-sm">+ Nouvel événement</a></div>
            <?php if (empty($myEvents)): ?><div class="empty-state"><h3>Aucun événement créé.</h3></div>
            <?php else: ?><div class="table-wrap"><table><thead><tr><th>Titre</th><th>Statut</th><th>Date</th><th>RSVPs</th><th>Actions</th></tr></thead><tbody>
                <?php foreach ($myEvents as $ev): ?><tr><td><a href="event_detail.php?id=<?= $ev['id'] ?>"><?= e($ev['title']) ?></a></td><td><span class="badge badge-<?= e($ev['status']) ?>"><?= statusLabel($ev['status']) ?></span></td><td><?= $ev['start_date']?date('d/m/Y',strtotime($ev['start_date'])):'-' ?></td><td><?= $ev['rsvp_count'] ?></td><td><div class="btn-group"><a href="edit_event.php?id=<?= $ev['id'] ?>" class="btn btn-ghost btn-sm">Modifier</a><a href="delete.php?type=event&id=<?= $ev['id'] ?>" class="btn btn-danger btn-sm" data-confirm="Supprimer ?">Supprimer</a></div></td></tr><?php endforeach; ?>
            </tbody></table></div><?php endif; ?>
        </div>
        <div id="tab-invitations" class="tab-content <?= $tab==='invitations'?'active':'' ?>">
            <?php if (empty($invitations)): ?><div class="empty-state"><h3>Aucune invitation.</h3></div>
            <?php else: ?><?php foreach ($invitations as $inv): ?>
                <div class="card" style="margin-bottom:.75rem;display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:.75rem">
                    <div><strong><?= e($inv['sender_name']) ?></strong> vous invite à <?php if ($inv['poll_title']): ?>voter : <a href="detail.php?id=<?= $inv['poll_id'] ?>"><?= e($inv['poll_title']) ?></a><?php elseif ($inv['event_title']): ?>l'événement : <a href="event_detail.php?id=<?= $inv['event_id'] ?>"><?= e($inv['event_title']) ?></a><?php endif; ?>
                    <?php if ($inv['message']): ?><p style="font-size:.85rem;color:var(--text-muted);margin-top:.25rem">"<?= e($inv['message']) ?>"</p><?php endif; ?>
                    <span class="badge badge-<?= e($inv['status']) ?>"><?= statusLabel($inv['status']) ?></span></div>
                    <?php if ($inv['status']==='pending'): ?><div class="btn-group"><form method="POST" action="api/invitation.php" style="display:inline"><input type="hidden" name="id" value="<?= $inv['id'] ?>"><input type="hidden" name="action" value="accept"><button class="btn btn-success btn-sm">Accepter</button></form><form method="POST" action="api/invitation.php" style="display:inline"><input type="hidden" name="id" value="<?= $inv['id'] ?>"><input type="hidden" name="action" value="decline"><button class="btn btn-ghost btn-sm">Refuser</button></form></div><?php endif; ?>
                </div>
            <?php endforeach; ?><?php endif; ?>
        </div>
    </div>
</div>
<?php require_once 'includes/footer.php'; ?>
