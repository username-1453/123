<?php
require_once 'includes/auth.php';
$db = getDB();
$eventId = (int)($_GET['id'] ?? 0);
if (!$eventId) { header('Location: events.php'); exit; }
$stmt = $db->prepare("SELECT e.*, u.username, u.id as author_id, c.name as cat_name FROM events e JOIN users u ON e.created_by = u.id LEFT JOIN categories c ON e.category_id = c.id WHERE e.id = ?");
$stmt->execute([$eventId]); $event = $stmt->fetch();
if (!$event) { http_response_code(404); die('Événement introuvable.'); }

$rsvps = $db->prepare("SELECT r.*, u.username FROM rsvps r JOIN users u ON r.user_id = u.id WHERE r.event_id = ?"); $rsvps->execute([$eventId]); $rsvpList = $rsvps->fetchAll();
$userRsvp = null;
if (isLoggedIn()) { $s = $db->prepare("SELECT * FROM rsvps WHERE event_id=? AND user_id=?"); $s->execute([$eventId, currentUserId()]); $userRsvp = $s->fetch(); }

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isLoggedIn()) {
    $action = $_POST['action'] ?? '';
    if ($action === 'rsvp') {
        $resp = $_POST['response'] ?? 'going';
        if ($userRsvp) $db->prepare("UPDATE rsvps SET response=? WHERE id=?")->execute([$resp, $userRsvp['id']]);
        else $db->prepare("INSERT INTO rsvps (event_id, user_id, response) VALUES (?,?,?)")->execute([$eventId, currentUserId(), $resp]);
        if (currentUserId() != $event['author_id']) notify($event['author_id'], 'vote', 'Nouvelle participation', $_SESSION['username']." a répondu à \"{$event['title']}\"", "event_detail.php?id=$eventId");
        setFlash('success', 'Participation enregistrée !'); header("Location: event_detail.php?id=$eventId"); exit;
    }
    if ($action === 'change_status') {
        $ns = $_POST['new_status'] ?? '';
        if ((currentUserId() == $event['author_id'] || isAdmin()) && isTransitionAllowed('event', $event['status'], $ns, currentRole())) {
            $db->prepare("UPDATE events SET status=? WHERE id=?")->execute([$ns, $eventId]);
            logStatusChange('event', $eventId, $event['status'], $ns, currentUserId());
            setFlash('success', 'Statut changé vers "'.statusLabel($ns).'".');
        } else setFlash('error', 'Transition non autorisée.');
        header("Location: event_detail.php?id=$eventId"); exit;
    }
    if ($action === 'comment') {
        $c = trim($_POST['content'] ?? '');
        if ($c) { $db->prepare("INSERT INTO comments (event_id, user_id, content) VALUES (?,?,?)")->execute([$eventId, currentUserId(), $c]); setFlash('success', 'Commentaire publié.'); }
        header("Location: event_detail.php?id=$eventId"); exit;
    }
}

