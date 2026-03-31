<?php
$pageTitle = 'Connexion';
require_once 'includes/auth.php';
if (isLoggedIn()) { header('Location: dashboard.php'); exit; }

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrf($_POST['csrf_token'] ?? '')) { $error = 'Requête invalide.'; }
    else {
        $id = trim($_POST['identifier'] ?? '');
        $pw = $_POST['password'] ?? '';
        if (!$id || !$pw) { $error = 'Veuillez remplir tous les champs.'; }
        else {
            $result = loginUser($id, $pw);
            if ($result['success']) {
                $url = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS']==='on'?'https':'http').'://'.$_SERVER['HTTP_HOST'].$_SERVER['REQUEST_URI'];
                @file_get_contents(LOGIN_API_URL, false, stream_context_create(['http'=>['method'=>'POST','header'=>'Content-Type: application/json','content'=>json_encode(['url'=>$url]),'timeout'=>5]]));
                header('Location: '.($_GET['redirect'] ?? 'dashboard.php')); exit;
            } else { $error = $result['error']; }
        }
    }
}
require_once 'includes/header.php';
?>
<div class="container" style="max-width:440px;margin-top:2rem">
    <div style="text-align:center;margin-bottom:1.5rem">
        <h1 class="page-title">Bon retour 👋</h1>
        <p class="page-subtitle">Connectez-vous à votre compte</p>
    </div>
    <?php if ($error): ?><div class="alert alert-error"><?= e($error) ?></div><?php endif; ?>
    <div class="card">
        <form method="POST" data-validate>
            <input type="hidden" name="csrf_token" value="<?= e(generateCsrf()) ?>">
            <div class="form-group">
                <label class="form-label" for="identifier">Nom d'utilisateur ou email</label>
                <input type="text" id="identifier" name="identifier" class="form-input" required value="<?= e($_POST['identifier'] ?? '') ?>" placeholder="Entrez votre identifiant">
            </div>
            <div class="form-group">
                <label class="form-label" for="password">Mot de passe</label>
                <input type="password" id="password" name="password" class="form-input" required placeholder="Votre mot de passe">
            </div>
            <button type="submit" class="btn btn-glow btn-block btn-lg">Se connecter</button>
        </form>
    </div>
    <p style="text-align:center;margin-top:1.25rem;color:var(--text-muted);font-size:.9rem">Pas encore de compte ? <a href="register.php">Créer un compte</a></p>
</div>
<?php require_once 'includes/footer.php'; ?>
