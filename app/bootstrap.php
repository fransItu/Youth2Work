<?php
declare(strict_types=1);

function loadEnv(string $file): void {
    if (!is_file($file)) return;
    foreach (file($file, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
        $line = trim($line);
        if ($line === '' || str_starts_with($line, '#') || !str_contains($line, '=')) continue;
        [$key, $value] = explode('=', $line, 2);
        $key = trim($key); $value = trim(trim($value), "\"'");
        if ($key !== '' && getenv($key) === false) putenv($key . '=' . $value);
    }
}
loadEnv(dirname(__DIR__) . '/.env');
if (session_status() !== PHP_SESSION_ACTIVE) {
    $secure = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');
    session_set_cookie_params(['httponly'=>true,'secure'=>$secure,'samesite'=>'Lax','path'=>'/']);
    session_start();
}
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');
header('Referrer-Policy: strict-origin-when-cross-origin');
header('Permissions-Policy: camera=(), microphone=(), geolocation=()');

function db(): PDO {
    static $pdo = null;
    if ($pdo instanceof PDO) return $pdo;
    $host = getenv('DB_HOST') ?: '127.0.0.1'; $port = getenv('DB_PORT') ?: '3306';
    $name = getenv('DB_NAME') ?: 'youth2work'; $user = getenv('DB_USER') ?: 'root'; $pass = getenv('DB_PASS') ?: '';
    $pdo = new PDO("mysql:host=$host;port=$port;dbname=$name;charset=utf8mb4", $user, $pass, [
        PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES=>false,
    ]);
    return $pdo;
}
function e(?string $value): string { return htmlspecialchars($value ?? '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
function redirect(string $path): never { header('Location: ' . $path); exit; }
function csrfToken(): string { if (empty($_SESSION['_csrf'])) $_SESSION['_csrf'] = bin2hex(random_bytes(32)); return $_SESSION['_csrf']; }
function verifyCsrf(): void { $given = (string)($_POST['_csrf'] ?? ''); if ($given === '' || !hash_equals((string)($_SESSION['_csrf'] ?? ''), $given)) { http_response_code(419); exit('Security token expired. Go back, refresh the page and try again.'); } }
function flash(string $type, string $message): void { $_SESSION['_flash'] = [$type,$message]; }
function getFlash(): ?array { $f = $_SESSION['_flash'] ?? null; unset($_SESSION['_flash']); return is_array($f) ? $f : null; }
function currentUser(): ?array { return $_SESSION['user'] ?? null; }
function requireLogin(): array { $u=currentUser(); if (!$u) { flash('warning','Please sign in to continue.'); redirect('?page=login'); } return $u; }
function requireRole(string ...$roles): array { $u=requireLogin(); if (!in_array($u['role'],$roles,true)) { http_response_code(403); exit('You do not have permission to access this page.'); } return $u; }
function isAdminEmail(string $email): bool { $configured = strtolower(trim((string)getenv('YOUTH2WORK_ADMIN_EMAIL'))); return $configured !== '' && hash_equals($configured, strtolower($email)); }
function skillsFromJson(?string $json): array { $v=json_decode($json ?: '[]', true); return is_array($v) ? array_values(array_filter(array_map(fn($x)=>trim((string)$x),$v))) : []; }
function normalizeSkills(string $text): array { $parts=preg_split('/[,\n;]+/', $text) ?: []; $out=[]; foreach($parts as $p){$p=trim(strip_tags($p));if($p!=='' && mb_strlen($p)<=80)$out[]=$p;} return array_values(array_unique(array_slice($out,0,50))); }
function appUrl(string $query=''): string { $base=rtrim((string)(getenv('APP_URL') ?: ''),'/'); return $base . ($query !== '' ? '/?' . ltrim($query,'?') : '/'); }
