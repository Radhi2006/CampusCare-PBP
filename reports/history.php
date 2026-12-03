<?php
/**
 * Riwayat pengaduan milik user yang sedang login.
 */
require __DIR__ . '/../includes/init.php';
require_role('pelapor', 'admin');

$uid = user_id();
$baseWhere  = ['r.user_id = ?'];
$baseParams = [$uid];

// Ringkasan jumlah laporan saya per status
$stmt = db()->prepare('SELECT status, COUNT(*) total FROM reports WHERE user_id = ? GROUP BY status');
$stmt->execute([$uid]);
$myStats = array_fill_keys(REPORT_STATUSES, 0);
foreach ($stmt as $row) $myStats[$row['status']] = (int) $row['total'];

$pageTitle = __('my_reports');
require __DIR__ . '/../includes/header.php';
?>
<div class="flex flex-col sm:flex-row sm:items-end justify-between gap-4 mb-6">
    <div>
        <h2 class="text-2xl font-bold text-slate-900"><?= e(__('my_reports')) ?></h2>
        <p class="text-sm text-slate-500 mt-1"><?= e(__('my_reports_subtitle')) ?></p>
    </div>
    <a href="<?= e(url('reports/create.php')) ?>" class="btn btn-primary"><?= icon('plus', 'w-4 h-4') ?><?= e(__('create_report')) ?></a>
</div>

<div class="grid grid-cols-2 lg:grid-cols-4 gap-3 mb-6">
    <?php foreach ($myStats as $status => $total): $s = status_style($status); ?>
        <a href="?status=<?= $status ?>" class="card p-4 flex items-center gap-3 hover:ring-2 hover:ring-brand-100 transition">
            <span class="w-10 h-10 rounded-xl flex items-center justify-center <?= $s['bg'] ?> <?= $s['text'] ?>"><?= icon($s['icon'], 'w-5 h-5') ?></span>
            <div>
                <p class="text-xl font-bold text-slate-900"><?= $total ?></p>
                <p class="text-xs text-slate-500"><?= e(__('status_' . $status)) ?></p>
            </div>
        </a>
    <?php endforeach; ?>
</div>

<?php require __DIR__ . '/_list.php'; ?>

<?php require __DIR__ . '/../includes/footer.php'; ?>
