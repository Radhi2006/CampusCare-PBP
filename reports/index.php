<?php
/**
 * Daftar semua laporan. Bisa dicari berdasarkan kata kunci, kategori,
 * lokasi (gedung), status, dan rentang tanggal.
 */
require __DIR__ . '/../includes/init.php';
require_login();

$baseWhere  = [];
$baseParams = [];

$pageTitle = has_role('pelapor') ? __('all_reports_public') : __('manage_reports');
require __DIR__ . '/../includes/header.php';
?>
<div class="flex flex-col sm:flex-row sm:items-end justify-between gap-4 mb-6">
    <div>
        <h2 class="text-2xl font-bold text-slate-900"><?= e($pageTitle) ?></h2>
        <p class="text-sm text-slate-500 mt-1"><?= e(__('reports_list_subtitle')) ?></p>
    </div>
    <?php if (has_role('pelapor', 'admin')): ?>
        <a href="<?= e(url('reports/create.php')) ?>" class="btn btn-primary"><?= icon('plus', 'w-4 h-4') ?><?= e(__('create_report')) ?></a>
    <?php endif; ?>
</div>

<?php require __DIR__ . '/_list.php'; ?>

<?php require __DIR__ . '/../includes/footer.php'; ?>
