<?php
/**
 * Sidebar navigasi. Menu yang tampil menyesuaikan role user.
 */
$current = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '');

$menu = [
    ['label' => __('dashboard'), 'icon' => 'home', 'href' => 'dashboard.php', 'match' => ['dashboard.php']],
];
if (has_role('pelapor', 'admin')) {
    $menu[] = ['label' => __('create_report'), 'icon' => 'plus', 'href' => 'reports/create.php', 'match' => ['reports/create.php']];
}
$menu[] = ['label' => has_role('pelapor') ? __('all_reports_public') : __('manage_reports'), 'icon' => 'document', 'href' => 'reports/index.php', 'match' => ['reports/index.php', 'reports/view.php', 'reports/edit.php']];
if (has_role('pelapor', 'admin')) {
    $menu[] = ['label' => __('my_reports'), 'icon' => 'clock', 'href' => 'reports/history.php', 'match' => ['reports/history.php']];
}
$menu[] = ['label' => __('notifications'), 'icon' => 'bell', 'href' => 'notifications.php', 'match' => ['notifications.php'], 'badge' => $unread ?? 0];

$master = [];
if (has_role('admin')) {
    $master = [
        ['label' => __('facilities'), 'icon' => 'cube',     'href' => 'facilities/index.php', 'match' => ['facilities/']],
        ['label' => __('buildings'),  'icon' => 'building', 'href' => 'buildings/index.php',  'match' => ['buildings/']],
        ['label' => __('categories'), 'icon' => 'tag',      'href' => 'categories/index.php', 'match' => ['categories/']],
        ['label' => __('users'),      'icon' => 'users',    'href' => 'users/index.php',      'match' => ['users/']],
    ];
}

$renderItem = function (array $item) use ($current): string {
    $active = false;
    foreach ($item['match'] as $m) {
        if (str_contains($current, '/' . $m)) { $active = true; break; }
    }
    $cls = $active
        ? 'bg-brand-50 text-brand-700 font-semibold'
        : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900';
    $iconCls = $active ? 'text-brand-600' : 'text-slate-400 group-hover:text-slate-600';
    $badge = !empty($item['badge']) ? '<span class="ml-auto rounded-full bg-rose-500 px-2 py-0.5 text-[11px] font-bold text-white">' . (int) $item['badge'] . '</span>' : '';
    return '<a href="' . e(url($item['href'])) . '" class="group flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm transition ' . $cls . '">'
        . icon($item['icon'], 'w-5 h-5 shrink-0 ' . $iconCls) . '<span>' . e($item['label']) . '</span>' . $badge . '</a>';
};
?>
<!-- Overlay mobile -->
<div id="sidebar-backdrop" class="fixed inset-0 z-40 bg-slate-900/40 backdrop-blur-sm hidden lg:hidden"></div>

<aside id="sidebar" class="fixed inset-y-0 left-0 z-50 w-72 -translate-x-full lg:translate-x-0 transition-transform duration-200 bg-white border-r border-slate-200 flex flex-col">
    <div class="flex h-16 items-center gap-3 px-6 border-b border-slate-100">
        <img src="<?= e(url('assets/img/logo.svg')) ?>" alt="" class="w-9 h-9">
        <div class="leading-tight">
            <p class="font-extrabold text-slate-900 tracking-tight"><?= e(APP_NAME) ?></p>
            <p class="text-[11px] text-slate-500"><?= e(__('app_subtitle')) ?></p>
        </div>
        <button type="button" id="sidebar-close" class="ml-auto lg:hidden p-1.5 rounded-lg text-slate-500 hover:bg-slate-100" aria-label="Close"><?= icon('x', 'w-5 h-5') ?></button>
    </div>

    <nav class="flex-1 overflow-y-auto px-4 py-5 space-y-6">
        <div class="space-y-1">
            <p class="px-3 pb-1 text-[11px] font-semibold uppercase tracking-wider text-slate-400"><?= e(__('main_menu')) ?></p>
            <?php foreach ($menu as $item) echo $renderItem($item); ?>
        </div>
        <?php if ($master): ?>
        <div class="space-y-1">
            <p class="px-3 pb-1 text-[11px] font-semibold uppercase tracking-wider text-slate-400"><?= e(__('master_data')) ?></p>
            <?php foreach ($master as $item) echo $renderItem($item); ?>
        </div>
        <?php endif; ?>
    </nav>

    <div class="p-4 border-t border-slate-100">
        <a href="<?= e(url('profile.php')) ?>" class="flex items-center gap-3 rounded-xl p-2 hover:bg-slate-50">
            <?= avatar($user['name']) ?>
            <div class="min-w-0">
                <p class="text-sm font-semibold text-slate-800 truncate"><?= e($user['name']) ?></p>
                <p class="text-xs text-slate-500 truncate"><?= e($user['email']) ?></p>
            </div>
        </a>
    </div>
</aside>
