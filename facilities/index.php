<?php
/**
 * Data master Fasilitas (admin): daftar + pencarian + filter + pagination.
 */
require __DIR__ . '/../includes/init.php';
require_role('admin');

$q        = trim($_GET['q'] ?? '');
$category = (int) ($_GET['category'] ?? 0);
$building = (int) ($_GET['building'] ?? 0);

$where = []; $params = [];
if ($q !== '')  { $where[] = '(f.name LIKE ? OR f.room LIKE ?)'; $params[] = "%$q%"; $params[] = "%$q%"; }
if ($category)  { $where[] = 'f.category_id = ?'; $params[] = $category; }
if ($building)  { $where[] = 'f.building_id = ?'; $params[] = $building; }
$whereSql = $where ? 'WHERE ' . implode(' AND ', $where) : '';

$count = db()->prepare("SELECT COUNT(*) FROM facilities f $whereSql");
$count->execute($params);
$pager = paginate((int) $count->fetchColumn());

$stmt = db()->prepare("SELECT f.*, c.name_id cat_name_id, c.name_en cat_name_en, c.icon cat_icon, c.color cat_color, b.name building_name, b.code building_code,
                              (SELECT COUNT(*) FROM reports r WHERE r.facility_id = f.id) report_count
                       FROM facilities f JOIN categories c ON c.id = f.category_id JOIN buildings b ON b.id = f.building_id
                       $whereSql ORDER BY b.code, f.floor, f.name LIMIT {$pager['per_page']} OFFSET {$pager['offset']}");
$stmt->execute($params);
$facilities = $stmt->fetchAll();

$conditionStyle = [
    'baik'         => 'bg-emerald-50 text-emerald-700',
    'rusak_ringan' => 'bg-amber-50 text-amber-700',
    'rusak_berat'  => 'bg-rose-50 text-rose-700',
];

$pageTitle = __('facilities');
require __DIR__ . '/../includes/header.php';
?>
<div class="flex flex-col sm:flex-row sm:items-end justify-between gap-4 mb-6">
    <div>
        <h2 class="text-2xl font-bold text-slate-900"><?= e(__('facilities')) ?></h2>
        <p class="text-sm text-slate-500 mt-1"><?= e(__('facilities_subtitle')) ?></p>
    </div>
    <a href="<?= e(url('facilities/form.php')) ?>" class="btn btn-primary"><?= icon('plus', 'w-4 h-4') ?><?= e(__('add_facility')) ?></a>
</div>

<form method="get" class="card p-4 mb-6 grid gap-3 sm:grid-cols-2 lg:grid-cols-12">
    <div class="lg:col-span-5 relative">
        <span class="pointer-events-none absolute inset-y-0 left-3 flex items-center text-slate-400"><?= icon('search', 'w-5 h-5') ?></span>
        <input type="search" name="q" value="<?= e($q) ?>" class="form-input pl-10" placeholder="<?= e(__('search_facility')) ?>">
    </div>
    <select name="category" class="form-input lg:col-span-3">
        <option value=""><?= e(__('all_categories')) ?></option>
        <?php foreach (all_categories() as $c): ?><option value="<?= $c['id'] ?>" <?= $category === (int) $c['id'] ? 'selected' : '' ?>><?= e(cat_name($c)) ?></option><?php endforeach; ?>
    </select>
    <select name="building" class="form-input lg:col-span-2">
        <option value=""><?= e(__('all_buildings')) ?></option>
        <?php foreach (all_buildings() as $b): ?><option value="<?= $b['id'] ?>" <?= $building === (int) $b['id'] ? 'selected' : '' ?>><?= e($b['code']) ?></option><?php endforeach; ?>
    </select>
    <button class="btn btn-primary lg:col-span-2"><?= icon('funnel', 'w-4 h-4') ?><?= e(__('apply_filter')) ?></button>
</form>

<div class="card overflow-x-auto">
    <table class="min-w-full divide-y divide-slate-100">
        <thead class="bg-slate-50/80">
            <tr class="text-left text-xs font-semibold uppercase tracking-wide text-slate-500">
                <th class="px-5 py-3.5"><?= e(__('facility')) ?></th>
                <th class="px-5 py-3.5"><?= e(__('location')) ?></th>
                <th class="px-5 py-3.5"><?= e(__('condition')) ?></th>
                <th class="px-5 py-3.5 text-center"><?= e(__('reports')) ?></th>
                <th class="px-5 py-3.5 text-right"><?= e(__('action')) ?></th>
            </tr>
        </thead>
        <tbody class="divide-y divide-slate-100">
            <?php if (!$facilities): ?>
                <tr><td colspan="5" class="px-5 py-12 text-center text-sm text-slate-400"><?= e(__('no_data')) ?></td></tr>
            <?php endif; ?>
            <?php foreach ($facilities as $f): ?>
                <tr class="hover:bg-slate-50/60">
                    <td class="px-5 py-4">
                        <div class="flex items-center gap-3">
                            <span class="w-10 h-10 shrink-0 rounded-xl flex items-center justify-center" style="background: <?= e($f['cat_color']) ?>1a; color: <?= e($f['cat_color']) ?>"><?= icon($f['cat_icon'], 'w-5 h-5') ?></span>
                            <div>
                                <p class="font-semibold text-slate-900"><?= e($f['name']) ?></p>
                                <p class="text-xs text-slate-500"><?= e(cat_name($f, 'cat_')) ?></p>
                            </div>
                        </div>
                    </td>
                    <td class="px-5 py-4 text-sm">
                        <p class="font-medium text-slate-700"><?= e($f['building_name']) ?></p>
                        <p class="text-xs text-slate-500"><?= e(__('floor')) ?> <?= (int) $f['floor'] ?> · <?= e($f['room']) ?></p>
                    </td>
                    <td class="px-5 py-4"><span class="rounded-full px-2.5 py-1 text-xs font-semibold <?= $conditionStyle[$f['condition']] ?>"><?= e(__('cond_' . $f['condition'])) ?></span></td>
                    <td class="px-5 py-4 text-center font-semibold text-slate-700"><?= (int) $f['report_count'] ?></td>
                    <td class="px-5 py-4">
                        <div class="flex justify-end items-center gap-1">
                            <a href="<?= e(url('facilities/form.php?id=' . $f['id'])) ?>" class="p-2 rounded-lg text-slate-500 hover:bg-slate-100 hover:text-slate-800" title="<?= e(__('edit')) ?>"><?= icon('pencil', 'w-4 h-4') ?></a>
                            <form method="post" action="<?= e(url('facilities/delete.php')) ?>" data-confirm="<?= e(__('confirm_delete_item', ['name' => $f['name']])) ?>">
                                <?= csrf_field() ?><input type="hidden" name="id" value="<?= $f['id'] ?>">
                                <button class="p-2 rounded-lg text-rose-500 hover:bg-rose-50" title="<?= e(__('delete')) ?>"><?= icon('trash', 'w-4 h-4') ?></button>
                            </form>
                        </div>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>
<div class="mt-6"><?= render_pagination($pager) ?></div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
