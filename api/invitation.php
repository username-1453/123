<?php
require_once __DIR__ . '/../includes/auth.php';
if (!isLoggedIn()) { header('Location: ../login.php'); exit; }
$db = getDB();
$action = $_POST['action'] ?? ''; $id = (int)($_POST['id'] ?? 0);
if (!$id || !in_array($action, ['accept','decline'])) { setFlash('error','Requête invalide.'); header('Location: ../dashboard.php?tab=invitations'); exit; }
$stmt = $db->prepare("SELECT * FROM invitations WHERE id=? AND recipient_id=?"); $stmt->execute([$id, currentUserId()]); $inv = $stmt->fetch();
if (!$inv) { setFlash('error','Invitation introuvable.'); header('Location: ../dashboard.php?tab=invitations'); exit; }
if ($inv['status'] !== 'pending') { setFlash('error','Invitation déjà traitée.'); header('Location: ../dashboard.php?tab=invitations'); exit; }
$ns = $action === 'accept' ? 'accepted' : 'declined';
if (!isTransitionAllowed('invitation', 'pending', $ns, currentRole())) { setFlash('error','Transition non autorisée.'); header('Location: ../dashboard.php?tab=invitations'); exit; }
$db->prepare("UPDATE invitations SET status=? WHERE id=?")->execute([$ns, $id]);
logStatusChange('invitation', $id, 'pending', $ns, currentUserId());
$label = $ns === 'accepted' ? 'acceptée' : 'refusée';
notify($inv['sender_id'], 'invitation', 'Invitation '.$label, $_SESSION['username']." a {$label} votre invitation.", $inv['poll_id'] ? "detail.php?id={$inv['poll_id']}" : "event_detail.php?id={$inv['event_id']}");
setFlash('success', "Invitation $label.");
header('Location: ../dashboard.php?tab=invitations'); exit;
