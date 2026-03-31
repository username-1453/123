<?php
$pageTitle = 'Inscription';
require_once 'includes/auth.php';
if (isLoggedIn()) { header('Location: dashboard.php'); exit; }
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrf($_POST['csrf_token'] ?? '')) { $error = 'Requête invalide.'; }
    else {
        $u = trim($_POST['username'] ?? ''); $em = trim($_POST['email'] ?? '');
        $pw = $_POST['password'] ?? ''; $pwc = $_POST['password_confirm'] ?? '';
        $fn = trim($_POST['first_name'] ?? ''); $ln = trim($_POST['last_name'] ?? '');
        if (!$u || !$em || !$pw) $error = 'Nom d\'utilisateur, email et mot de passe sont requis.';
        elseif (strlen($pw) < 6) $error = 'Le mot de passe doit contenir au moins 6 caractères.';
        elseif ($pw !== $pwc) $error = 'Les mots de passe ne correspondent pas.';
        elseif (!filter_var($em, FILTER_VALIDATE_EMAIL)) $error = 'Adresse email invalide.';
        else {
            $r = registerUser($u, $em, $pw, $fn, $ln);
            if ($r['success']) { setFlash('success', 'Compte créé avec succès ! Bienvenue.'); header('Location: dashboard.php'); exit; }
            else $error = $r['error'];
        }
    }
}
require_once 'includes/header.php';
?>
<div class="container" style="max-width:480px;margin-top:2rem">
    <div style="text-align:center;margin-bottom:1.5rem"><h1 class="page-title">Créer un compte</h1><p class="page-subtitle">Rejoignez la communauté</p></div>
    <?php if ($error): ?><div class="alert alert-error"><?= e($error) ?></div><?php endif; ?>
    <div class="card">
        <form method="POST" data-validate>
            <input type="hidden" name="csrf_token" value="<?= e(generateCsrf()) ?>">
            <div class="form-row">
                <div class="form-group"><label class="form-label">Prénom</label><input type="text" name="first_name" class="form-input" value="<?= e($_POST['first_name'] ?? '') ?>" placeholder="Jean"></div>
                <div class="form-group"><label class="form-label">Nom</label><input type="text" name="last_name" class="form-input" value="<?= e($_POST['last_name'] ?? '') ?>" placeholder="Dupont"></div>
            </div>
            <div class="form-group"><label class="form-label">Nom d'utilisateur *</label><input type="text" name="username" class="form-input" required value="<?= e($_POST['username'] ?? '') ?>" placeholder="jeandupont"></div>
            <div class="form-group"><label class="form-label">Email *</label><input type="email" name="email" class="form-input" required value="<?= e($_POST['email'] ?? '') ?>" placeholder="jean@exemple.com"></div>
            <div class="form-group"><label class="form-label">Mot de passe *</label><input type="password" name="password" class="form-input" required data-minlength="6" placeholder="Min. 6 caractères"></div>
            <div class="form-group"><label class="form-label">Confirmer le mot de passe *</label><input type="password" name="password_confirm" class="form-input" required placeholder="Répéter le mot de passe"></div>
            <button type="submit" class="btn btn-glow btn-block btn-lg">Créer mon compte</button>
        </form>
    </div>
    <p style="text-align:center;margin-top:1.25rem;color:var(--text-muted);font-size:.9rem">Déjà inscrit ? <a href="login.php">Se connecter</a></p>
</div>
<?php require_once 'includes/footer.php'; ?>
