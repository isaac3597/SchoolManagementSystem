<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/app.php';

function require_login(): void {
    if (empty($_SESSION['user_id'])) {
        redirect('login.php');
    }
}
function current_user(): ?array {
    global $pdo;
    if (empty($_SESSION['user_id'])) return null;
    $stmt = $pdo->prepare("SELECT id, full_name, email FROM users WHERE id = ? AND status = 'active'");
    $stmt->execute([$_SESSION['user_id']]);
    return $stmt->fetch() ?: null;
}
function has_permission(string $permission): bool {
    global $pdo;
    if (empty($_SESSION['user_id'])) return false;

    // The Administrator role always has full access, including permissions
    // introduced by later module migrations that may not yet be assigned.
    $admin = $pdo->prepare(
        "SELECT COUNT(*) FROM user_roles ur
         JOIN roles r ON r.id = ur.role_id
         WHERE ur.user_id = ? AND r.role_name = 'Administrator'"
    );
    $admin->execute([$_SESSION['user_id']]);
    if ((int)$admin->fetchColumn() > 0) return true;

    $stmt = $pdo->prepare(
        "SELECT COUNT(*) FROM user_roles ur
         JOIN role_permissions rp ON ur.role_id = rp.role_id
         JOIN permissions p ON p.id = rp.permission_id
         WHERE ur.user_id = ? AND p.permission_name = ?"
    );
    $stmt->execute([$_SESSION['user_id'], $permission]);
    return (int)$stmt->fetchColumn() > 0;
}
function require_permission(string $permission): void {
    require_login();
    if (!has_permission($permission)) {
        http_response_code(403);
        exit('Access denied. You do not have permission to view this page.');
    }
}
