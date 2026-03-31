<?php
$pageTitle = 'Administration';
require_once 'includes/auth.php'; requireAdmin();
$db = getDB(); $tab = $_GET['tab'] ?? 'users';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    if ($action === 'update_role') { $db->prepare("UPDATE users SET role_id=? WHERE id=?")->execute([(int)$_POST['role_id'],(int)$_POST['user_id']]); setFlash('success','Rôle mis à jour.'); header("Location: admin.php?tab=users"); exit; }
    if ($action === 'toggle_active') { $db->prepare("UPDATE users SET is_active=NOT is_active WHERE id=?")->execute([(int)$_POST['user_id']]); setFlash('success','Statut modifié.'); header("Location: admin.php?tab=users"); exit; }
    if ($action === 'delete_user') { $uid=(int)$_POST['user_id']; if ($uid!=currentUserId()) { $db->prepare("DELETE FROM users WHERE id=?")->execute([$uid]); setFlash('success','Utilisateur supprimé.'); } header("Location: admin.php?tab=users"); exit; }
    if ($action === 'add_category') { $n=trim($_POST['name']??''); if ($n) $db->prepare("INSERT INTO categories (name,description,color) VALUES (?,?,?)")->execute([$n,trim($_POST['description']??''),$_POST['color']??'#818cf8']); setFlash('success','Catégorie ajoutée.'); header("Location: admin.php?tab=categories"); exit; }
    if ($action === 'delete_category') { $db->prepare("DELETE FROM categories WHERE id=?")->execute([(int)$_POST['category_id']]); setFlash('success','Catégorie supprimée.'); header("Location: admin.php?tab=categories"); exit; }
    if ($action === 'add_tag') { $n=trim($_POST['name']??''); if ($n) $db->prepare("INSERT INTO tags (name) VALUES (?)")->execute([$n]); setFlash('success','Tag ajouté.'); header("Location: admin.php?tab=tags"); exit; }
    if ($action === 'delete_tag') { $db->prepare("DELETE FROM tags WHERE id=?")->execute([(int)$_POST['tag_id']]); setFlash('success','Tag supprimé.'); header("Location: admin.php?tab=tags"); exit; }
    if ($action === 'resolve_report') {
        $rid=(int)$_POST['report_id']; $st=$_POST['resolution']??'resolved'; $note=trim($_POST['resolution_note']??'');
        $db->prepare("UPDATE reports SET status=?,resolved_by=?,resolution_note=? WHERE id=?")->execute([$st,currentUserId(),$note,$rid]);
        if ($st==='resolved' && isset($_POST['moderate_content'])) {
            $rep=$db->prepare("SELECT * FROM reports WHERE id=?"); $rep->execute([$rid]); $rep=$rep->fetch();
            if ($rep && $rep['entity_type']==='comment') $db->prepare("UPDATE comments SET is_moderated=1 WHERE id=?")->execute([$rep['entity_id']]);
        }
        setFlash('success','Signalement traité.'); header("Location: admin.php?tab=reports"); exit;
    }
    if ($action === 'update_setting') {
        // Settings are stored as site_settings in a simple key-value approach
        // For simplicity, we handle site name updates through this
        setFlash('success','Paramètres mis à jour.'); header("Location: admin.php?tab=settings"); exit;
    }
}

$users = $db->query("SELECT u.*,r.name as role_name FROM users u JOIN roles r ON u.role_id=r.id ORDER BY u.created_at DESC")->fetchAll();
$roles = $db->query("SELECT * FROM roles ORDER BY id")->fetchAll();
$categories = $db->query("SELECT c.*,(SELECT COUNT(*) FROM polls p WHERE p.category_id=c.id) as poll_count FROM categories c ORDER BY c.name")->fetchAll();
$tags = $db->query("SELECT t.*,(SELECT COUNT(*) FROM poll_tags pt WHERE pt.tag_id=t.id) as usage_count FROM tags t ORDER BY t.name")->fetchAll();
$reports = $db->query("SELECT r.*,u.username as reporter_name, CASE r.entity_type WHEN 'poll' THEN (SELECT title FROM polls WHERE id=r.entity_id) WHEN 'event' THEN (SELECT title FROM events WHERE id=r.entity_id) WHEN 'comment' THEN (SELECT SUBSTRING(content,1,80) FROM comments WHERE id=r.entity_id) END as entity_title FROM reports r JOIN users u ON r.reporter_id=u.id ORDER BY r.status='pending' DESC, r.created_at DESC")->fetchAll();
$pendingReports = count(array_filter($reports, fn($r)=>$r['status']==='pending'));

