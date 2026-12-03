<?php
/**
 * Kumpulan fungsi bantuan (helper) yang dipakai di seluruh halaman.
 */

/** Escape output HTML untuk mencegah XSS. */
function e($value): string
{
    return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES, 'UTF-8');
}

/** Membuat URL absolut berdasarkan BASE_URL. */
function url(string $path = ''): string
{
    return BASE_URL . '/' . ltrim($path, '/');
}

/** Redirect ke halaman lain lalu hentikan eksekusi. */
function redirect(string $path): void
{
    $target = preg_match('#^https?://#', $path) ? $path : url($path);
    header('Location: ' . $target);
    exit;
}

/** Apakah request saat ini memakai metode POST. */
function is_post(): bool
{
    return ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST';
}

/* ------------------------------------------------------------------
 | CSRF (Cross-Site Request Forgery) protection
 * ------------------------------------------------------------------*/
function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

function verify_csrf(): void
{
    $token = $_POST['csrf_token'] ?? '';
    if (!is_string($token) || !hash_equals(csrf_token(), $token)) {
        http_response_code(419);
        exit(__('csrf_invalid'));
    }
}

/* ------------------------------------------------------------------
 | Flash message (pesan sekali tampil)
 * ------------------------------------------------------------------*/
function flash(string $type, string $message): void
{
    $_SESSION['flash'][] = ['type' => $type, 'message' => $message];
}

function get_flashes(): array
{
    $messages = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $messages;
}

/** Ambil nilai input (dari POST lalu default) untuk mengisi ulang form. */
function old(string $key, $default = '')
{
    return $_POST[$key] ?? $default;
}

/* ------------------------------------------------------------------
 | Upload gambar laporan
 * ------------------------------------------------------------------*/
/**
 * Validasi dan simpan foto. Mengembalikan nama file baru, atau null jika gagal
 * (pesan kesalahan diisi ke $error).
 */
function upload_image(array $file, ?string &$error = null): ?string
{
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
        $error = __('upload_required');
        return null;
    }
    if ($file['error'] !== UPLOAD_ERR_OK) {
        $error = __('upload_failed');
        return null;
    }
    if ($file['size'] > MAX_UPLOAD_SIZE) {
        $error = __('upload_too_big');
        return null;
    }

    // 1) Cek ekstensi
    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    if (!in_array($ext, ALLOWED_EXT, true)) {
        $error = __('upload_invalid_type');
        return null;
    }

    // 2) Cek MIME type asli dari isi file (bukan dari nama file)
    //    finfo dipakai jika ekstensi fileinfo aktif; getimagesize() sekaligus memastikan file benar-benar gambar.
    $info = @getimagesize($file['tmp_name']);
    $mime = class_exists('finfo')
        ? (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name'])
        : ($info['mime'] ?? '');
    if ($info === false || !in_array($mime, ALLOWED_MIME, true) || !in_array($info['mime'], ALLOWED_MIME, true)) {
        $error = __('upload_invalid_type');
        return null;
    }

    // 3) Simpan dengan nama acak supaya tidak bisa ditebak / menimpa file lain
    if (!is_dir(UPLOAD_DIR)) {
        mkdir(UPLOAD_DIR, 0775, true);
    }
    $newName = date('Ymd') . '_' . bin2hex(random_bytes(8)) . '.' . ($ext === 'jpeg' ? 'jpg' : $ext);
    if (!move_uploaded_file($file['tmp_name'], UPLOAD_DIR . $newName)) {
        $error = __('upload_failed');
        return null;
    }
    return $newName;
}

function delete_image(?string $filename): void
{
    if ($filename && is_file(UPLOAD_DIR . basename($filename))) {
        @unlink(UPLOAD_DIR . basename($filename));
    }
}

function photo_url(?string $filename): string
{
    return $filename ? UPLOAD_URL . rawurlencode($filename) : '';
}

/* ------------------------------------------------------------------
 | Pagination
 * ------------------------------------------------------------------*/
function paginate(int $total, int $perPage = PER_PAGE): array
{
    $pages = max(1, (int) ceil($total / $perPage));
    $page  = max(1, min($pages, (int) ($_GET['page'] ?? 1)));
    return [
        'total'    => $total,
        'per_page' => $perPage,
        'page'     => $page,
        'pages'    => $pages,
        'offset'   => ($page - 1) * $perPage,
        'from'     => $total ? ($page - 1) * $perPage + 1 : 0,
        'to'       => min($total, $page * $perPage),
    ];
}

