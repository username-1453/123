<?php
require_once __DIR__ . '/../includes/auth.php';
if (!isLoggedIn()) { http_response_code(401); exit; }
$db = getDB();
$action = $_POST['action'] ?? $_GET['action'] ?? '';
if ($action === 'mark_read') {
    $id = (int)($_POST['id'] ?? $_GET['id'] ?? 0);
    if ($id) $db->prepare("UPDATE notifications SET is_read=1 WHERE id=? AND user_id=?")->execute([$id, currentUserId()]);
    if (!empty($_SERVER['HTTP_X_REQUESTED_WITH'])) { echo json_encode(['success'=>true]); exit; }
    header('Location: ' . ($_SERVER['HTTP_REFERER'] ?? '../notifications.php')); exit;
}