// Stats for settings tab
$totalPolls = $db->query("SELECT COUNT(*) FROM polls")->fetchColumn();
$totalVotes = $db->query("SELECT COUNT(*) FROM votes")->fetchColumn();
$totalComments = $db->query("SELECT COUNT(*) FROM comments")->fetchColumn();

if (isset($_GET['export'])) {
    $t=$_GET['export']; header('Content-Type: text/csv; charset=utf-8'); header("Content-Disposition: attachment; filename={$t}_export.csv");
    $out=fopen('php://output','w'); fprintf($out, chr(0xEF).chr(0xBB).chr(0xBF)); // BOM for Excel
    if ($t==='users') { fputcsv($out,['ID','Utilisateur','Email','Rôle','Actif','Inscription']); foreach ($users as $u) fputcsv($out,[$u['id'],$u['username'],$u['email'],$u['role_name'],$u['is_active']?'Oui':'Non',$u['created_at']]); }
    elseif ($t==='polls') { $polls=$db->query("SELECT p.*,u.username,c.name as cat FROM polls p JOIN users u ON p.created_by=u.id LEFT JOIN categories c ON p.category_id=c.id ORDER BY p.id")->fetchAll(); fputcsv($out,['ID','Titre','Statut','Catégorie','Auteur','Date']); foreach ($polls as $p) fputcsv($out,[$p['id'],$p['title'],$p['status'],$p['cat']??'',$p['username'],$p['created_at']]); }
    fclose($out); exit;
}
require_once 'includes/header.php';
?>
<div class="container">
    <div class="section-header"><h1 class="section-title">Administration</h1>
    <div class="btn-group"><a href="?export=users" class="btn btn-ghost btn-sm">📥 Export utilisateurs</a><a href="?export=polls" class="btn btn-ghost btn-sm">📥 Export sondages</a></div></div>

    <div class="tabs-container"><div class="tabs">
        <button class="tab <?= $tab==='users'?'active':'' ?>" data-tab="tab-users">Utilisateurs (<?= count($users) ?>)</button>
        <button class="tab <?= $tab==='categories'?'active':'' ?>" data-tab="tab-categories">Catégories (<?= count($categories) ?>)</button>
        <button class="tab <?= $tab==='tags'?'active':'' ?>" data-tab="tab-tags">Tags (<?= count($tags) ?>)</button>
        <button class="tab <?= $tab==='reports'?'active':'' ?>" data-tab="tab-reports">Signalements (<?= $pendingReports ?>)</button>
        <button class="tab <?= $tab==='settings'?'active':'' ?>" data-tab="tab-settings">Paramètres</button>
    </div>

    <!-- UTILISATEURS -->
    <div id="tab-users" class="tab-content <?= $tab==='users'?'active':'' ?>">
        <div class="table-wrap"><table><thead><tr><th>Utilisateur</th><th>Email</th><th>Rôle</th><th>Statut</th><th>Inscription</th><th>Actions</th></tr></thead><tbody>
        <?php foreach ($users as $u): ?><tr>
            <td><strong><?= e($u['username']) ?></strong><br><span style="font-size:.75rem;color:var(--text-muted)"><?= e(trim(($u['first_name']??'').' '.($u['last_name']??''))) ?></span></td>
            <td style="font-size:.85rem"><?= e($u['email']) ?></td>
            <td><form method="POST" style="display:inline"><input type="hidden" name="action" value="update_role"><input type="hidden" name="user_id" value="<?= $u['id'] ?>"><select name="role_id" class="form-select" style="width:auto;padding:.2rem .5rem;font-size:.8rem" onchange="this.form.submit()"><?php foreach ($roles as $r): ?><option value="<?= $r['id'] ?>" <?= $u['role_id']==$r['id']?'selected':'' ?>><?= e(roleLabel($r['name'])) ?></option><?php endforeach; ?></select></form></td>
            <td><form method="POST" style="display:inline"><input type="hidden" name="action" value="toggle_active"><input type="hidden" name="user_id" value="<?= $u['id'] ?>"><button class="badge <?= $u['is_active']?'badge-published':'badge-closed' ?>" style="border:none;cursor:pointer"><?= $u['is_active']?'Actif':'Désactivé' ?></button></form></td>
            <td style="font-size:.82rem"><?= timeAgo($u['created_at']) ?></td>
            <td><?php if ($u['id']!=currentUserId()): ?><form method="POST" style="display:inline"><input type="hidden" name="action" value="delete_user"><input type="hidden" name="user_id" value="<?= $u['id'] ?>"><button class="btn btn-danger btn-sm" onclick="return confirm('Supprimer <?= e($u['username']) ?> ?')">Supprimer</button></form><?php else: ?><span style="color:var(--text-muted);font-size:.8rem">Vous</span><?php endif; ?></td>
        </tr><?php endforeach; ?></tbody></table></div>
    </div>

    <!-- CATÉGORIES -->
    <div id="tab-categories" class="tab-content <?= $tab==='categories'?'active':'' ?>">
        <div class="card" style="margin-bottom:1.5rem"><h3 style="font-weight:600;margin-bottom:.75rem;color:var(--text-bright)">Ajouter une catégorie</h3>
        <form method="POST" style="display:flex;gap:.5rem;flex-wrap:wrap;align-items:flex-end"><input type="hidden" name="action" value="add_category">
            <div class="form-group" style="flex:1;min-width:150px;margin-bottom:0"><input type="text" name="name" class="form-input" placeholder="Nom" required></div>
            <div class="form-group" style="flex:1;min-width:150px;margin-bottom:0"><input type="text" name="description" class="form-input" placeholder="Description"></div>
            <div class="form-group" style="margin-bottom:0"><input type="color" name="color" value="#818cf8" style="height:38px;width:50px;border:none;cursor:pointer;border-radius:6px"></div>
            <button type="submit" class="btn btn-glow btn-sm">Ajouter</button></form></div>
        <div class="table-wrap"><table><thead><tr><th>Couleur</th><th>Nom</th><th>Description</th><th>Sondages</th><th>Actions</th></tr></thead><tbody>
        <?php foreach ($categories as $c): ?><tr><td><span style="display:inline-block;width:20px;height:20px;border-radius:6px;background:<?= e($c['color']) ?>"></span></td><td><strong><?= e($c['name']) ?></strong></td><td style="color:var(--text-dim)"><?= e($c['description'] ?? '') ?></td><td><?= $c['poll_count'] ?></td><td><form method="POST" style="display:inline"><input type="hidden" name="action" value="delete_category"><input type="hidden" name="category_id" value="<?= $c['id'] ?>"><button class="btn btn-danger btn-sm" onclick="return confirm('Supprimer ?')">Supprimer</button></form></td></tr><?php endforeach; ?></tbody></table></div>
    </div>

    <!-- TAGS -->
    <div id="tab-tags" class="tab-content <?= $tab==='tags'?'active':'' ?>">
        <div class="card" style="margin-bottom:1.5rem"><form method="POST" style="display:flex;gap:.5rem;align-items:flex-end"><input type="hidden" name="action" value="add_tag"><div class="form-group" style="flex:1;margin-bottom:0"><input type="text" name="name" class="form-input" placeholder="Nom du tag" required></div><button type="submit" class="btn btn-glow btn-sm">Ajouter</button></form></div>
        <div style="display:flex;gap:.5rem;flex-wrap:wrap"><?php foreach ($tags as $t): ?><div class="card" style="display:flex;align-items:center;gap:.75rem;padding:.6rem 1rem"><span><strong style="color:var(--cyan)">#<?= e($t['name']) ?></strong> <span style="font-size:.75rem;color:var(--text-muted)">(<?= $t['usage_count'] ?>)</span></span><form method="POST" style="display:inline"><input type="hidden" name="action" value="delete_tag"><input type="hidden" name="tag_id" value="<?= $t['id'] ?>"><button style="background:none;border:none;color:var(--rose);cursor:pointer;font-size:1rem" onclick="return confirm('Supprimer ?')">&times;</button></form></div><?php endforeach; ?></div>
    </div>

    <!-- SIGNALEMENTS -->
    <div id="tab-reports" class="tab-content <?= $tab==='reports'?'active':'' ?>">
        <?php if (empty($reports)): ?><div class="empty-state"><h3>Aucun signalement.</h3><p>Tout est en ordre !</p></div>
        <?php else: ?><div class="table-wrap"><table><thead><tr><th>Signalé par</th><th>Type</th><th>Contenu</th><th>Raison</th><th>Statut</th><th>Actions</th></tr></thead><tbody>
        <?php foreach ($reports as $r): ?><tr>
            <td><?= e($r['reporter_name']) ?></td><td><span class="badge badge-draft"><?= e($r['entity_type']) ?></span></td>
            <td style="max-width:150px"><?= e(truncateStr($r['entity_title'] ?? 'Supprimé', 50)) ?></td>
            <td style="max-width:200px;font-size:.85rem;color:var(--text-dim)"><?= e(truncateStr($r['reason'], 100)) ?></td>
            <td><span class="badge badge-<?= e($r['status']) ?>"><?= statusLabel($r['status']) ?></span></td>
            <td><?php if ($r['status']==='pending'): ?><form method="POST" style="display:flex;gap:.25rem"><input type="hidden" name="action" value="resolve_report"><input type="hidden" name="report_id" value="<?= $r['id'] ?>"><input type="hidden" name="resolution_note" value="Traité par l'admin"><button type="submit" name="resolution" value="resolved" class="btn btn-success btn-sm">Résoudre</button><button type="submit" name="resolution" value="dismissed" class="btn btn-ghost btn-sm">Rejeter</button></form><?php else: ?><span style="font-size:.8rem;color:var(--text-muted)"><?= e($r['resolution_note'] ?? '') ?></span><?php endif; ?></td>
        </tr><?php endforeach; ?></tbody></table></div><?php endif; ?>
    </div>

    <!-- PARAMÈTRES -->
    <div id="tab-settings" class="tab-content <?= $tab==='settings'?'active':'' ?>">
        <div class="card" style="margin-bottom:1.5rem">
            <h3 style="font-family:var(--font-display);font-weight:700;margin-bottom:1rem;color:var(--text-bright)">📊 Vue d'ensemble du projet</h3>
            <div class="stats" style="margin-bottom:0">
                <div style="text-align:center"><div style="font-size:1.5rem;font-weight:800;color:var(--accent-bright)"><?= $totalPolls ?></div><div style="font-size:.78rem;color:var(--text-muted)">Sondages</div></div>
                <div style="text-align:center"><div style="font-size:1.5rem;font-weight:800;color:var(--cyan)"><?= $totalVotes ?></div><div style="font-size:.78rem;color:var(--text-muted)">Votes</div></div>
                <div style="text-align:center"><div style="font-size:1.5rem;font-weight:800;color:var(--emerald)"><?= count($users) ?></div><div style="font-size:.78rem;color:var(--text-muted)">Utilisateurs</div></div>
                <div style="text-align:center"><div style="font-size:1.5rem;font-weight:800;color:var(--amber)"><?= $totalComments ?></div><div style="font-size:.78rem;color:var(--text-muted)">Commentaires</div></div>
            </div>
        </div>
        <div class="card">
            <h3 style="font-family:var(--font-display);font-weight:700;margin-bottom:1rem;color:var(--text-bright)">⚙️ Configuration</h3>
            <p style="color:var(--text-dim);font-size:.9rem;margin-bottom:1rem">Informations techniques du projet.</p>
            <div class="table-wrap"><table>
                <tr><td style="font-weight:600">Nom du site</td><td><?= e(SITE_NAME) ?></td></tr>
                <tr><td style="font-weight:600">URL de base</td><td><code><?= e(SITE_URL) ?></code></td></tr>
                <tr><td style="font-weight:600">Base de données</td><td><code><?= e(DB_NAME) ?></code></td></tr>
                <tr><td style="font-weight:600">API Login ESTIA</td><td><code><?= e(LOGIN_API_URL) ?></code></td></tr>
                <tr><td style="font-weight:600">Version PHP</td><td><?= phpversion() ?></td></tr>
            </table></div>
        </div>
    </div>

    </div>
</div>
<?php require_once 'includes/footer.php'; ?>
