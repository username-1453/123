<?php
ini_set('display_errors', 1);
error_reporting(E_ALL);
if (session_status() === PHP_SESSION_NONE) session_start();
require_once __DIR__ . '/../config/database.php';

// Fix: mb_strimwidth not available on ESTIA server
function truncateStr(string $str, int $maxLen, string $suffix = '...'): string {
    if (function_exists('mb_strimwidth')) {
        return mb_strimwidth($str, 0, $maxLen, $suffix);
    }
    if (strlen($str) <= $maxLen) return $str;
    return substr($str, 0, $maxLen - strlen($suffix)) . $suffix;
}

function registerUser(string $username, string $email, string $password, string $firstName = '', string $lastName = ''): array {
    $db = getDB();
    $stmt = $db->prepare("SELECT id FROM users WHERE username = ? OR email = ?");
    $stmt->execute([$username, $email]);
    if ($stmt->fetch()) {
        return ['success' => false, 'error' => 'Ce nom d\'utilisateur ou cet email est déjà utilisé.'];
    }
    $hash = password_hash($password, PASSWORD_BCRYPT);
    $stmt = $db->prepare("INSERT INTO users (username, email, password_hash, first_name, last_name, role_id) VALUES (?, ?, ?, ?, ?, 4)");
    $stmt->execute([$username, $email, $hash, $firstName, $lastName]);
    $userId = $db->lastInsertId();
    loginUserById($userId);
    return ['success' => true, 'user_id' => $userId];
}

function loginUser(string $identifier, string $password): array {
    $db = getDB();
    $stmt = $db->prepare("SELECT u.*, r.name as role_name FROM users u JOIN roles r ON u.role_id = r.id WHERE u.username = ? OR u.email = ?");
    $stmt->execute([$identifier, $identifier]);
    $user = $stmt->fetch();
    if (!$user || !password_verify($password, $user['password_hash'])) {
        return ['success' => false, 'error' => 'Identifiants invalides.'];
    }
    if (!$user['is_active']) {
        return ['success' => false, 'error' => 'Ce compte est désactivé.'];
    }
    loginUserById($user['id']);
    return ['success' => true];
}

function loginUserById(int $userId): void {
    $db = getDB();
    $stmt = $db->prepare("SELECT u.*, r.name as role_name FROM users u JOIN roles r ON u.role_id = r.id WHERE u.id = ?");
    $stmt->execute([$userId]);
    $user = $stmt->fetch();
    $_SESSION['user_id'] = $user['id'];
    $_SESSION['username'] = $user['username'];
    $_SESSION['email'] = $user['email'];
    $_SESSION['role'] = $user['role_name'];
    $_SESSION['role_id'] = $user['role_id'];
    $_SESSION['first_name'] = $user['first_name'];
    $_SESSION['last_name'] = $user['last_name'];
}

function logoutUser(): void { session_destroy(); header('Location: login.php'); exit; }
function isLoggedIn(): bool { return isset($_SESSION['user_id']); }
function currentUserId(): ?int { return $_SESSION['user_id'] ?? null; }
function currentRole(): ?string { return $_SESSION['role'] ?? null; }
function isAdmin(): bool { return currentRole() === 'admin'; }

function requireLogin(): void {
    if (!isLoggedIn()) { header('Location: login.php?redirect=' . urlencode($_SERVER['REQUEST_URI'])); exit; }
}
function requireAdmin(): void {
    requireLogin();
    if (!isAdmin()) { http_response_code(403); die('Accès refusé.'); }
}

function getUnreadNotifCount(): int {
    if (!isLoggedIn()) return 0;
    $db = getDB();
    $stmt = $db->prepare("SELECT COUNT(*) FROM notifications WHERE user_id = ? AND is_read = 0");
    $stmt->execute([currentUserId()]);
    return (int)$stmt->fetchColumn();
}

function notify(int $userId, string $type, string $title, string $message, string $link = ''): void {
    $db = getDB();
    $stmt = $db->prepare("INSERT INTO notifications (user_id, type, title, message, link) VALUES (?, ?, ?, ?, ?)");
    $stmt->execute([$userId, $type, $title, $message, $link]);
}

function logStatusChange(string $entityType, int $entityId, string $oldStatus, string $newStatus, int $changedBy, string $reason = ''): void {
    $db = getDB();
    $stmt = $db->prepare("INSERT INTO status_history (entity_type, entity_id, old_status, new_status, changed_by, reason) VALUES (?, ?, ?, ?, ?, ?)");
    $stmt->execute([$entityType, $entityId, $oldStatus, $newStatus, $changedBy, $reason]);
}

function isTransitionAllowed(string $entityType, string $fromStatus, string $toStatus, string $userRole): bool {
    $db = getDB();
    $stmt = $db->prepare("SELECT * FROM allowed_transitions WHERE entity_type = ? AND from_status = ? AND to_status = ?");
    $stmt->execute([$entityType, $fromStatus, $toStatus]);
    $tr = $stmt->fetch();
    if (!$tr) return false;
    if ($tr['required_role'] && $tr['required_role'] !== $userRole) return false;
    return true;
}

function e(string $str): string { return htmlspecialchars($str, ENT_QUOTES, 'UTF-8'); }

function setFlash(string $type, string $message): void { $_SESSION['flash'] = ['type' => $type, 'message' => $message]; }
function getFlash(): ?array {
    if (isset($_SESSION['flash'])) { $f = $_SESSION['flash']; unset($_SESSION['flash']); return $f; }
    return null;
}

function generateCsrf(): string {
    if (empty($_SESSION['csrf_token'])) $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    return $_SESSION['csrf_token'];
}
function verifyCsrf(string $token): bool {
    return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}

function statusLabel(string $status): string {
    $labels = [
        'draft' => 'Brouillon', 'published' => 'Publié', 'closed' => 'Clôturé',
        'archived' => 'Archivé', 'ongoing' => 'En cours', 'completed' => 'Terminé',
        'cancelled' => 'Annulé', 'pending' => 'En attente', 'accepted' => 'Acceptée',
        'declined' => 'Refusée', 'resolved' => 'Résolu', 'dismissed' => 'Rejeté',
        'reviewed' => 'Examiné'
    ];
    return $labels[$status] ?? ucfirst($status);
}

function roleLabel(string $role): string {
    $labels = ['admin' => 'Administrateur', 'organizer' => 'Organisateur', 'participant' => 'Participant', 'registered' => 'Inscrit'];
    return $labels[$role] ?? ucfirst($role);
}

function timeAgo(string $datetime): string {
    $diff = time() - strtotime($datetime);
    if ($diff < 60) return 'à l\'instant';
    if ($diff < 3600) return floor($diff / 60) . ' min';
    if ($diff < 86400) return floor($diff / 3600) . ' h';
    if ($diff < 604800) return floor($diff / 86400) . ' j';
    return date('d/m/Y', strtotime($datetime));
}
