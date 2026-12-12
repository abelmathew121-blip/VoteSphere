<?php
declare(strict_types=1);
date_default_timezone_set('Asia/Kolkata');
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/includes/DSA.php';

const DB_HOST = 'localhost';
const DB_NAME = 'votesphere';
const DB_USER = 'root';
const DB_PASS = '';

function db(): PDO {
    static $pdo = null;
    if ($pdo instanceof PDO) return $pdo;
    $pdo = new PDO(
        'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4',
        DB_USER,
        DB_PASS,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false
        ]
    );
    return $pdo;
}

function e(?string $value): string { return htmlspecialchars($value ?? '', ENT_QUOTES, 'UTF-8'); }
function redirect(string $path): never { header('Location: ' . $path); exit; }
function flash(string $message, string $type = 'success'): void { $_SESSION['flash'] = ['message'=>$message, 'type'=>$type]; }
function take_flash(): ?array { $f = $_SESSION['flash'] ?? null; unset($_SESSION['flash']); return $f; }
function csrf_token(): string { if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(32)); return $_SESSION['csrf']; }
function verify_csrf(): void {
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $given = $_POST['csrf'] ?? '';
        if (!is_string($given) || !hash_equals(csrf_token(), $given)) {
            http_response_code(419); exit('Invalid request token. Refresh the page and try again.');
        }
    }
}

/** Fetch all registered users from database */
function get_all_users(): array {
    try {
        return db()->query('SELECT id, name, email, role, bio FROM users ORDER BY FIELD(role, "admin","candidate","voter"), id ASC')->fetchAll();
    } catch (Throwable $e) {
        return [];
    }
}

/** Switch active user session to a specific user ID */
function switch_to_user_id(int $userId): bool {
    try {
        $st = db()->prepare('SELECT id, name, email, role, bio FROM users WHERE id = ?');
        $st->execute([$userId]);
        $user = $st->fetch();
        if ($user) {
            $_SESSION['user'] = $user;
            return true;
        }
    } catch (Throwable $e) {}
    return false;
}

/** Switch active role session to Admin, Candidate, or Voter */
function switch_to_role(string $role): array {
    $role = strtolower(trim($role));
    if (!in_array($role, ['admin', 'candidate', 'voter'], true)) {
        $role = 'admin';
    }
    try {
        $st = db()->prepare('SELECT id, name, email, role, bio FROM users WHERE role = ? ORDER BY id ASC LIMIT 1');
        $st->execute([$role]);
        $user = $st->fetch();
        if ($user) {
            $_SESSION['user'] = $user;
            return $user;
        }
    } catch (Throwable $e) {}
    
    // Fallback
    $user = [
        'id' => ($role === 'admin' ? 1 : ($role === 'candidate' ? 2 : 5)),
        'name' => ucfirst($role) . ' User',
        'email' => $role . '@votesphere.test',
        'role' => $role,
        'bio' => ucfirst($role) . ' Profile'
    ];
    $_SESSION['user'] = $user;
    return $user;
}

// Global instant role switcher listeners
if (isset($_GET['switch_role'])) {
    $targetRole = strtolower(trim($_GET['switch_role']));
    if (in_array($targetRole, ['admin', 'candidate', 'voter'], true)) {
        $switched = switch_to_role($targetRole);
        flash('Switched active role to ' . ucfirst($switched['role']) . ' (' . $switched['name'] . ').', 'success');
        $cleanUri = strtok($_SERVER['REQUEST_URI'], '?');
        $params = $_GET;
        unset($params['switch_role']);
        $query = !empty($params) ? '?' . http_build_query($params) : '';
        redirect($cleanUri . $query);
    }
}

if (isset($_GET['switch_user_id'])) {
    $targetId = (int)$_GET['switch_user_id'];
    if ($targetId > 0 && switch_to_user_id($targetId)) {
        $switched = $_SESSION['user'];
        flash('Switched active account to ' . $switched['name'] . ' (' . ucfirst($switched['role']) . ').', 'success');
        $cleanUri = strtok($_SERVER['REQUEST_URI'], '?');
        $params = $_GET;
        unset($params['switch_user_id']);
        $query = !empty($params) ? '?' . http_build_query($params) : '';
        redirect($cleanUri . $query);
    }
}

function current_user(): ?array {
    return $_SESSION['user'] ?? null;
}

