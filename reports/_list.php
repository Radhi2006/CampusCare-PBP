<?php
/**
 * Partial daftar laporan + pencarian + filter + pagination.
 * Dipakai oleh reports/index.php (semua laporan) dan reports/history.php (laporan saya).
 *
 * Variabel yang harus diset sebelum include:
 *   $baseWhere  : array kondisi SQL awal (mis. ['r.user_id = ?'])
 *   $baseParams : array parameter untuk $baseWhere
 */
$filters = [
    'q'         => trim($_GET['q'] ?? ''),
    'category'  => (int) ($_GET['category'] ?? 0),
    'building'  => (int) ($_GET['building'] ?? 0),
    'status'    => $_GET['status'] ?? '',
    'date_from' => $_GET['date_from'] ?? '',
    'date_to'   => $_GET['date_to'] ?? '',
];

$where  = $baseWhere;
$params = $baseParams;

if ($filters['q'] !== '') {
    $where[] = '(r.title LIKE ? OR r.code LIKE ? OR r.description LIKE ? OR r.room LIKE ?)';
    $like = '%' . $filters['q'] . '%';
    array_push($params, $like, $like, $like, $like);
}
if ($filters['category']) { $where[] = 'r.category_id = ?'; $params[] = $filters['category']; }
if ($filters['building']) { $where[] = 'r.building_id = ?'; $params[] = $filters['building']; }
if (in_array($filters['status'], REPORT_STATUSES, true)) { $where[] = 'r.status = ?'; $params[] = $filters['status']; }
if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $filters['date_from'])) { $where[] = 'DATE(r.created_at) >= ?'; $params[] = $filters['date_from']; }
if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $filters['date_to']))   { $where[] = 'DATE(r.created_at) <= ?'; $params[] = $filters['date_to']; }

$whereSql = $where ? 'WHERE ' . implode(' AND ', $where) : '';

// Hitung total untuk pagination
$countStmt = db()->prepare("SELECT COUNT(*) FROM reports r $whereSql");
$countStmt->execute($params);
$pager = paginate((int) $countStmt->fetchColumn());

$sql = "SELECT r.*, c.name_id AS cat_name_id, c.name_en AS cat_name_en, c.icon AS cat_icon, c.color AS cat_color,
               b.name AS building_name, b.code AS building_code, u.name AS reporter_name
        FROM reports r
        JOIN categories c ON c.id = r.category_id
        JOIN buildings  b ON b.id = r.building_id
        JOIN users      u ON u.id = r.user_id
        $whereSql
        ORDER BY r.created_at DESC
        LIMIT {$pager['per_page']} OFFSET {$pager['offset']}";
$stmt = db()->prepare($sql);
$stmt->execute($params);
$reports = $stmt->fetchAll();

$categories = all_categories();
$buildings  = all_buildings();
$hasFilter  = array_filter($filters);
?>

