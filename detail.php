<?php
require_once 'includes/auth.php';
$db = getDB();
$pollId = (int)($_GET['id'] ?? 0);
if (!$pollId) { header('Location: catalog.php'); exit; }
$stmt = $db->prepare("SELECT p.*, u.username, u.id as author_id, c.name as cat_name, c.color as cat_color FROM polls p JOIN users u ON p.created_by = u.id LEFT JOIN categories c ON p.category_id = c.id WHERE p.id = ?");
$stmt->execute([$pollId]); $poll = $stmt->fetch();
if (!$poll) { http_response_code(404); die('Sondage introuvable.'); }
if ($poll['status'] === 'draft' && (!isLoggedIn() || (currentUserId() != $poll['author_id'] && !isAdmin()))) { http_response_code(403); die('Ce sondage n\'est pas encore publié.'); }

$stmt = $db->prepare("SELECT o.*, (SELECT COUNT(*) FROM votes v WHERE v.option_id = o.id) as vote_count FROM options o WHERE o.poll_id = ? ORDER BY o.sort_order, o.id");
$stmt->execute([$pollId]); $options = $stmt->fetchAll();
$totalVotes = array_sum(array_column($options, 'vote_count'));
$maxVotes = max(array_column($options, 'vote_count') ?: [0]);
$userVotes = [];
if (isLoggedIn()) { $s = $db->prepare("SELECT option_id FROM votes WHERE poll_id=? AND user_id=?"); $s->execute([$pollId, currentUserId()]); $userVotes = $s->fetchAll(PDO::FETCH_COLUMN); }
$hasVoted = !empty($userVotes);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if (!isLoggedIn()) { header("Location: login.php?redirect=detail.php?id=$pollId"); exit; }

    if ($_POST['action'] === 'vote' && $poll['status'] === 'published') {
        if (!verifyCsrf($_POST['csrf_token'] ?? '')) { setFlash('error', 'Requête invalide.'); header("Location: detail.php?id=$pollId"); exit; }
        $db->prepare("DELETE FROM votes WHERE poll_id=? AND user_id=?")->execute([$pollId, currentUserId()]);
        $sel = $_POST['options'] ?? []; if (!is_array($sel)) $sel = [$sel];
        if ($poll['poll_type'] === 'single_choice') $sel = array_slice($sel, 0, 1);
        foreach ($sel as $oid) { $db->prepare("INSERT INTO votes (poll_id, option_id, user_id) VALUES (?,?,?)")->execute([$pollId, (int)$oid, currentUserId()]); }
        if (currentUserId() != $poll['author_id']) notify($poll['author_id'], 'vote', 'Nouveau vote', $_SESSION['username'].' a voté sur "'.$poll['title'].'"', "detail.php?id=$pollId");
        setFlash('success', 'Votre vote a été enregistré !'); header("Location: detail.php?id=$pollId"); exit;
    }
    if ($_POST['action'] === 'change_status') {
        $ns = $_POST['new_status'] ?? '';
        if ((currentUserId() != $poll['author_id'] && !isAdmin()) || !isTransitionAllowed('poll', $poll['status'], $ns, currentRole())) { setFlash('error', 'Transition non autorisée.'); }
        else { $db->prepare("UPDATE polls SET status=? WHERE id=?")->execute([$ns, $pollId]); logStatusChange('poll', $pollId, $poll['status'], $ns, currentUserId()); setFlash('success', 'Statut changé vers "'.statusLabel($ns).'".'); }
        header("Location: detail.php?id=$pollId"); exit;
    }
    if ($_POST['action'] === 'comment') {
        if (!verifyCsrf($_POST['csrf_token'] ?? '')) { setFlash('error', 'Requête invalide.'); header("Location: detail.php?id=$pollId"); exit; }
        $c = trim($_POST['content'] ?? '');
        if ($c) { $db->prepare("INSERT INTO comments (poll_id, user_id, content) VALUES (?,?,?)")->execute([$pollId, currentUserId(), $c]);
            if (currentUserId() != $poll['author_id']) notify($poll['author_id'], 'comment', 'Nouveau commentaire', $_SESSION['username'].' a commenté "'.$poll['title'].'"', "detail.php?id=$pollId");
            setFlash('success', 'Commentaire publié.'); }
        header("Location: detail.php?id=$pollId"); exit;
    }
    if ($_POST['action'] === 'report') {
        $r = trim($_POST['reason'] ?? '');
        if ($r) { $db->prepare("INSERT INTO reports (reporter_id, entity_type, entity_id, reason) VALUES (?,'poll',?,?)")->execute([currentUserId(), $pollId, $r]); setFlash('success', 'Signalement envoyé. Un administrateur l\'examinera.'); }
        header("Location: detail.php?id=$pollId"); exit;
    }
    if ($_POST['action'] === 'invite') {
        $rec = trim($_POST['recipient'] ?? ''); $msg = trim($_POST['invite_message'] ?? '');
        $s = $db->prepare("SELECT id FROM users WHERE username=? AND id!=?"); $s->execute([$rec, currentUserId()]); $r = $s->fetch();
        if (!$r) setFlash('error', 'Utilisateur introuvable.');
        else { $db->prepare("INSERT INTO invitations (poll_id, sender_id, recipient_id, message) VALUES (?,?,?,?)")->execute([$pollId, currentUserId(), $r['id'], $msg]);
            notify($r['id'], 'invitation', 'Invitation à voter', $_SESSION['username'].' vous invite à voter sur "'.$poll['title'].'"', "detail.php?id=$pollId");
            setFlash('success', "Invitation envoyée à $rec."); }
        header("Location: detail.php?id=$pollId"); exit;
    }
}

