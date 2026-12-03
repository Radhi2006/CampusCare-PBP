<?php
/**
 * Edit laporan. Pelapor hanya boleh mengedit laporannya sendiri yang masih "menunggu";
 * admin boleh mengedit semua laporan.
 */
require __DIR__ . '/../includes/init.php';
require_login();

$id = (int) ($_GET['id'] ?? 0);
$stmt = db()->prepare('SELECT * FROM reports WHERE id = ?');
$stmt->execute([$id]);
$report = $stmt->fetch();

if (!$report) {
    flash('error', __('report_not_found'));
    redirect('reports/index.php');
}
if (!can_edit_report($report)) {
    flash('error', __('cannot_edit_report'));
    redirect('reports/view.php?id=' . $id);
}

$errors = [];
if (is_post()) {
    verify_csrf();
    require __DIR__ . '/_validate.php';

    // Foto bersifat opsional saat edit: hanya diganti jika user memilih file baru
    $newPhoto = null;
    $hasFile  = ($_FILES['photo']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE;
    if (!$errors && $hasFile) {
        $uploadError = null;
        $newPhoto = upload_image($_FILES['photo'], $uploadError);
        if (!$newPhoto) $errors['photo'] = $uploadError;
    }

    if (!$errors) {
        $photo = $newPhoto ?: $report['photo'];
        db()->prepare('UPDATE reports SET category_id = ?, building_id = ?, facility_id = ?, floor = ?, room = ?, title = ?, description = ?, photo = ?, priority = ? WHERE id = ?')
            ->execute([$data['category_id'], $data['building_id'], $data['facility_id'], $data['floor'], $data['room'],
                       $data['title'], $data['description'], $photo, $data['priority'], $id]);
        if ($newPhoto) delete_image($report['photo']); // hapus foto lama

        flash('success', __('report_updated'));
        redirect('reports/view.php?id=' . $id);
    }
}

$pageTitle = __('edit_report');
$isEdit = true;
require __DIR__ . '/../includes/header.php';
?>
<a href="<?= e(url('reports/view.php?id=' . $id)) ?>" class="inline-flex items-center gap-1.5 text-sm font-medium text-slate-500 hover:text-slate-800 mb-4">
    <?= icon('arrow-left', 'w-4 h-4') ?><?= e(__('back')) ?>
</a>
<div class="mb-6">
    <h2 class="text-2xl font-bold text-slate-900"><?= e(__('edit_report')) ?> <span class="text-slate-400 font-mono text-lg"><?= e($report['code']) ?></span></h2>
    <p class="text-sm text-slate-500 mt-1"><?= e(__('edit_report_subtitle')) ?></p>
</div>

<?php if ($errors): ?>
    <div class="mb-6 flex items-start gap-3 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-700">
        <?= icon('warning', 'w-5 h-5 shrink-0') ?><span><?= e(__('form_has_errors')) ?></span>
    </div>
<?php endif; ?>

<?php require __DIR__ . '/_form.php'; ?>
<?php require __DIR__ . '/../includes/footer.php'; ?>