<!-- Filter & pencarian -->
<form method="get" class="card p-4 sm:p-5 mb-6">
    <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-12">
        <div class="lg:col-span-4 relative">
            <span class="pointer-events-none absolute inset-y-0 left-3 flex items-center text-slate-400"><?= icon('search', 'w-5 h-5') ?></span>
            <input type="search" name="q" value="<?= e($filters['q']) ?>" class="form-input pl-10" placeholder="<?= e(__('search_placeholder')) ?>">
        </div>
        <div class="lg:col-span-2">
            <select name="category" class="form-input" aria-label="<?= e(__('category')) ?>">
                <option value=""><?= e(__('all_categories')) ?></option>
                <?php foreach ($categories as $c): ?>
                    <option value="<?= $c['id'] ?>" <?= $filters['category'] === (int) $c['id'] ? 'selected' : '' ?>><?= e(cat_name($c)) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="lg:col-span-3">
            <select name="building" class="form-input" aria-label="<?= e(__('location')) ?>">
                <option value=""><?= e(__('all_locations')) ?></option>
                <?php foreach ($buildings as $b): ?>
                    <option value="<?= $b['id'] ?>" <?= $filters['building'] === (int) $b['id'] ? 'selected' : '' ?>><?= e($b['name']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="lg:col-span-3">
            <select name="status" class="form-input" aria-label="<?= e(__('status')) ?>">
                <option value=""><?= e(__('all_statuses')) ?></option>
                <?php foreach (REPORT_STATUSES as $s): ?>
                    <option value="<?= $s ?>" <?= $filters['status'] === $s ? 'selected' : '' ?>><?= e(__('status_' . $s)) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="lg:col-span-3">
            <label class="sr-only" for="date_from"><?= e(__('date_from')) ?></label>
            <div class="relative">
                <span class="pointer-events-none absolute inset-y-0 left-3 flex items-center text-xs font-semibold text-slate-400"><?= e(__('from')) ?></span>
                <input type="date" id="date_from" name="date_from" value="<?= e($filters['date_from']) ?>" class="form-input pl-14">
            </div>
        </div>
        <div class="lg:col-span-3">
            <label class="sr-only" for="date_to"><?= e(__('date_to')) ?></label>
            <div class="relative">
                <span class="pointer-events-none absolute inset-y-0 left-3 flex items-center text-xs font-semibold text-slate-400"><?= e(__('to')) ?></span>
                <input type="date" id="date_to" name="date_to" value="<?= e($filters['date_to']) ?>" class="form-input pl-14">
            </div>
        </div>
        <div class="sm:col-span-2 lg:col-span-6 flex gap-3 lg:justify-end">
            <?php if ($hasFilter): ?>
                <a href="?" class="btn btn-light"><?= icon('x', 'w-4 h-4') ?><?= e(__('reset')) ?></a>
            <?php endif; ?>
            <button class="btn btn-primary flex-1 lg:flex-none"><?= icon('funnel', 'w-4 h-4') ?><?= e(__('apply_filter')) ?></button>
        </div>
    </div>
</form>

<?php if (!$reports): ?>
    <!-- Empty state -->
    <div class="card px-6 py-16 text-center">
        <div class="mx-auto w-16 h-16 rounded-2xl bg-slate-100 text-slate-400 flex items-center justify-center"><?= icon('inbox', 'w-8 h-8') ?></div>
        <h3 class="mt-4 text-lg font-semibold text-slate-900"><?= e($hasFilter ? __('no_results') : __('no_reports')) ?></h3>
        <p class="mt-1 text-sm text-slate-500"><?= e($hasFilter ? __('no_results_hint') : __('no_reports_hint')) ?></p>
        <?php if (has_role('pelapor', 'admin')): ?>
            <a href="<?= e(url('reports/create.php')) ?>" class="btn btn-primary mt-6"><?= icon('plus', 'w-4 h-4') ?><?= e(__('create_report')) ?></a>
        <?php endif; ?>
    </div>
<?php else: ?>
    <!-- Tabel (desktop) -->
    <div class="card overflow-hidden hidden md:block">
        <table class="min-w-full divide-y divide-slate-100">
            <thead class="bg-slate-50/80">
                <tr class="text-left text-xs font-semibold uppercase tracking-wide text-slate-500">
                    <th class="px-5 py-3.5"><?= e(__('report')) ?></th>
                    <th class="px-5 py-3.5"><?= e(__('category')) ?></th>
                    <th class="px-5 py-3.5"><?= e(__('location')) ?></th>
                    <th class="px-5 py-3.5"><?= e(__('status')) ?></th>
                    <th class="px-5 py-3.5"><?= e(__('date')) ?></th>
                    <th class="px-5 py-3.5"></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100 bg-white">
            <?php foreach ($reports as $r): ?>
                <tr class="hover:bg-slate-50/60 transition">
                    <td class="px-5 py-4">
                        <a href="<?= e(url('reports/view.php?id=' . $r['id'])) ?>" class="flex items-center gap-3 group">
                            <img src="<?= e(photo_url($r['photo'])) ?>" alt="" class="w-12 h-12 rounded-lg object-cover ring-1 ring-slate-200" loading="lazy">
                            <div class="min-w-0">
                                <p class="font-semibold text-slate-900 group-hover:text-brand-600 truncate max-w-xs"><?= e($r['title']) ?></p>
                                <p class="text-xs text-slate-500"><?= e($r['code']) ?> · <?= e($r['reporter_name']) ?></p>
                            </div>
                        </a>
                    </td>
                    <td class="px-5 py-4">
                        <span class="inline-flex items-center gap-2 text-sm text-slate-700">
                            <span class="w-7 h-7 rounded-lg flex items-center justify-center" style="background: <?= e($r['cat_color']) ?>1a; color: <?= e($r['cat_color']) ?>"><?= icon($r['cat_icon'], 'w-4 h-4') ?></span>
                            <?= e(cat_name($r, 'cat_')) ?>
                        </span>
                    </td>
                    <td class="px-5 py-4 text-sm text-slate-600 whitespace-nowrap">
                        <p class="font-medium text-slate-700"><?= e($r['building_code']) ?> · <?= e($r['room']) ?></p>
                        <p class="text-xs text-slate-500"><?= e(__('floor')) ?> <?= (int) $r['floor'] ?></p>
                    </td>
                    <td class="px-5 py-4"><?= status_badge($r['status']) ?></td>
                    <td class="px-5 py-4 text-sm text-slate-500 whitespace-nowrap"><?= e(format_date($r['created_at'])) ?></td>
                    <td class="px-5 py-4 text-right">
                        <a href="<?= e(url('reports/view.php?id=' . $r['id'])) ?>" class="inline-flex items-center gap-1 text-sm font-semibold text-brand-600 hover:text-brand-500"><?= e(__('detail')) ?><?= icon('chevron-right', 'w-4 h-4') ?></a>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <!-- Kartu (mobile) -->
    <div class="md:hidden space-y-3">
        <?php foreach ($reports as $r): ?>
            <a href="<?= e(url('reports/view.php?id=' . $r['id'])) ?>" class="card flex gap-3 p-3 active:bg-slate-50">
                <img src="<?= e(photo_url($r['photo'])) ?>" alt="" class="w-20 h-20 rounded-xl object-cover shrink-0" loading="lazy">
                <div class="min-w-0 flex-1">
                    <div class="flex items-start justify-between gap-2">
                        <p class="font-semibold text-slate-900 leading-snug line-clamp-2"><?= e($r['title']) ?></p>
                    </div>
                    <p class="mt-0.5 text-xs text-slate-500"><?= e(cat_name($r, 'cat_')) ?> · <?= e($r['building_code']) ?> <?= e($r['room']) ?></p>
                    <div class="mt-2 flex items-center justify-between">
                        <?= status_badge($r['status']) ?>
                        <span class="text-xs text-slate-400"><?= e(format_date($r['created_at'])) ?></span>
                    </div>
                </div>
            </a>
        <?php endforeach; ?>
    </div>

    <div class="mt-6"><?= render_pagination($pager) ?></div>
<?php endif; ?>