/** URL halaman ke-n dengan mempertahankan query string (filter) yang ada. */
function page_url(int $page): string
{
    $query = $_GET;
    $query['page'] = $page;
    return '?' . http_build_query($query);
}

/** Render navigasi pagination dengan Tailwind. */
function render_pagination(array $p): string
{
    if ($p['pages'] <= 1) {
        return '<p class="text-sm text-slate-500">' . e(__('showing', ['from' => $p['from'], 'to' => $p['to'], 'total' => $p['total']])) . '</p>';
    }
    $html  = '<div class="flex flex-col sm:flex-row items-center justify-between gap-3">';
    $html .= '<p class="text-sm text-slate-500">' . e(__('showing', ['from' => $p['from'], 'to' => $p['to'], 'total' => $p['total']])) . '</p>';
    $html .= '<nav class="inline-flex items-center gap-1">';

    $btn = 'inline-flex items-center justify-center min-w-9 h-9 px-3 rounded-lg text-sm font-medium transition';
    if ($p['page'] > 1) {
        $html .= '<a href="' . e(page_url($p['page'] - 1)) . '" class="' . $btn . ' text-slate-600 hover:bg-slate-100" aria-label="Prev">' . icon('chevron-left', 'w-4 h-4') . '</a>';
    }
    $start = max(1, $p['page'] - 2);
    $end   = min($p['pages'], $p['page'] + 2);
    if ($start > 1) {
        $html .= '<a href="' . e(page_url(1)) . '" class="' . $btn . ' text-slate-600 hover:bg-slate-100">1</a>';
        if ($start > 2) $html .= '<span class="px-1 text-slate-400">…</span>';
    }
    for ($i = $start; $i <= $end; $i++) {
        $active = $i === $p['page'] ? 'bg-indigo-600 text-white shadow-sm' : 'text-slate-600 hover:bg-slate-100';
        $html  .= '<a href="' . e(page_url($i)) . '" class="' . $btn . ' ' . $active . '">' . $i . '</a>';
    }
    if ($end < $p['pages']) {
        if ($end < $p['pages'] - 1) $html .= '<span class="px-1 text-slate-400">…</span>';
        $html .= '<a href="' . e(page_url($p['pages'])) . '" class="' . $btn . ' text-slate-600 hover:bg-slate-100">' . $p['pages'] . '</a>';
    }
    if ($p['page'] < $p['pages']) {
        $html .= '<a href="' . e(page_url($p['page'] + 1)) . '" class="' . $btn . ' text-slate-600 hover:bg-slate-100" aria-label="Next">' . icon('chevron-right', 'w-4 h-4') . '</a>';
    }
    return $html . '</nav></div>';
}

/* ------------------------------------------------------------------
 | Notifikasi
 * ------------------------------------------------------------------*/
function notify(int $userId, ?int $reportId, string $type, string $messageId, string $messageEn): void
{
    $stmt = db()->prepare('INSERT INTO notifications (user_id, report_id, type, message_id, message_en) VALUES (?, ?, ?, ?, ?)');
    $stmt->execute([$userId, $reportId, $type, $messageId, $messageEn]);
}

function unread_notifications_count(int $userId): int
{
    $stmt = db()->prepare('SELECT COUNT(*) FROM notifications WHERE user_id = ? AND is_read = 0');
    $stmt->execute([$userId]);
    return (int) $stmt->fetchColumn();
}

/* ------------------------------------------------------------------
 | Status, prioritas, kategori
 * ------------------------------------------------------------------*/
const REPORT_STATUSES = ['menunggu', 'diproses', 'selesai', 'ditolak'];
const PRIORITIES      = ['rendah', 'sedang', 'tinggi'];

function status_style(string $status): array
{
    return [
        'menunggu' => ['bg' => 'bg-amber-50',   'text' => 'text-amber-700',   'ring' => 'ring-amber-600/20',   'dot' => 'bg-amber-500',   'hex' => '#f59e0b', 'icon' => 'clock'],
        'diproses' => ['bg' => 'bg-sky-50',     'text' => 'text-sky-700',     'ring' => 'ring-sky-600/20',     'dot' => 'bg-sky-500',     'hex' => '#0ea5e9', 'icon' => 'arrow-path'],
        'selesai'  => ['bg' => 'bg-emerald-50', 'text' => 'text-emerald-700', 'ring' => 'ring-emerald-600/20', 'dot' => 'bg-emerald-500', 'hex' => '#10b981', 'icon' => 'check-circle'],
        'ditolak'  => ['bg' => 'bg-rose-50',    'text' => 'text-rose-700',    'ring' => 'ring-rose-600/20',    'dot' => 'bg-rose-500',    'hex' => '#f43f5e', 'icon' => 'x-circle'],
    ][$status] ?? ['bg' => 'bg-slate-50', 'text' => 'text-slate-700', 'ring' => 'ring-slate-600/20', 'dot' => 'bg-slate-500', 'hex' => '#64748b', 'icon' => 'clock'];
}

