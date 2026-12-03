<?php
/**
 * Fungsi autentikasi & otorisasi (hak akses berdasarkan role).
 * Role: admin, petugas, pelapor.
 */

/** Data user yang sedang login (diambil ulang dari DB sekali per request). */
function current_user(): ?array
{
    static $user = false;
    if ($user === false) {
        $user = null;
        if (!empty($_SESSION['user_id'])) {
            $stmt = db()->prepare('SELECT id, name, email, role, user_type, phone, identity_number, created_at FROM users WHERE id = ?');
            $stmt->execute([$_SESSION['user_id']]);
            $user = $stmt->fetch() ?: null;
            if (!$user) {
                unset($_SESSION['user_id']);
            }
        }
    }
    return $user;
}

function is_logged_in(): bool
{
    return current_user() !== null;
}

function user_id(): ?int
{
    return current_user()['id'] ?? null;
}

function has_role(string ...$roles): bool
{
    $user = current_user();
    return $user !== null && in_array($user['role'], $roles, true);
}

/** Wajib login. Jika belum, arahkan ke halaman login. */
function require_login(): void
{
    if (!is_logged_in()) {
        flash('warning', __('login_required'));
        redirect('auth/login.php');
    }
}

/** Wajib memiliki salah satu role. Jika tidak, tampilkan 403. */
function require_role(string ...$roles): void
{
    require_login();
    if (!has_role(...$roles)) {
        http_response_code(403);
        $pageTitle = __('forbidden_title');
        require __DIR__ . '/header.php';
        echo '<div class="max-w-lg mx-auto text-center py-20">'
            . '<div class="mx-auto w-16 h-16 rounded-2xl bg-rose-50 text-rose-500 flex items-center justify-center mb-5">' . icon('lock', 'w-8 h-8') . '</div>'
            . '<h1 class="text-2xl font-bold text-slate-900">' . e(__('forbidden_title')) . '</h1>'
            . '<p class="mt-2 text-slate-500">' . e(__('forbidden_text')) . '</p>'
            . '<a href="' . e(url('dashboard.php')) . '" class="mt-6 inline-flex items-center gap-2 rounded-xl bg-indigo-600 px-5 py-2.5 text-sm font-semibold text-white hover:bg-indigo-500">' . icon('home', 'w-4 h-4') . e(__('back_to_dashboard')) . '</a>'
            . '</div>';
        require __DIR__ . '/footer.php';
        exit;
    }
}

/** Simpan user ke session setelah login berhasil. */
function login_user(array $user): void
{
    session_regenerate_id(true); // cegah session fixation
    $_SESSION['user_id'] = (int) $user['id'];
}

function logout_user(): void
{
    $lang = $_SESSION['lang'] ?? DEFAULT_LANG;
    $_SESSION = [];
    session_regenerate_id(true);
    $_SESSION['lang'] = $lang;
}

function role_label(string $role): string
{
    return __('role_' . $role);
}