function require_login(): array {
    $u = current_user();
    if (!$u) {
        // If not logged in, auto-switch to admin or default user
        $_SESSION['user'] = switch_to_role('admin');
        return $_SESSION['user'];
    }
    return $u;
}

function require_role(string ...$roles): array {
    $u = require_login();
    if (!in_array($u['role'], $roles, true)) {
        $targetRole = $roles[0];
        layout_start('Role Switch Required');
        echo '<div class="notice-panel" style="max-width:650px;margin:50px auto;padding:36px;background:#fff;border:1px solid var(--line);border-radius:20px;text-align:center;box-shadow:var(--shadow);">';
        echo '<div style="font-size:2.8rem;margin-bottom:12px;">🔒</div>';
        echo '<h2 style="margin-bottom:8px;">'.e(ucfirst($targetRole)).' Mode Required</h2>';
        echo '<p class="muted" style="margin-bottom:24px;">You are currently active as <strong>'.e(ucfirst($u['role'])).'</strong> ('.e($u['name']).'). This area is reserved for <strong>'.implode(' or ', array_map('ucfirst', $roles)).'</strong>.</p>';
        echo '<div style="display:flex;gap:12px;justify-content:center;flex-wrap:wrap;">';
        foreach ($roles as $r) {
            echo '<a class="btn" href="?switch_role='.e($r).'">Switch to '.e(ucfirst($r)).' Mode ↗</a>';
        }
        echo '<a class="btn btn-ghost" href="index.php">Return to Home</a>';
        echo '</div></div>';
        layout_end();
        exit;
    }
    return $u;
}

function layout_start(string $title): void {
    $u = current_user();
    $flash = take_flash();
    echo '<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">';
    echo '<title>'.e($title).' · VoteSphere</title><link rel="stylesheet" href="assets/style.css"></head><body>';
    echo '<nav class="nav"><a class="brand" href="index.php"><span class="brand-mark">V</span> VoteSphere</a><div class="navlinks">';
    
    // Core Navigation links
    echo '<a href="index.php">Home</a>';
    if ($u) {
        echo '<a href="dashboard.php">Dashboard</a>';
        echo '<a href="elections.php">Elections</a>';
        echo '<a href="results.php">Results</a>';
        echo '<a href="search.php">Search &amp; Sort</a>';
        if ($u['role'] === 'admin') {
            echo '<a href="admin.php">Admin</a>';
        } elseif ($u['role'] === 'candidate') {
            echo '<a href="candidate.php">Candidate</a>';
            echo '<a href="nominate.php">Nominate</a>';
        }
        echo '<a href="dsa_lab.php">DSA Lab</a>';

        // Instant role switcher pills in navbar
        echo '<div class="role-switch-header-group">';
        echo '<span class="role-switch-title">Switch:</span>';
        echo '<a href="?switch_role=admin" class="role-switch-pill '.($u['role']==='admin'?'active role-admin':'').'" title="Switch to Admin">Admin</a>';
        echo '<a href="?switch_role=candidate" class="role-switch-pill '.($u['role']==='candidate'?'active role-candidate':'').'" title="Switch to Candidate">Candidate</a>';
        echo '<a href="?switch_role=voter" class="role-switch-pill '.($u['role']==='voter'?'active role-voter':'').'" title="Switch to Voter">Voter</a>';
        echo '</div>';

        echo '<span class="user-name-tag" title="Logged in: '.e($u['name']).' ('.e($u['email']).')">👤 '.e($u['name']).'</span>';
        echo '<a class="btn btn-small btn-ghost" href="logout.php">Log out</a>';
    } else {
        echo '<div class="role-switch-header-group">';
        echo '<span class="role-switch-title">Quick Enter:</span>';
        echo '<a href="?switch_role=admin" class="role-switch-pill role-admin">Admin</a>';
        echo '<a href="?switch_role=candidate" class="role-switch-pill role-candidate">Candidate</a>';
        echo '<a href="?switch_role=voter" class="role-switch-pill role-voter">Voter</a>';
        echo '</div>';
        echo '<a href="login.php">Log in</a>';
        echo '<a class="btn btn-small" href="register.php">Create account</a>';
    }

    echo '</div></nav><main class="container">';
    if ($flash) echo '<div class="alert '.e($flash['type']).'">'.e($flash['message']).'</div>';
}

function layout_end(): void {
    echo '</main><footer class="footer">VoteSphere · Campus Voting & DSA Practical Project <span>Instant 1-Click Role Switching Available</span></footer><script src="assets/app.js"></script></body></html>';
}