function status_badge(string $status): string
{
    $s = status_style($status);
    return '<span class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-xs font-semibold ring-1 ring-inset '
        . $s['bg'] . ' ' . $s['text'] . ' ' . $s['ring'] . '"><span class="w-1.5 h-1.5 rounded-full ' . $s['dot'] . '"></span>'
        . e(__('status_' . $status)) . '</span>';
}

function priority_badge(string $priority): string
{
    $cls = [
        'rendah' => 'bg-slate-100 text-slate-600',
        'sedang' => 'bg-orange-50 text-orange-700',
        'tinggi' => 'bg-red-100 text-red-700',
    ][$priority] ?? 'bg-slate-100 text-slate-600';
    return '<span class="inline-flex items-center rounded-md px-2 py-0.5 text-xs font-medium ' . $cls . '">' . e(__('priority_' . $priority)) . '</span>';
}

/* ------------------------------------------------------------------
 | Hak akses terhadap satu laporan
 * ------------------------------------------------------------------*/
function is_report_owner(array $report): bool
{
    return (int) $report['user_id'] === user_id();
}

/** Admin selalu boleh; pelapor hanya jika laporannya sendiri dan masih "menunggu". */
function can_edit_report(array $report): bool
{
    return has_role('admin') || (is_report_owner($report) && $report['status'] === 'menunggu');
}

function can_manage_report(): bool
{
    return has_role('petugas', 'admin');
}

function can_comment_report(array $report): bool
{
    return can_manage_report() || is_report_owner($report);
}

/** Nama kategori sesuai bahasa aktif. */
function cat_name(array $row, string $prefix = ''): string
{
    $key = current_lang() === 'en' ? $prefix . 'name_en' : $prefix . 'name_id';
    return (string) ($row[$key] ?? '');
}

/** Ambil semua kategori (dipakai di form & filter). */
function all_categories(): array
{
    return db()->query('SELECT * FROM categories ORDER BY id')->fetchAll();
}

function all_buildings(): array
{
    return db()->query('SELECT * FROM buildings ORDER BY name')->fetchAll();
}

/* ------------------------------------------------------------------
 | Format tanggal
 * ------------------------------------------------------------------*/
function format_date(?string $datetime, bool $withTime = false): string
{
    if (!$datetime) return '-';
    $ts = strtotime($datetime);
    $monthsId = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
    $monthsEn = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];
    $months = current_lang() === 'en' ? $monthsEn : $monthsId;
    $out = date('j', $ts) . ' ' . $months[(int) date('n', $ts) - 1] . ' ' . date('Y', $ts);
    return $withTime ? $out . ', ' . date('H:i', $ts) : $out;
}

function time_ago(?string $datetime): string
{
    if (!$datetime) return '-';
    $diff = time() - strtotime($datetime);
    if ($diff < 60)     return __('just_now');
    if ($diff < 3600)   return __('minutes_ago', ['n' => floor($diff / 60)]);
    if ($diff < 86400)  return __('hours_ago', ['n' => floor($diff / 3600)]);
    if ($diff < 604800) return __('days_ago', ['n' => floor($diff / 86400)]);
    return format_date($datetime);
}

/** Inisial nama untuk avatar. */
function initials(string $name): string
{
    $parts = preg_split('/\s+/', trim($name));
    $init  = mb_substr($parts[0] ?? '', 0, 1) . mb_substr($parts[1] ?? '', 0, 1);
    return mb_strtoupper($init ?: '?');
}

function avatar(string $name, string $size = 'w-9 h-9 text-sm'): string
{
    $colors = ['bg-indigo-100 text-indigo-700', 'bg-emerald-100 text-emerald-700', 'bg-amber-100 text-amber-700', 'bg-sky-100 text-sky-700', 'bg-rose-100 text-rose-700', 'bg-violet-100 text-violet-700'];
    $color  = $colors[crc32($name) % count($colors)];
    return '<span class="inline-flex shrink-0 items-center justify-center rounded-full font-semibold ' . $size . ' ' . $color . '">' . e(initials($name)) . '</span>';
}