$comments = $db->prepare("SELECT c.*, u.username FROM comments c JOIN users u ON c.user_id = u.id WHERE c.poll_id=? AND c.is_moderated=0 ORDER BY c.created_at DESC"); $comments->execute([$pollId]); $comments = $comments->fetchAll();
$history = $db->prepare("SELECT sh.*, u.username FROM status_history sh JOIN users u ON sh.changed_by = u.id WHERE sh.entity_type='poll' AND sh.entity_id=? ORDER BY sh.created_at DESC"); $history->execute([$pollId]); $history = $history->fetchAll();
$allowedTr = [];
if (isLoggedIn() && (currentUserId() == $poll['author_id'] || isAdmin())) {
    $s = $db->prepare("SELECT to_status, required_role FROM allowed_transitions WHERE entity_type='poll' AND from_status=?"); $s->execute([$poll['status']]);
    foreach ($s->fetchAll() as $tr) { if (!$tr['required_role'] || $tr['required_role'] === currentRole()) $allowedTr[] = $tr['to_status']; }
}
$pageTitle = $poll['title'];
require_once 'includes/header.php';
$isOwner = isLoggedIn() && currentUserId() == $poll['author_id'];
?>
<div class="container" style="max-width:800px">
    <div style="margin-bottom:1.5rem">
        <div style="display:flex;align-items:flex-start;justify-content:space-between;gap:1rem;flex-wrap:wrap">
            <div>
                <div class="card-meta" style="margin-bottom:.5rem">
                    <?php if ($poll['cat_name']): ?><span class="badge" style="background:<?= e($poll['cat_color']) ?>18;color:<?= e($poll['cat_color']) ?>"><?= e($poll['cat_name']) ?></span><?php endif; ?>
                    <span class="badge badge-<?= e($poll['status']) ?>"><?= statusLabel($poll['status']) ?></span>
                    <span><?= $poll['poll_type']==='multiple_choice' ? 'Choix multiples' : 'Choix unique' ?></span>
                    <?php if ($poll['is_anonymous']): ?><span>Anonyme</span><?php endif; ?>
                </div>
                <h1 class="page-title"><?= e($poll['title']) ?></h1>
                <p class="card-meta" style="margin-top:.35rem">Créé par <strong><?= e($poll['username']) ?></strong> · <?= timeAgo($poll['created_at']) ?> · <?= $totalVotes ?> vote<?= $totalVotes>1?'s':'' ?></p>
            </div>
            <?php if ($isOwner || isAdmin()): ?>
            <div class="btn-group">
                <a href="edit.php?id=<?= $pollId ?>" class="btn btn-ghost btn-sm">✏️ Modifier</a>
                <a href="delete.php?type=poll&id=<?= $pollId ?>" class="btn btn-danger btn-sm" data-confirm="Êtes-vous sûr de vouloir supprimer ce sondage ?">🗑️ Supprimer</a>
            </div>
            <?php endif; ?>
        </div>
    </div>

    <?php if ($poll['description']): ?><div class="card" style="margin-bottom:1.5rem"><p style="white-space:pre-line;color:var(--text-dim)"><?= e($poll['description']) ?></p></div><?php endif; ?>

    <?php if (!empty($allowedTr)): ?>
    <div class="card" style="margin-bottom:1.5rem;display:flex;align-items:center;gap:.75rem;flex-wrap:wrap" role="group" aria-label="Changer le statut">
        <span style="font-weight:600;font-size:.88rem;color:var(--text-dim)">Changer le statut :</span>
        <?php foreach ($allowedTr as $ns): ?>
            <form method="POST" style="display:inline" onsubmit="return confirm('Changer le statut vers « <?= e(statusLabel($ns)) ?> » ?')">
                <input type="hidden" name="action" value="change_status"><input type="hidden" name="new_status" value="<?= e($ns) ?>">
                <button type="submit" class="btn btn-sm badge badge-<?= e($ns) ?>" style="cursor:pointer;border:none" aria-label="Passer au statut <?= e(statusLabel($ns)) ?>">→ <?= statusLabel($ns) ?></button>
            </form>
        <?php endforeach; ?>
    </div>
    <?php endif; ?>

    <!-- Vote / Résultats -->
    <div class="card" style="margin-bottom:1.5rem">
        <h2 style="font-family:var(--font-display);font-size:1.1rem;margin-bottom:1rem;color:var(--text-bright)">
            <?= ($poll['status']==='published' && isLoggedIn()) ? ($hasVoted ? '🔄 Modifier votre vote' : '🗳️ Votez maintenant') : '📊 Résultats' ?>
        </h2>
        <?php if ($poll['status']==='published' && isLoggedIn()): ?>
            <form method="POST"><input type="hidden" name="action" value="vote"><input type="hidden" name="csrf_token" value="<?= e(generateCsrf()) ?>">
                <div class="poll-options"><?php foreach ($options as $opt): ?>
                    <label class="poll-option <?= in_array($opt['id'], $userVotes)?'selected':'' ?>">
                        <?php if ($poll['poll_type']==='single_choice'): ?><input type="radio" name="options" value="<?= $opt['id'] ?>" <?= in_array($opt['id'],$userVotes)?'checked':'' ?>><span class="poll-option-radio"></span>
                        <?php else: ?><input type="checkbox" name="options[]" value="<?= $opt['id'] ?>" <?= in_array($opt['id'],$userVotes)?'checked':'' ?>><span class="poll-option-check"></span><?php endif; ?>
                        <span class="poll-option-label"><?= e($opt['label']) ?></span><span class="poll-option-count"><?= $opt['vote_count'] ?></span>
                    </label>
                <?php endforeach; ?></div>
                <button type="submit" class="btn btn-glow" style="margin-top:.75rem"><?= $hasVoted?'Modifier mon vote':'Voter' ?></button>
            </form>
        <?php else: ?>
            <?php foreach ($options as $opt): $pct = $totalVotes>0 ? round($opt['vote_count']/$totalVotes*100,1) : 0; ?>
                <div class="result-bar"><div class="result-bar-header"><span style="font-weight:500"><?= e($opt['label']) ?></span><span><?= $opt['vote_count'] ?> (<?= $pct ?>%)</span></div><div class="result-bar-track"><div class="result-bar-fill <?= $opt['vote_count']==$maxVotes&&$maxVotes>0?'winner':'' ?>" style="width:<?= $pct ?>%"></div></div></div>
            <?php endforeach; ?>
            <p style="margin-top:.75rem;font-size:.85rem;color:var(--text-muted)">Total : <?= $totalVotes ?> vote<?= $totalVotes>1?'s':'' ?></p>
        <?php endif; ?>
        <?php if (!isLoggedIn() && $poll['status']==='published'): ?><p style="margin-top:1rem;font-size:.9rem;color:var(--text-muted)"><a href="login.php?redirect=<?= urlencode("detail.php?id=$pollId") ?>">Connectez-vous</a> pour voter.</p><?php endif; ?>
    </div>

    <?php if (isLoggedIn()): ?>
    <div style="display:flex;gap:.75rem;margin-bottom:1.5rem;flex-wrap:wrap">
        <button class="btn btn-ghost btn-sm" data-modal="invite-modal">✉️ Inviter quelqu'un</button>
        <button class="btn btn-ghost btn-sm" data-modal="report-modal" style="color:var(--rose)">⚠️ Signaler</button>
    </div>
    <div class="modal-overlay" id="invite-modal"><div class="modal"><h3 class="modal-title">Inviter un utilisateur</h3><form method="POST"><input type="hidden" name="action" value="invite"><div class="form-group"><label class="form-label">Nom d'utilisateur</label><input type="text" name="recipient" class="form-input" required placeholder="Entrez un nom d'utilisateur"></div><div class="form-group"><label class="form-label">Message (optionnel)</label><textarea name="invite_message" class="form-textarea" rows="3" placeholder="Venez voter sur ce sondage !"></textarea></div><div class="modal-actions"><button type="button" class="btn btn-ghost" data-close-modal>Annuler</button><button type="submit" class="btn btn-glow">Envoyer</button></div></form></div></div>
    <div class="modal-overlay" id="report-modal"><div class="modal"><h3 class="modal-title">Signaler ce sondage</h3><form method="POST"><input type="hidden" name="action" value="report"><div class="form-group"><label class="form-label">Raison du signalement</label><textarea name="reason" class="form-textarea" required placeholder="Décrivez le problème..."></textarea></div><div class="modal-actions"><button type="button" class="btn btn-ghost" data-close-modal>Annuler</button><button type="submit" class="btn btn-danger">Signaler</button></div></form></div></div>
    <?php endif; ?>

    <!-- Commentaires -->
    <div class="card" style="margin-bottom:1.5rem">
        <h2 style="font-family:var(--font-display);font-size:1.1rem;margin-bottom:1rem;color:var(--text-bright)">💬 Commentaires (<?= count($comments) ?>)</h2>
        <?php if (isLoggedIn()): ?><form method="POST" style="margin-bottom:1.25rem"><input type="hidden" name="action" value="comment"><input type="hidden" name="csrf_token" value="<?= e(generateCsrf()) ?>"><textarea name="content" class="form-textarea" rows="3" required placeholder="Écrire un commentaire..."></textarea><button type="submit" class="btn btn-glow btn-sm" style="margin-top:.5rem">Publier</button></form><?php endif; ?>
        <?php if (empty($comments)): ?><p style="color:var(--text-muted);font-size:.9rem">Aucun commentaire. Soyez le premier !</p>
        <?php else: ?><div class="comment-list"><?php foreach ($comments as $c): ?><div class="comment"><div class="comment-header"><span class="comment-author"><?= e($c['username']) ?></span><span class="comment-date"><?= timeAgo($c['created_at']) ?></span></div><div class="comment-body"><?= nl2br(e($c['content'])) ?></div>
            <?php if (isAdmin() || (isLoggedIn() && currentUserId()==$c['user_id'])): ?><div style="margin-top:.4rem"><a href="delete.php?type=comment&id=<?= $c['id'] ?>&redirect=<?= urlencode("detail.php?id=$pollId") ?>" class="btn btn-sm btn-ghost" style="color:var(--rose);font-size:.72rem" data-confirm="Supprimer ce commentaire ?">Supprimer</a></div><?php endif; ?>
        </div><?php endforeach; ?></div><?php endif; ?>
    </div>

    <?php if (!empty($history) && ($isOwner || isAdmin())): ?>
    <div class="card"><h2 style="font-family:var(--font-display);font-size:1.1rem;margin-bottom:1rem;color:var(--text-bright)">📋 Historique des statuts</h2>
        <div class="table-wrap"><table><thead><tr><th>Date</th><th>De</th><th>Vers</th><th>Par</th></tr></thead><tbody>
            <?php foreach ($history as $h): ?><tr><td><?= timeAgo($h['created_at']) ?></td><td><span class="badge badge-<?= e($h['old_status']) ?>"><?= statusLabel($h['old_status']) ?></span></td><td><span class="badge badge-<?= e($h['new_status']) ?>"><?= statusLabel($h['new_status']) ?></span></td><td><?= e($h['username']) ?></td></tr><?php endforeach; ?>
        </tbody></table></div></div>
    <?php endif; ?>
</div>
<?php require_once 'includes/footer.php'; ?>