$comments = $db->prepare("SELECT c.*, u.username FROM comments c JOIN users u ON c.user_id = u.id WHERE c.event_id=? AND c.is_moderated=0 ORDER BY c.created_at DESC"); $comments->execute([$eventId]); $commentList = $comments->fetchAll();
$allowedTr = [];
if (isLoggedIn() && (currentUserId() == $event['author_id'] || isAdmin())) {
    $s = $db->prepare("SELECT to_status, required_role FROM allowed_transitions WHERE entity_type='event' AND from_status=?"); $s->execute([$event['status']]);
    foreach ($s->fetchAll() as $tr) { if (!$tr['required_role'] || $tr['required_role'] === currentRole()) $allowedTr[] = $tr['to_status']; }
}
$pageTitle = $event['title'];
require_once 'includes/header.php';
$isOwner = isLoggedIn() && currentUserId() == $event['author_id'];
$rsvpLabels = ['going' => '✅ Présent', 'maybe' => '🤔 Peut-être', 'not_going' => '❌ Absent'];
?>
<div class="container" style="max-width:800px">
    <div style="display:flex;justify-content:space-between;align-items:flex-start;gap:1rem;flex-wrap:wrap;margin-bottom:1.5rem">
        <div>
            <div class="card-meta" style="margin-bottom:.5rem">
                <span class="badge badge-<?= e($event['status']) ?>"><?= statusLabel($event['status']) ?></span>
                <?php if ($event['cat_name']): ?><span class="badge badge-draft"><?= e($event['cat_name']) ?></span><?php endif; ?>
            </div>
            <h1 class="page-title"><?= e($event['title']) ?></h1>
            <div class="card-meta" style="margin-top:.3rem">
                par <strong><?= e($event['username']) ?></strong>
                <?php if ($event['start_date']): ?> · 📅 <?= date('d/m/Y H:i', strtotime($event['start_date'])) ?><?php endif; ?>
                <?php if ($event['end_date']): ?> — <?= date('d/m/Y H:i', strtotime($event['end_date'])) ?><?php endif; ?>
                <?php if ($event['location']): ?> · 📍 <?= e($event['location']) ?><?php endif; ?>
            </div>
        </div>
        <?php if ($isOwner || isAdmin()): ?>
        <div class="btn-group">
            <a href="edit_event.php?id=<?= $eventId ?>" class="btn btn-ghost btn-sm">✏️ Modifier</a>
            <a href="delete.php?type=event&id=<?= $eventId ?>" class="btn btn-danger btn-sm" data-confirm="Supprimer cet événement ?">🗑️ Supprimer</a>
        </div>
        <?php endif; ?>
    </div>

    <?php if ($event['description']): ?><div class="card" style="margin-bottom:1.5rem"><p style="white-space:pre-line;color:var(--text-dim)"><?= e($event['description']) ?></p></div><?php endif; ?>

    <?php if (!empty($allowedTr)): ?>
    <div class="card" style="margin-bottom:1.5rem;display:flex;align-items:center;gap:.75rem;flex-wrap:wrap">
        <span style="font-weight:600;font-size:.88rem;color:var(--text-dim)">Changer le statut :</span>
        <?php foreach ($allowedTr as $ns): ?>
            <form method="POST" style="display:inline" onsubmit="return confirm('Changer vers « <?= e(statusLabel($ns)) ?> » ?')">
                <input type="hidden" name="action" value="change_status"><input type="hidden" name="new_status" value="<?= e($ns) ?>">
                <button type="submit" class="btn btn-sm badge badge-<?= e($ns) ?>" style="cursor:pointer;border:none">→ <?= statusLabel($ns) ?></button>
            </form>
        <?php endforeach; ?>
    </div>
    <?php endif; ?>

    <!-- RSVP -->
    <?php if (isLoggedIn() && in_array($event['status'], ['published','ongoing'])): ?>
    <div class="card" style="margin-bottom:1.5rem">
        <h2 style="font-family:var(--font-display);font-size:1.1rem;margin-bottom:.75rem;color:var(--text-bright)">🎟️ Votre participation</h2>
        <form method="POST" style="display:flex;gap:.5rem;flex-wrap:wrap">
            <input type="hidden" name="action" value="rsvp">
            <?php foreach (['going','maybe','not_going'] as $r): ?>
                <button type="submit" name="response" value="<?= $r ?>" class="btn <?= ($userRsvp && $userRsvp['response']===$r)?'btn-glow':'btn-ghost' ?> btn-sm">
                    <?= $rsvpLabels[$r] ?>
                </button>
            <?php endforeach; ?>
        </form>
    </div>
    <?php endif; ?>

    <!-- Participants -->
    <?php if (!empty($rsvpList)): ?>
    <div class="card" style="margin-bottom:1.5rem">
        <h2 style="font-family:var(--font-display);font-size:1.1rem;margin-bottom:.75rem;color:var(--text-bright)">👥 Participants (<?= count($rsvpList) ?>)</h2>
        <div style="display:flex;gap:.5rem;flex-wrap:wrap">
            <?php foreach ($rsvpList as $r): ?>
                <span class="badge badge-<?= $r['response']==='going'?'published':($r['response']==='maybe'?'pending':'closed') ?>">
                    <?= e($r['username']) ?> (<?= $r['response']==='going'?'Présent':($r['response']==='maybe'?'Peut-être':'Absent') ?>)
                </span>
            <?php endforeach; ?>
        </div>
    </div>
    <?php endif; ?>

    <!-- Commentaires -->
    <div class="card">
        <h2 style="font-family:var(--font-display);font-size:1.1rem;margin-bottom:1rem;color:var(--text-bright)">💬 Commentaires (<?= count($commentList) ?>)</h2>
        <?php if (isLoggedIn()): ?>
            <form method="POST" style="margin-bottom:1rem"><input type="hidden" name="action" value="comment"><textarea name="content" class="form-textarea" rows="3" required placeholder="Écrire un commentaire..."></textarea><button type="submit" class="btn btn-glow btn-sm" style="margin-top:.5rem">Publier</button></form>
        <?php endif; ?>
        <?php if (empty($commentList)): ?><p style="color:var(--text-muted);font-size:.9rem">Aucun commentaire.</p>
        <?php else: ?><div class="comment-list"><?php foreach ($commentList as $c): ?>
            <div class="comment"><div class="comment-header"><span class="comment-author"><?= e($c['username']) ?></span><span class="comment-date"><?= timeAgo($c['created_at']) ?></span></div><div class="comment-body"><?= nl2br(e($c['content'])) ?></div></div>
        <?php endforeach; ?></div><?php endif; ?>
    </div>
</div>
<?php require_once 'includes/footer.php'; ?>
