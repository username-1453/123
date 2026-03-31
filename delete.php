<?php
require_once 'includes/auth.php'; requireLogin();
$db = getDB(); $type = $_GET['type'] ?? ''; $id = (int)($_GET['id'] ?? 0);
$redirect = $_GET['redirect'] ?? null;
if (!$id || !in_array($type, ['poll','event','comment'])) { setFlash('error','Requête invalide.'); header('Location: dashboard.php'); exit; }
if ($type === 'poll') {
    $s = $db->prepare("SELECT * FROM polls WHERE id=?"); $s->execute([$id]); $item = $s->fetch();
    if (!$item || ($item['created_by'] != currentUserId() && !isAdmin())) { setFlash('error','Accès refusé.'); header('Location: dashboard.php'); exit; }
    $db->prepare("DELETE FROM polls WHERE id=?")->execute([$id]);
    setFlash('success','Sondage supprimé.'); header('Location: dashboard.php'); exit;
}
if ($type === 'event') {
    $s = $db->prepare("SELECT * FROM events WHERE id=?"); $s->execute([$id]); $item = $s->fetch();
    if (!$item || ($item['created_by'] != currentUserId() && !isAdmin())) { setFlash('error','Accès refusé.'); header('Location: dashboard.php'); exit; }
    $db->prepare("DELETE FROM events WHERE id=?")->execute([$id]);
    setFlash('success','Événement supprimé.'); header('Location: dashboard.php'); exit;
}
if ($type === 'comment') {
    $s = $db->prepare("SELECT * FROM comments WHERE id=?"); $s->execute([$id]); $item = $s->fetch();
    if (!$item || ($item['user_id'] != currentUserId() && !isAdmin())) { setFlash('error','Accès refusé.'); header('Location: dashboard.php'); exit; }
    $db->prepare("DELETE FROM comments WHERE id=?")->execute([$id]);
    setFlash('success','Commentaire supprimé.');
    header("Location: " . ($redirect ?? 'dashboard.php')); exit;
}
