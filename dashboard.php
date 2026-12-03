<?php
/**
 * Dashboard + statistik pengaduan (berdasarkan status, kategori, dan tren bulanan).
 * Petugas/Admin melihat seluruh laporan, Pelapor melihat laporan miliknya sendiri.
 */
require __DIR__ . '/includes/init.php';
require_login();

$user    = current_user();
$isStaff = has_role('petugas', 'admin');
$scope   = $isStaff ? '' : 'WHERE r.user_id = ' . (int) $user['id'];
$scopeAnd = $isStaff ? 'WHERE' : $scope . ' AND';

// 1) Jumlah per status
$byStatus = array_fill_keys(REPORT_STATUSES, 0);
foreach (db()->query("SELECT r.status, COUNT(*) total FROM reports r $scope GROUP BY r.status") as $row) {
    $byStatus[$row['status']] = (int) $row['total'];
}
$total = array_sum($byStatus);

// 2) Jumlah per kategori
$byCategory = db()->query("SELECT c.name_id, c.name_en, c.color, COUNT(r.id) total
                           FROM categories c
                           LEFT JOIN reports r ON r.category_id = c.id " . ($isStaff ? '' : 'AND r.user_id = ' . (int) $user['id']) . "
                           GROUP BY c.id ORDER BY c.id")->fetchAll();

// 3) Tren 6 bulan terakhir
$months = [];
for ($i = 5; $i >= 0; $i--) {
    $key = date('Y-m', strtotime("first day of -$i month"));
    $months[$key] = 0;
}
$stmt = db()->query("SELECT DATE_FORMAT(r.created_at, '%Y-%m') ym, COUNT(*) total FROM reports r $scopeAnd r.created_at >= DATE_SUB(CURDATE(), INTERVAL 6 MONTH) GROUP BY ym");
foreach ($stmt as $row) {
    if (isset($months[$row['ym']])) $months[$row['ym']] = (int) $row['total'];
}
// format_date('2026-07-01') = "1 Jul 2026" → ambil "Jul 2026"
$monthLabels = array_map(fn ($ym) => substr(format_date($ym . '-01'), 2), array_keys($months));

// 4) Rata-rata rating
$avgRating = db()->query("SELECT ROUND(AVG(rt.score), 1) avg_score, COUNT(*) n FROM ratings rt JOIN reports r ON r.id = rt.report_id $scope")->fetch();

// 5) Laporan terbaru / perlu ditangani
if ($isStaff) {
    $listTitle = __('needs_attention');
    $recent = db()->query("SELECT r.*, c.name_id cat_name_id, c.name_en cat_name_en, c.icon cat_icon, c.color cat_color, b.code building_code
                           FROM reports r JOIN categories c ON c.id = r.category_id JOIN buildings b ON b.id = r.building_id
                           WHERE r.status IN ('menunggu','diproses')
                           ORDER BY FIELD(r.priority,'tinggi','sedang','rendah'), r.created_at ASC LIMIT 6")->fetchAll();
} else {
    $listTitle = __('my_recent_reports');
    $recent = db()->query("SELECT r.*, c.name_id cat_name_id, c.name_en cat_name_en, c.icon cat_icon, c.color cat_color, b.code building_code
                           FROM reports r JOIN categories c ON c.id = r.category_id JOIN buildings b ON b.id = r.building_id
                           $scope ORDER BY r.created_at DESC LIMIT 6")->fetchAll();
}

// 6) Lokasi dengan laporan terbanyak
$byBuilding = db()->query("SELECT b.name, b.code, COUNT(r.id) total FROM buildings b LEFT JOIN reports r ON r.building_id = b.id "
    . ($isStaff ? '' : 'AND r.user_id = ' . (int) $user['id']) . " GROUP BY b.id ORDER BY total DESC")->fetchAll();
$maxBuilding = max(1, ...array_map(fn ($b) => (int) $b['total'], $byBuilding ?: [['total' => 1]]));

$pageTitle = __('dashboard');
$extraHead = '<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>';
require __DIR__ . '/includes/header.php';

$hour = (int) date('H');
$greet = $hour < 11 ? __('good_morning') : ($hour < 15 ? __('good_afternoon') : ($hour < 19 ? __('good_evening') : __('good_night')));
?>
<!-- Sapaan -->
<div class="relative overflow-hidden rounded-2xl bg-gradient-to-r from-brand-600 to-violet-600 p-6 sm:p-8 text-white mb-6">
    <div class="absolute -right-10 -top-10 w-48 h-48 rounded-full bg-white/10"></div>
    <div class="absolute right-24 -bottom-16 w-40 h-40 rounded-full bg-white/10"></div>
    <div class="relative flex flex-col md:flex-row md:items-center justify-between gap-5">
        <div>
            <p class="text-brand-100 text-sm font-medium"><?= e($greet) ?>,</p>
            <h2 class="text-2xl sm:text-3xl font-extrabold mt-1"><?= e($user['name']) ?> 👋</h2>
            <p class="mt-2 text-brand-100 max-w-xl"><?= e($isStaff ? __('dashboard_staff_text', ['n' => $byStatus['menunggu']]) : __('dashboard_user_text')) ?></p>
        </div>
        <?php if (has_role('pelapor', 'admin')): ?>
            <a href="<?= e(url('reports/create.php')) ?>" class="inline-flex items-center gap-2 self-start md:self-auto rounded-xl bg-white px-5 py-3 text-sm font-bold text-brand-700 shadow-lg hover:bg-brand-50 transition"><?= icon('plus', 'w-5 h-5') ?><?= e(__('create_report')) ?></a>
        <?php else: ?>
            <a href="<?= e(url('reports/index.php?status=menunggu')) ?>" class="inline-flex items-center gap-2 self-start md:self-auto rounded-xl bg-white px-5 py-3 text-sm font-bold text-brand-700 shadow-lg hover:bg-brand-50 transition"><?= icon('inbox', 'w-5 h-5') ?><?= e(__('see_pending')) ?></a>
        <?php endif; ?>
    </div>
</div>

<!-- Kartu statistik -->
<div class="grid grid-cols-2 xl:grid-cols-5 gap-4 mb-6">
    <div class="card p-5 col-span-2 xl:col-span-1">
        <div class="flex items-center justify-between">
            <p class="text-sm font-medium text-slate-500"><?= e($isStaff ? __('total_reports') : __('my_total_reports')) ?></p>
            <span class="w-10 h-10 rounded-xl bg-brand-50 text-brand-600 flex items-center justify-center"><?= icon('document', 'w-5 h-5') ?></span>
        </div>
        <p class="mt-3 text-3xl font-extrabold text-slate-900"><?= $total ?></p>
        <p class="mt-1 text-xs text-slate-500">
            <?php if ($avgRating['n']): ?>
                <span class="inline-flex items-center gap-1"><?= star_icon(true, 'w-3.5 h-3.5') ?><?= e($avgRating['avg_score']) ?> · <?= e(__('n_ratings', ['n' => $avgRating['n']])) ?></span>
            <?php else: ?><?= e(__('no_ratings_yet')) ?><?php endif; ?>
        </p>
    </div>
    <?php foreach ($byStatus as $status => $n): $s = status_style($status); $pct = $total ? round($n / $total * 100) : 0; ?>
        <a href="<?= e(url(($isStaff ? 'reports/index.php' : 'reports/history.php') . '?status=' . $status)) ?>" class="card p-5 hover:ring-2 hover:ring-brand-100 transition">
            <div class="flex items-center justify-between">
                <p class="text-sm font-medium text-slate-500"><?= e(__('status_' . $status)) ?></p>
                <span class="w-10 h-10 rounded-xl flex items-center justify-center <?= $s['bg'] ?> <?= $s['text'] ?>"><?= icon($s['icon'], 'w-5 h-5') ?></span>
            </div>
            <p class="mt-3 text-3xl font-extrabold text-slate-900"><?= $n ?></p>
            <div class="mt-2 h-1.5 rounded-full bg-slate-100 overflow-hidden"><div class="h-full rounded-full <?= $s['dot'] ?>" style="width: <?= $pct ?>%"></div></div>
        </a>
    <?php endforeach; ?>
</div>

<!-- Grafik -->
<div class="grid gap-6 lg:grid-cols-3 mb-6">
    <div class="card p-5 sm:p-6">
        <h3 class="font-semibold text-slate-900"><?= e(__('chart_by_status')) ?></h3>
        <p class="text-xs text-slate-500"><?= e(__('chart_by_status_hint')) ?></p>
        <div class="relative h-64 mt-4">
            <?php if ($total): ?><canvas id="statusChart"></canvas><?php else: ?><p class="absolute inset-0 flex items-center justify-center text-sm text-slate-400"><?= e(__('no_data')) ?></p><?php endif; ?>
        </div>
    </div>
    <div class="card p-5 sm:p-6 lg:col-span-2">
        <h3 class="font-semibold text-slate-900"><?= e(__('chart_by_category')) ?></h3>
        <p class="text-xs text-slate-500"><?= e(__('chart_by_category_hint')) ?></p>
        <div class="relative h-64 mt-4"><canvas id="categoryChart"></canvas></div>
    </div>
</div>

<div class="grid gap-6 lg:grid-cols-3">
    <div class="card lg:col-span-2">
        <div class="flex items-center justify-between px-5 sm:px-6 py-4 border-b border-slate-100">
            <h3 class="font-semibold text-slate-900"><?= e($listTitle) ?></h3>
            <a href="<?= e(url($isStaff ? 'reports/index.php' : 'reports/history.php')) ?>" class="text-sm font-semibold text-brand-600 hover:text-brand-500"><?= e(__('see_all')) ?></a>
        </div>
        <?php if (!$recent): ?>
            <div class="px-6 py-12 text-center">
                <div class="mx-auto w-14 h-14 rounded-2xl bg-emerald-50 text-emerald-500 flex items-center justify-center"><?= icon('check-circle', 'w-7 h-7') ?></div>
                <p class="mt-3 text-sm text-slate-500"><?= e($isStaff ? __('all_handled') : __('no_reports_hint')) ?></p>
            </div>
        <?php else: ?>
            <ul class="divide-y divide-slate-100">
                <?php foreach ($recent as $r): ?>
                    <li>
                        <a href="<?= e(url('reports/view.php?id=' . $r['id'])) ?>" class="flex items-center gap-4 px-5 sm:px-6 py-3.5 hover:bg-slate-50 transition">
                            <span class="w-10 h-10 shrink-0 rounded-xl flex items-center justify-center" style="background: <?= e($r['cat_color']) ?>1a; color: <?= e($r['cat_color']) ?>"><?= icon($r['cat_icon'], 'w-5 h-5') ?></span>
                            <div class="flex-1 min-w-0">
                                <p class="text-sm font-semibold text-slate-800 truncate"><?= e($r['title']) ?></p>
                                <p class="text-xs text-slate-500"><?= e($r['code']) ?> · <?= e($r['building_code']) ?> <?= e($r['room']) ?> · <?= e(time_ago($r['created_at'])) ?></p>
                            </div>
                            <div class="hidden sm:block"><?= priority_badge($r['priority']) ?></div>
                            <?= status_badge($r['status']) ?>
                        </a>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </div>

    <div class="space-y-6">
        <div class="card p-5 sm:p-6">
            <h3 class="font-semibold text-slate-900"><?= e(__('trend_6_months')) ?></h3>
            <div class="relative h-40 mt-4"><canvas id="trendChart"></canvas></div>
        </div>
        <div class="card p-5 sm:p-6">
            <h3 class="font-semibold text-slate-900 mb-4"><?= e(__('by_location')) ?></h3>
            <ul class="space-y-4">
                <?php foreach ($byBuilding as $b): ?>
                    <li>
                        <div class="flex items-center justify-between text-sm mb-1.5">
                            <span class="font-medium text-slate-700 truncate pr-2"><?= e($b['name']) ?></span>
                            <span class="font-bold text-slate-900"><?= (int) $b['total'] ?></span>
                        </div>
                        <div class="h-2 rounded-full bg-slate-100 overflow-hidden"><div class="h-full rounded-full bg-gradient-to-r from-brand-500 to-violet-500" style="width: <?= round($b['total'] / $maxBuilding * 100) ?>%"></div></div>
                    </li>
                <?php endforeach; ?>
            </ul>
        </div>
    </div>
</div>

<?php
$chartData = [
    'status' => [
        'labels' => array_map(fn ($s) => __('status_' . $s), REPORT_STATUSES),
        'data'   => array_values($byStatus),
        'colors' => array_map(fn ($s) => status_style($s)['hex'], REPORT_STATUSES),
    ],
    'category' => [
        'labels' => array_map(fn ($c) => current_lang() === 'en' ? $c['name_en'] : $c['name_id'], $byCategory),
        'data'   => array_map(fn ($c) => (int) $c['total'], $byCategory),
        'colors' => array_column($byCategory, 'color'),
    ],
    'trend' => ['labels' => $monthLabels, 'data' => array_values($months), 'label' => __('reports')],
];
$extraScripts = '<script>window.dashboardData = ' . json_encode($chartData, JSON_HEX_TAG | JSON_HEX_AMP) . ';</script>'
    . '<script src="' . e(url('assets/js/dashboard.js')) . '"></script>';
require __DIR__ . '/includes/footer.php';
