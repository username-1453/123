<?php
$pageTitle = 'Sondages';
require_once 'includes/header.php';
$db = getDB();
$search = trim($_GET['q'] ?? ''); $cat = (int)($_GET['category'] ?? 0);
$status = $_GET['status'] ?? 'published'; $sort = $_GET['sort'] ?? 'newest';
$page = max(1, (int)($_GET['page'] ?? 1)); $perPage = 12;
$where = ["1=1"]; $params = [];
if ($status !== 'all' && in_array($status, ['draft','published','closed','archived'])) { $where[] = "p.status = ?"; $params[] = $status; }
elseif ($status !== 'all') { $where[] = "p.status = 'published'"; }
if ($search) { $where[] = "(p.title LIKE ? OR p.description LIKE ?)"; $params[] = "%$search%"; $params[] = "%$search%"; }
if ($cat > 0) { $where[] = "p.category_id = ?"; $params[] = $cat; }
$wc = implode(' AND ', $where);
$orderBy = match($sort) { 'oldest'=>'p.created_at ASC','most_votes'=>'vote_count DESC','title_asc'=>'p.title ASC','title_desc'=>'p.title DESC',default=>'p.created_at DESC' };
$cs = $db->prepare("SELECT COUNT(*) FROM polls p WHERE $wc"); $cs->execute($params);
$total = (int)$cs->fetchColumn(); $tp = max(1, ceil($total / $perPage)); $off = ($page-1)*$perPage;
$stmt = $db->prepare("SELECT p.*, u.username, c.name as cat_name, c.color as cat_color,
    (SELECT COUNT(*) FROM votes v WHERE v.poll_id = p.id) as vote_count,
    (SELECT COUNT(*) FROM options o WHERE o.poll_id = p.id) as option_count
    FROM polls p JOIN users u ON p.created_by = u.id LEFT JOIN categories c ON p.category_id = c.id
    WHERE $wc ORDER BY $orderBy LIMIT $perPage OFFSET $off");
$stmt->execute($params); $polls = $stmt->fetchAll();
$categories = $db->query("SELECT * FROM categories ORDER BY name")->fetchAll();
?>
<div class="container">
    <div class="section-header"><div><h1 class="section-title">Sondages</h1><p style="color:var(--text-muted);font-size:.88rem;margin-top:.2rem"><?= $total ?> sondage<?= $total>1?'s':'' ?> trouvé<?= $total>1?'s':'' ?></p></div>
    <?php if (isLoggedIn()): ?><a href="create.php" class="btn btn-glow">+ Nouveau sondage</a><?php endif; ?></div>
    <form method="GET" class="search-bar">
        <div class="form-group" style="flex:2"><input type="text" name="q" class="form-input" placeholder="Rechercher un sondage..." value="<?= e($search) ?>"></div>
        <div class="form-group" style="flex:0 0 180px"><select name="category" class="form-select"><option value="0">Toutes catégories</option><?php foreach ($categories as $c): ?><option value="<?= $c['id'] ?>" <?= $cat==$c['id']?'selected':'' ?>><?= e($c['name']) ?></option><?php endforeach; ?></select></div>
        <div class="form-group" style="flex:0 0 160px"><select name="sort" class="form-select"><option value="newest" <?= $sort==='newest'?'selected':'' ?>>Plus récents</option><option value="oldest" <?= $sort==='oldest'?'selected':'' ?>>Plus anciens</option><option value="most_votes" <?= $sort==='most_votes'?'selected':'' ?>>Plus votés</option><option value="title_asc" <?= $sort==='title_asc'?'selected':'' ?>>Titre A-Z</option></select></div>
        <?php if (isLoggedIn()): ?><div class="form-group" style="flex:0 0 140px"><select name="status" class="form-select"><option value="published" <?= $status==='published'?'selected':'' ?>>Publiés</option><option value="all" <?= $status==='all'?'selected':'' ?>>Tous</option><option value="draft" <?= $status==='draft'?'selected':'' ?>>Brouillons</option><option value="closed" <?= $status==='closed'?'selected':'' ?>>Clôturés</option></select></div><?php endif; ?>
        <button type="submit" class="btn btn-glow">Chercher</button>
    </form>
    <?php if (empty($polls)): ?>
        <div class="empty-state"><img src="assets/img/search-explore.png" alt="" class="empty-state-img"><h3>Aucun sondage trouvé</h3><p>Essayez de modifier vos critères de recherche.</p></div>
    <?php else: ?>
        <div class="grid grid-3"><?php foreach ($polls as $p): ?>
            <div class="card animate-in">
                <div class="card-meta"><?php if ($p['cat_name']): ?><span class="badge" style="background:<?= e($p['cat_color']) ?>18;color:<?= e($p['cat_color']) ?>;border:1px solid <?= e($p['cat_color']) ?>30"><?= e($p['cat_name']) ?></span><?php endif; ?><span class="badge badge-<?= e($p['status']) ?>"><?= statusLabel($p['status']) ?></span></div>
                <h3 class="card-title" style="margin-top:.5rem"><a href="detail.php?id=<?= $p['id'] ?>"><?= e($p['title']) ?></a></h3>
                <div class="card-body"><?= e(truncateStr($p['description'] ?? '', 120)) ?></div>
                <div class="card-footer"><span class="card-meta"><?= $p['vote_count'] ?> votes</span><span class="card-meta"><?= e($p['username']) ?> · <?= timeAgo($p['created_at']) ?></span></div>
            </div>
        <?php endforeach; ?></div>
        <?php if ($tp > 1): ?><div class="pagination"><?php $qp = $_GET; for ($i=1;$i<=$tp;$i++): $qp['page']=$i; ?><?php if ($i==$page): ?><span class="current"><?= $i ?></span><?php else: ?><a href="?<?= http_build_query($qp) ?>"><?= $i ?></a><?php endif; endfor; ?></div><?php endif; ?>
    <?php endif; ?>
</div>
<?php require_once 'includes/footer.php'; ?>
