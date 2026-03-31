<?php
$pageTitle = 'Modifier l\'événement';
require_once 'includes/auth.php'; requireLogin();
$db = getDB();
$eventId = (int)($_GET['id'] ?? 0);
$stmt = $db->prepare("SELECT * FROM events WHERE id=?"); $stmt->execute([$eventId]); $event = $stmt->fetch();
if (!$event || ($event['created_by'] != currentUserId() && !isAdmin())) { http_response_code(403); die('Accès refusé.'); }
$categories = $db->query("SELECT * FROM categories ORDER BY name")->fetchAll();
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrf($_POST['csrf_token'] ?? '')) $error = 'Requête invalide.';
    else {
        $title = trim($_POST['title'] ?? ''); $desc = trim($_POST['description'] ?? ''); $loc = trim($_POST['location'] ?? '');
        $start = !empty($_POST['start_date']) ? $_POST['start_date'] : null;
        $end = !empty($_POST['end_date']) ? $_POST['end_date'] : null;
        $catId = (int)($_POST['category_id'] ?? 0) ?: null;
        if (!$title) $error = 'Le titre est obligatoire.';
        else { $db->prepare("UPDATE events SET title=?,description=?,location=?,start_date=?,end_date=?,category_id=? WHERE id=?")->execute([$title,$desc,$loc,$start,$end,$catId,$eventId]); setFlash('success','Événement modifié !'); header("Location: event_detail.php?id=$eventId"); exit; }
    }
}
require_once 'includes/header.php';
?>
<div class="container" style="max-width:600px">
    <div class="page-header"><h1 class="page-title">Modifier l'événement</h1></div>
    <?php if ($error): ?><div class="alert alert-error"><?= e($error) ?></div><?php endif; ?>
    <div class="card">
        <form method="POST" data-validate><input type="hidden" name="csrf_token" value="<?= e(generateCsrf()) ?>">
            <div class="form-group"><label class="form-label">Titre *</label><input type="text" name="title" class="form-input" required value="<?= e($event['title']) ?>"></div>
            <div class="form-group"><label class="form-label">Description</label><textarea name="description" class="form-textarea" rows="4"><?= e($event['description'] ?? '') ?></textarea></div>
            <div class="form-group"><label class="form-label">Lieu</label><input type="text" name="location" class="form-input" value="<?= e($event['location'] ?? '') ?>"></div>
            <div class="form-row">
                <div class="form-group"><label class="form-label">Début</label><input type="datetime-local" name="start_date" class="form-input" value="<?= $event['start_date']?date('Y-m-d\TH:i',strtotime($event['start_date'])):'' ?>"></div>
                <div class="form-group"><label class="form-label">Fin</label><input type="datetime-local" name="end_date" class="form-input" value="<?= $event['end_date']?date('Y-m-d\TH:i',strtotime($event['end_date'])):'' ?>"></div>
            </div>
            <div class="form-group"><label class="form-label">Catégorie</label><select name="category_id" class="form-select"><option value="0">Aucune</option><?php foreach ($categories as $c): ?><option value="<?= $c['id'] ?>" <?= $event['category_id']==$c['id']?'selected':'' ?>><?= e($c['name']) ?></option><?php endforeach; ?></select></div>
            <div class="btn-group" style="margin-top:1.5rem"><a href="event_detail.php?id=<?= $eventId ?>" class="btn btn-ghost">Annuler</a><button type="submit" class="btn btn-glow">Enregistrer</button></div>
        </form>
    </div>
</div>
<?php require_once 'includes/footer.php'; ?>
