<?php
if (session_status() === PHP_SESSION_NONE) session_start();
require_once __DIR__ . '/auth.php';
$notifCount = getUnreadNotifCount();
$flash = getFlash();
$currentPage = basename($_SERVER['PHP_SELF'], '.php');
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Plateforme communautaire de sondages — Créez, votez, participez.">
    <title><?= e($pageTitle ?? SITE_NAME) ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&family=Space+Grotesk:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
    <a href="#main-content" class="skip-link">Aller au contenu principal</a>

    <nav class="navbar" role="navigation" aria-label="Navigation principale">
        <div class="container nav-container">
            <a href="index.php" class="nav-brand" aria-label="Accueil">
                <span class="brand-icon" aria-hidden="true">
                    <svg width="28" height="28" viewBox="0 0 28 28" fill="none"><circle cx="14" cy="14" r="12" stroke="url(#g1)" stroke-width="2.5"/><circle cx="14" cy="14" r="6" fill="url(#g1)"/><defs><linearGradient id="g1" x1="0" y1="0" x2="28" y2="28"><stop stop-color="#818cf8"/><stop offset="1" stop-color="#06b6d4"/></linearGradient></defs></svg>
                </span>
                <span class="brand-text"><?= e(SITE_NAME) ?></span>
            </a>
            <button class="nav-toggle" type="button" aria-expanded="false" aria-controls="nav-menu" aria-label="Menu" onclick="let m=document.getElementById('nav-menu');m.classList.toggle('open');this.setAttribute('aria-expanded',m.classList.contains('open'))">
                <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="3" y1="6" x2="21" y2="6"/><line x1="3" y1="12" x2="21" y2="12"/><line x1="3" y1="18" x2="21" y2="18"/></svg>
            </button>
            <div class="nav-menu" id="nav-menu">
                <a href="index.php" class="nav-link <?= $currentPage === 'index' ? 'active' : '' ?>" <?= $currentPage === 'index' ? 'aria-current="page"' : '' ?>>Accueil</a>
                <a href="catalog.php" class="nav-link <?= $currentPage === 'catalog' ? 'active' : '' ?>" <?= $currentPage === 'catalog' ? 'aria-current="page"' : '' ?>>Sondages</a>
                <a href="events.php" class="nav-link <?= $currentPage === 'events' ? 'active' : '' ?>" <?= $currentPage === 'events' ? 'aria-current="page"' : '' ?>>Événements</a>
                <?php if (isLoggedIn()): ?>
                    <a href="dashboard.php" class="nav-link <?= $currentPage === 'dashboard' ? 'active' : '' ?>">Tableau de bord</a>
                    <a href="notifications.php" class="nav-link notif-link <?= $currentPage === 'notifications' ? 'active' : '' ?>">
                        Notifications
                        <?php if ($notifCount > 0): ?>
                            <span class="notif-badge" aria-label="<?= $notifCount ?> non lue<?= $notifCount > 1 ? 's' : '' ?>"><?= $notifCount ?></span>
                        <?php endif; ?>
                    </a>
                    <?php if (isAdmin()): ?>
                        <a href="admin.php" class="nav-link <?= $currentPage === 'admin' ? 'active' : '' ?>">Admin</a>
                    <?php endif; ?>
                    <div class="nav-user">
                        <a href="profile.php" class="nav-avatar"><?= strtoupper(substr($_SESSION['username'], 0, 1)) ?></a>
                        <a href="logout.php" class="btn btn-ghost btn-sm">Déconnexion</a>
                    </div>
                <?php else: ?>
                    <a href="login.php" class="btn btn-glow btn-sm">Connexion</a>
                <?php endif; ?>
            </div>
        </div>
    </nav>

    <?php if ($flash): ?>
        <div class="container">
            <div class="alert alert-<?= e($flash['type']) ?>" role="alert" aria-live="polite">
                <span><?= e($flash['message']) ?></span>
                <button type="button" class="alert-close" onclick="this.parentElement.remove()" aria-label="Fermer">&times;</button>
            </div>
        </div>
    <?php endif; ?>

    <?php if ($currentPage !== 'index'): ?>
    <div class="container">
        <nav class="breadcrumb" aria-label="Fil d'Ariane">
            <a href="index.php">Accueil</a>
            <span aria-hidden="true">&rsaquo;</span>
            <span aria-current="page"><?= e($pageTitle ?? ucfirst($currentPage)) ?></span>
        </nav>
    </div>
    <?php endif; ?>

    <main class="main-content" id="main-content">
