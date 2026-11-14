<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Redirect if not logged in
function requireLogin() {
    if (!isset($_SESSION['user_id'])) {
        header("Location: login.php");
        exit();
    }
}

// Check roles
function hasRole($roles) {
    if (!is_array($roles)) $roles = [$roles];
    return isset($_SESSION['user_role']) && in_array($_SESSION['user_role'], $roles);
}

// Enforce roles
function requireRole($roles) {
    requireLogin();
    if (!hasRole($roles)) {
        http_response_code(403);
        die("<div style='padding:20px; text-align:center; font-family:sans-serif;'><h1>403 Access Denied</h1><p>You do not have permission to view this page.</p><a href='index.php'>Return Home</a></div>");
    }
}

// Audit Logger
function logAudit($pdo, $entityType, $entityId, $action, $details) {
    try {
        $stmt = $pdo->prepare("INSERT INTO audit_logs (entity_type, entity_id, action, details, performed_by_id) VALUES (?, ?, ?, ?, ?)");
        $stmt->execute([$entityType, $entityId, $action, $details, $_SESSION['user_id'] ?? null]);
    } catch (Exception $e) {
        error_log("Audit Error: " . $e->getMessage());
    }
}
?>