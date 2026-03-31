<?php
$pageTitle = 'Modifier le sondage';
require_once 'includes/auth.php'; requireLogin();
$db = getDB();
$pollId = (int)($_GET['id'] ?? 0); if (!$pollId) { header('Location: catalog.php'); exit; }
$stmt = $db->prepare("SELECT * FROM polls WHERE id=?"); $stmt->execute([$pollId]); $poll = $stmt->fetch();
if (!$poll || ($poll['created_by'] != currentUserId() && !isAdmin())) { http_response_code(403); die('Accès refusé.'); }
$options = $db->prepare("SELECT * FROM options WHERE poll_id=? ORDER BY sort_order,id"); $options->execute([$pollId]); $options = $options->fetchAll();
$existTags = $db->prepare("SELECT tag_id FROM poll_tags WHERE poll_id=?"); $existTags->execute([$pollId]); $existTags = $existTags->fetchAll(PDO::FETCH_COLUMN);
$categories = $db->query("SELECT * FROM categories ORDER BY name")->fetchAll();
$allTags = $db->query("SELECT * FROM tags ORDER BY name")->fetchAll();
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrf($_POST['csrf_token'] ?? '')) { $error = 'Requête invalide.'; }
    else {
        $title = trim($_POST['title'] ?? ''); $desc = trim($_POST['description'] ?? '');
        $type = $_POST['poll_type'] ?? 'single_choice'; $anon = isset($_POST['is_anonymous'])?1:0;
        $catId = (int)($_POST['category_id'] ?? 0) ?: null;
        $start = !empty($_POST['start_date']) ? $_POST['start_date'] : null;
        $end = !empty($_POST['end_date']) ? $_POST['end_date'] : null;
        $newOpts = array_filter(array_map('trim', $_POST['options'] ?? [])); $tags = $_POST['tags'] ?? [];
        if (!$title) $error = 'Le titre est obligatoire.';
        elseif (count($newOpts) < 2) $error = 'Il faut au moins 2 options.';
        else {
            $db->beginTransaction();
            try {
                $db->prepare("UPDATE polls SET title=?,description=?,poll_type=?,is_anonymous=?,category_id=?,start_date=?,end_date=? WHERE id=?")->execute([$title,$desc,$type,$anon,$catId,$start,$end,$pollId]);
                $db->prepare("DELETE FROM options WHERE poll_id=?")->execute([$pollId]);
                $os = $db->prepare("INSERT INTO options (poll_id, label, sort_order) VALUES (?,?,?)");
                foreach ($newOpts as $i => $l) { $os->execute([$pollId, $l, $i]); }
                $db->prepare("DELETE FROM poll_tags WHERE poll_id=?")->execute([$pollId]);
                if ($tags) { $ts = $db->prepare("INSERT INTO poll_tags (poll_id, tag_id) VALUES (?,?)"); foreach ($tags as $t) { $ts->execute([$pollId,(int)$t]); } }
                $db->commit();
                setFlash('success', 'Sondage modifié !'); header("Location: detail.php?id=$pollId"); exit;
            } catch (Exception $ex) { $db->rollBack(); $error = 'Erreur : '.$ex->getMessage(); }
        }
    }
}
require_once 'includes/header.php';
?>
<div class="container" style="max-width:680px">
    <div class="page-header"><h1 class="page-title">Modifier le sondage</h1></div>
    <?php if ($error): ?><div class="alert alert-error"><?= e($error) ?></div><?php endif; ?>
    <div class="card">
        <form method="POST" data-validate><input type="hidden" name="csrf_token" value="<?= e(generateCsrf()) ?>">
            <div class="form-group"><label class="form-label">Titre *</label><input type="text" name="title" class="form-input" required value="<?= e($poll['title']) ?>"></div>
            <div class="form-group"><label class="form-label">Description</label><textarea name="description" class="form-textarea" rows="4"><?= e($poll['description'] ?? '') ?></textarea></div>
            <div class="form-row">
                <div class="form-group"><label class="form-label">Type</label><select name="poll_type" class="form-select"><option value="single_choice" <?= $poll['poll_type']==='single_choice'?'selected':'' ?>>Choix unique</option><option value="multiple_choice" <?= $poll['poll_type']==='multiple_choice'?'selected':'' ?>>Choix multiples</option></select></div>
                <div class="form-group"><label class="form-label">Catégorie</label><select name="category_id" class="form-select"><option value="0">Aucune</option><?php foreach ($categories as $c): ?><option value="<?= $c['id'] ?>" <?= $poll['category_id']==$c['id']?'selected':'' ?>><?= e($c['name']) ?></option><?php endforeach; ?></select></div>
            </div>
            <div class="form-row">
                <div class="form-group"><label class="form-label">Début</label><input type="datetime-local" name="start_date" class="form-input" value="<?= $poll['start_date']?date('Y-m-d\TH:i',strtotime($poll['start_date'])):'' ?>"></div>
                <div class="form-group"><label class="form-label">Fin</label><input type="datetime-local" name="end_date" class="form-input" value="<?= $poll['end_date']?date('Y-m-d\TH:i',strtotime($poll['end_date'])):'' ?>"></div>
            </div>
            <div class="form-group"><label class="form-label">Tags</label><div style="display:flex;gap:.75rem;flex-wrap:wrap"><?php foreach ($allTags as $t): ?><label class="form-check"><input type="checkbox" name="tags[]" value="<?= $t['id'] ?>" <?= in_array($t['id'],$existTags)?'checked':'' ?>> <?= e($t['name']) ?></label><?php endforeach; ?></div></div>
            <div class="form-check" style="margin-bottom:1.25rem"><input type="checkbox" name="is_anonymous" id="anon" <?= $poll['is_anonymous']?'checked':'' ?>><label for="anon">Vote anonyme</label></div>
            <div class="form-group"><label class="form-label">Options *</label>
                <div id="options-container"><?php foreach ($options as $i => $o): ?><div class="option-row" style="display:flex;gap:.5rem;margin-bottom:.5rem"><input type="text" name="options[]" class="form-input" value="<?= e($o['label']) ?>" required><?php if ($i>=2): ?><button type="button" class="btn btn-ghost btn-sm" onclick="this.parentElement.remove()">&times;</button><?php endif; ?></div><?php endforeach; ?></div>
                <button type="button" id="add-option" class="btn btn-ghost btn-sm" style="margin-top:.5rem">+ Ajouter une option</button>
            </div>
            <div class="btn-group" style="margin-top:1.5rem"><a href="detail.php?id=<?= $pollId ?>" class="btn btn-ghost">Annuler</a><button type="submit" class="btn btn-glow">Enregistrer</button></div>
        </form>
    </div>
</div>
<?php require_once 'includes/footer.php'; ?>
