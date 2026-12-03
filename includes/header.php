<?php
/**
 * Bagian atas layout. Variabel opsional sebelum di-include:
 *   $pageTitle  : judul halaman
 *   $layout     : 'app' (default, dengan sidebar) atau 'guest' (tanpa sidebar)
 *   $extraHead  : HTML tambahan di <head> (mis. Chart.js)
 */
$pageTitle = $pageTitle ?? APP_NAME;
$layout    = $layout ?? (is_logged_in() ? 'app' : 'guest');
$user      = current_user();
$unread    = $user ? unread_notifications_count((int) $user['id']) : 0;
?>
<!DOCTYPE html>
<html lang="<?= e(current_lang()) ?>" class="h-full">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($pageTitle) ?> · <?= e(APP_NAME) ?></title>
    <link rel="icon" href="<?= e(url('assets/img/logo.svg')) ?>" type="image/svg+xml">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    fontFamily: { sans: ['"Plus Jakarta Sans"', 'ui-sans-serif', 'system-ui', 'sans-serif'] },
                    colors: {
                        brand: { 50:'#eef2ff',100:'#e0e7ff',200:'#c7d2fe',300:'#a5b4fc',400:'#818cf8',500:'#6366f1',600:'#4f46e5',700:'#4338ca',800:'#3730a3',900:'#312e81' }
                    },
                    boxShadow: { soft: '0 1px 2px rgba(15,23,42,.04), 0 4px 16px rgba(15,23,42,.06)' }
                }
            }
        }
    </script>
    <link rel="stylesheet" href="<?= e(url('assets/css/app.css')) ?>">
    <?= $extraHead ?? '' ?>
</head>
<body class="h-full bg-slate-50 text-slate-800 antialiased">

<?php // ---------- Toast (flash message) ---------- ?>
<div id="toast-container" class="fixed top-20 right-4 z-[60] flex flex-col gap-3 w-[calc(100%-2rem)] max-w-sm">
    <?php foreach (get_flashes() as $f):
        $style = [
            'success' => ['bg-emerald-50 border-emerald-200 text-emerald-800', 'check-circle'],
            'error'   => ['bg-rose-50 border-rose-200 text-rose-800', 'x-circle'],
            'warning' => ['bg-amber-50 border-amber-200 text-amber-800', 'warning'],
            'info'    => ['bg-sky-50 border-sky-200 text-sky-800', 'bell'],
        ][$f['type']] ?? ['bg-slate-50 border-slate-200 text-slate-800', 'bell']; ?>
        <div class="toast flex items-start gap-3 rounded-xl border px-4 py-3 shadow-lg <?= $style[0] ?>" role="alert">
            <?= icon($style[1], 'w-5 h-5 shrink-0 mt-0.5') ?>
            <p class="text-sm font-medium flex-1"><?= e($f['message']) ?></p>
            <button type="button" class="toast-close opacity-60 hover:opacity-100" aria-label="Close"><?= icon('x', 'w-4 h-4') ?></button>
        </div>
    <?php endforeach; ?>
</div>

<?php if ($layout === 'app' && $user): ?>
<div class="min-h-full">
    <?php require __DIR__ . '/sidebar.php'; ?>

    <div class="lg:pl-72">
        <!-- Topbar -->
        <header class="sticky top-0 z-30 flex h-16 items-center gap-3 border-b border-slate-200 bg-white/80 backdrop-blur px-4 sm:px-6 lg:px-8">
            <button type="button" id="sidebar-open" class="lg:hidden -ml-1 p-2 rounded-lg text-slate-600 hover:bg-slate-100" aria-label="Menu">
                <?= icon('menu', 'w-6 h-6') ?>
            </button>
            <h1 class="text-base sm:text-lg font-semibold text-slate-900 truncate"><?= e($pageTitle) ?></h1>

            <div class="ml-auto flex items-center gap-1 sm:gap-2">
                <!-- Language switcher -->
                <div class="flex items-center rounded-lg bg-slate-100 p-0.5 text-xs font-semibold" title="<?= e(__('language')) ?>">
                    <a href="<?= e(url('lang.php?l=id')) ?>" class="px-2.5 py-1.5 rounded-md <?= current_lang() === 'id' ? 'bg-white text-brand-700 shadow-sm' : 'text-slate-500 hover:text-slate-700' ?>">ID</a>
                    <a href="<?= e(url('lang.php?l=en')) ?>" class="px-2.5 py-1.5 rounded-md <?= current_lang() === 'en' ? 'bg-white text-brand-700 shadow-sm' : 'text-slate-500 hover:text-slate-700' ?>">EN</a>
                </div>

                <!-- Notifikasi -->
                <a href="<?= e(url('notifications.php')) ?>" class="relative p-2 rounded-lg text-slate-500 hover:bg-slate-100 hover:text-slate-700" title="<?= e(__('notifications')) ?>">
                    <?= icon('bell', 'w-6 h-6') ?>
                    <?php if ($unread > 0): ?>
                        <span class="absolute top-1 right-1 min-w-[18px] h-[18px] px-1 rounded-full bg-rose-500 text-[10px] font-bold text-white flex items-center justify-center ring-2 ring-white"><?= $unread > 9 ? '9+' : $unread ?></span>
                    <?php endif; ?>
                </a>

                <!-- User menu -->
                <div class="relative" data-dropdown>
                    <button type="button" class="flex items-center gap-2 rounded-lg p-1.5 hover:bg-slate-100" data-dropdown-toggle>
                        <?= avatar($user['name'], 'w-8 h-8 text-xs') ?>
                        <span class="hidden md:block text-left leading-tight">
                            <span class="block text-sm font-semibold text-slate-800"><?= e($user['name']) ?></span>
                            <span class="block text-xs text-slate-500"><?= e(role_label($user['role'])) ?></span>
                        </span>
                        <?= icon('chevron-down', 'hidden md:block w-4 h-4 text-slate-400') ?>
                    </button>
                    <div class="hidden absolute right-0 mt-2 w-52 origin-top-right rounded-xl bg-white p-1.5 shadow-lg ring-1 ring-slate-200" data-dropdown-menu>
                        <a href="<?= e(url('profile.php')) ?>" class="flex items-center gap-2 rounded-lg px-3 py-2 text-sm text-slate-700 hover:bg-slate-50"><?= icon('user', 'w-4 h-4') ?><?= e(__('my_profile')) ?></a>
                        <form method="post" action="<?= e(url('auth/logout.php')) ?>">
                            <?= csrf_field() ?>
                            <button class="w-full flex items-center gap-2 rounded-lg px-3 py-2 text-sm text-rose-600 hover:bg-rose-50"><?= icon('logout', 'w-4 h-4') ?><?= e(__('logout')) ?></button>
                        </form>
                    </div>
                </div>
            </div>
        </header>

        <main class="px-4 py-6 sm:px-6 lg:px-8 lg:py-8">
<?php else: ?>
<main class="min-h-full">
<?php endif; ?>
