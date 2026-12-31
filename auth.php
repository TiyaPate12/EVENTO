<?php
// ============================================================
//  EVENTO - config/auth.php
//  FIXED: All redirects → unified dashboard.php
// ============================================================

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// ── Auto-detect base path ──────────────────────────────────
function getBase(): string {
    $script = str_replace('\\', '/', $_SERVER['SCRIPT_FILENAME'] ?? '');
    $folder = basename(dirname($script));
    if (in_array($folder, ['user','admin','provider','budget','includes'])) {
        return '../';
    }
    return '';
}

// ── Check login ────────────────────────────────────────────
function isLoggedIn(): bool {
    return isset($_SESSION['user_id']);
}

// ── Require login ──────────────────────────────────────────
function requireLogin(): void {
    if (!isLoggedIn()) {
        $base = getBase();
        header('Location: ' . $base . 'login.php?error=login_required');
        exit;
    }
}

// ── Require specific role ──────────────────────────────────
function requireRole(string $role): void {
    requireLogin();
    if (($_SESSION['user_role'] ?? '') !== $role) {
        $base = getBase();
        header('Location: ' . $base . 'dashboard.php');
        exit;
    }
}

// ── Shortcut functions ─────────────────────────────────────
function requireUser(): void     { requireRole('user');     }
function requireProvider(): void { requireRole('provider'); }

function requireAdmin(): void {
    if (!isset($_SESSION['admin_id'])) {
        $base = getBase();
        header('Location: ' . $base . 'admin/login.php?error=unauthorized');
        exit;
    }
}

function csrfToken(string $key = 'default'): string {
    if (!isset($_SESSION['csrf_tokens']) || !is_array($_SESSION['csrf_tokens'])) {
        $_SESSION['csrf_tokens'] = [];
    }
    if (empty($_SESSION['csrf_tokens'][$key])) {
        $_SESSION['csrf_tokens'][$key] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_tokens'][$key];
}

function verifyCsrfToken(?string $token, string $key = 'default'): bool {
    $sessionToken = $_SESSION['csrf_tokens'][$key] ?? '';
    if (!is_string($token) || $token === '' || !is_string($sessionToken) || $sessionToken === '') {
        return false;
    }
    return hash_equals($sessionToken, $token);
}
