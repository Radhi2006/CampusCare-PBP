<?php
/**
 * Data master Gedung (khusus admin): daftar gedung + peta.
 */
require __DIR__ . '/../includes/init.php';
require_role('admin');

$buildings = db()->query('SELECT b.*,
        (SELECT COUNT(*) FROM facilities f WHERE f.building_id = b.id) AS facility_count,
        (SELECT COUNT(*) FROM reports r WHERE r.building_id = b.id) AS report_count
    FROM buildings b ORDER BY b.code')->fetchAll();

$pageTitle = __('buildings');
require __DIR__ . '/../includes/header.php';
?>
<div class="flex flex-col sm:flex-row sm:items-end justify-between gap-4 mb-6">
    <div>
        <h2 class="text-2xl font-bold text-slate-900"><?= e(__('buildings')) ?></h2>
        <p class="text-sm text-slate-500 mt-1"><?= e(__('buildings_subtitle')) ?></p>
    </div>
    <a href="<?= e(url('buildings/form.php')) ?>" class="btn btn-primary"><?= icon('plus', 'w-4 h-4') ?><?= e(__('add_building')) ?></a>
</div>

<?php if (!$buildings): ?>
    <div class="card px-6 py-16 text-center text-slate-500"><?= e(__('no_data')) ?></div>
<?php endif; ?>

<div class="grid gap-6 md:grid-cols-2 xl:grid-cols-3">
    <?php foreach ($buildings as $b): ?>
        <div class="card overflow-hidden flex flex-col">
            <div class="p-5 flex-1 flex flex-col">
                <div class="flex items-start gap-3">
                    <span class="w-11 h-11 shrink-0 rounded-xl bg-brand-50 text-brand-600 flex items-center justify-center"><?= icon('building', 'w-6 h-6') ?></span>
                    <div class="min-w-0">
                        <span class="rounded-md bg-brand-50 px-2 py-0.5 text-xs font-bold text-brand-700"><?= e($b['code']) ?></span>
                        <h3 class="mt-1.5 font-semibold text-slate-900"><?= e($b['name']) ?></h3>
                    </div>
                </div>
                <?php if ($b['description']): ?><p class="mt-1 text-sm text-slate-500 line-clamp-2"><?= e($b['description']) ?></p><?php endif; ?>
                <div class="mt-4 grid grid-cols-3 gap-2 text-center">
                    <div class="rounded-lg bg-slate-50 py-2"><p class="font-bold text-slate-900"><?= (int) $b['floors'] ?></p><p class="text-[11px] text-slate-500"><?= e(__('floors')) ?></p></div>
                    <div class="rounded-lg bg-slate-50 py-2"><p class="font-bold text-slate-900"><?= (int) $b['facility_count'] ?></p><p class="text-[11px] text-slate-500"><?= e(__('facilities')) ?></p></div>
                    <div class="rounded-lg bg-slate-50 py-2"><p class="font-bold text-slate-900"><?= (int) $b['report_count'] ?></p><p class="text-[11px] text-slate-500"><?= e(__('reports')) ?></p></div>
                </div>
                <div class="mt-5 pt-4 border-t border-slate-100 flex items-center gap-2">
                    <a href="<?= e(url('reports/index.php?building=' . $b['id'])) ?>" class="text-sm font-semibold text-brand-600 hover:text-brand-500 mr-auto"><?= e(__('see_reports')) ?></a>
                    <a href="<?= e(url('buildings/form.php?id=' . $b['id'])) ?>" class="p-2 rounded-lg text-slate-500 hover:bg-slate-100 hover:text-slate-800" title="<?= e(__('edit')) ?>"><?= icon('pencil', 'w-4 h-4') ?></a>
                    <form method="post" action="<?= e(url('buildings/delete.php')) ?>" data-confirm="<?= e(__('confirm_delete_item', ['name' => $b['name']])) ?>">
                        <?= csrf_field() ?><input type="hidden" name="id" value="<?= $b['id'] ?>">
                        <button class="p-2 rounded-lg text-rose-500 hover:bg-rose-50" title="<?= e(__('delete')) ?>"><?= icon('trash', 'w-4 h-4') ?></button>
                    </form>
                </div>
            </div>
        </div>
    <?php endforeach; ?>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
