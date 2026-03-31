<?php
$pageTitle = 'Accueil';
require_once 'includes/header.php';
$db = getDB();

$recentPolls = $db->query("SELECT p.*, u.username, c.name as cat_name, c.color as cat_color,
    (SELECT COUNT(*) FROM votes v WHERE v.poll_id = p.id) as vote_count,
    (SELECT COUNT(*) FROM options o WHERE o.poll_id = p.id) as option_count
    FROM polls p JOIN users u ON p.created_by = u.id LEFT JOIN categories c ON p.category_id = c.id
    WHERE p.status = 'published' ORDER BY p.created_at DESC LIMIT 6")->fetchAll();

$upcomingEvents = $db->query("SELECT e.*, u.username, c.name as cat_name
    FROM events e JOIN users u ON e.created_by = u.id LEFT JOIN categories c ON e.category_id = c.id
    WHERE e.status IN ('published','ongoing') ORDER BY e.start_date ASC LIMIT 4")->fetchAll();

$totalPolls = $db->query("SELECT COUNT(*) FROM polls WHERE status='published'")->fetchColumn();
$totalVotes = $db->query("SELECT COUNT(*) FROM votes")->fetchColumn();
$totalUsers = $db->query("SELECT COUNT(*) FROM users WHERE is_active=1")->fetchColumn();
?>

<section class="hero">
    <div class="container">
        <div style="text-align:center">
            <div style="margin-bottom:1.5rem">
                <img src="assets/img/hero-collab.png" alt="Illustration collaborative" loading="eager" style="max-width:320px;margin:0 auto;filter:drop-shadow(0 8px 20px rgba(0,0,0,.06))">
            </div>
            <h1 style="font-family:var(--font-display);font-size:2.75rem;font-weight:800;letter-spacing:-.03em;margin-bottom:.75rem;background:var(--gradient-text);-webkit-background-clip:text;-webkit-text-fill-color:transparent;background-clip:text;line-height:1.15">Votre Voix Compte</h1>
            <p style="font-size:1.1rem;color:var(--text-dim);max-width:520px;margin:0 auto 1.75rem;line-height:1.7">Créez des sondages, votez sur ce qui compte pour vous, et découvrez ce que pense votre communauté.</p>
            <div class="btn-group" style="justify-content:center">
                <a href="catalog.php" class="btn btn-glow btn-lg">Explorer les sondages</a>
                <?php if (!isLoggedIn()): ?>
                    <a href="register.php" class="btn btn-ghost btn-lg">Inscription gratuite</a>
                <?php else: ?>
                    <a href="create.php" class="btn btn-ghost btn-lg">Créer un sondage</a>
                <?php endif; ?>
            </div>
        </div>
    </div>
</section>

<div class="container">

    <!-- Comptes de démonstration -->
    <div class="demo-box animate-in">
        <h3>🔑 Comptes de démonstration</h3>
        <div class="table-wrap">
            <table>
                <thead><tr><th>Rôle</th><th>Identifiant</th><th>Mot de passe</th><th>Permissions</th></tr></thead>
                <tbody>
                    <tr><td><span class="badge badge-admin">Admin</span></td><td><code>admin</code></td><td><code>admin123</code></td><td>Accès complet, gestion utilisateurs, modération</td></tr>
                    <tr><td><span class="badge badge-organizer">Organisateur</span></td><td><code>organizer</code></td><td><code>organizer123</code></td><td>Gestion workflows, organisation événements/sondages</td></tr>
                    <tr><td><span class="badge badge-participant">Participant</span></td><td><code>participant</code></td><td><code>participant123</code></td><td>Participation aux sondages et événements</td></tr>
                    <tr><td><span class="badge badge-registered">Inscrit</span></td><td><code>user</code></td><td><code>user123</code></td><td>Création et gestion de son propre contenu</td></tr>
                    <tr><td><span class="badge badge-draft">Visiteur</span></td><td colspan="2"><em>Aucun compte nécessaire</em></td><td>Navigation publique, consultation uniquement</td></tr>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Stats -->
    <div class="stats animate-in" style="margin-top:2rem">
        <div class="card stat-card"><div class="stat-value"><?= $totalPolls ?></div><div class="stat-label">Sondages actifs</div></div>
        <div class="card stat-card"><div class="stat-value"><?= $totalVotes ?></div><div class="stat-label">Votes totaux</div></div>
        <div class="card stat-card"><div class="stat-value"><?= $totalUsers ?></div><div class="stat-label">Membres</div></div>
    </div>

    <!-- Sondages récents -->
    <div class="section-header animate-in">
        <h2 class="section-title">Sondages récents</h2>
        <a href="catalog.php" class="btn btn-ghost btn-sm">Voir tout →</a>
    </div>

    <?php if (empty($recentPolls)): ?>
        <div class="empty-state animate-in"><img src="assets/img/search-explore.png" alt="" class="empty-state-img"><h3>Aucun sondage pour le moment</h3><p>Soyez le premier à en créer un !</p></div>
    <?php else: ?>
        <div class="grid grid-3">
            <?php foreach ($recentPolls as $poll): ?>
                <div class="card animate-in">
                    <div class="card-meta">
                        <?php if ($poll['cat_name']): ?><span class="badge" style="background:<?= e($poll['cat_color']) ?>18;color:<?= e($poll['cat_color']) ?>;border:1px solid <?= e($poll['cat_color']) ?>30"><?= e($poll['cat_name']) ?></span><?php endif; ?>
                        <span class="badge badge-<?= e($poll['status']) ?>"><?= statusLabel($poll['status']) ?></span>
                    </div>
                    <h3 class="card-title" style="margin-top:.5rem"><a href="detail.php?id=<?= $poll['id'] ?>"><?= e($poll['title']) ?></a></h3>
                    <div class="card-body"><?= e(truncateStr($poll['description'] ?? '', 120)) ?></div>
                    <div class="card-footer">
                        <span class="card-meta"><?= $poll['vote_count'] ?> votes · <?= $poll['option_count'] ?> options</span>
                        <span class="card-meta">par <?= e($poll['username']) ?></span>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <!-- Événements à venir -->
    <?php if (!empty($upcomingEvents)): ?>
        <div class="section-header animate-in" style="margin-top:3rem">
            <h2 class="section-title">Événements à venir</h2>
            <a href="events.php" class="btn btn-ghost btn-sm">Voir tout →</a>
        </div>
        <div class="grid grid-2">
            <?php foreach ($upcomingEvents as $ev): ?>
                <div class="card animate-in">
                    <div class="card-meta">
                        <span class="badge badge-<?= e($ev['status']) ?>"><?= statusLabel($ev['status']) ?></span>
                        <?php if ($ev['start_date']): ?><span>📅 <?= date('d/m/Y', strtotime($ev['start_date'])) ?></span><?php endif; ?>
                    </div>
                    <h3 class="card-title" style="margin-top:.5rem"><a href="event_detail.php?id=<?= $ev['id'] ?>"><?= e($ev['title']) ?></a></h3>
                    <div class="card-body"><?= e(truncateStr($ev['description'] ?? '', 150)) ?></div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

</div>
<?php require_once 'includes/footer.php'; ?>
