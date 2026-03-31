<?php
require_once __DIR__ . '/../includes/auth.php';
if (!isLoggedIn()) { header('Location: ../login.php'); exit; }
$db = getDB();
$action = $_GET['action'] ?? ''; $id = (int)($_GET['id'] ?? 0);
$redirect = $_GET['redirect'] ?? '../dashboard.php';
if ($action === 'delete' && $id) {
    $s = $db->prepare("SELECT * FROM comments WHERE id=?"); $s->execute([$id]); $c = $s->fetch();
    if ($c && ($c['user_id'] == currentUserId() || isAdmin())) {
        $db->prepare("DELETE FROM comments WHERE id=?")->execute([$id]);
        setFlash('success', 'Commentaire supprimé.');
    } else setFlash('error', 'Accès refusé.');
}
header("Location: $redirect"); exit;
