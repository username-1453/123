<?php
$pageTitle = 'Créer un événement';
require_once 'includes/auth.php'; requireLogin();
$db = getDB();
$categories = $db->query("SELECT * FROM categories ORDER BY name")->fetchAll();
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrf($_POST['csrf_token'] ?? '')) $error = 'Requête invalide.';
    else {
        $title = trim($_POST['title'] ?? ''); $desc = trim($_POST['description'] ?? '');
        $loc = trim($_POST['location'] ?? '');
        $start = !empty($_POST['start_date']) ? $_POST['start_date'] : null;
        $end = !empty($_POST['end_date']) ? $_POST['end_date'] : null;
        $catId = (int)($_POST['category_id'] ?? 0) ?: null;
        $status = $_POST['save_as'] ?? 'draft';
        if (!$title) $error = 'Le titre est obligatoire.';
        else {
            $stmt = $db->prepare("INSERT INTO events (title, description, location, start_date, end_date, status, category_id, created_by) VALUES (?,?,?,?,?,?,?,?)");
            $stmt->execute([$title, $desc, $loc, $start, $end, $status, $catId, currentUserId()]);
            $id = $db->lastInsertId();
            logStatusChange('event', $id, '', $status, currentUserId(), 'Événement créé');
            setFlash('success', 'Événement créé !'); header("Location: event_detail.php?id=$id"); exit;
        }
    }
}
require_once 'includes/header.php';
?>
<div class="container" style="max-width:600px">
    <div class="page-header"><h1 class="page-title">Créer un événement</h1></div>
    <?php if ($error): ?><div class="alert alert-error"><?= e($error) ?></div><?php endif; ?>
    <div class="card">
        <form method="POST" data-validate><input type="hidden" name="csrf_token" value="<?= e(generateCsrf()) ?>">
            <div class="form-group"><label class="form-label">Titre *</label><input type="text" name="title" class="form-input" required value="<?= e($_POST['title'] ?? '') ?>" placeholder="Nom de l'événement"></div>
            <div class="form-group"><label class="form-label">Description</label><textarea name="description" class="form-textarea" rows="4" placeholder="Détails de l'événement..."><?= e($_POST['description'] ?? '') ?></textarea></div>
            <div class="form-group"><label class="form-label">Lieu</label><input type="text" name="location" class="form-input" value="<?= e($_POST['location'] ?? '') ?>" placeholder="Où se déroule l'événement ?"></div>
            <div class="form-row">
                <div class="form-group"><label class="form-label">Date de début</label><input type="datetime-local" name="start_date" class="form-input"></div>
                <div class="form-group"><label class="form-label">Date de fin</label><input type="datetime-local" name="end_date" class="form-input"></div>
            </div>
            <div class="form-group"><label class="form-label">Catégorie</label><select name="category_id" class="form-select"><option value="0">Aucune</option><?php foreach ($categories as $c): ?><option value="<?= $c['id'] ?>"><?= e($c['name']) ?></option><?php endforeach; ?></select></div>
            <div class="btn-group" style="margin-top:1.5rem">
                <button type="submit" name="save_as" value="draft" class="btn btn-ghost">Enregistrer en brouillon</button>
                <button type="submit" name="save_as" value="published" class="btn btn-glow">Publier</button>
            </div>
        </form>
    </div>
</div>
<?php require_once 'includes/footer.php'; ?>
