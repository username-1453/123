<?php
$pageTitle = 'Événements';
require_once 'includes/header.php';
$db = getDB();
$search = trim($_GET['q'] ?? ''); $status = $_GET['status'] ?? 'all';
$page = max(1, (int)($_GET['page'] ?? 1)); $perPage = 12;
$where = ["1=1"]; $params = [];
if ($status !== 'all' && in_array($status, ['draft','published','ongoing','completed','cancelled'])) { $where[] = "e.status = ?"; $params[] = $status; }
if ($search) { $where[] = "(e.title LIKE ? OR e.description LIKE ?)"; $params[] = "%$search%"; $params[] = "%$search%"; }
$wc = implode(' AND ', $where);
$cs = $db->prepare("SELECT COUNT(*) FROM events e WHERE $wc"); $cs->execute($params);
$total = (int)$cs->fetchColumn(); $tp = max(1, ceil($total / $perPage)); $off = ($page-1)*$perPage;
$stmt = $db->prepare("SELECT e.*, u.username, c.name as cat_name,
    (SELECT COUNT(*) FROM rsvps r WHERE r.event_id = e.id) as rsvp_count
    FROM events e JOIN users u ON e.created_by = u.id LEFT JOIN categories c ON e.category_id = c.id
    WHERE $wc ORDER BY e.start_date IS NULL, e.start_date ASC LIMIT $perPage OFFSET $off");
$stmt->execute($params); $events = $stmt->fetchAll();
?>
<div class="container">
    <div class="section-header"><div><h1 class="section-title">Événements</h1><p style="color:var(--text-muted);font-size:.88rem"><?= $total ?> événement<?= $total>1?'s':'' ?></p></div>
    <?php if (isLoggedIn()): ?><a href="create_event.php" class="btn btn-glow">+ Nouvel événement</a><?php endif; ?></div>
    <form method="GET" class="search-bar">
        <div class="form-group" style="flex:2"><input type="text" name="q" class="form-input" placeholder="Rechercher un événement..." value="<?= e($search) ?>"></div>
        <div class="form-group" style="flex:0 0 160px"><select name="status" class="form-select"><option value="all" <?= $status==='all'?'selected':'' ?>>Tous les statuts</option><option value="published" <?= $status==='published'?'selected':'' ?>>Publiés</option><option value="ongoing" <?= $status==='ongoing'?'selected':'' ?>>En cours</option><option value="completed" <?= $status==='completed'?'selected':'' ?>>Terminés</option></select></div>
        <button type="submit" class="btn btn-glow">Chercher</button>
    </form>
    <?php if (empty($events)): ?>
        <div class="empty-state"><div class="empty-state-icon">📅</div><h3>Aucun événement trouvé</h3></div>
    <?php else: ?>
        <div class="grid grid-2"><?php foreach ($events as $ev): ?>
            <div class="card animate-in">
                <div class="card-meta">
                    <span class="badge badge-<?= e($ev['status']) ?>"><?= statusLabel($ev['status']) ?></span>
                    <?php if ($ev['start_date']): ?><span>📅 <?= date('d/m/Y à H:i', strtotime($ev['start_date'])) ?></span><?php endif; ?>
                </div>
                <h3 class="card-title" style="margin-top:.5rem"><a href="event_detail.php?id=<?= $ev['id'] ?>"><?= e($ev['title']) ?></a></h3>
                <?php if ($ev['location']): ?><p style="font-size:.85rem;color:var(--text-muted)">📍 <?= e($ev['location']) ?></p><?php endif; ?>
                <div class="card-body"><?= e(truncateStr($ev['description'] ?? '', 150)) ?></div>
                <div class="card-footer"><span class="card-meta"><?= $ev['rsvp_count'] ?> participants</span><span class="card-meta">par <?= e($ev['username']) ?></span></div>
            </div>
        <?php endforeach; ?></div>
    <?php endif; ?>
</div>
<?php require_once 'includes/footer.php'; ?>
