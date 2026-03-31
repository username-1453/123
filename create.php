<?php
$pageTitle = 'Créer un sondage';
require_once 'includes/auth.php'; requireLogin();
$db = getDB();
$categories = $db->query("SELECT * FROM categories ORDER BY name")->fetchAll();
$allTags = $db->query("SELECT * FROM tags ORDER BY name")->fetchAll();
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrf($_POST['csrf_token'] ?? '')) { $error = 'Requête invalide.'; }
    else {
        $title = trim($_POST['title'] ?? '');
        $desc = trim($_POST['description'] ?? '');
        $type = $_POST['poll_type'] ?? 'single_choice';
        $anon = isset($_POST['is_anonymous']) ? 1 : 0;
        $catId = (int)($_POST['category_id'] ?? 0) ?: null;
        $start = !empty($_POST['start_date']) ? $_POST['start_date'] : null;
        $end = !empty($_POST['end_date']) ? $_POST['end_date'] : null;
        $opts = array_filter(array_map('trim', $_POST['options'] ?? []));
        $tags = $_POST['tags'] ?? [];
        $status = $_POST['save_as'] ?? 'draft';

        if (!$title) $error = 'Le titre est obligatoire.';
        elseif (count($opts) < 2) $error = 'Il faut au moins 2 options.';
        else {
            $db->beginTransaction();
            try {
                $stmt = $db->prepare("INSERT INTO polls (title, description, status, poll_type, is_anonymous, category_id, start_date, end_date, created_by) VALUES (?,?,?,?,?,?,?,?,?)");
                $stmt->execute([$title, $desc, $status, $type, $anon, $catId, $start, $end, currentUserId()]);
                $newId = $db->lastInsertId();
                $optStmt = $db->prepare("INSERT INTO options (poll_id, label, sort_order) VALUES (?,?,?)");
                foreach ($opts as $i => $label) { $optStmt->execute([$newId, $label, $i]); }
                if ($tags) { $tagStmt = $db->prepare("INSERT INTO poll_tags (poll_id, tag_id) VALUES (?,?)"); foreach ($tags as $tid) { $tagStmt->execute([$newId, (int)$tid]); } }
                logStatusChange('poll', $newId, '', $status, currentUserId(), 'Sondage créé');
                $db->commit();
                setFlash('success', 'Sondage créé avec succès !');
                header("Location: detail.php?id=$newId"); exit;
            } catch (Exception $ex) {
                $db->rollBack();
                $error = 'Erreur lors de la création : ' . $ex->getMessage();
            }
        }
    }
}
require_once 'includes/header.php';
?>
<div class="container" style="max-width:680px">
    <div class="page-header" style="margin-bottom:1.5rem"><h1 class="page-title">Créer un sondage</h1><p class="page-subtitle">Configurez votre sondage et ajoutez des options.</p></div>
    <?php if ($error): ?><div class="alert alert-error"><?= e($error) ?></div><?php endif; ?>
    <div class="card">
        <form method="POST" data-validate>
            <input type="hidden" name="csrf_token" value="<?= e(generateCsrf()) ?>">
            <div class="form-group"><label class="form-label">Titre du sondage *</label><input type="text" name="title" class="form-input" required value="<?= e($_POST['title'] ?? '') ?>" placeholder="Quelle est votre question ?"></div>
            <div class="form-group"><label class="form-label">Description</label><textarea name="description" class="form-textarea" rows="4" placeholder="Contexte ou détails..."><?= e($_POST['description'] ?? '') ?></textarea></div>
            <div class="form-row">
                <div class="form-group"><label class="form-label">Type</label><select name="poll_type" class="form-select"><option value="single_choice">Choix unique</option><option value="multiple_choice">Choix multiples</option></select></div>
                <div class="form-group"><label class="form-label">Catégorie</label><select name="category_id" class="form-select"><option value="0">Aucune</option><?php foreach ($categories as $c): ?><option value="<?= $c['id'] ?>"><?= e($c['name']) ?></option><?php endforeach; ?></select></div>
            </div>
            <div class="form-row">
                <div class="form-group"><label class="form-label">Date de début</label><input type="datetime-local" name="start_date" class="form-input"></div>
                <div class="form-group"><label class="form-label">Date de fin</label><input type="datetime-local" name="end_date" class="form-input"></div>
            </div>
            <div class="form-group"><label class="form-label">Tags</label><div style="display:flex;gap:.75rem;flex-wrap:wrap"><?php foreach ($allTags as $t): ?><label class="form-check"><input type="checkbox" name="tags[]" value="<?= $t['id'] ?>"> <?= e($t['name']) ?></label><?php endforeach; ?></div></div>
            <div class="form-check" style="margin-bottom:1.25rem"><input type="checkbox" name="is_anonymous" id="anon"><label for="anon">Vote anonyme</label></div>
            <div class="form-group"><label class="form-label">Options * (minimum 2)</label>
                <div id="options-container">
                    <div class="option-row" style="display:flex;gap:.5rem;margin-bottom:.5rem"><input type="text" name="options[]" class="form-input" placeholder="Option 1" required></div>
                    <div class="option-row" style="display:flex;gap:.5rem;margin-bottom:.5rem"><input type="text" name="options[]" class="form-input" placeholder="Option 2" required></div>
                </div>
                <button type="button" id="add-option" class="btn btn-ghost btn-sm" style="margin-top:.5rem">+ Ajouter une option</button>
            </div>
            <div class="btn-group" style="margin-top:1.5rem">
                <button type="submit" name="save_as" value="draft" class="btn btn-ghost">Enregistrer en brouillon</button>
                <button type="submit" name="save_as" value="published" class="btn btn-glow">Publier maintenant</button>
            </div>
        </form>
    </div>
</div>
<?php require_once 'includes/footer.php'; ?>
