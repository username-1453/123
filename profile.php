<?php
$pageTitle = 'Mon profil';
require_once 'includes/auth.php'; requireLogin();
$db = getDB();
$stmt = $db->prepare("SELECT u.*,r.name as role_name FROM users u JOIN roles r ON u.role_id=r.id WHERE u.id=?"); $stmt->execute([currentUserId()]); $user = $stmt->fetch();
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrf($_POST['csrf_token'] ?? '')) $error = 'Requête invalide.';
    else {
        $fn=trim($_POST['first_name']??''); $ln=trim($_POST['last_name']??''); $em=trim($_POST['email']??''); $bio=trim($_POST['bio']??'');
        $np=$_POST['new_password']??''; $cp=$_POST['confirm_password']??'';
        if (!$em || !filter_var($em,FILTER_VALIDATE_EMAIL)) $error='Email valide requis.';
        else { $s=$db->prepare("SELECT id FROM users WHERE email=? AND id!=?"); $s->execute([$em,currentUserId()]); if ($s->fetch()) $error='Email déjà utilisé.';
        else {
            $db->prepare("UPDATE users SET first_name=?,last_name=?,email=?,bio=? WHERE id=?")->execute([$fn,$ln,$em,$bio,currentUserId()]);
            if ($np) { if (strlen($np)<6) $error='Minimum 6 caractères.'; elseif ($np!==$cp) $error='Mots de passe différents.';
                else $db->prepare("UPDATE users SET password_hash=? WHERE id=?")->execute([password_hash($np,PASSWORD_BCRYPT),currentUserId()]); }
            if (!$error) { $_SESSION['email']=$em; $_SESSION['first_name']=$fn; $_SESSION['last_name']=$ln; setFlash('success','Profil mis à jour !'); header('Location: profile.php'); exit; }
        }}
    }
}
require_once 'includes/header.php';
?>
<div class="container" style="max-width:560px">
    <div class="page-header"><h1 class="page-title">Mon profil</h1><p class="page-subtitle"><span class="badge badge-<?= e($user['role_name']) ?>"><?= roleLabel($user['role_name']) ?></span> · Membre depuis <?= date('m/Y', strtotime($user['created_at'])) ?></p></div>
    <?php if ($error): ?><div class="alert alert-error"><?= e($error) ?></div><?php endif; ?>
    <div class="card">
        <form method="POST" data-validate><input type="hidden" name="csrf_token" value="<?= e(generateCsrf()) ?>">
            <div class="form-group"><label class="form-label">Nom d'utilisateur</label><input type="text" class="form-input" value="<?= e($user['username']) ?>" disabled><div class="form-hint">Le nom d'utilisateur ne peut pas être modifié.</div></div>
            <div class="form-row">
                <div class="form-group"><label class="form-label">Prénom</label><input type="text" name="first_name" class="form-input" value="<?= e($user['first_name']??'') ?>"></div>
                <div class="form-group"><label class="form-label">Nom</label><input type="text" name="last_name" class="form-input" value="<?= e($user['last_name']??'') ?>"></div>
            </div>
            <div class="form-group"><label class="form-label">Email *</label><input type="email" name="email" class="form-input" required value="<?= e($user['email']) ?>"></div>
            <div class="form-group"><label class="form-label">Bio</label><textarea name="bio" class="form-textarea" rows="3" placeholder="Parlez-nous de vous..."><?= e($user['bio']??'') ?></textarea></div>
            <hr style="border:none;border-top:1px solid var(--border);margin:1.5rem 0">
            <h3 style="font-weight:600;font-size:.95rem;margin-bottom:1rem;color:var(--text-bright)">Changer le mot de passe</h3>
            <div class="form-group"><label class="form-label">Nouveau mot de passe</label><input type="password" name="new_password" class="form-input" placeholder="Laisser vide pour garder l'actuel"></div>
            <div class="form-group"><label class="form-label">Confirmer</label><input type="password" name="confirm_password" class="form-input" placeholder="Répéter le nouveau mot de passe"></div>
            <button type="submit" class="btn btn-glow btn-block">Enregistrer</button>
        </form>
    </div>
</div>
<?php require_once 'includes/footer.php'; ?>
